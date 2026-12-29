<?php
/**
 * SettingModel — Pengaturan aturan bisnis developer dinamis
 */
class SettingModel extends BaseModel
{
    public function getAllAssoc(): array
    {
        $rows = $this->db->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        $out = [];
        foreach ($rows as $row) {
            $out[$row['setting_key']] = $row['setting_value'];
        }
        return $out;
    }

    public function getAllRows(): array
    {
        return $this->db->query('SELECT * FROM settings ORDER BY setting_key ASC')->fetchAll();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $stmt = $this->db->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? $val : $default;
    }

    public function updateMany(array $pairs): void
    {
        $stmt = $this->db->prepare('UPDATE settings SET setting_value = ? WHERE setting_key = ?');
        foreach ($pairs as $key => $value) {
            $stmt->execute([(string)$value, (string)$key]);
        }
    }

    public function getFaqs(bool $onlyActive = true): array
    {
        $sql = 'SELECT * FROM faqs' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order ASC, id ASC';
        return $this->db->query($sql)->fetchAll();
    }
}
