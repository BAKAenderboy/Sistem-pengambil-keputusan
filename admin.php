<?php
require 'includes/config.php';
if (isset($_GET['out'])) { session_destroy(); header('Location: admin.php'); exit; }
if (isset($_POST['pass']) && $_POST['pass'] === ADMIN_PASS) $_SESSION['adm'] = 1;
if (empty($_SESSION['adm'])) {
    head('Login Admin');
    echo '<form method="post" class="card"><label>Password admin<input type="password" name="pass" required></label>'
       . (isset($_POST['pass']) ? '<p class="bad">Password salah</p>' : '') . '<button class="btn">Masuk</button></form>';
    foot(); exit;
}
$p = $_GET['p'] ?? 'dash'; $a = $_POST['aksi'] ?? ''; $msg = '';

function delf($aksi, $id) {
    return '<form method="post" style="display:inline"><input type="hidden" name="aksi" value="' . $aksi . '"><input type="hidden" name="id" value="' . $id
         . '"><button class="btn red" onclick="return confirm(\'Hapus data ini?\')">Hapus</button></form>';
}
function find($rows, $id) { foreach ($rows as $x) if ($x['id'] == $id) return $x; return null; }

if ($a == 'alt') {
    $id = (int)$_POST['id'];
    if ($id) q("UPDATE alternatif SET kode=?,nama=?,deskripsi=? WHERE id=?", 'sssi', $_POST['kode'], $_POST['nama'], $_POST['deskripsi'], $id);
    else {
        q("INSERT INTO alternatif(kode,nama,deskripsi) VALUES(?,?,?)", 'sss', $_POST['kode'], $_POST['nama'], $_POST['deskripsi']);
        $n = $db->insert_id; if ($n) $db->query("INSERT INTO nilai_alternatif(alternatif_id,kriteria_id,nilai) SELECT $n,id,1 FROM kriteria");
    }
}
if ($a == 'krit') {
    $id = (int)$_POST['id'];
    if ($id) q("UPDATE kriteria SET kode=?,nama=?,jenis=?,definisi=? WHERE id=?", 'ssssi', $_POST['kode'], $_POST['nama'], $_POST['jenis'], $_POST['definisi'], $id);
    else {
        q("INSERT INTO kriteria(kode,nama,jenis,definisi) VALUES(?,?,?,?)", 'ssss', $_POST['kode'], $_POST['nama'], $_POST['jenis'], $_POST['definisi']);
        $n = $db->insert_id;
        if ($n) { $db->query("INSERT INTO bobot(kriteria_id,nilai) VALUES($n,0)"); $db->query("INSERT INTO nilai_alternatif(alternatif_id,kriteria_id,nilai) SELECT id,$n,1 FROM alternatif"); }
    }
}
if ($a == 'del_alt') q("DELETE FROM alternatif WHERE id=?", 'i', (int)$_POST['id']);
if ($a == 'del_krit') q("DELETE FROM kriteria WHERE id=?", 'i', (int)$_POST['id']);
if ($a == 'bobot') foreach ($_POST['w'] as $k => $v) q("UPDATE bobot SET nilai=? WHERE kriteria_id=?", 'di', (float)$v, (int)$k);
if ($a == 'nilai') foreach ($_POST['n'] as $i => $row) foreach ($row as $k => $v)
    q("UPDATE nilai_alternatif SET nilai=? WHERE alternatif_id=? AND kriteria_id=?", 'dii', max(1, min(5, (float)$v)), (int)$i, (int)$k);

[$alt, $krit, $w, $X] = data_saw();
$valid = bobot_valid($w);
if ($a == 'bobot' && !$valid) $msg = '<p class="bad">⚠ Total bobot = ' . round(array_sum($w), 4) . ' (harus 1.000)</p>';

head('Panel Admin');
echo '<div class="card np"><a href="?p=dash">Dashboard</a> | <a href="?p=alt">Alternatif</a> | <a href="?p=krit">Kriteria</a> | <a href="?p=bobot">Bobot</a> | <a href="?p=nilai">Nilai</a> | <a href="?p=hitung">Hitung SAW</a> | <a href="?out=1">Logout</a></div>' . $msg;

switch ($p) {
case 'alt':
    $e = find($alt, $_GET['e'] ?? 0) ?: ['id' => 0, 'kode' => '', 'nama' => '', 'deskripsi' => ''];
    echo '<div class="card"><form method="post"><input type="hidden" name="aksi" value="alt"><input type="hidden" name="id" value="' . $e['id']
       . '"><label>Kode<input name="kode" value="' . h($e['kode']) . '" required></label><label>Nama<input name="nama" value="' . h($e['nama'])
       . '" required></label><label>Deskripsi<textarea name="deskripsi">' . h($e['deskripsi']) . '</textarea></label><button class="btn">Simpan</button></form></div><div class="card tw"><table><tr><th>Kode</th><th>Nama</th><th></th></tr>';
    foreach ($alt as $x) echo '<tr><td>' . $x['kode'] . '</td><td>' . h($x['nama']) . '</td><td><a class="btn" href="?p=alt&e=' . $x['id'] . '">Edit</a> ' . delf('del_alt', $x['id']) . '</td></tr>';
    echo '</table></div>'; break;

case 'krit':
    $e = find($krit, $_GET['e'] ?? 0) ?: ['id' => 0, 'kode' => '', 'nama' => '', 'jenis' => 'benefit', 'definisi' => ''];
    echo '<div class="card"><form method="post"><input type="hidden" name="aksi" value="krit"><input type="hidden" name="id" value="' . $e['id']
       . '"><label>Kode<input name="kode" value="' . h($e['kode']) . '" required></label><label>Nama<input name="nama" value="' . h($e['nama'])
       . '" required></label><label>Jenis<select name="jenis"><option' . ($e['jenis'] == 'benefit' ? ' selected' : '') . '>benefit</option><option' . ($e['jenis'] == 'cost' ? ' selected' : '')
       . '>cost</option></select></label><label>Definisi<textarea name="definisi">' . h($e['definisi']) . '</textarea></label><button class="btn">Simpan</button></form></div><div class="card tw"><table><tr><th>Kode</th><th>Nama</th><th>Jenis</th><th></th></tr>';
    foreach ($krit as $x) echo '<tr><td>' . $x['kode'] . '</td><td>' . h($x['nama']) . '</td><td>' . $x['jenis'] . '</td><td><a class="btn" href="?p=krit&e=' . $x['id'] . '">Edit</a> ' . delf('del_krit', $x['id']) . '</td></tr>';
    echo '</table></div>'; break;

case 'bobot':
    echo '<form method="post" class="card"><input type="hidden" name="aksi" value="bobot"><p>Sumber bobot awal: kuesioner 37 responden.</p><div class="tw"><table>';
    foreach ($krit as $k) echo '<tr><td>' . $k['kode'] . ' ' . h($k['nama']) . '</td><td><input type="number" step="0.0001" min="0" max="1" name="w[' . $k['id'] . ']" value="' . $w[$k['id']] . '" class="wi"></td></tr>';
    echo '</table></div><p>Total: <b id="tot"></b> <span id="st"></span></p><button class="btn">Simpan</button></form>
    <script>const f=()=>{let t=0;document.querySelectorAll(".wi").forEach(i=>t+=+i.value);tot.textContent=t.toFixed(4);
    st.innerHTML=Math.abs(t-1)<0.0005?"<span class=ok>✔ Valid</span>":"<span class=bad>⚠ Total harus = 1.000</span>"};document.addEventListener("input",f);f();</script>'; break;

case 'nilai':
    echo '<span class="sim">DATA SIMULASI</span><form method="post" class="card"><input type="hidden" name="aksi" value="nilai"><div class="tw"><table><tr><th>Alternatif</th>';
    foreach ($krit as $k) echo '<th>' . $k['kode'] . '</th>';
    echo '</tr>';
    foreach ($alt as $x) { echo '<tr><td>' . $x['kode'] . ' ' . h($x['nama']) . '</td>';
        foreach ($krit as $k) echo '<td><input type="number" min="1" max="5" step="1" name="n[' . $x['id'] . '][' . $k['id'] . ']" value="' . $X[$x['id']][$k['id']] . '"></td>';
        echo '</tr>'; }
    echo '</table></div><button class="btn">Simpan Nilai</button></form>'; break;

case 'hitung':
    echo '<form method="post" class="card"><input type="hidden" name="aksi" value="hitung"><button class="btn">▶ Jalankan Perhitungan SAW</button></form>';
    if (!$valid) echo '<p class="bad">⚠ Total bobot tidak sama dengan 1.000. Perbaiki di menu Bobot.</p>';
    elseif ($a == 'hitung') {
        $r = saw_hitung($alt, $krit, $w, $X);
        $db->query('DELETE FROM hasil_saw');
        foreach ($r['ranking'] as $x) q("INSERT INTO hasil_saw(alternatif_id,nilai_v,peringkat) VALUES(?,?,?)", 'idi', $x['id'], $x['v'], $x['rank']);
        echo '<p class="ok">✔ Hasil disimpan ke tabel hasil_saw.</p>'; render_saw($alt, $krit, $w, $X, $r);
    } break;

default:
    echo '<div class="grid2"><div class="card"><h3>' . count($alt) . '</h3>Alternatif</div><div class="card"><h3>' . count($krit) . '</h3>Kriteria</div></div>
    <div class="card">Status bobot: ' . ($valid ? '<span class="ok">✔ Valid (total 1.000)</span>' : '<span class="bad">⚠ Tidak valid (total ' . round(array_sum($w), 4) . ')</span>') . '</div>';
}
foot();
