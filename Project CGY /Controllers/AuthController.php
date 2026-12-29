<?php
/**
 * AuthController — Login, Register (Calon Pembeli), Logout
 */
class AuthController extends BaseController
{
    public function showLogin(): void
    {
        if (is_logged_in()) {
            $this->redirectByRole(current_user()['role']);
        }
        if (!empty($_GET['redirect'])) {
            $_SESSION['intended_url'] = $_GET['redirect'];
        }
        $this->render('auth/login', [
            'pageTitle' => 'Masuk Akun — ' . APP_NAME,
            'activeNav' => 'login',
        ]);
    }

    public function handleLogin(): void
    {
        $this->requirePostCsrf();
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            set_flash('danger', 'Email dan password wajib diisi.');
            $this->redirect('login');
        }

        $userModel = new UserModel();
        $user = $userModel->findByEmail($email);

        if (!$user || !password_verify($password, $user['password'])) {
            set_flash('danger', 'Email atau password tidak sesuai.');
            $this->redirect('login');
        }

        if ((int)$user['is_active'] !== 1) {
            set_flash('danger', 'Akun Anda sedang dinonaktifkan. Hubungi admin.');
            $this->redirect('login');
        }

        if ($user['role'] === 'customer' && empty($user['customer_id'])) {
            $user['customer_id'] = $userModel->ensureCustomerRow((int)$user['id']);
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'          => (int)$user['id'],
            'customer_id' => $user['customer_id'] ? (int)$user['customer_id'] : null,
            'name'        => $user['name'],
            'email'       => $user['email'],
            'phone'       => $user['phone'],
            'role'        => $user['role'],
        ];

        set_flash('success', 'Selamat datang kembali, ' . $user['name'] . '!');

        if (!empty($_SESSION['intended_url'])) {
            $intended = $_SESSION['intended_url'];
            unset($_SESSION['intended_url']);
            // Pastikan redirect internal aman
            if (!preg_match('#^https?://#i', $intended)) {
                header('Location: ' . $intended);
                exit;
            }
        }

        $this->redirectByRole($user['role']);
    }

    public function showRegister(): void
    {
        if (is_logged_in()) {
            $this->redirectByRole(current_user()['role']);
        }
        $this->render('auth/register', [
            'pageTitle' => 'Daftar Akun Calon Pembeli — ' . APP_NAME,
            'activeNav' => 'register',
        ]);
    }

    public function handleRegister(): void
    {
        $this->requirePostCsrf();
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $phone = trim($_POST['phone'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';

        if ($name === '' || $email === '' || $phone === '' || $password === '') {
            set_flash('danger', 'Nama lengkap, email, nomor WhatsApp, dan password wajib diisi.');
            $this->redirect('register');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            set_flash('danger', 'Format email tidak valid.');
            $this->redirect('register');
        }
        if (strlen($password) < 6) {
            set_flash('danger', 'Password minimal 6 karakter.');
            $this->redirect('register');
        }
        if ($password !== $confirm) {
            set_flash('danger', 'Konfirmasi password tidak cocok.');
            $this->redirect('register');
        }

        $userModel = new UserModel();
        if ($userModel->findByEmail($email)) {
            set_flash('danger', 'Email tersebut sudah terdaftar. Silakan masuk atau gunakan email lain.');
            $this->redirect('register');
        }

        $userId = $userModel->registerCustomer([
            'name'     => $name,
            'email'    => $email,
            'phone'    => $phone,
            'alamat'   => $alamat,
            'password' => $password,
        ]);
        $user = $userModel->findById($userId);

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'          => (int)$user['id'],
            'customer_id' => (int)$user['customer_id'],
            'name'        => $user['name'],
            'email'       => $user['email'],
            'phone'       => $user['phone'],
            'role'        => 'customer',
        ];

        set_flash('success', 'Registrasi berhasil! Akun Calon Pembeli Anda sudah aktif.');
        if (!empty($_SESSION['intended_url'])) {
            $intended = $_SESSION['intended_url'];
            unset($_SESSION['intended_url']);
            if (!preg_match('#^https?://#i', $intended)) {
                header('Location: ' . $intended);
                exit;
            }
        }
        $this->redirect('customer_dashboard');
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
        session_start();
        set_flash('success', 'Anda telah keluar dari sistem.');
        $this->redirect('home');
    }

    private function redirectByRole(string $role): void
    {
        $target = match ($role) {
            'admin'    => 'admin_dashboard',
            'sales'    => 'sales_dashboard',
            default    => 'customer_dashboard',
        };
        $this->redirect($target);
    }
}
