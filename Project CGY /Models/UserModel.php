<?php
/**
 * UserModel — Autentikasi, Profil Customer, dan Lead Assignment Round-Robin
 */
class UserModel extends BaseModel
{
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, c.id AS customer_id, c.nik, c.pekerjaan, c.penghasilan_bulanan, c.alamat,
                    c.assigned_sales_id, c.lead_source, c.lead_status
             FROM users u
             LEFT JOIN customers c ON c.user_id = u.id
             WHERE u.email = ? LIMIT 1'
        );
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, c.id AS customer_id, c.nik, c.pekerjaan, c.penghasilan_bulanan, c.alamat,
                    c.assigned_sales_id, c.lead_source, c.lead_status,
                    s.name AS sales_name, s.phone AS sales_phone, s.email AS sales_email
             FROM users u
             LEFT JOIN customers c ON c.user_id = u.id
             LEFT JOIN users s ON s.id = c.assigned_sales_id
             WHERE u.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function registerCustomer(array $data): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO users (name, email, password, phone, role, is_active)
                 VALUES (?, ?, ?, ?, "customer", 1)'
            );
            $stmt->execute([
                trim($data['name']),
                strtolower(trim($data['email'])),
                password_hash($data['password'], PASSWORD_BCRYPT),
                trim($data['phone']),
            ]);
            $userId = (int)$this->db->lastInsertId();

            $stmtC = $this->db->prepare(
                'INSERT INTO customers (user_id, alamat, lead_source, lead_status)
                 VALUES (?, ?, "website", "new")'
            );
            $stmtC->execute([$userId, trim($data['alamat'] ?? '')]);

            $this->db->commit();
            return $userId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function createStaff(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password, phone, role, is_active)
             VALUES (?, ?, ?, ?, ?, 1)'
        );
        $role = in_array($data['role'] ?? 'sales', ['admin', 'sales'], true) ? $data['role'] : 'sales';
        $stmt->execute([
            trim($data['name']),
            strtolower(trim($data['email'])),
            password_hash($data['password'], PASSWORD_BCRYPT),
            trim($data['phone'] ?? ''),
            $role,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function updateCustomerProfile(int $userId, int $customerId, array $data): void
    {
        $this->db->beginTransaction();
        try {
            $stmtU = $this->db->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?');
            $stmtU->execute([trim($data['name']), trim($data['phone']), $userId]);

            $stmtC = $this->db->prepare(
                'UPDATE customers
                 SET nik = ?, pekerjaan = ?, penghasilan_bulanan = ?, alamat = ?
                 WHERE id = ?'
            );
            $income = $data['penghasilan_bulanan'] !== '' ? (float)$data['penghasilan_bulanan'] : null;
            $stmtC->execute([
                trim($data['nik'] ?? '') ?: null,
                trim($data['pekerjaan'] ?? '') ?: null,
                $income,
                trim($data['alamat'] ?? '') ?: null,
                $customerId,
            ]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function ensureCustomerRow(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT id FROM customers WHERE user_id = ?');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        if ($id) return (int)$id;

        $ins = $this->db->prepare('INSERT INTO customers (user_id, lead_source, lead_status) VALUES (?, "website", "new")');
        $ins->execute([$userId]);
        return (int)$this->db->lastInsertId();
    }

    /**
     * Aturan Bisnis Lead Management (Round-Robin):
     * - Jika customer sudah memiliki assigned_sales_id yang aktif, gunakan sales tsb (hindari rebutan prospek).
     * - Jika belum, pilih sales aktif dengan last_assigned_at paling lama (NULL diprioritaskan).
     */
    public function assignSalesRoundRobin(int $customerId, bool $updateTimestamp = true): ?int
    {
        $stmt = $this->db->prepare(
            'SELECT c.assigned_sales_id, u.is_active
             FROM customers c
             LEFT JOIN users u ON u.id = c.assigned_sales_id AND u.role = "sales"
             WHERE c.id = ? LIMIT 1'
        );
        $stmt->execute([$customerId]);
        $row = $stmt->fetch();
        if ($row && !empty($row['assigned_sales_id']) && (int)$row['is_active'] === 1) {
            return (int)$row['assigned_sales_id'];
        }

        $salesStmt = $this->db->query(
            'SELECT id FROM users
             WHERE role = "sales" AND is_active = 1
             ORDER BY (last_assigned_at IS NOT NULL) ASC, last_assigned_at ASC, id ASC
             LIMIT 1'
        );
        $salesId = $salesStmt->fetchColumn();
        if (!$salesId) return null;

        $salesId = (int)$salesId;
        $updC = $this->db->prepare('UPDATE customers SET assigned_sales_id = ? WHERE id = ?');
        $updC->execute([$salesId, $customerId]);

        if ($updateTimestamp) {
            $updS = $this->db->prepare('UPDATE users SET last_assigned_at = NOW() WHERE id = ?');
            $updS->execute([$salesId]);
        }
        return $salesId;
    }

    public function reassignCustomerSales(int $customerId, int $salesId): void
    {
        $this->db->beginTransaction();
        try {
            $this->db->prepare('UPDATE customers SET assigned_sales_id = ? WHERE id = ?')->execute([$salesId, $customerId]);
            $this->db->prepare('UPDATE bookings SET sales_id = ? WHERE customer_id = ? AND pipeline_status NOT IN ("bast","expired","refunded","cancelled_by_customer","cancelled_kpr_rejected")')->execute([$salesId, $customerId]);
            $this->db->prepare('UPDATE survey_schedules SET sales_id = ? WHERE customer_id = ? AND status IN ("scheduled","confirmed")')->execute([$salesId, $customerId]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getActiveSales(): array
    {
        return $this->db->query(
            'SELECT u.*,
                    (SELECT COUNT(*) FROM customers c WHERE c.assigned_sales_id = u.id) AS total_leads,
                    (SELECT COUNT(*) FROM bookings b WHERE b.sales_id = u.id AND b.pipeline_status IN ("booking_pending","booking_paid","pemberkasan","slik_checking","sp3k","akad_ppjb")) AS active_bookings,
                    (SELECT COUNT(*) FROM bookings b WHERE b.sales_id = u.id AND b.pipeline_status = "bast") AS closed_deals,
                    (SELECT COUNT(*) FROM survey_schedules sv WHERE sv.sales_id = u.id AND sv.status IN ("scheduled","confirmed")) AS active_surveys
             FROM users u
             WHERE u.role = "sales"
             ORDER BY u.is_active DESC, u.name ASC'
        )->fetchAll();
    }

    public function getAllUsers(?string $role = null): array
    {
        if ($role && in_array($role, ['admin', 'sales', 'customer'], true)) {
            $stmt = $this->db->prepare(
                'SELECT u.*, c.lead_status, c.assigned_sales_id, s.name AS sales_name
                 FROM users u
                 LEFT JOIN customers c ON c.user_id = u.id
                 LEFT JOIN users s ON s.id = c.assigned_sales_id
                 WHERE u.role = ?
                 ORDER BY u.created_at DESC'
            );
            $stmt->execute([$role]);
            return $stmt->fetchAll();
        }
        return $this->db->query(
            'SELECT u.*, c.lead_status, c.assigned_sales_id, s.name AS sales_name
             FROM users u
             LEFT JOIN customers c ON c.user_id = u.id
             LEFT JOIN users s ON s.id = c.assigned_sales_id
             ORDER BY FIELD(u.role, "admin", "sales", "customer"), u.created_at DESC'
        )->fetchAll();
    }

    public function getAllLeads(): array
    {
        return $this->db->query(
            'SELECT c.*, u.name, u.email, u.phone, u.created_at AS registered_at,
                    s.name AS sales_name, s.phone AS sales_phone,
                    (SELECT COUNT(*) FROM bookings b WHERE b.customer_id = c.id) AS total_bookings,
                    (SELECT COUNT(*) FROM survey_schedules sv WHERE sv.customer_id = c.id) AS total_surveys
             FROM customers c
             JOIN users u ON u.id = c.user_id
             LEFT JOIN users s ON s.id = c.assigned_sales_id
             ORDER BY c.updated_at DESC, c.id DESC'
        )->fetchAll();
    }

    public function toggleActive(int $userId): void
    {
        $this->db->prepare('UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?')->execute([$userId]);
    }
}
