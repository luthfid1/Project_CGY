<?php
/**
 * BaseController — Helper render view, redirect, auth guard, CSRF guard
 */
abstract class BaseController
{
    protected array $settings = [];

    public function __construct()
    {
        // Auto-release unit hold yang sudah kadaluarsa (lazy cron)
        try {
            (new BookingModel())->releaseExpiredLocks();
            $this->settings = (new SettingModel())->getAllAssoc();
        } catch (Throwable $e) {
            $this->settings = [];
        }
    }

    protected function render(string $viewPath, array $data = [], string $layout = 'public'): void
    {
        $settings = $this->settings;
        $user = current_user();
        $flash = get_flash();
        extract($data, EXTR_SKIP);

        $viewFile = ROOT_PATH . '/Views/' . ltrim($viewPath, '/') . '.php';
        if (!is_file($viewFile)) {
            http_response_code(404);
            $viewFile = ROOT_PATH . '/Views/errors/404.php';
        }

        if ($layout === 'dashboard') {
            $contentView = $viewFile;
            require ROOT_PATH . '/Views/layouts/dashboard_layout.php';
        } elseif ($layout === 'none') {
            require $viewFile;
        } else {
            require ROOT_PATH . '/Views/layouts/header.php';
            require $viewFile;
            require ROOT_PATH . '/Views/layouts/footer.php';
        }
    }

    protected function redirect(string $page, array $params = []): void
    {
        header('Location: ' . route_url($page, $params));
        exit;
    }

    protected function requireLogin(string $redirectAfter = ''): array
    {
        if (!is_logged_in()) {
            if ($redirectAfter !== '') {
                $_SESSION['intended_url'] = $redirectAfter;
            } else {
                $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'] ?? route_url('home');
            }
            set_flash('warning', 'Silakan masuk atau daftar akun terlebih dahulu untuk melanjutkan.');
            $this->redirect('login');
        }
        return current_user();
    }

    protected function requireRole(string ...$roles): array
    {
        $user = $this->requireLogin();
        if (!in_array($user['role'] ?? '', $roles, true)) {
            set_flash('danger', 'Anda tidak memiliki hak akses ke halaman tersebut.');
            $target = match ($user['role'] ?? '') {
                'admin'    => 'admin_dashboard',
                'sales'    => 'sales_dashboard',
                'customer' => 'customer_dashboard',
                default    => 'home',
            };
            $this->redirect($target);
        }
        return $user;
    }

    protected function requirePostCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            set_flash('danger', 'Metode permintaan tidak valid.');
            $this->redirect('home');
        }
        if (!verify_csrf()) {
            set_flash('danger', 'Sesi keamanan (CSRF) tidak valid. Silakan ulangi kembali.');
            $back = $_SERVER['HTTP_REFERER'] ?? route_url('home');
            header('Location: ' . $back);
            exit;
        }
    }
}
