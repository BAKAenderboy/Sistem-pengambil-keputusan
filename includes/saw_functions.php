<?php
/**
 * Perhitungan SAW.
 * $alt   : [['id'=>1,'kode'=>'A1','nama'=>'Dicoding'], ...]
 * $krit  : [['id'=>1,'kode'=>'C1','jenis'=>'cost'], ...]
 * $w     : [kriteria_id => bobot]
 * $X     : [alternatif_id][kriteria_id] => nilai
 * Return : max, min, R, WR, V, ranking (urut desc)
 */
function saw_hitung(array $alt, array $krit, array $w, array $X): array
{
    $max = $min = [];
    foreach ($krit as $k) {
        $col = array_map(fn($a) => (float)$X[$a['id']][$k['id']], $alt);
        $max[$k['id']] = max($col);
        $min[$k['id']] = min($col);
    }

    $R = $WR = $V = [];
    foreach ($alt as $a) {
        $V[$a['id']] = 0.0;
        foreach ($krit as $k) {
            $x = (float)$X[$a['id']][$k['id']];
            if ($k['jenis'] === 'benefit') {
                $r = $max[$k['id']] > 0 ? $x / $max[$k['id']] : 0;
            } else { // cost
                $r = $x > 0 ? $min[$k['id']] / $x : 0;
            }
            $r = round($r, 3);
            $R[$a['id']][$k['id']]  = $r;
            $WR[$a['id']][$k['id']] = $w[$k['id']] * $r;
            $V[$a['id']] += $WR[$a['id']][$k['id']];
        }
        $V[$a['id']] = round($V[$a['id']], 3);
    }

    $ranking = [];
    foreach ($alt as $a) {
        $ranking[] = ['id' => $a['id'], 'kode' => $a['kode'], 'nama' => $a['nama'], 'v' => $V[$a['id']]];
    }
    usort($ranking, fn($p, $q) => $q['v'] <=> $p['v']);
    foreach ($ranking as $i => &$r) { $r['rank'] = $i + 1; }

    return compact('max', 'min', 'R', 'WR', 'V', 'ranking');
}

function bobot_valid(array $w): bool
{
    return abs(array_sum($w) - 1.0) < 0.0005;
}
