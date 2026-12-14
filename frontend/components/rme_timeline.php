<?php
/**
 * Pembangun HTML riwayat rekam medis (timeline).
 */

function rmeBaris($label, $nilai)
{
    if ($nilai === null || trim((string)$nilai) === '') return '';
    return '<div class="mb-1"><span class="text-muted small">' . e($label) . '</span><div style="white-space:pre-line">' . e($nilai) . '</div></div>';
}

/** Timeline: tanggal, dokter, keluhan, diagnosis, obat; rincian lengkap dapat dibuka. */
function renderRmeTimeline(array $rows, $prefix = 'rme')
{
    if (empty($rows)) {
        return '<div class="text-muted text-center py-4">Belum ada riwayat rekam medis.</div>';
    }
    $html = '<div class="rme-timeline">';
    foreach ($rows as $i => $r) {
        $cid = $prefix . '-' . (int)$r['id'];
        $vital = [];
        if ($r['tekanan_darah'] !== null)        $vital[] = 'TD ' . $r['tekanan_darah'];
        if ($r['suhu'] !== null)                 $vital[] = 'Suhu ' . $r['suhu'] . '°C';
        if ($r['nadi'] !== null)                 $vital[] = 'Nadi ' . $r['nadi'];
        if ($r['frekuensi_napas'] !== null)      $vital[] = 'RR ' . $r['frekuensi_napas'];
        if ($r['spo2'] !== null)                 $vital[] = 'SpO₂ ' . $r['spo2'] . '%';
        if ($r['gcs_e'] !== null && $r['gcs_v'] !== null && $r['gcs_m'] !== null) $vital[] = 'GCS E' . $r['gcs_e'] . 'V' . $r['gcs_v'] . 'M' . $r['gcs_m'];
        if ($r['skala_nyeri'] !== null)          $vital[] = 'Nyeri ' . $r['skala_nyeri'] . '/10';
        [$rencana, $alasanRI] = pecahRencanaTerapi($r['rencana_terapi']);

        $html .= '<div class="border-start border-3 border-primary ps-3 pb-3 mb-2">';
        $html .= '<div class="d-flex justify-content-between flex-wrap gap-1">';
        $html .= '<div class="fw-semibold">' . e(formatTanggal($r['tanggal'])) . ' <span class="text-muted fw-normal small">&middot; ' . e($r['nama_pelayanan']) . '</span></div>';
        $html .= '<button class="btn btn-sm btn-outline-secondary py-0" type="button" data-bs-toggle="collapse" data-bs-target="#' . e($cid) . '">Detail</button>';
        $html .= '</div>';
        $html .= '<div class="small text-muted">Dokter: ' . e($r['nama_dokter'] ?? '-') . '</div>';
        $html .= '<div>Keluhan: ' . e($r['keluhan_utama'] ?: '-') . '</div>';
        $html .= '<div>Diagnosis: <strong>' . e($r['diagnosis'] ?: '-') . '</strong></div>';
        if (!empty($r['obat'])) $html .= '<div class="small">Obat: ' . e($r['obat']) . '</div>';
        $html .= '<div class="collapse mt-2" id="' . e($cid) . '"><div class="card card-body bg-light small">';
        if ($vital) $html .= '<div class="mb-2"><span class="text-muted">Pengkajian:</span> ' . e(implode(' · ', $vital)) . '</div>';
        $html .= rmeBaris('Anamnesis', $r['anamnesis']);
        $html .= rmeBaris('Riwayat alergi', $r['riwayat_alergi']);
        $html .= rmeBaris('Pemeriksaan fisik', $r['pemeriksaan_fisik']);
        $html .= rmeBaris('Pemeriksaan penunjang', $r['pemeriksaan_penunjang']);
        $html .= rmeBaris('Diagnosis banding', $r['diagnosis_banding']);
        $html .= rmeBaris('Tindakan', $r['tindakan']);
        $html .= rmeBaris('Rencana terapi', $rencana);
        $html .= rmeBaris('Catatan dokter', $r['catatan']);
        if ($alasanRI !== '') $html .= rmeBaris('Rekomendasi rawat inap', $alasanRI);
        $html .= '</div></div></div>';
    }
    return $html . '</div>';
}
