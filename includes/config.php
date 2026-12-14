<?php
session_start();
mysqli_report(MYSQLI_REPORT_OFF);
$R = require __DIR__ . '/rahasia.php';
define('ADMIN_PASS', $R['admin_pass']);
const DISC = 'Sistem ini hanya memberikan rekomendasi untuk membantu pengambilan keputusan. Keputusan akhir tetap berada di tangan pengguna.';
$db = new mysqli($R['host'], $R['user'], $R['pass'], $R['db']);
if ($db->connect_error) die('Koneksi DB gagal. Pastikan MySQL aktif & database.sql sudah diimport.');
$db->set_charset('utf8mb4');
require_once __DIR__ . '/saw_functions.php';

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rows($sql) { global $db; return $db->query($sql)->fetch_all(MYSQLI_ASSOC); }
function q($sql, $t = '', ...$p) { global $db; $s = $db->prepare($sql); if ($t) $s->bind_param($t, ...$p); $s->execute(); return $s; }
function disc() { echo '<p class="disc">⚠️ <b>' . DISC . '</b></p>'; }

function data_saw() {
    $alt = rows("SELECT * FROM alternatif ORDER BY kode");
    $krit = rows("SELECT k.*, b.nilai bobot FROM kriteria k LEFT JOIN bobot b ON b.kriteria_id=k.id ORDER BY k.kode");
    $w = []; foreach ($krit as $k) $w[$k['id']] = (float)$k['bobot'];
    $X = [];
    foreach (rows("SELECT * FROM nilai_alternatif") as $n) $X[$n['alternatif_id']][$n['kriteria_id']] = (float)$n['nilai'];
    foreach ($alt as $a) foreach ($krit as $k) $X[$a['id']][$k['id']] ??= 1;
    return [$alt, $krit, $w, $X];
}

function head($t) {
    $m = ['beranda'=>['Beranda','home'],'alternatif'=>['Alternatif','layers'],'kriteria'=>['Kriteria','sliders'],
          'matriks'=>['Matriks','grid'],'saw'=>['Proses SAW','cpu'],'hasil'=>['Hasil','award'],'simulasi'=>['Simulasi','activity']];
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . h($t) . ' - SPK SAW</title><link rel="stylesheet" href="assets/style.css"><script src="https://cdn.jsdelivr.net/npm/feather-icons/dist/feather.min.js"></script></head><body><nav><input type="checkbox" id="mn" hidden><div class="bar"><b>SPK Platform Coding</b><label for="mn" class="burger" aria-label="Menu"></label></div><div class="links">';
    foreach ($m as $k => $v) echo '<a href="index.php?p=' . $k . '"><i data-feather="' . $v[1] . '"></i> ' . $v[0] . '</a>';
    echo '<a href="admin.php"><i data-feather="lock"></i> Admin</a></div></nav><main><h1>' . h($t) . '</h1>';
}
function foot() {
    echo '</main><footer>Kelompok 5 - Kelas A PTI - Universitas Negeri Gorontalo 2026 | Mata Kuliah SPK EAF602433</footer><script>feather.replace()</script></body></html>';
}

function mat($alt, $krit, $M, $d = 0) {
    echo '<div class="tw"><table><tr><th>Alternatif</th>';
    foreach ($krit as $k) echo '<th>' . $k['kode'] . '</th>';
    echo '</tr>';
    foreach ($alt as $a) {
        echo '<tr><td>' . $a['kode'] . ' ' . h($a['nama']) . '</td>';
        foreach ($krit as $k) echo '<td>' . number_format($M[$a['id']][$k['id']], $d, '.', '') . '</td>';
        echo '</tr>';
    }
    echo '</table></div>';
}

function rank_tbl($r) {
    echo '<div class="tw"><table><tr><th>Peringkat</th><th>Alternatif</th><th>Vi</th></tr>';
    foreach ($r['ranking'] as $x)
        echo '<tr class="' . ($x['rank'] == 1 ? 'win' : '') . '"><td>' . $x['rank'] . '</td><td>' . h($x['nama'])
           . ($x['rank'] == 1 ? ' <span class="badge">🏆 Rekomendasi Utama</span>' : '') . '</td><td>' . number_format($x['v'], 3, '.', '') . '</td></tr>';
    echo '</table></div>';
}

function render_saw($alt, $krit, $w, $X, $r) {
    echo '<div class="card"><h3>Langkah 1: Matriks Keputusan (X)</h3>'; mat($alt, $krit, $X); echo '</div>';
    echo '<div class="card"><h3>Langkah 2: Nilai Max (benefit) dan Min (cost)</h3><div class="tw"><table><tr><th></th>';
    foreach ($krit as $k) echo '<th>' . $k['kode'] . ' (' . $k['jenis'] . ')</th>';
    echo '</tr><tr><td>Max</td>'; foreach ($krit as $k) echo '<td>' . $r['max'][$k['id']] . '</td>';
    echo '</tr><tr><td>Min</td>'; foreach ($krit as $k) echo '<td>' . $r['min'][$k['id']] . '</td>';
    echo '</tr></table></div></div>';
    echo '<div class="card"><h3>Langkah 3: Normalisasi (R)</h3><p class="f">Benefit: Rij = Xij / max(Xj) &nbsp;|&nbsp; Cost: Rij = min(Xj) / Xij</p>';
    mat($alt, $krit, $r['R'], 3); echo '</div>';
    echo '<div class="card"><h3>Langkah 4: Bobot × R (Wj × Rij)</h3><p>Bobot: ';
    foreach ($krit as $k) echo $k['kode'] . '=' . $w[$k['id']] . ' &nbsp;';
    echo '</p>'; mat($alt, $krit, $r['WR'], 4); echo '</div>';
    echo '<div class="card"><h3>Langkah 5: Nilai Preferensi (urut menurun)</h3><p class="f">Vi = Σ (Wj × Rij)</p><div class="tw"><table><tr><th>Alternatif</th><th>Vi</th></tr>';
    foreach ($r['ranking'] as $x) echo '<tr><td>' . $x['kode'] . ' ' . h($x['nama']) . '</td><td>' . number_format($x['v'], 3, '.', '') . '</td></tr>';
    echo '</table></div></div><div class="card"><h3>Langkah 6: Peringkat</h3>'; rank_tbl($r); echo '</div>';
    disc();
}
