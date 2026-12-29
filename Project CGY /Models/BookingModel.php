<?php
/**
 * BookingModel — Aturan Locking Anti Double-Booking, Auto Expiration,
 * Pipeline Berjenjang 7 Tahap, dan Kebijakan Pembatalan (Refund / Hangus)
 */
class BookingModel extends BaseModel
{
    /**
     * Lazy Cron: Lepaskan semua kavling yang masa hold 24 jam-nya sudah berakhir
     * tanpa unggahan bukti bayar (dan belum diverifikasi).
     */
    public function releaseExpiredLocks(): int
    {
        $stmt = $this->db->prepare(
            'SELECT id, unit_id, customer_id, kode_booking
             FROM bookings
             WHERE pipeline_status = "booking_pending"
               AND payment_proof_path IS NULL
               AND lock_expires_at IS NOT NULL
               AND lock_expires_at < NOW()'
        );
        $stmt->execute();
        $expired = $stmt->fetchAll();

        if (empty($expired)) {
            return 0;
        }

        $count = 0;
        $this->db->beginTransaction();
        try {
            $updBooking = $this->db->prepare(
                'UPDATE bookings
                 SET pipeline_status = "expired",
                     cancellation_reason = "Batas waktu pembayaran Booking Fee telah berakhir (otomatis dilepas sistem).",
                     cancellation_policy = "none",
                     cancelled_at = NOW()
                 WHERE id = ? AND pipeline_status = "booking_pending"'
            );
            $updUnit = $this->db->prepare(
                'UPDATE units
                 SET status = "tersedia", locked_by_booking_id = NULL, lock_expires_at = NULL
                 WHERE id = ? AND status = "booked" AND (locked_by_booking_id = ? OR locked_by_booking_id IS NULL)'
            );
            $updTx = $this->db->prepare(
                'UPDATE transactions SET status = "cancelled", note = "Booking kadaluarsa otomatis"
                 WHERE booking_id = ? AND status = "unpaid"'
            );

            foreach ($expired as $row) {
                $updBooking->execute([(int)$row['id']]);
                if ($updBooking->rowCount() > 0) {
                    $updUnit->execute([(int)$row['unit_id'], (int)$row['id']]);
                    $updTx->execute([(int)$row['id']]);
                    $count++;
                }
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return $count;
    }

    /**
     * Membuat Kode Booking unik: BK-YYYYMM-NNN
     */
    private function generateBookingCode(): string
    {
        $prefix = 'BK-' . date('Ym') . '-';
        $stmt = $this->db->prepare('SELECT kode_booking FROM bookings WHERE kode_booking LIKE ? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$prefix . '%']);
        $last = $stmt->fetchColumn();
        $seq = 1;
        if ($last) {
            $parts = explode('-', $last);
            $seq = ((int)end($parts)) + 1;
        }
        return $prefix . str_pad((string)$seq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Buat Booking Baru dengan Locking Transaksional Anti Double-Booking (FOR UPDATE)
     */
    public function createBookingWithLock(int $customerId, int $unitId, array $input, int $lockHours = 24): array
    {
        // Pastikan lock kadaluarsa dibersihkan terlebih dahulu
        $this->releaseExpiredLocks();

        $userModel = new UserModel();

        $this->db->beginTransaction();
        try {
            // Row-level exclusive lock mencegah 2 pembeli mem-booking kavling yang sama bersamaan
            $stmtUnit = $this->db->prepare('SELECT * FROM units WHERE id = ? FOR UPDATE');
            $stmtUnit->execute([$unitId]);
            $unit = $stmtUnit->fetch();

            if (!$unit) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'Unit kavling tidak ditemukan.'];
            }
            if ($unit['status'] !== 'tersedia') {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'Maaf, unit ' . $unit['kode_unit'] . ' saat ini sudah berstatus "' . unit_status_meta($unit['status'])['label'] . '" dan tidak dapat di-booking.'];
            }

            // Cegah duplikasi booking aktif oleh customer yang sama pada unit sama
            $dup = $this->db->prepare(
                'SELECT id FROM bookings WHERE customer_id = ? AND unit_id = ?
                 AND pipeline_status IN ("booking_pending","booking_paid","pemberkasan","slik_checking","sp3k","akad_ppjb")'
            );
            $dup->execute([$customerId, $unitId]);
            if ($dup->fetchColumn()) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'Anda sudah memiliki pengajuan booking aktif untuk unit ini.'];
            }

            $harga = (float)$unit['harga'];
            $bookingFee = (float)$unit['booking_fee'];
            $metode = in_array($input['metode_bayar'] ?? 'kpr', ['kpr', 'cash_bertahap', 'cash_keras'], true)
                ? $input['metode_bayar'] : 'kpr';

            $minDp = (float)$unit['min_dp_percent'];
            $dpPercent = $metode === 'cash_keras' ? 100.0 : max($minDp, min(80.0, (float)($input['dp_percent'] ?? $minDp)));
            $dpTotal = round($harga * ($dpPercent / 100));
            $allowedInst = array_map('intval', explode(',', $unit['dp_installment_options'] ?: '1,3,6'));
            $dpInst = in_array((int)($input['dp_installments'] ?? 3), $allowedInst, true) ? (int)$input['dp_installments'] : 1;
            if ($metode === 'cash_keras') {
                $dpInst = 1;
            }
            $plafon = $metode === 'kpr' ? max(0, $harga - $dpTotal) : 0;
            $tenor = $metode === 'kpr' ? max(5, min(25, (int)($input['tenor_years'] ?? 15))) : null;
            $kode = $this->generateBookingCode();
            $expiresAt = date('Y-m-d H:i:s', time() + ($lockHours * 3600));

            // Round-robin assignment sales (konsisten bila customer sudah punya sales)
            $salesId = $userModel->assignSalesRoundRobin($customerId, true);

            $stmtB = $this->db->prepare(
                'INSERT INTO bookings (
                    kode_booking, customer_id, unit_id, sales_id, metode_bayar,
                    harga_snapshot, booking_fee_amount, dp_percent, dp_total_amount, dp_installments,
                    plafon_pinjaman, tenor_years, bank_name, pipeline_status, lock_expires_at, catatan
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "booking_pending", ?, ?)'
            );
            $stmtB->execute([
                $kode, $customerId, $unitId, $salesId, $metode,
                $harga, $bookingFee, $dpPercent, $dpTotal, $dpInst,
                $plafon, $tenor, trim($input['bank_name'] ?? '') ?: null,
                $expiresAt, trim($input['catatan'] ?? '') ?: null,
            ]);
            $bookingId = (int)$this->db->lastInsertId();

            // Kunci kavling menjadi "booked"
            $this->db->prepare(
                'UPDATE units SET status = "booked", locked_by_booking_id = ?, lock_expires_at = ? WHERE id = ?'
            )->execute([$bookingId, $expiresAt, $unitId]);

            // Update lead status customer
            $this->db->prepare(
                'UPDATE customers SET lead_status = "booked", lead_source = IF(lead_source = "website", "booking", lead_source) WHERE id = ?'
            )->execute([$customerId]);

            // Catat tagihan Booking Fee di tabel transactions
            $txCode = 'TX-' . str_replace('-', '', $kode) . '-BF';
            $this->db->prepare(
                'INSERT INTO transactions (booking_id, tx_code, tx_type, installment_no, total_installments, description, amount, due_date, status)
                 VALUES (?, ?, "booking_fee", 1, 1, "Booking Fee (Tanda Jadi) — Mengurangi Total DP", ?, ?, "unpaid")'
            )->execute([$bookingId, $txCode, $bookingFee, date('Y-m-d', strtotime($expiresAt))]);

            // Catatan sistem otomatis
            $this->db->prepare(
                'INSERT INTO progress_notes (booking_id, customer_id, author_id, channel, note, is_visible_to_customer)
                 VALUES (?, ?, ?, "sistem", ?, 1)'
            )->execute([
                $bookingId,
                $customerId,
                $_SESSION['user']['id'] ?? $salesId ?? 1,
                sprintf('Pengajuan booking %s dibuat. Kavling %s dikunci (Hold) selama %d jam hingga %s.', $kode, $unit['kode_unit'], $lockHours, tgl_indo($expiresAt, true)),
            ]);

            $this->db->commit();
            return ['ok' => true, 'booking_id' => $bookingId, 'kode_booking' => $kode, 'expires_at' => $expiresAt];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['ok' => false, 'error' => 'Terjadi kesalahan sistem saat mengunci kavling: ' . $e->getMessage()];
        }
    }

    /**
     * Unggah Bukti Bayar Booking Fee oleh Customer
     */
    public function submitPaymentProof(int $bookingId, int $customerId, string $filePath): bool
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM bookings WHERE id = ? AND customer_id = ? AND pipeline_status = "booking_pending" LIMIT 1'
        );
        $stmt->execute([$bookingId, $customerId]);
        $b = $stmt->fetch();
        if (!$b) return false;

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'UPDATE bookings SET payment_proof_path = ?, payment_uploaded_at = NOW() WHERE id = ?'
            )->execute([$filePath, $bookingId]);

            $this->db->prepare(
                'UPDATE transactions SET status = "pending_verification", proof_path = ?, paid_at = NOW()
                 WHERE booking_id = ? AND tx_type = "booking_fee"'
            )->execute([$filePath, $bookingId]);

            $this->db->prepare(
                'INSERT INTO progress_notes (booking_id, customer_id, author_id, channel, note, is_visible_to_customer)
                 VALUES (?, ?, ?, "sistem", "Pembeli telah mengunggah bukti pembayaran Booking Fee. Menunggu verifikasi Sales/Admin.", 1)'
            )->execute([$bookingId, $customerId, $_SESSION['user']['id']]);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Verifikasi Booking Fee: Approve → Lunas, Unit Proses KPR, Generate Cicilan DP 1x/3x/6x
     */
    public function approveBookingFee(int $bookingId, int $verifierId): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
            $stmt->execute([$bookingId]);
            $b = $stmt->fetch();
            if (!$b || $b['pipeline_status'] !== 'booking_pending') {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'Booking tidak ditemukan atau sudah diproses.'];
            }

            $nextStatus = $b['metode_bayar'] === 'kpr' ? 'pemberkasan' : 'booking_paid';
            $this->db->prepare(
                'UPDATE bookings
                 SET pipeline_status = ?, payment_verified_at = NOW(), payment_verified_by = ?, lock_expires_at = NULL
                 WHERE id = ?'
            )->execute([$nextStatus, $verifierId, $bookingId]);

            // Unit terkunci permanen untuk proses KPR / pelunasan
            $unitStatus = $b['metode_bayar'] === 'cash_keras' ? 'terjual' : 'proses_kpr';
            $this->db->prepare(
                'UPDATE units SET status = ?, lock_expires_at = NULL, locked_by_booking_id = ? WHERE id = ?'
            )->execute([$unitStatus, $bookingId, (int)$b['unit_id']]);

            // Update transaksi Booking Fee menjadi lunas
            $this->db->prepare(
                'UPDATE transactions SET status = "paid", verified_by = ?, verified_at = NOW()
                 WHERE booking_id = ? AND tx_type = "booking_fee"'
            )->execute([$verifierId, $bookingId]);

            // Hapus termin DP lama jika ada (idempotent) lalu buat jadwal termin DP baru
            $existsDp = $this->db->prepare('SELECT COUNT(*) FROM transactions WHERE booking_id = ? AND tx_type IN ("dp_installment","pelunasan_cash")');
            $existsDp->execute([$bookingId]);
            if ((int)$existsDp->fetchColumn() === 0) {
                $sisaDp = max(0, (float)$b['dp_total_amount'] - (float)$b['booking_fee_amount']);
                $instCount = max(1, (int)$b['dp_installments']);
                $kodeClean = str_replace('-', '', $b['kode_booking']);

                if ($sisaDp > 0) {
                    $baseAmount = floor($sisaDp / $instCount);
                    $remainder = $sisaDp - ($baseAmount * $instCount);
                    $txType = $b['metode_bayar'] === 'cash_keras' ? 'pelunasan_cash' : 'dp_installment';

                    $insTx = $this->db->prepare(
                        'INSERT INTO transactions (booking_id, tx_code, tx_type, installment_no, total_installments, description, amount, due_date, status)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, "unpaid")'
                    );
                    for ($i = 1; $i <= $instCount; $i++) {
                        $amt = $baseAmount + ($i === $instCount ? $remainder : 0);
                        $due = date('Y-m-d', strtotime('+' . (30 * $i) . ' days'));
                        $desc = $b['metode_bayar'] === 'cash_keras'
                            ? 'Pelunasan Cash Keras (setelah dikurangi Booking Fee)'
                            : sprintf('Cicilan Uang Muka (DP) ke-%d dari %d', $i, $instCount);
                        $txCode = 'TX-' . $kodeClean . '-' . ($txType === 'pelunasan_cash' ? 'CASH' : 'DP' . $i);
                        $insTx->execute([$bookingId, $txCode, $txType, $i, $instCount, $desc, $amt, $due]);
                    }
                }
            }

            $this->db->prepare('UPDATE customers SET lead_status = "in_progress" WHERE id = ?')->execute([(int)$b['customer_id']]);

            $this->db->prepare(
                'INSERT INTO progress_notes (booking_id, customer_id, author_id, channel, note, is_visible_to_customer)
                 VALUES (?, ?, ?, "sistem", ?, 1)'
            )->execute([
                $bookingId,
                (int)$b['customer_id'],
                $verifierId,
                sprintf('Booking Fee %s telah diverifikasi LUNAS. Unit terkunci untuk proses %s dan jadwal cicilan DP (%dx) telah dibuat otomatis.', rupiah($b['booking_fee_amount']), strtoupper($b['metode_bayar']), (int)$b['dp_installments']),
            ]);

            $this->db->commit();
            return ['ok' => true];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Reject Booking Fee (bukti tidak valid) → kembalikan unit jadi Tersedia
     */
    public function rejectBookingFee(int $bookingId, int $verifierId, string $reason): array
    {
        return $this->cancelBooking($bookingId, $verifierId, 'customer_cancel', $reason !== '' ? $reason : 'Bukti pembayaran tidak valid / ditolak oleh Sales.', 0.0, true);
    }

    /**
     * Update Tahap Pipeline Berjenjang (7 Tahap)
     */
    public function updatePipeline(int $bookingId, string $newStatus, int $actorId, string $note = '', ?string $bankName = null): array
    {
        $valid = ['booking_paid', 'pemberkasan', 'slik_checking', 'sp3k', 'akad_ppjb', 'bast'];
        if (!in_array($newStatus, $valid, true)) {
            return ['ok' => false, 'error' => 'Tahap pipeline tidak valid.'];
        }

        $b = $this->findById($bookingId);
        if (!$b) return ['ok' => false, 'error' => 'Booking tidak ditemukan.'];

        $this->db->beginTransaction();
        try {
            $sql = 'UPDATE bookings SET pipeline_status = ?' . ($bankName !== null ? ', bank_name = ?' : '') . ' WHERE id = ?';
            $params = [$newStatus];
            if ($bankName !== null) $params[] = trim($bankName) ?: null;
            $params[] = $bookingId;
            $this->db->prepare($sql)->execute($params);

            // Sinkron status unit
            if ($newStatus === 'bast' || $newStatus === 'akad_ppjb') {
                $this->db->prepare('UPDATE units SET status = "terjual", lock_expires_at = NULL WHERE id = ?')->execute([(int)$b['unit_id']]);
            } else {
                $this->db->prepare('UPDATE units SET status = "proses_kpr", lock_expires_at = NULL WHERE id = ?')->execute([(int)$b['unit_id']]);
            }

            if ($newStatus === 'bast') {
                $this->db->prepare('UPDATE customers SET lead_status = "won" WHERE id = ?')->execute([(int)$b['customer_id']]);
            }

            $label = pipeline_meta($newStatus)['label'];
            $logMsg = "Status pembelian diperbarui ke: {$label}." . ($note !== '' ? " Catatan: {$note}" : '');
            $this->db->prepare(
                'INSERT INTO progress_notes (booking_id, customer_id, author_id, channel, note, is_visible_to_customer)
                 VALUES (?, ?, ?, "sistem", ?, 1)'
            )->execute([$bookingId, (int)$b['customer_id'], $actorId, $logMsg]);

            $this->db->commit();
            return ['ok' => true];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Kebijakan Pembatalan (Refund & Hangus):
     * - customer_cancel  : Batal sepihak → Booking Fee HANGUS (0% refund)
     * - kpr_rejected     : Ditolak bank  → Refund sesuai kebijakan developer (default 100%)
     */
    public function cancelBooking(
        int $bookingId,
        int $actorId,
        string $cancelType,
        string $reason,
        ?float $refundPercentOverride = null,
        bool $isUnpaidReject = false
    ): array {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
            $stmt->execute([$bookingId]);
            $b = $stmt->fetch();
            if (!$b) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'Booking tidak ditemukan.'];
            }
            if (in_array($b['pipeline_status'], ['bast', 'expired', 'refunded'], true)) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'Booking pada status ini tidak dapat dibatalkan.'];
            }

            $settingModel = new SettingModel();
            $defaultRefundPct = (float)$settingModel->get('refund_kpr_rejected_percent', 100);

            // Hitung total uang yang benar-benar sudah LUNAS (booking fee + cicilan DP)
            $paidStmt = $this->db->prepare(
                'SELECT COALESCE(SUM(amount), 0) AS total_paid,
                        COALESCE(SUM(CASE WHEN tx_type = "booking_fee" THEN amount ELSE 0 END), 0) AS bf_paid,
                        COALESCE(SUM(CASE WHEN tx_type = "dp_installment" THEN amount ELSE 0 END), 0) AS dp_paid
                 FROM transactions WHERE booking_id = ? AND status = "paid"'
            );
            $paidStmt->execute([$bookingId]);
            $paid = $paidStmt->fetch();
            $bfPaid = (float)($paid['bf_paid'] ?? 0);
            $dpPaid = (float)($paid['dp_paid'] ?? 0);

            if ($isUnpaidReject || ($bfPaid <= 0 && $dpPaid <= 0)) {
                $pipelineStatus = 'cancelled_by_customer';
                $policy = 'none';
                $refundAmount = 0.0;
                $forfeitedAmount = 0.0;
                $this->db->prepare('UPDATE transactions SET status = "cancelled" WHERE booking_id = ? AND status IN ("unpaid","pending_verification")')->execute([$bookingId]);
            } elseif ($cancelType === 'kpr_rejected') {
                $pct = $refundPercentOverride !== null ? max(0, min(100, $refundPercentOverride)) : $defaultRefundPct;
                $pipelineStatus = 'cancelled_kpr_rejected';
                $policy = $pct >= 100 ? 'refund_full' : ($pct > 0 ? 'refund_partial' : 'forfeited');
                $bfRefund = round($bfPaid * ($pct / 100));
                $refundAmount = $bfRefund + $dpPaid; // DP selalu dikembalikan penuh jika KPR ditolak bank
                $forfeitedAmount = $bfPaid - $bfRefund;

                $this->db->prepare('UPDATE transactions SET status = "refunded" WHERE booking_id = ? AND status = "paid"')->execute([$bookingId]);
                $this->db->prepare('UPDATE transactions SET status = "cancelled" WHERE booking_id = ? AND status IN ("unpaid","pending_verification")')->execute([$bookingId]);

                if ($refundAmount > 0) {
                    $txRef = 'TX-' . str_replace('-', '', $b['kode_booking']) . '-REF';
                    $this->db->prepare(
                        'INSERT INTO transactions (booking_id, tx_code, tx_type, installment_no, total_installments, description, amount, due_date, status, note)
                         VALUES (?, ?, "refund", 1, 1, ?, ?, CURDATE(), "pending_verification", ?)'
                    )->execute([$bookingId, $txRef, sprintf('Pengembalian Dana (KPR Ditolak Bank — Refund BF %.0f%% + DP)', $pct), $refundAmount, $reason]);
                }
            } else {
                // Pembatalan sepihak pembeli: Booking Fee HANGUS, DP yang sudah masuk dikembalikan
                $pipelineStatus = 'cancelled_by_customer';
                $policy = 'forfeited';
                $forfeitedAmount = $bfPaid;
                $refundAmount = $dpPaid;

                $this->db->prepare('UPDATE transactions SET status = "forfeited" WHERE booking_id = ? AND tx_type = "booking_fee" AND status = "paid"')->execute([$bookingId]);
                $this->db->prepare('UPDATE transactions SET status = "refunded" WHERE booking_id = ? AND tx_type = "dp_installment" AND status = "paid"')->execute([$bookingId]);
                $this->db->prepare('UPDATE transactions SET status = "cancelled" WHERE booking_id = ? AND status IN ("unpaid","pending_verification")')->execute([$bookingId]);

                if ($refundAmount > 0) {
                    $txRef = 'TX-' . str_replace('-', '', $b['kode_booking']) . '-REF';
                    $this->db->prepare(
                        'INSERT INTO transactions (booking_id, tx_code, tx_type, installment_no, total_installments, description, amount, due_date, status, note)
                         VALUES (?, ?, "refund", 1, 1, "Refund Cicilan DP (Booking Fee Hangus sesuai kebijakan)", ?, CURDATE(), "pending_verification", ?)'
                    )->execute([$bookingId, $txRef, $refundAmount, $reason]);
                }
            }

            $this->db->prepare(
                'UPDATE bookings
                 SET pipeline_status = ?, cancellation_reason = ?, cancellation_policy = ?,
                     refund_amount = ?, forfeited_amount = ?, lock_expires_at = NULL, cancelled_at = NOW()
                 WHERE id = ?'
            )->execute([$pipelineStatus, trim($reason), $policy, $refundAmount, $forfeitedAmount, $bookingId]);

            // Bebaskan kavling kembali menjadi Tersedia
            $this->db->prepare(
                'UPDATE units SET status = "tersedia", locked_by_booking_id = NULL, lock_expires_at = NULL WHERE id = ?'
            )->execute([(int)$b['unit_id']]);

            $this->db->prepare('UPDATE customers SET lead_status = "lost" WHERE id = ?')->execute([(int)$b['customer_id']]);

            $summary = sprintf(
                'Booking dibatalkan (%s). Refund: %s | Hangus: %s. Alasan: %s',
                $cancelType === 'kpr_rejected' ? 'KPR Ditolak Bank' : ($isUnpaidReject ? 'Ditolak / Belum Bayar' : 'Batal Sepihak Pembeli'),
                rupiah($refundAmount),
                rupiah($forfeitedAmount),
                $reason
            );
            $this->db->prepare(
                'INSERT INTO progress_notes (booking_id, customer_id, author_id, channel, note, is_visible_to_customer)
                 VALUES (?, ?, ?, "sistem", ?, 1)'
            )->execute([$bookingId, (int)$b['customer_id'], $actorId, $summary]);

            $this->db->commit();
            return ['ok' => true, 'refund_amount' => $refundAmount, 'forfeited_amount' => $forfeitedAmount, 'policy' => $policy];
        } catch (Throwable $e) {
            $this->db->rollBack();
            return ['ok' => false, 'error' => $e->getMessage()];
        }
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*,
                    u.kode_unit, u.tipe_rumah, u.blok, u.nomor_kavling, u.luas_tanah, u.luas_bangunan,
                    u.harga AS unit_harga_current, u.status AS unit_status, u.gambar AS unit_gambar,
                    cl.nama_cluster,
                    cu.user_id AS customer_user_id, cu.nik AS customer_nik, cu.pekerjaan AS customer_pekerjaan,
                    cu.penghasilan_bulanan AS customer_income, cu.alamat AS customer_alamat,
                    usr.name AS customer_name, usr.email AS customer_email, usr.phone AS customer_phone,
                    sls.name AS sales_name, sls.phone AS sales_phone, sls.email AS sales_email
             FROM bookings b
             JOIN units u ON u.id = b.unit_id
             JOIN clusters cl ON cl.id = u.cluster_id
             JOIN customers cu ON cu.id = b.customer_id
             JOIN users usr ON usr.id = cu.user_id
             LEFT JOIN users sls ON sls.id = b.sales_id
             WHERE b.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getByCustomer(int $customerId): array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, u.kode_unit, u.tipe_rumah, u.luas_tanah, u.luas_bangunan, u.gambar AS unit_gambar,
                    cl.nama_cluster, sls.name AS sales_name, sls.phone AS sales_phone
             FROM bookings b
             JOIN units u ON u.id = b.unit_id
             JOIN clusters cl ON cl.id = u.cluster_id
             LEFT JOIN users sls ON sls.id = b.sales_id
             WHERE b.customer_id = ?
             ORDER BY b.created_at DESC'
        );
        $stmt->execute([$customerId]);
        return $stmt->fetchAll();
    }

    public function getBySales(int $salesId, ?string $statusFilter = null): array
    {
        $params = [$salesId];
        $where = 'b.sales_id = ?';
        if ($statusFilter && $statusFilter !== 'all') {
            $where .= ' AND b.pipeline_status = ?';
            $params[] = $statusFilter;
        }
        $stmt = $this->db->prepare(
            "SELECT b.*, u.kode_unit, u.tipe_rumah, cl.nama_cluster,
                    usr.name AS customer_name, usr.phone AS customer_phone, usr.email AS customer_email,
                    (SELECT COUNT(*) FROM documents d WHERE d.booking_id = b.id) AS doc_count
             FROM bookings b
             JOIN units u ON u.id = b.unit_id
             JOIN clusters cl ON cl.id = u.cluster_id
             JOIN customers cu ON cu.id = b.customer_id
             JOIN users usr ON usr.id = cu.user_id
             WHERE {$where}
             ORDER BY FIELD(b.pipeline_status, 'booking_pending','booking_paid','pemberkasan','slik_checking','sp3k','akad_ppjb','bast','cancelled_by_customer','cancelled_kpr_rejected','expired','refunded'), b.created_at DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getAll(?string $statusFilter = null): array
    {
        $params = [];
        $where = '';
        if ($statusFilter && $statusFilter !== 'all') {
            $where = 'WHERE b.pipeline_status = ?';
            $params[] = $statusFilter;
        }
        $stmt = $this->db->prepare(
            "SELECT b.*, u.kode_unit, u.tipe_rumah, cl.nama_cluster,
                    usr.name AS customer_name, usr.phone AS customer_phone,
                    sls.name AS sales_name,
                    (SELECT COUNT(*) FROM documents d WHERE d.booking_id = b.id) AS doc_count
             FROM bookings b
             JOIN units u ON u.id = b.unit_id
             JOIN clusters cl ON cl.id = u.cluster_id
             JOIN customers cu ON cu.id = b.customer_id
             JOIN users usr ON usr.id = cu.user_id
             LEFT JOIN users sls ON sls.id = b.sales_id
             {$where}
             ORDER BY b.created_at DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getDashboardStats(): array
    {
        $stats = $this->db->query(
            'SELECT COUNT(*) AS total_bookings,
                    SUM(pipeline_status = "booking_pending") AS pending_count,
                    SUM(pipeline_status IN ("booking_paid","pemberkasan","slik_checking","sp3k","akad_ppjb")) AS active_pipeline,
                    SUM(pipeline_status = "bast") AS bast_count,
                    SUM(pipeline_status IN ("cancelled_by_customer","cancelled_kpr_rejected","expired","refunded")) AS cancelled_count,
                    COALESCE(SUM(CASE WHEN pipeline_status IN ("booking_paid","pemberkasan","slik_checking","sp3k","akad_ppjb","bast") THEN harga_snapshot ELSE 0 END), 0) AS pipeline_value
             FROM bookings'
        )->fetch();
        return $stats ?: [];
    }

    public function getPipelineDistribution(): array
    {
        $rows = $this->db->query(
            'SELECT pipeline_status, COUNT(*) AS cnt FROM bookings GROUP BY pipeline_status'
        )->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[$r['pipeline_status']] = (int)$r['cnt'];
        }
        return $map;
    }
}
