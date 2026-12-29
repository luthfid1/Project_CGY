<?php
/**
 * DocumentModel — Portal Pemberkasan KPR & Verifikasi Dokumen
 */
class DocumentModel extends BaseModel
{
    public function getByBooking(int $bookingId): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, r.name AS reviewer_name
             FROM documents d
             LEFT JOIN users r ON r.id = d.reviewed_by
             WHERE d.booking_id = ?
             ORDER BY d.uploaded_at DESC'
        );
        $stmt->execute([$bookingId]);
        return $stmt->fetchAll();
    }

    public function getByCustomer(int $customerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, b.kode_booking, u.kode_unit, r.name AS reviewer_name
             FROM documents d
             JOIN bookings b ON b.id = d.booking_id
             JOIN units u ON u.id = b.unit_id
             LEFT JOIN users r ON r.id = d.reviewed_by
             WHERE d.customer_id = ?
             ORDER BY d.uploaded_at DESC'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    public function saveDocument(int $bookingId, int $customerId, string $docType, array $uploadInfo): int
    {
        // Ganti dokumen tipe sama yang masih pending/revision jika ada
        $old = $this->db->prepare(
            'SELECT id, file_path FROM documents WHERE booking_id = ? AND doc_type = ? AND status IN ("pending","revision") LIMIT 1'
        );
        $old->execute([$bookingId, $docType]);
        $prev = $old->fetch();
        if ($prev) {
            $oldFull = UPLOAD_PATH . '/' . $prev['file_path'];
            if (is_file($oldFull)) {
                @unlink($oldFull);
            }
            $upd = $this->db->prepare(
                'UPDATE documents SET original_name = ?, file_path = ?, file_size = ?, mime_type = ?, status = "pending", review_note = NULL, uploaded_at = NOW() WHERE id = ?'
            );
            $upd->execute([$uploadInfo['orig_name'], $uploadInfo['path'], $uploadInfo['size'], $uploadInfo['mime'], (int)$prev['id']]);
            return (int)$prev['id'];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO documents (booking_id, customer_id, doc_type, original_name, file_path, file_size, mime_type, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, "pending")'
        );
        $stmt->execute([
            $bookingId,
            $customerId,
            $docType,
            $uploadInfo['orig_name'],
            $uploadInfo['path'],
            $uploadInfo['size'],
            $uploadInfo['mime'],
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function review(int $docId, string $status, string $note, int $reviewerId): void
    {
        if (!in_array($status, ['approved', 'revision', 'pending'], true)) return;
        $this->db->prepare(
            'UPDATE documents SET status = ?, review_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?'
        )->execute([$status, trim($note) ?: null, $reviewerId, $docId]);
    }
}
