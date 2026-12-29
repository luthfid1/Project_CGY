<?php
/**
 * ClusterModel — CRUD Kawasan / Cluster
 */
class ClusterModel extends BaseModel
{
    public function getAll(bool $onlyActive = false): array
    {
        $sql = 'SELECT c.*,
                       COUNT(u.id) AS total_units,
                       SUM(CASE WHEN u.status = "tersedia" THEN 1 ELSE 0 END) AS available_units,
                       MIN(CASE WHEN u.status != "nonaktif" THEN u.harga END) AS min_price,
                       MAX(CASE WHEN u.status != "nonaktif" THEN u.harga END) AS max_price
                FROM clusters c
                LEFT JOIN units u ON u.cluster_id = c.id'
                . ($onlyActive ? ' WHERE c.is_active = 1' : '') .
                ' GROUP BY c.id
                  ORDER BY min_price ASC, c.id ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM clusters WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO clusters (kode_cluster, nama_cluster, tagline, deskripsi, default_booking_fee, fasilitas, gambar, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            strtoupper(trim($data['kode_cluster'])),
            trim($data['nama_cluster']),
            trim($data['tagline'] ?? ''),
            trim($data['deskripsi'] ?? ''),
            (float)($data['default_booking_fee'] ?? 2500000),
            trim($data['fasilitas'] ?? ''),
            trim($data['gambar'] ?? 'Assets/img/type-45.jpg'),
            isset($data['is_active']) ? 1 : 0,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE clusters
             SET kode_cluster = ?, nama_cluster = ?, tagline = ?, deskripsi = ?,
                 default_booking_fee = ?, fasilitas = ?, gambar = ?, is_active = ?
             WHERE id = ?'
        );
        $stmt->execute([
            strtoupper(trim($data['kode_cluster'])),
            trim($data['nama_cluster']),
            trim($data['tagline'] ?? ''),
            trim($data['deskripsi'] ?? ''),
            (float)($data['default_booking_fee'] ?? 2500000),
            trim($data['fasilitas'] ?? ''),
            trim($data['gambar'] ?? 'Assets/img/type-45.jpg'),
            isset($data['is_active']) ? 1 : 0,
            $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $count = $this->db->prepare('SELECT COUNT(*) FROM units WHERE cluster_id = ?');
        $count->execute([$id]);
        if ((int)$count->fetchColumn() > 0) {
            return false; // Masih ada unit di cluster ini
        }
        $this->db->prepare('DELETE FROM clusters WHERE id = ?')->execute([$id]);
        return true;
    }
}
