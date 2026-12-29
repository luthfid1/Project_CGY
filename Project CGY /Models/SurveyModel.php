<?php

class SurveyModel extends BaseModel
{
    private function generateCode(): string
    {
        $prefix = 'SV-' . date('Ym') . '-';
        $stmt = $this->db->prepare('SELECT kode_survei FROM survey_schedules WHERE kode_survei LIKE ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$prefix . '%']);
        $last = $stmt->fetchColumn();
        $seq = 1;
        if ($last) {
            $parts = explode('-', $last);
            $seq = ((int)end($parts)) + 1;
        }
        return $prefix . str_pad((string)$seq, 3, '0', STR_PAD_LEFT);
    }

    public function create(int $customerId, array $data, string $openHour = '09:00', string $closeHour = '16:00'): array
    {
        $date = trim($data['survey_date'] ?? '');
        $time = trim($data['survey_time'] ?? '');

        if (!$date || !$time) {
            return ['ok' => false, 'error' => 'Tanggal dan jam kunjungan wajib dipilih.'];
        }

        $today = date('Y-m-d');
        if ($date < $today) {
            return ['ok' => false, 'error' => 'Tidak dapat memilih tanggal survei yang sudah berlalu.'];
        }

        $timeShort = substr($time, 0, 5);
        if ($timeShort < $openHour || $timeShort > $closeHour) {
            return ['ok' => false, 'error' => "Jam kunjungan harus berada dalam jam operasional kantor pemasaran ({$openHour} - {$closeHour} WIB)."];
        }

        if ($date === $today && $timeShort <= date('H:i', time() + 3600)) {
            return ['ok' => false, 'error' => 'Untuk kunjungan hari ini, pilih jam minimal 1 jam dari sekarang.'];
        }

        $userModel = new UserModel();
        $salesId = $userModel->assignSalesRoundRobin($customerId, true);
        $kode = $this->generateCode();
        $unitId = !empty($data['unit_id']) ? (int)$data['unit_id'] : null;

        $stmt = $this->db->prepare(
            'INSERT INTO survey_schedules (kode_survei, customer_id, unit_id, sales_id, survey_date, survey_time, jumlah_pengunjung, status, catatan_pembeli)
             VALUES (?, ?, ?, ?, ?, ?, ?, "scheduled", ?)'
        );
        $stmt->execute([
            $kode,
            $customerId,
            $unitId,
            $salesId,
            $date,
            $timeShort . ':00',
            max(1, min(10, (int)($data['jumlah_pengunjung'] ?? 2))),
            trim($data['catatan_pembeli'] ?? '') ?: null,
        ]);

        $this->db->prepare(
            'UPDATE customers SET lead_status = IF(lead_status IN ("new","contacted"), "survey_scheduled", lead_status),
                                   lead_source = IF(lead_source = "website", "survey", lead_source)
             WHERE id = ?'
        )->execute([$customerId]);

        return ['ok' => true, 'kode_survei' => $kode, 'id' => (int)$this->db->lastInsertId()];
    }

    public function getByCustomer(int $customerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT sv.*, u.kode_unit, u.tipe_rumah, cl.nama_cluster,
                    sls.name AS sales_name, sls.phone AS sales_phone
             FROM survey_schedules sv
             LEFT JOIN units u ON u.id = sv.unit_id
             LEFT JOIN clusters cl ON cl.id = u.cluster_id
             LEFT JOIN users sls ON sls.id = sv.sales_id
             WHERE sv.customer_id = ?
             ORDER BY sv.survey_date DESC, sv.survey_time DESC'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    public function getBySales(int $salesId): array
    {
        $stmt = $this->db->prepare(
            'SELECT sv.*, u.kode_unit, u.tipe_rumah, cl.nama_cluster,
                    usr.name AS customer_name, usr.phone AS customer_phone, usr.email AS customer_email
             FROM survey_schedules sv
             JOIN customers cu ON cu.id = sv.customer_id
             JOIN users usr ON usr.id = cu.user_id
             LEFT JOIN units u ON u.id = sv.unit_id
             LEFT JOIN clusters cl ON cl.id = u.cluster_id
             WHERE sv.sales_id = ?
             ORDER BY FIELD(sv.status, "scheduled","confirmed","completed","no_show","cancelled"), sv.survey_date ASC, sv.survey_time ASC'
        );
        $stmt->execute([$salesId]);
        return $stmt->fetchAll();
    }

    public function getAll(): array
    {
        return $this->db->query(
            'SELECT sv.*, u.kode_unit, u.tipe_rumah, cl.nama_cluster,
                    usr.name AS customer_name, usr.phone AS customer_phone,
                    sls.name AS sales_name
             FROM survey_schedules sv
             JOIN customers cu ON cu.id = sv.customer_id
             JOIN users usr ON usr.id = cu.user_id
             LEFT JOIN units u ON u.id = sv.unit_id
             LEFT JOIN clusters cl ON cl.id = u.cluster_id
             LEFT JOIN users sls ON sls.id = sv.sales_id
             ORDER BY sv.survey_date DESC, sv.survey_time DESC'
        )->fetchAll();
    }

    public function updateStatus(int $surveyId, string $status, string $hasil = ''): void
    {
        if (!in_array($status, ['scheduled', 'confirmed', 'completed', 'no_show', 'cancelled'], true)) return;
        $this->db->prepare(
            'UPDATE survey_schedules SET status = ?, hasil_survei = ? WHERE id = ?'
        )->execute([$status, trim($hasil) ?: null, $surveyId]);
    }
}
