<?php
require 'includes/config.php';
$p = $_GET['p'] ?? 'beranda';
[$alt, $krit, $w, $X] = data_saw();
$r = saw_hitung($alt, $krit, $w, $X);
$T = ['beranda' => 'SPK Pemilihan Platform Belajar Coding untuk Pemula Menggunakan Metode SAW', 'alternatif' => 'Data Alternatif',
      'kriteria' => 'Data Kriteria & Bobot', 'matriks' => 'Matriks Keputusan', 'saw' => 'Proses Perhitungan SAW',
      'hasil' => 'Hasil & Rekomendasi', 'simulasi' => 'Simulasi Bobot'];
head($T[$p] ?? $T['beranda']);

switch ($p) {
case 'alternatif':
    echo '<div class="card tw"><table><tr><th>Kode</th><th>Nama</th><th>Deskripsi</th></tr>';
    foreach ($alt as $a) echo '<tr><td>' . $a['kode'] . '</td><td>' . h($a['nama']) . '</td><td>' . h($a['deskripsi']) . '</td></tr>';
    echo '</table></div>'; break;

case 'kriteria':
    echo '<div class="card tw"><table><tr><th>Kode</th><th>Nama</th><th>Jenis</th><th>Definisi</th><th>Bobot</th></tr>';
    foreach ($krit as $k) echo '<tr><td>' . $k['kode'] . '</td><td>' . h($k['nama']) . '</td><td>' . $k['jenis'] . '</td><td>' . h($k['definisi'])
        . '</td><td>' . number_format($w[$k['id']] * 100, 2) . '% (' . $w[$k['id']] . ')</td></tr>';
    echo '</table></div><p class="disc"><b>Bobot diperoleh dari kuesioner 37 responden (mahasiswa TI semester 1-5) yang menilai tingkat kepentingan tiap kriteria.</b></p>'; break;

case 'matriks':
    echo '<span class="sim">DATA SIMULASI</span><div class="card">'; mat($alt, $krit, $X); echo '</div>';
    echo '<p class="disc"><b>Nilai Xij merupakan data simulasi yang diturunkan dari deskripsi platform menggunakan rubrik penilaian 1-5, bukan hasil kuesioner penilaian per platform.</b></p>'; break;

case 'saw':
    echo '<span class="sim">DATA SIMULASI</span>'; render_saw($alt, $krit, $w, $X, $r); break;

case 'hasil':
    $m = $r['ranking'][0];
    echo '<div class="winner"><div>🏆 Rekomendasi Utama</div><h2>' . h($m['nama']) . '</h2><div>Nilai preferensi Vi = ' . number_format($m['v'], 3, '.', '') . '</div></div>';
    echo '<div class="card">'; rank_tbl($r); echo '</div>';
    echo '<div class="card"><h3>Interpretasi</h3><p>Berdasarkan perhitungan SAW, <b>' . h($m['nama']) . '</b> memperoleh nilai tertinggi '
        . number_format($m['v'], 3, '.', '') . ' dan direkomendasikan sebagai platform belajar coding untuk pemula. Sistem ini hanya memberikan rekomendasi; keputusan akhir tetap berada di tangan pengguna.</p></div>';
    disc();
    echo '<button class="btn np" onclick="window.print()">🖨️ Cetak / Export PDF</button>'; break;

case 'simulasi':
    $D = ['alt' => array_column($alt, 'nama'),
          'krit' => array_map(fn($k) => ['kode' => $k['kode'], 'jenis' => $k['jenis'], 'w' => $w[$k['id']]], $krit),
          'X' => array_map(fn($a) => array_map(fn($k) => $X[$a['id']][$k['id']], $krit), $alt)];
    ?>
    <div class="card"><p>Geser slider untuk mengubah bobot. Bobot otomatis dinormalisasi hingga total = 100%.</p><div id="sl"></div></div>
    <div class="grid2"><div class="card"><h3>Ranking Bobot Asli</h3><div id="o" class="tw"></div></div>
    <div class="card"><h3>Ranking Bobot Kustom</h3><div id="c" class="tw"></div></div></div>
    <?php disc(); ?>
    <script>
    const D = <?= json_encode($D) ?>;
    const rd = v => Math.round(v * 1000) / 1000;
    const hit = w => {
        const s = w.reduce((a, b) => a + b, 0) || 1; w = w.map(x => x / s);
        const col = j => D.X.map(r => r[j]);
        const mx = D.krit.map((_, j) => Math.max(...col(j))), mn = D.krit.map((_, j) => Math.min(...col(j)));
        return D.alt.map((n, i) => ({n, v: rd(D.krit.reduce((t, k, j) =>
            t + w[j] * rd(k.jenis == 'benefit' ? D.X[i][j] / mx[j] : mn[j] / D.X[i][j]), 0))})).sort((a, b) => b.v - a.v);
    };
    const tb = r => '<table><tr><th>#</th><th>Platform</th><th>Vi</th></tr>' + r.map((x, i) =>
        `<tr class="${i ? '' : 'win'}"><td>${i + 1}</td><td>${x.n}</td><td>${x.v.toFixed(3)}</td></tr>`).join('') + '</table>';
    const S = document.getElementById('sl');
    S.innerHTML = D.krit.map((k, j) => `<label>${k.kode} (${k.jenis}) <b id="l${j}"></b>
        <input type="range" min="0" max="100" step="0.01" value="${k.w * 100}" id="s${j}"></label>`).join('');
    function up() {
        const w = D.krit.map((_, j) => +document.getElementById('s' + j).value), s = w.reduce((a, b) => a + b, 0) || 1;
        w.forEach((x, j) => document.getElementById('l' + j).textContent = (x / s * 100).toFixed(1) + '%');
        o.innerHTML = tb(hit(D.krit.map(k => k.w))); c.innerHTML = tb(hit(w));
    }
    S.oninput = up; up();
    </script>
    <?php break;

default:
    echo '<div class="card"><h3>Apa itu SPK?</h3><p>Sistem Pendukung Keputusan (SPK) membantu memilih alternatif terbaik berdasarkan beberapa kriteria. Aplikasi ini memakai metode <b>Simple Additive Weighting (SAW)</b> untuk memilih platform belajar coding bagi pemula.</p>
    <h3>Tujuan</h3><p>Merekomendasikan platform belajar coding paling sesuai dengan 5 kriteria: biaya, kelengkapan materi, kemudahan penggunaan, kualitas pembelajaran, dan latihan praktik.</p>
    <h3>Decision Maker</h3><p>Pemula, mahasiswa PTI semester awal, dan siswa TI.</p></div>';
    echo '<p class="disc"><b>Hasil adalah rekomendasi; keputusan akhir ada di tangan pengguna.</b></p>
    <a class="btn" href="index.php?p=hasil">Lihat Hasil Rekomendasi</a> <a class="btn" href="index.php?p=saw">Lihat Proses SAW</a>';
}
foot();
