<?php
/**
 * Pembangun HTML komponen umum: field form, tombol POST, kartu statistik, badge status, galat form.
 */

function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function badgeStatusPelayanan($status)
{
    $map = [
        'Menunggu Pengkajian' => 'warning',
        'Sedang Dikaji'       => 'info',
        'Menunggu Dokter'     => 'primary',
        'Sedang Diperiksa'    => 'dark',
        'Selesai Pemeriksaan' => 'secondary',
        'Menunggu Obat'       => 'warning',
        'Obat Diproses'       => 'info',
        'Menunggu Pembayaran' => 'warning',
        'Rawat Inap'          => 'danger',
        'Selesai'             => 'success',
        'Dibatalkan'          => 'secondary',
    ];
    $class = $map[$status] ?? 'secondary';
    return '<span class="badge text-bg-' . $class . '">' . e($status) . '</span>';
}

/**
 * Tombol aksi kecil berbentuk form POST + CSRF (pengganti link GET yang
 * mengubah data). Contoh:
 *   postButton('admin/obat/toggle_status.php', ['id' => 5], '', 'btn-outline-warning', 'Ubah status obat ini?', 'bi-power', 'Ubah status');
 */
function postButton($url, array $fields, $label, $class = 'btn-outline-primary', $confirm = null, $icon = null, $title = null)
{
    $onsubmit = $confirm ? ' onsubmit="return confirm(' . e(json_encode($confirm, JSON_UNESCAPED_UNICODE)) . ');"' : '';
    $html = '<form method="POST" action="' . e(BASE_URL . ltrim($url, '/')) . '" class="d-inline"' . $onsubmit . '>';
    $html .= csrfField();
    foreach ($fields as $k => $v) {
        $html .= '<input type="hidden" name="' . e($k) . '" value="' . e((string)$v) . '">';
    }
    $html .= '<button type="submit" class="btn btn-sm ' . e($class) . '"' . ($title ? ' title="' . e($title) . '"' : '') . '>';
    if ($icon) $html .= '<i class="bi ' . e($icon) . '"></i>' . ($label !== '' ? ' ' : '');
    $html .= e($label) . '</button></form>';
    return $html;
}

/** Kartu statistik dashboard (memakai kelas .stat-card yang sudah ada). */
function statCard($label, $value, $icon, $color = 'blue')
{
    return '<div class="col-6 col-lg-3"><div class="stat-card stat-' . e($color) . '"><div class="d-flex align-items-center gap-3">'
         . '<div class="stat-icon"><i class="bi ' . e($icon) . '"></i></div>'
         . '<div><div class="text-muted small">' . e($label) . '</div><div class="fs-3 fw-bold lh-1">' . e((string)$value) . '</div></div>'
         . '</div></div></div>';
}

function badgeStatusResep($status)
{
    $map = ['Draft' => 'light text-muted', 'Menunggu' => 'warning', 'Diproses' => 'info', 'Selesai' => 'success', 'Dibatalkan' => 'secondary'];
    return '<span class="badge text-bg-' . ($map[$status] ?? 'secondary') . '">' . e($status) . '</span>';
}

function formTokenField($nama = 'form_token')
{
    return '<input type="hidden" name="' . e($nama) . '" value="' . e(formTokenBaru()) . '">';
}

/* ------------------------------------------------------------------
 * Tampilan galat & penanda kolom
 * ------------------------------------------------------------------ */

/** Kelas CSS tambahan untuk kolom yang bermasalah. */
function fc(array $errors, $kolom)
{
    return isset($errors[$kolom]) ? ' is-invalid' : '';
}

/** Pesan galat tepat di bawah kolom. */
function fe(array $errors, $kolom)
{
    return isset($errors[$kolom]) ? '<div class="invalid-feedback d-block">' . e($errors[$kolom]) . '</div>' : '';
}

/** Ringkasan semua galat di bagian atas form (menyebut kolom yang perlu dilengkapi). */
function ringkasanGalat(array $errors)
{
    if (!$errors) return '';
    $h = '<div class="alert alert-danger" role="alert" id="ringkasanGalat"><div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle"></i> Data belum dapat disimpan. Periksa isian berikut:</div><ul class="mb-0">';
    foreach ($errors as $pesan) $h .= '<li>' . e($pesan) . '</li>';
    return $h . '</ul></div>';
}

/** Tanda bintang kolom wajib (konsisten di seluruh aplikasi). */
function bintang()
{
    return ' <span class="text-danger" title="Wajib diisi">*</span>';
}

/**
 * Satu kolom form lengkap: label (+ bintang), input/select/textarea, pesan galat, petunjuk.
 * Opsi: name, label, type (text|date|number|password|textarea|select), value, placeholder,
 *       required, errors, col, hint, maxlength, inputmode, rows, options (select: nilai=>teks),
 *       prompt (teks opsi kosong select), attrs (atribut tambahan mentah), readonly, data.
 */
function formField(array $o)
{
    $name = $o['name'];
    $type = $o['type'] ?? 'text';
    $errors = $o['errors'] ?? [];
    $col = $o['col'] ?? 'col-md-6';
    $id = $o['id'] ?? 'f_' . preg_replace('/\W+/', '_', $name);
    $val = (string)($o['value'] ?? '');
    $req = !empty($o['required']);
    $cls = ($type === 'select' ? 'form-select' : 'form-control') . fc($errors, $name);
    $a = ' name="' . e($name) . '" id="' . e($id) . '" class="' . $cls . '"';
    if ($req) $a .= ' required aria-required="true"';
    if (!empty($o['readonly'])) $a .= ' readonly';
    if (!empty($o['maxlength'])) $a .= ' maxlength="' . (int)$o['maxlength'] . '"';
    if (!empty($o['inputmode'])) $a .= ' inputmode="' . e($o['inputmode']) . '"';
    if (!empty($o['autocomplete'])) $a .= ' autocomplete="' . e($o['autocomplete']) . '"';
    if (!empty($o['data'])) foreach ($o['data'] as $k => $v) $a .= ' data-' . e($k) . '="' . e($v) . '"';
    if (isset($errors[$name])) $a .= ' aria-invalid="true"';
    if (!empty($o['attrs'])) $a .= ' ' . $o['attrs'];
    if ($type !== 'select' && isset($o['placeholder'])) $a .= ' placeholder="' . e($o['placeholder']) . '"';

    $h = '<div class="' . e($col) . '"><label class="form-label" for="' . e($id) . '">' . e($o['label']) . ($req ? bintang() : '') . '</label>';
    if ($type === 'textarea') {
        $h .= '<textarea' . $a . ' rows="' . (int)($o['rows'] ?? 2) . '">' . e($val) . '</textarea>';
    } elseif ($type === 'select') {
        $h .= '<select' . $a . '><option value="">' . e($o['prompt'] ?? 'Pilih') . '</option>';
        foreach (($o['options'] ?? []) as $v => $t) {
            $h .= '<option value="' . e((string)$v) . '"' . ((string)$v === $val ? ' selected' : '') . '>' . e($t) . '</option>';
        }
        $h .= '</select>';
    } else {
        $h .= '<input type="' . e($type) . '"' . $a . ' value="' . e($val) . '">';
    }
    $h .= fe($errors, $name);
    if (!empty($o['hint'])) $h .= '<div class="form-text">' . e($o['hint']) . '</div>';
    return $h . '</div>';
}

/** Label status perawatan untuk tampilan: [teks, kelas badge]. */
function statusPerawatan(array $ep)
{
    if (!empty($ep['tanggal_keluar'])) return ['Selesai', 'secondary'];
    return bolehPulang($ep['id']) ? ['Siap Pulang', 'success'] : ['Dirawat', 'primary'];
}

/** Banner "ada pembaruan" yang memeriksa server berkala (polling); tidak memuat ulang otomatis agar isian form tidak hilang. */
function bannerPembaruan($urlPembaruan, $riId)
{
    return '<div class="alert alert-info py-2 d-none" role="status" data-pembaruan-url="' . e($urlPembaruan) . '" data-token="' . e(tokenPembaruan($riId)) . '">'
         . '<i class="bi bi-arrow-repeat"></i> Ada catatan atau instruksi baru untuk pasien ini. <a href="" class="alert-link">Muat ulang halaman</a></div>';
}

/** Badge status dari data daftarEpisode(). */
function badgeEpisode(array $r)
{
    if ($r['tanggal_keluar']) return '<span class="badge text-bg-secondary">Selesai</span>';
    if ($r['keputusan_terakhir'] === 'Boleh Pulang') return '<span class="badge text-bg-success">Siap Pulang</span>';
    return '<span class="badge text-bg-primary">Dirawat</span>';
}
