<?php
/**
 * UnitModel — Manajemen Kavling / Unit Rumah, Filter, Sorting & Statistik
 */
class UnitModel extends BaseModel
{
    public function getFiltered(array $filters = [], string $sort = 'terbaru', bool $includeInactive = false): array
    {
        $where = [];
        $params = [];

        if (!$includeInactive) {
            $where[] = 'u.status != "nonaktif"';
        }
        if (!empty($filters['cluster_id'])) {
            $where[] = 'u.cluster_id = ?';
            $params[] = (int)$filters['cluster_id'];
        }
        if (!empty($filters['tipe_rumah'])) {
            $where[] = 'u.tipe_rumah = ?';
            $params[] = $filters['tipe_rumah'];
        }
        if (!empty($filters['status'])) {
            $where[] = 'u.status = ?';
            $params[] = $filters['status'];
        }
        if (!empty($filters['harga_min'])) {
            $where[] = 'u.harga >= ?';
            $params[] = (float)$filters['harga_min'];
        }
        if (!empty($filters['harga_max'])) {
            $where[] = 'u.harga <= ?';
            $params[] = (float)$filters['harga_max'];
        }
        if (!empty($filters['lt_min'])) {
            $where[] = 'u.luas_tanah >= ?';
            $params[] = (int)$filters['lt_min'];
        }
        if (!empty($filters['lb_min'])) {
            $where[] = 'u.luas_bangunan >= ?';
            $params[] = (int)$filters['lb_min'];
        }
        if (!empty($filters['kamar_tidur'])) {
            $where[] = 'u.kamar_tidur >= ?';
            $params[] = (int)$filters['kamar_tidur'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(u.kode_unit LIKE ? OR u.tipe_rumah LIKE ? OR c.nama_cluster LIKE ? OR u.blok LIKE ?)';
            $kw = '%' . trim($filters['q']) . '%';
            array_push($params, $kw, $kw, $kw, $kw);
        }

        $orderBy = match ($sort) {
            'termurah'   => 'u.harga ASC, u.id DESC',
            'termahal'   => 'u.harga DESC, u.id DESC',
            'lt_terluas' => 'u.luas_tanah DESC, u.harga ASC',
            default      => 'u.is_featured DESC, u.created_at DESC, u.id DESC',
        };

        $sql = 'SELECT u.*, c.nama_cluster, c.kode_cluster, c.tagline AS cluster_tagline
                FROM units u
                JOIN clusters c ON c.id = u.cluster_id'
                . ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
                ' ORDER BY ' . $orderBy;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getFeatured(int $limit = 6): array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, c.nama_cluster, c.kode_cluster
             FROM units u
             JOIN clusters c ON c.id = u.cluster_id
             WHERE u.status != "nonaktif"
             ORDER BY u.is_featured DESC, (u.status = "tersedia") DESC, u.harga ASC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getDistinctTypes(): array
    {
        return $this->db->query(
            'SELECT DISTINCT tipe_rumah FROM units WHERE status != "nonaktif" ORDER BY tipe_rumah ASC'
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, c.nama_cluster, c.kode_cluster, c.fasilitas AS cluster_fasilitas,
                    c.deskripsi AS cluster_deskripsi, c.default_booking_fee
             FROM units u
             JOIN clusters c ON c.id = u.cluster_id
             WHERE u.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getStats(): array
    {
        $row = $this->db->query(
            'SELECT COUNT(*) AS total,
                    SUM(status = "tersedia") AS tersedia,
                    SUM(status = "booked") AS booked,
                    SUM(status = "proses_kpr") AS proses_kpr,
                    SUM(status = "terjual") AS terjual,
                    MIN(CASE WHEN status != "nonaktif" THEN harga END) AS min_harga,
                    MAX(CASE WHEN status != "nonaktif" THEN harga END) AS max_harga
             FROM units'
        )->fetch();
        return $row ?: ['total' => 0, 'tersedia' => 0, 'booked' => 0, 'proses_kpr' => 0, 'terjual' => 0, 'min_harga' => 0, 'max_harga' => 0];
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO units (cluster_id, kode_unit, blok, nomor_kavling, tipe_rumah,
                luas_tanah, luas_bangunan, kamar_tidur, kamar_mandi, jumlah_lantai, carport,
                daya_listrik, sumber_air, arah_hadap, sertifikat, harga, booking_fee,
                min_dp_percent, dp_installment_options, status, is_featured, deskripsi, spesifikasi, gambar)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int)$data['cluster_id'],
            strtoupper(trim($data['kode_unit'])),
            strtoupper(trim($data['blok'])),
            trim($data['nomor_kavling']),
            trim($data['tipe_rumah']),
            (int)$data['luas_tanah'],
            (int)$data['luas_bangunan'],
            (int)($data['kamar_tidur'] ?? 2),
            (int)($data['kamar_mandi'] ?? 1),
            (int)($data['jumlah_lantai'] ?? 1),
            (int)($data['carport'] ?? 1),
            trim($data['daya_listrik'] ?? '1300 VA'),
            trim($data['sumber_air'] ?? 'PDAM & Artesis'),
            trim($data['arah_hadap'] ?? 'Timur'),
            trim($data['sertifikat'] ?? 'SHM & PBG'),
            (float)$data['harga'],
            (float)($data['booking_fee'] ?? 2500000),
            (float)($data['min_dp_percent'] ?? 10),
            trim($data['dp_installment_options'] ?? '1,3,6'),
            in_array($data['status'] ?? 'tersedia', ['tersedia', 'booked', 'proses_kpr', 'terjual', 'nonaktif'], true) ? $data['status'] : 'tersedia',
            isset($data['is_featured']) ? 1 : 0,
            trim($data['deskripsi'] ?? ''),
            trim($data['spesifikasi'] ?? ''),
            trim($data['gambar'] ?? 'Assets/img/type-36.jpg'),
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE units SET
                cluster_id = ?, kode_unit = ?, blok = ?, nomor_kavling = ?, tipe_rumah = ?,
                luas_tanah = ?, luas_bangunan = ?, kamar_tidur = ?, kamar_mandi = ?, jumlah_lantai = ?, carport = ?,
                daya_listrik = ?, sumber_air = ?, arah_hadap = ?, sertifikat = ?, harga = ?, booking_fee = ?,
                min_dp_percent = ?, dp_installment_options = ?, status = ?, is_featured = ?,
                deskripsi = ?, spesifikasi = ?, gambar = ?
             WHERE id = ?'
        );
        $stmt->execute([
            (int)$data['cluster_id'],
            strtoupper(trim($data['kode_unit'])),
            strtoupper(trim($data['blok'])),
            trim($data['nomor_kavling']),
            trim($data['tipe_rumah']),
            (int)$data['luas_tanah'],
            (int)$data['luas_bangunan'],
            (int)($data['kamar_tidur'] ?? 2),
            (int)($data['kamar_mandi'] ?? 1),
            (int)($data['jumlah_lantai'] ?? 1),
            (int)($data['carport'] ?? 1),
            trim($data['daya_listrik'] ?? '1300 VA'),
            trim($data['sumber_air'] ?? 'PDAM & Artesis'),
            trim($data['arah_hadap'] ?? 'Timur'),
            trim($data['sertifikat'] ?? 'SHM & PBG'),
            (float)$data['harga'],
            (float)($data['booking_fee'] ?? 2500000),
            (float)($data['min_dp_percent'] ?? 10),
            trim($data['dp_installment_options'] ?? '1,3,6'),
            in_array($data['status'] ?? 'tersedia', ['tersedia', 'booked', 'proses_kpr', 'terjual', 'nonaktif'], true) ? $data['status'] : 'tersedia',
            isset($data['is_featured']) ? 1 : 0,
            trim($data['deskripsi'] ?? ''),
            trim($data['spesifikasi'] ?? ''),
            trim($data['gambar'] ?? 'Assets/img/type-36.jpg'),
            $id,
        ]);
    }

    public function delete(int $id): bool
    {
        $check = $this->db->prepare('SELECT COUNT(*) FROM bookings WHERE unit_id = ?');
        $check->execute([$id]);
        if ((int)$check->fetchColumn() > 0) {
            return false; // Sudah memiliki riwayat transaksi/booking
        }
        $this->db->prepare('DELETE FROM units WHERE id = ?')->execute([$id]);
        return true;
    }
}
