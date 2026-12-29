<?php
/**
 * SalesController — Dashboard Agen Properti (Isolated Assigned Leads)
 */
class SalesController extends BaseController
{
    public function dashboard(): void
    {
        $user = $this->requireRole('sales', 'admin');
        $salesId = (int)$user['id'];

        $bookings = (new BookingModel())->getBySales($salesId);
        $surveys = (new SurveyModel())->getBySales($salesId);

        $pendingCount = count(array_filter($bookings, fn($b) => $b['pipeline_status'] === 'booking_pending'));
        $activeCount = count(array_filter($bookings, fn($b) => in_array($b['pipeline_status'], ['booking_paid', 'pemberkasan', 'slik_checking', 'sp3k', 'akad_ppjb'], true)));
        $closedCount = count(array_filter($bookings, fn($b) => $b['pipeline_status'] === 'bast'));
        $upcomingSurveys = array_filter($surveys, fn($s) => in_array($s['status'], ['scheduled', 'confirmed'], true));

        $this->render('sales/dashboard', [
            'pageTitle'       => 'Dashboard Sales — ' . APP_NAME,
            'activeMenu'      => 'dashboard',
            'bookings'        => array_slice($bookings, 0, 8),
            'surveys'         => array_slice(array_values($upcomingSurveys), 0, 6),
            'pendingCount'    => $pendingCount,
            'activeCount'     => $activeCount,
            'closedCount'     => $closedCount,
            'upcomingCount'   => count($upcomingSurveys),
        ], 'dashboard');
    }

    public function bookings(): void
    {
        $user = $this->requireRole('sales', 'admin');
        $filter = $_GET['status'] ?? 'all';
        $bookings = (new BookingModel())->getBySales((int)$user['id'], $filter);

        $this->render('sales/bookings', [
            'pageTitle'    => 'Daftar Booking Ditugaskan — ' . APP_NAME,
            'activeMenu'   => 'bookings',
            'bookings'     => $bookings,
            'statusFilter' => $filter,
        ], 'dashboard');
    }

    public function bookingDetail(): void
    {
        $user = $this->requireRole('sales', 'admin');
        $id = (int)($_GET['id'] ?? 0);
        $booking = (new BookingModel())->findById($id);

        if (!$booking || ($user['role'] === 'sales' && (int)$booking['sales_id'] !== (int)$user['id'])) {
            set_flash('danger', 'Data booking tidak ditemukan atau bukan tanggung jawab Anda.');
            $this->redirect($user['role'] === 'admin' ? 'admin_bookings' : 'sales_bookings');
        }

        $transactions = (new TransactionModel())->getByBooking($id);
        $documents = (new DocumentModel())->getByBooking($id);
        $notes = (new NoteModel())->getByBooking($id, false);

        $this->render('sales/booking_detail', [
            'pageTitle'    => 'Detail Booking ' . $booking['kode_booking'] . ' — ' . APP_NAME,
            'activeMenu'   => 'bookings',
            'booking'      => $booking,
            'transactions' => $transactions,
            'documents'    => $documents,
            'notes'        => $notes,
        ], 'dashboard');
    }

    public function verifyBooking(): void
    {
        $user = $this->requireRole('sales', 'admin');
        $this->requirePostCsrf();

        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $decision = $_POST['decision'] ?? '';
        $reason = trim($_POST['reason'] ?? '');

        $bookingModel = new BookingModel();
        $booking = $bookingModel->findById($bookingId);
        if (!$booking || ($user['role'] === 'sales' && (int)$booking['sales_id'] !== (int)$user['id'])) {
            set_flash('danger', 'Akses ditolak untuk booking ini.');
            $this->redirect($user['role'] === 'admin' ? 'admin_bookings' : 'sales_bookings');
        }

        if ($decision === 'approve') {
            $res = $bookingModel->approveBookingFee($bookingId, (int)$user['id']);
            set_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Booking Fee berhasil diverifikasi LUNAS! Jadwal cicilan DP telah terbentuk otomatis.' : $res['error']);
        } elseif ($decision === 'reject') {
            $res = $bookingModel->rejectBookingFee($bookingId, (int)$user['id'], $reason);
            set_flash($res['ok'] ? 'warning' : 'danger', $res['ok'] ? 'Booking ditolak dan unit dikembalikan menjadi Tersedia.' : $res['error']);
        } else {
            set_flash('danger', 'Keputusan tidak dikenali.');
        }

        $this->redirect('sales_booking_detail', ['id' => $bookingId]);
    }

    public function updatePipeline(): void
    {
        $user = $this->requireRole('sales', 'admin');
        $this->requirePostCsrf();

        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $newStatus = $_POST['pipeline_status'] ?? '';
        $note = trim($_POST['note'] ?? '');
        $bankName = $_POST['bank_name'] ?? null;

        $bookingModel = new BookingModel();
        $booking = $bookingModel->findById($bookingId);
        if (!$booking || ($user['role'] === 'sales' && (int)$booking['sales_id'] !== (int)$user['id'])) {
            set_flash('danger', 'Akses ditolak.');
            $this->redirect($user['role'] === 'admin' ? 'admin_bookings' : 'sales_bookings');
        }

        $res = $bookingModel->updatePipeline($bookingId, $newStatus, (int)$user['id'], $note, $bankName);
        set_flash($res['ok'] ? 'success' : 'danger', $res['ok'] ? 'Tahap pipeline pembelian berhasil diperbarui.' : $res['error']);
        $this->redirect('sales_booking_detail', ['id' => $bookingId]);
    }

    public function addNote(): void
    {
        $user = $this->requireRole('sales', 'admin');
        $this->requirePostCsrf();

        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $note = trim($_POST['note'] ?? '');
        $channel = $_POST['channel'] ?? 'whatsapp';
        $visible = isset($_POST['is_visible_to_customer']);

        $booking = (new BookingModel())->findById($bookingId);
        if (!$booking || ($user['role'] === 'sales' && (int)$booking['sales_id'] !== (int)$user['id'])) {
            set_flash('danger', 'Akses ditolak.');
            $this->redirect('sales_bookings');
        }
        if ($note === '') {
            set_flash('danger', 'Isi catatan komunikasi tidak boleh kosong.');
            $this->redirect('sales_booking_detail', ['id' => $bookingId]);
        }

        (new NoteModel())->add((int)$booking['customer_id'], (int)$user['id'], $note, $channel, $bookingId, null, $visible);
        set_flash('success', 'Progress note berhasil ditambahkan.');
        $this->redirect('sales_booking_detail', ['id' => $bookingId]);
    }

    public function reviewDocument(): void
    {
        $user = $this->requireRole('sales', 'admin');
        $this->requirePostCsrf();

        $docId = (int)($_POST['doc_id'] ?? 0);
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $status = $_POST['doc_status'] ?? 'pending';
        $note = trim($_POST['review_note'] ?? '');

        (new DocumentModel())->review($docId, $status, $note, (int)$user['id']);
        set_flash('success', 'Status dokumen pemberkasan berhasil diperbarui.');
        $this->redirect('sales_booking_detail', ['id' => $bookingId]);
    }

    public function surveys(): void
    {
        $user = $this->requireRole('sales', 'admin');
        $surveys = (new SurveyModel())->getBySales((int)$user['id']);

        $this->render('sales/surveys', [
            'pageTitle'  => 'Jadwal Survei Ditugaskan — ' . APP_NAME,
            'activeMenu' => 'surveys',
            'surveys'    => $surveys,
        ], 'dashboard');
    }

    public function updateSurveyStatus(): void
    {
        $user = $this->requireRole('sales', 'admin');
        $this->requirePostCsrf();

        $surveyId = (int)($_POST['survey_id'] ?? 0);
        $status = $_POST['status'] ?? 'scheduled';
        $hasil = trim($_POST['hasil_survei'] ?? '');

        (new SurveyModel())->updateStatus($surveyId, $status, $hasil);
        set_flash('success', 'Status jadwal survei berhasil diperbarui.');
        $this->redirect($user['role'] === 'admin' ? 'admin_surveys' : 'sales_surveys');
    }
}
