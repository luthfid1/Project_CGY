<?php
/**
 * NoteModel — Riwayat Komunikasi / Progress Notes
 */
class NoteModel extends BaseModel
{
    public function add(int $customerId, int $authorId, string $note, string $channel = 'whatsapp', ?int $bookingId = null, ?int $surveyId = null, bool $visibleToCustomer = true): void
    {
        $channel = in_array($channel, ['whatsapp', 'telepon', 'kunjungan', 'email', 'sistem'], true) ? $channel : 'whatsapp';
        $this->db->prepare(
            'INSERT INTO progress_notes (booking_id, survey_id, customer_id, author_id, channel, note, is_visible_to_customer)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$bookingId, $surveyId, $customerId, $authorId, $channel, trim($note), $visibleToCustomer ? 1 : 0]);
    }

    public function getByBooking(int $bookingId, bool $onlyVisible = false): array
    {
        $sql = 'SELECT n.*, u.name AS author_name, u.role AS author_role
                FROM progress_notes n
                JOIN users u ON u.id = n.author_id
                WHERE n.booking_id = ?'
                . ($onlyVisible ? ' AND n.is_visible_to_customer = 1' : '') .
                ' ORDER BY n.created_at DESC, n.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$bookingId]);
        return $stmt->fetchAll();
    }

    public function getRecentByCustomer(int $customerId, bool $onlyVisible = true, int $limit = 8): array
    {
        $sql = 'SELECT n.*, u.name AS author_name, u.role AS author_role, b.kode_booking
                FROM progress_notes n
                JOIN users u ON u.id = n.author_id
                LEFT JOIN bookings b ON b.id = n.booking_id
                WHERE n.customer_id = ?'
                . ($onlyVisible ? ' AND n.is_visible_to_customer = 1' : '') .
                ' ORDER BY n.created_at DESC LIMIT ?';
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(1, $customerId, PDO::PARAM_INT);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
