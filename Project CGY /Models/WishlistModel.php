<?php
/**
 * WishlistModel — Unit Favorit Calon Pembeli
 */
class WishlistModel extends BaseModel
{
    public function toggle(int $customerId, int $unitId): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM wishlists WHERE customer_id = ? AND unit_id = ?');
        $stmt->execute([$customerId, $unitId]);
        $id = $stmt->fetchColumn();
        if ($id) {
            $this->db->prepare('DELETE FROM wishlists WHERE id = ?')->execute([(int)$id]);
            return false; // removed
        }
        $this->db->prepare('INSERT INTO wishlists (customer_id, unit_id) VALUES (?, ?)')->execute([$customerId, $unitId]);
        return true; // added
    }

    public function getUnitIds(int $customerId): array
    {
        $stmt = $this->db->prepare('SELECT unit_id FROM wishlists WHERE customer_id = ?');
        $stmt->execute([$customerId]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getByCustomer(int $customerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, c.nama_cluster, w.created_at AS saved_at
             FROM wishlists w
             JOIN units u ON u.id = w.unit_id
             JOIN clusters c ON c.id = u.cluster_id
             WHERE w.customer_id = ?
             ORDER BY w.created_at DESC'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }
}
