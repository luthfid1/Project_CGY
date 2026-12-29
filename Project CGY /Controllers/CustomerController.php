<?php
/**
 * CustomerController — Dashboard Member, Profil, Wishlist, Booking, Survei, Pemberkasan, Pembatalan
 */
class CustomerController extends BaseController
{
    private function customerContext(): array
    {
        $sess = $this->requireRole('customer');
        $userModel = new UserModel();
        $user = $userModel->findById((int)$sess['id']);
        if (empty($user['customer_id'])) {
            $user['customer_id'] = $userModel->ensureCustomerRow((int)$sess['id']);
            $_SESSION['user']['customer_id'] = (int)$user['customer_id'];
        }
        return $user;
    }

    public function dashboard(): void
    {
        $user = $this->customerContext();
        $cid = (int)$user['customer_id'];

        $bookings = (new BookingModel())->getByCustomer($cid);
        $surveys = (new SurveyModel())->getByCustomer($cid);
        $wishlists = (new WishlistModel())->getByCustomer($cid);
        $docs = (new DocumentModel())->getByCustomer($cid);
        $notes = (new NoteModel())->getRecentByCustomer($cid, true, 6);

        $activeBooking = null;
        foreach ($bookings as $b) {
            if (!in_array($b['pipeline_status'], ['expired', 'cancelled_by_customer', 'cancelled_kpr_rejected', 'refunded'], true)) {
                $activeBooking = $b;
                break;
            }
        }

        $this->render('customer/dashboard', [
            'pageTitle'     => 'Dashboard Member — ' . APP_NAME,
            'activeMenu'    => 'dashboard',
            'profile'       => $user,
            'bookings'      => $bookings,
            'activeBooking' => $activeBooking,
            'surveys'       => $surveys,
            'wishlists'     => $wishlists,
            'docs'          => $docs,
            'notes'         => $notes,
        ], 'dashboard');
    }

    public function bookings(): void
    {
        $user = $this->customerContext();
        $cid = (int)$user['customer_id'];
        $bookingModel = new BookingModel();
        $txModel = new TransactionModel();
        $noteModel = new NoteModel();

        $bookings = $bookingModel->getByCustomer($cid);
        $transactionsByBooking = [];
        $notesByBooking = [];
        foreach ($bookings as $b) {
            $transactionsByBooking[$b['id']] = $txModel->getByBooking((int)$b['id']);
            $notesByBooking[$b['id']] = $noteModel->getByBooking((int)$b['id'], true);
        }

        $this->render('customer/bookings', [
            'pageTitle'             => 'Booking & Transaksi Saya — ' . APP_NAME,
            'activeMenu'            => 'bookings',
            'profile'               => $user,
            'bookings'              => $bookings,
            'transactionsByBooking' => $transactionsByBooking,
            'notesByBooking'        => $notesByBooking,
        ], 'dashboard');
    }

    public function createBooking(): void
    {
        $user = $this->customerContext();
        $this->requirePostCsrf();

        $unitId = (int)($_POST['unit_id'] ?? 0);
        $lockHours = (int)($this->settings['booking_lock_hours'] ?? 24);
        $result = (new BookingModel())->createBookingWithLock((int)$user['customer_id'], $unitId, $_POST, $lockHours);

        if (!$result['ok']) {
            set_flash('danger', $result['error']);
            $this->redirect('unit_detail', ['id' => $unitId]);
        }

        set_flash('success', "Booking berhasil! Kode Booking Anda: {$result['kode_booking']}. Unit terkunci selama {$lockHours} jam. Silakan unggah bukti pembayaran Booking Fee.");
        $this->redirect('customer_bookings');
    }

    public function uploadPaymentProof(): void
    {
        $user = $this->customerContext();
        $this->requirePostCsrf();

        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $upload = handle_secure_upload($_FILES['proof_file'] ?? [], 'payments', ['pdf', 'jpg', 'jpeg', 'png']);
        if (!$upload['ok']) {
            set_flash('danger', $upload['error']);
            $this->redirect('customer_bookings');
        }

        $ok = (new BookingModel())->submitPaymentProof($bookingId, (int)$user['customer_id'], $upload['path']);
        if (!$ok) {
            set_flash('danger', 'Booking tidak ditemukan atau sudah tidak dalam status menunggu pembayaran.');
            $this->redirect('customer_bookings');
        }

        set_flash('success', 'Bukti pembayaran Booking Fee berhasil diunggah. Tim Sales kami akan segera memverifikasi.');
        $this->redirect('customer_bookings');
    }

    public function uploadTxProof(): void
    {
        $user = $this->customerContext();
        $this->requirePostCsrf();

        $txId = (int)($_POST['tx_id'] ?? 0);
        $upload = handle_secure_upload($_FILES['proof_file'] ?? [], 'payments', ['pdf', 'jpg', 'jpeg', 'png']);
        if (!$upload['ok']) {
            set_flash('danger', $upload['error']);
            $this->redirect('customer_bookings');
        }

        $ok = (new TransactionModel())->uploadProof($txId, (int)$user['customer_id'], $upload['path']);
        set_flash($ok ? 'success' : 'danger', $ok ? 'Bukti pembayaran cicilan DP berhasil diunggah dan menunggu verifikasi.' : 'Tagihan tidak valid.');
        $this->redirect('customer_bookings');
    }

    public function cancelBooking(): void
    {
        $user = $this->customerContext();
        $this->requirePostCsrf();

        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $cancelType = ($_POST['cancel_type'] ?? 'customer_cancel') === 'kpr_rejected' ? 'kpr_rejected' : 'customer_cancel';
        $reason = trim($_POST['reason'] ?? '');

        if ($reason === '') {
            set_flash('danger', 'Mohon cantumkan alasan pembatalan.');
            $this->redirect('customer_bookings');
        }

        $booking = (new BookingModel())->findById($bookingId);
        if (!$booking || (int)$booking['customer_id'] !== (int)$user['customer_id']) {
            set_flash('danger', 'Booking tidak ditemukan.');
            $this->redirect('customer_bookings');
        }

        // Jika klaim ditolak bank, lampirkan surat penolakan bank jika ada
        if ($cancelType === 'kpr_rejected' && !empty($_FILES['rejection_file']['name'])) {
            $up = handle_secure_upload($_FILES['rejection_file'], 'documents', ['pdf', 'jpg', 'jpeg', 'png']);
            if ($up['ok']) {
                (new DocumentModel())->saveDocument($bookingId, (int)$user['customer_id'], 'dokumen_penolakan_bank', $up);
            }
        }

        $res = (new BookingModel())->cancelBooking($bookingId, (int)$user['id'], $cancelType, $reason);
        if (!$res['ok']) {
            set_flash('danger', $res['error']);
        } else {
            $msg = 'Booking telah dibatalkan & unit dilepas kembali.';
            if ($res['refund_amount'] > 0) {
                $msg .= ' Estimasi Refund: ' . rupiah($res['refund_amount']) . '.';
            }
            if ($res['forfeited_amount'] > 0) {
                $msg .= ' Booking Fee Hangus: ' . rupiah($res['forfeited_amount']) . '.';
            }
            set_flash('warning', $msg);
        }
        $this->redirect('customer_bookings');
    }

    public function documents(): void
    {
        $user = $this->customerContext();
        $cid = (int)$user['customer_id'];
        $bookings = (new BookingModel())->getByCustomer($cid);
        $eligibleBookings = array_values(array_filter($bookings, fn($b) => in_array($b['pipeline_status'], ['booking_paid', 'pemberkasan', 'slik_checking', 'sp3k', 'akad_ppjb'], true)));
        $docs = (new DocumentModel())->getByCustomer($cid);

        $this->render('customer/documents', [
            'pageTitle'        => 'Portal Pemberkasan KPR — ' . APP_NAME,
            'activeMenu'       => 'documents',
            'profile'          => $user,
            'eligibleBookings' => $eligibleBookings,
            'docs'             => $docs,
        ], 'dashboard');
    }

    public function uploadDocument(): void
    {
        $user = $this->customerContext();
        $this->requirePostCsrf();

        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $docType = $_POST['doc_type'] ?? '';
        $validTypes = array_keys(doc_types());

        if (!in_array($docType, $validTypes, true)) {
            set_flash('danger', 'Jenis dokumen tidak valid.');
            $this->redirect('customer_documents');
        }

        $b = (new BookingModel())->findById($bookingId);
        if (!$b || (int)$b['customer_id'] !== (int)$user['customer_id'] || !in_array($b['pipeline_status'], ['booking_paid', 'pemberkasan', 'slik_checking', 'sp3k', 'akad_ppjb'], true)) {
            set_flash('danger', 'Pemberkasan hanya terbuka bagi booking yang sudah diverifikasi lunas Booking Fee-nya.');
            $this->redirect('customer_documents');
        }

        $upload = handle_secure_upload($_FILES['document_file'] ?? [], 'documents', ['pdf', 'jpg', 'jpeg', 'png']);
        if (!$upload['ok']) {
            set_flash('danger', $upload['error']);
            $this->redirect('customer_documents');
        }

        (new DocumentModel())->saveDocument($bookingId, (int)$user['customer_id'], $docType, $upload);
        set_flash('success', 'Dokumen ' . doc_types()[$docType] . ' berhasil diunggah dan menunggu pemeriksaan Sales.');
        $this->redirect('customer_documents');
    }

    public function surveys(): void
    {
        $user = $this->customerContext();
        $cid = (int)$user['customer_id'];
        $surveys = (new SurveyModel())->getByCustomer($cid);
        $units = (new UnitModel())->getFiltered([], 'termurah');
        $preselectUnitId = (int)($_GET['unit_id'] ?? 0);

        $this->render('customer/surveys', [
            'pageTitle'       => 'Jadwal Survei Lokasi — ' . APP_NAME,
            'activeMenu'      => 'surveys',
            'profile'         => $user,
            'surveys'         => $surveys,
            'units'           => $units,
            'preselectUnitId' => $preselectUnitId,
        ], 'dashboard');
    }

    public function createSurvey(): void
    {
        $user = $this->customerContext();
        $this->requirePostCsrf();

        $open = $this->settings['survey_open_hour'] ?? '09:00';
        $close = $this->settings['survey_close_hour'] ?? '16:00';
        $res = (new SurveyModel())->create((int)$user['customer_id'], $_POST, $open, $close);

        if (!$res['ok']) {
            set_flash('danger', $res['error']);
            $this->redirect('customer_surveys');
        }

        set_flash('success', 'Jadwal survei lokasi berhasil diajukan! Kode Survei: ' . $res['kode_survei'] . '. Sales kami akan menghubungi Anda via WhatsApp.');
        $this->redirect('customer_surveys');
    }

    public function wishlist(): void
    {
        $user = $this->customerContext();
        $items = (new WishlistModel())->getByCustomer((int)$user['customer_id']);

        $this->render('customer/wishlist', [
            'pageTitle'  => 'Wishlist Unit Favorit — ' . APP_NAME,
            'activeMenu' => 'wishlist',
            'profile'    => $user,
            'items'      => $items,
        ], 'dashboard');
    }

    public function toggleWishlist(): void
    {
        $user = $this->customerContext();
        $this->requirePostCsrf();
        $unitId = (int)($_POST['unit_id'] ?? 0);
        if ($unitId > 0) {
            $added = (new WishlistModel())->toggle((int)$user['customer_id'], $unitId);
            set_flash('success', $added ? 'Unit ditambahkan ke Wishlist.' : 'Unit dihapus dari Wishlist.');
        }
        $back = $_POST['redirect'] ?? $_SERVER['HTTP_REFERER'] ?? route_url('customer_wishlist');
        header('Location: ' . $back);
        exit;
    }

    public function profile(): void
    {
        $user = $this->customerContext();
        $this->render('customer/profile', [
            'pageTitle'  => 'Manajemen Profil — ' . APP_NAME,
            'activeMenu' => 'profile',
            'profile'    => $user,
        ], 'dashboard');
    }

    public function updateProfile(): void
    {
        $user = $this->customerContext();
        $this->requirePostCsrf();

        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($name === '' || $phone === '') {
            set_flash('danger', 'Nama lengkap dan nomor WhatsApp wajib diisi.');
            $this->redirect('customer_profile');
        }

        (new UserModel())->updateCustomerProfile((int)$user['id'], (int)$user['customer_id'], $_POST);
        $_SESSION['user']['name'] = $name;
        $_SESSION['user']['phone'] = $phone;
        set_flash('success', 'Profil Anda berhasil diperbarui.');
        $this->redirect('customer_profile');
    }
}
