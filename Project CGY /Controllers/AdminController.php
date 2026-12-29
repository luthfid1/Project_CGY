<?php

class AdminController extends BaseController
{
    public function dashboard(): void
    {
        $this->requireRole('admin');

        $unitStats = (new UnitModel())->getStats();
        $bookingStats = (new BookingModel())->getDashboardStats();
        $pipelineDist = (new BookingModel())->getPipelineDistribution();
        $revenue = (new TransactionModel())->getRevenueSummary();
        $salesList = (new UserModel())->getActiveSales();
        $recentBookings = array_slice((new BookingModel())->getAll(), 0, 6);
        $recentSurveys = array_slice((new SurveyModel())->getAll(), 0, 5);

        $this->render('admin/dashboard', [
            'pageTitle'      => 'Dashboard Admin — ' . APP_NAME,
            'activeMenu'     => 'dashboard',
            'unitStats'      => $unitStats,
            'bookingStats'   => $bookingStats,
            'pipelineDist'   => $pipelineDist,
            'revenue'        => $revenue,
            'salesList'      => $salesList,
            'recentBookings' => $recentBookings,
            'recentSurveys'  => $recentSurveys,
        ], 'dashboard');
    }

    public function clusters(): void
    {
        $this->requireRole('admin');
        $clusters = (new ClusterModel())->getAll(false);
        $editCluster = null;
        if (!empty($_GET['edit'])) {
            $editCluster = (new ClusterModel())->findById((int)$_GET['edit']);
        }
        $this->render('admin/clusters', [
            'pageTitle'   => 'Manajemen Cluster — ' . APP_NAME,
            'activeMenu'  => 'clusters',
            'clusters'    => $clusters,
            'editCluster' => $editCluster,
        ], 'dashboard');
    }

    public function saveCluster(): void
    {
        $this->requireRole('admin');
        $this->requirePostCsrf();
        $id = (int)($_POST['id'] ?? 0);
        $model = new ClusterModel();

        if (trim($_POST['kode_cluster'] ?? '') === '' || trim($_POST['nama_cluster'] ?? '') === '') {
            set_flash('danger', 'Kode dan nama cluster wajib diisi.');
            $this->redirect('admin_clusters');
        }

        if ($id > 0) {
            $model->update($id, $_POST);
            set_flash('success', 'Data cluster berhasil diperbarui.');
        } else {
            $model->create($_POST);
            set_flash('success', 'Cluster baru berhasil ditambahkan.');
        }
        $this->redirect('admin_clusters');
    }

    public function deleteCluster(): void
    {
        $this->requireRole('admin');
        $this->requirePostCsrf();
        $id = (int)($_POST['id'] ?? 0);
        $ok = (new ClusterModel())->delete($id);
        set_flash($ok ? 'success' : 'danger', $ok ? 'Cluster berhasil dihapus.' : 'Cluster tidak dapat dihapus karena masih memiliki unit kavling.');
        $this->redirect('admin_clusters');
    }

    public function units(): void
    {
        $this->requireRole('admin');
        $clusterModel = new ClusterModel();
        $unitModel = new UnitModel();
        $clusters = $clusterModel->getAll(false);
        $units = $unitModel->getFiltered(['cluster_id' => $_GET['cluster_id'] ?? '', 'status' => $_GET['status'] ?? ''], 'terbaru', true);
        $editUnit = null;
        if (!empty($_GET['edit'])) {
            $editUnit = $unitModel->findById((int)$_GET['edit']);
        }

        $this->render('admin/units', [
            'pageTitle'  => 'Manajemen Unit & Kavling — ' . APP_NAME,
            'activeMenu' => 'units',
            'clusters'   => $clusters,
            'units'      => $units,
            'editUnit'   => $editUnit,
        ], 'dashboard');
    }

    public function saveUnit(): void
    {
        $this->requireRole('admin');
        $this->requirePostCsrf();
        $id = (int)($_POST['id'] ?? 0);
        $model = new UnitModel();

        if (trim($_POST['kode_unit'] ?? '') === '' || (float)($_POST['harga'] ?? 0) <= 0) {
            set_flash('danger', 'Kode unit dan harga rumah wajib diisi dengan benar.');
            $this->redirect('admin_units');
        }

        try {
            if ($id > 0) {
                $model->update($id, $_POST);
                set_flash('success', 'Data kavling ' . strtoupper($_POST['kode_unit']) . ' berhasil diperbarui.');
            } else {
                $model->create($_POST);
                set_flash('success', 'Unit kavling baru ' . strtoupper($_POST['kode_unit']) . ' berhasil ditambahkan.');
            }
        } catch (Throwable $e) {
            set_flash('danger', 'Gagal menyimpan unit (pastikan kode unit unik): ' . $e->getMessage());
        }
        $this->redirect('admin_units');
    }

    public function deleteUnit(): void
    {
        $this->requireRole('admin');
        $this->requirePostCsrf();
        $id = (int)($_POST['id'] ?? 0);
        $ok = (new UnitModel())->delete($id);
        set_flash($ok ? 'success' : 'danger', $ok ? 'Unit kavling berhasil dihapus.' : 'Unit tidak dapat dihapus karena sudah memiliki riwayat booking.');
        $this->redirect('admin_units');
    }

    public function bookings(): void
    {
        $this->requireRole('admin');
        $filter = $_GET['status'] ?? 'all';
        $bookings = (new BookingModel())->getAll($filter);
        $salesList = (new UserModel())->getActiveSales();

        $this->render('admin/bookings', [
            'pageTitle'    => 'Manajemen Semua Booking — ' . APP_NAME,
            'activeMenu'   => 'bookings',
            'bookings'     => $bookings,
            'salesList'    => $salesList,
            'statusFilter' => $filter,
        ], 'dashboard');
    }

    public function cancelBooking(): void
    {
        $user = $this->requireRole('admin');
        $this->requirePostCsrf();

        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $cancelType = $_POST['cancel_type'] ?? 'customer_cancel';
        $reason = trim($_POST['reason'] ?? 'Pembatalan diproses oleh Admin.');
        $refundPct = isset($_POST['refund_percent']) && $_POST['refund_percent'] !== '' ? (float)$_POST['refund_percent'] : null;

        $res = (new BookingModel())->cancelBooking($bookingId, (int)$user['id'], $cancelType, $reason, $refundPct);
        set_flash(
            $res['ok'] ? 'warning' : 'danger',
            $res['ok'] ? sprintf('Booking dibatalkan. Refund: %s | Hangus: %s.', rupiah($res['refund_amount']), rupiah($res['forfeited_amount'])) : $res['error']
        );
        $this->redirect('admin_bookings');
    }

    public function releaseExpired(): void
    {
        $this->requireRole('admin');
        $this->requirePostCsrf();
        $count = (new BookingModel())->releaseExpiredLocks();
        set_flash('success', $count > 0 ? "{$count} kavling yang kadaluarsa berhasil dilepas kembali menjadi Tersedia." : 'Tidak ada booking kadaluarsa yang perlu dilepas.');
        $this->redirect('admin_bookings');
    }

    public function transactions(): void
    {
        $this->requireRole('admin');
        $filter = $_GET['status'] ?? 'all';
        $txModel = new TransactionModel();
        $this->render('admin/transactions', [
            'pageTitle'    => 'Ledger Transaksi & Cicilan DP — ' . APP_NAME,
            'activeMenu'   => 'transactions',
            'transactions' => $txModel->getAll($filter),
            'summary'      => $txModel->getRevenueSummary(),
            'statusFilter' => $filter,
        ], 'dashboard');
    }

    public function verifyTransaction(): void
    {
        $user = $this->requireRole('admin');
        $this->requirePostCsrf();
        $txId = (int)($_POST['tx_id'] ?? 0);
        $actionType = $_POST['action_type'] ?? 'paid';
        $txModel = new TransactionModel();

        if ($actionType === 'refunded') {
            $txModel->markRefunded($txId, (int)$user['id']);
            set_flash('success', 'Pengembalian dana (Refund) ditandai selesai.');
        } else {
            $txModel->markPaid($txId, (int)$user['id'], trim($_POST['payment_method'] ?? 'Transfer Bank'));
            set_flash('success', 'Pembayaran berhasil diverifikasi LUNAS.');
        }
        $this->redirect('admin_transactions');
    }

    public function surveys(): void
    {
        $this->requireRole('admin');
        $this->render('admin/surveys', [
            'pageTitle'  => 'Semua Jadwal Survei — ' . APP_NAME,
            'activeMenu' => 'surveys',
            'surveys'    => (new SurveyModel())->getAll(),
        ], 'dashboard');
    }

    public function leads(): void
    {
        $this->requireRole('admin');
        $userModel = new UserModel();
        $this->render('admin/leads', [
            'pageTitle'  => 'Manajemen Prospek (Leads) & Round-Robin — ' . APP_NAME,
            'activeMenu' => 'leads',
            'leads'      => $userModel->getAllLeads(),
            'salesList'  => $userModel->getActiveSales(),
        ], 'dashboard');
    }

    public function reassignLead(): void
    {
        $this->requireRole('admin');
        $this->requirePostCsrf();
        $customerId = (int)($_POST['customer_id'] ?? 0);
        $salesId = (int)($_POST['sales_id'] ?? 0);
        if ($customerId > 0 && $salesId > 0) {
            (new UserModel())->reassignCustomerSales($customerId, $salesId);
            set_flash('success', 'Penugasan Sales untuk prospek tersebut berhasil diperbarui.');
        }
        $back = $_POST['redirect'] ?? route_url('admin_leads');
        header('Location: ' . $back);
        exit;
    }

    public function users(): void
    {
        $this->requireRole('admin');
        $role = $_GET['role'] ?? null;
        $this->render('admin/users', [
            'pageTitle'  => 'Manajemen Pengguna — ' . APP_NAME,
            'activeMenu' => 'users',
            'users'      => (new UserModel())->getAllUsers($role),
            'roleFilter' => $role ?? 'all',
        ], 'dashboard');
    }

    public function createStaff(): void
    {
        $this->requireRole('admin');
        $this->requirePostCsrf();
        $name = trim($_POST['name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass = $_POST['password'] ?? '';

        if ($name === '' || $email === '' || strlen($pass) < 6) {
            set_flash('danger', 'Nama, email valid, dan password minimal 6 karakter wajib diisi.');
            $this->redirect('admin_users');
        }
        if ((new UserModel())->findByEmail($email)) {
            set_flash('danger', 'Email sudah terdaftar.');
            $this->redirect('admin_users');
        }

        (new UserModel())->createStaff($_POST);
        set_flash('success', 'Akun staff baru berhasil dibuat.');
        $this->redirect('admin_users');
    }

    public function toggleUserActive(): void
    {
        $me = $this->requireRole('admin');
        $this->requirePostCsrf();
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)$me['id']) {
            set_flash('danger', 'Anda tidak dapat menonaktifkan akun sendiri.');
            $this->redirect('admin_users');
        }
        (new UserModel())->toggleActive($id);
        set_flash('success', 'Status aktif pengguna diperbarui.');
        $this->redirect('admin_users');
    }

    public function settings(): void
    {
        $this->requireRole('admin');
        $this->render('admin/settings', [
            'pageTitle'    => 'Pengaturan Aturan Bisnis — ' . APP_NAME,
            'activeMenu'   => 'settings',
            'settingsRows' => (new SettingModel())->getAllRows(),
        ], 'dashboard');
    }

    public function saveSettings(): void
    {
        $this->requireRole('admin');
        $this->requirePostCsrf();
        $pairs = $_POST['settings'] ?? [];
        if (is_array($pairs) && !empty($pairs)) {
            (new SettingModel())->updateMany($pairs);
            set_flash('success', 'Pengaturan aturan bisnis developer berhasil disimpan.');
        }
        $this->redirect('admin_settings');
    }
}
