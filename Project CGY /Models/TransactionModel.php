<?php
/**
 * TransactionModel — Ledger Booking Fee, Cicilan DP 1x/3x/6x, Pelunasan, Refund
 */
class TransactionModel extends BaseModel
{
    public function getByBooking(int $bookingId): array
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, v.name AS verifier_name
             FROM transactions t
             LEFT JOIN users v ON v.id = t.verified_by
             WHERE t.booking_id = ?
             ORDER BY FIELD(t.tx_type, "booking_fee","dp_installment","pelunasan_cash","biaya_lain","refund"), t.installment_no ASC'
        );
        $stmt->execute([$bookingId]);
        return $stmt->fetchAll();
    }

    public function getAll(?string $status = null): array
    {
        $params = [];
        $where = '';
        if ($status && $status !== 'all') {
            $where = 'WHERE t.status = ?';
            $params[] = $status;
        }
        $stmt = $this->db->prepare(
            "SELECT t.*, b.kode_booking, u.kode_unit, usr.name AS customer_name, v.name AS verifier_name
             FROM transactions t
             JOIN bookings b ON b.id = t.booking_id
             JOIN units u ON u.id = b.unit_id
             JOIN customers cu ON cu.id = b.customer_id
             JOIN users usr ON usr.id = cu.user_id
             LEFT JOIN users v ON v.id = t.verified_by
             {$where}
             ORDER BY t.created_at DESC, t.installment_no ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function uploadProof(int $txId, int $customerId, string $filePath): bool
    {
        $stmt = $this->db->prepare(
            'SELECT t.id FROM transactions t
             JOIN bookings b ON b.id = t.booking_id
             WHERE t.id = ? AND b.customer_id = ? AND t.status IN ("unpaid","overdue")'
        );
        $stmt->execute([$txId, $customerId]);
        if (!$stmt->fetchColumn()) return false;

        $this->db->prepare(
            'UPDATE transactions SET status = "pending_verification", proof_path = ?, paid_at = NOW() WHERE id = ?'
        )->execute([$filePath, $txId]);
        return true;
    }

    public function markPaid(int $txId, int $verifierId, string $method = 'Transfer Bank'): void
    {
        $this->db->prepare(
            'UPDATE transactions SET status = "paid", verified_by = ?, verified_at = NOW(), payment_method = ?, paid_at = COALESCE(paid_at, NOW()) WHERE id = ?'
        )->execute([$verifierId, $method, $txId]);
    }

    public function markRefunded(int $txId, int $verifierId): void
    {
        $stmt = $this->db->prepare('SELECT booking_id FROM transactions WHERE id = ? AND tx_type = "refund"');
        $stmt->execute([$txId]);
        $bookingId = $stmt->fetchColumn();
        if (!$bookingId) return;

        $this->db->prepare(
            'UPDATE transactions SET status = "refunded", verified_by = ?, verified_at = NOW() WHERE id = ?'
        )->execute([$verifierId, $txId]);
        $this->db->prepare(
            'UPDATE bookings SET pipeline_status = "refunded" WHERE id = ?'
        )->execute([(int)$bookingId]);
    }

    public function getRevenueSummary(): array
    {
        return $this->db->query(
            'SELECT
                COALESCE(SUM(CASE WHEN tx_type = "booking_fee" AND status = "paid" THEN amount ELSE 0 END), 0) AS booking_fee_paid,
                COALESCE(SUM(CASE WHEN tx_type IN ("dp_installment","pelunasan_cash") AND status = "paid" THEN amount ELSE 0 END), 0) AS dp_paid,
                COALESCE(SUM(CASE WHEN status = "forfeited" THEN amount ELSE 0 END), 0) AS forfeited_total,
                COALESCE(SUM(CASE WHEN tx_type = "refund" AND status IN ("pending_verification","refunded") THEN amount ELSE 0 END), 0) AS refund_total,
                COALESCE(SUM(CASE WHEN status = "unpaid" THEN amount ELSE 0 END), 0) AS receivables
             FROM transactions'
        )->fetch() ?: [];
    }
}
