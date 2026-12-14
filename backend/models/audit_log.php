<?php
/**
 * Model audit_log.
 */

function auditLog($aktivitas, $detail = null, $entitas = null, $entitasId = null)
{
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO audit_log (kode_karyawan, username, role, aktivitas, entitas, entitas_id, detail, ip_address, created_at)
                              VALUES (?,?,?,?,?,?,?,?,NOW())");
        $stmt->execute([
            $_SESSION['user_id'] ?? null,
            $_SESSION['username'] ?? null,
            $_SESSION['role'] ?? null,
            mb_substr($aktivitas, 0, 100),
            $entitas !== null ? mb_substr((string)$entitas, 0, 50) : null,
            // entitas_id: ID angka (pendaftaran, resep, ...) atau kode alami (no_rm, kode_karyawan, kode_obat, nomor_kamar)
            ($entitasId !== null && is_scalar($entitasId) && (string)$entitasId !== '') ? mb_substr((string)$entitasId, 0, 30) : null,
            $detail,
            clientIp(),
        ]);
    } catch (Throwable $e) {
        error_log('auditLog gagal: ' . $e->getMessage());
    }
}
