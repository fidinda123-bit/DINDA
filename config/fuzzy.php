<?php
/**
 * DINDA - Sistem Penentuan Prioritas Pencetakan Dokumen
 * Mesin Fuzzy Mamdani (satu-satunya sumber perhitungan fuzzy).
 *
 * Input  : skor urgensi (0-10) dan jumlah salinan (1-100)
 * Output : nilai prioritas (0-100) dan kategori (rendah/sedang/tinggi)
 *
 * Tahapan: fuzzifikasi -> evaluasi aturan (MIN) -> implikasi (MIN)
 *          -> agregasi (MAX) -> defuzzifikasi (centroid)
 */

const DINDA_URGENSI_MIN = 0;
const DINDA_URGENSI_MAX = 10;
const DINDA_SALIN_MIN   = 1;
const DINDA_SALIN_MAX   = 100;

// ==========================================
// 1. FUNGSI KEANGGOTAAN
// ==========================================

// Trapesium (a, b, c, d); bahu kiri jika a == b, bahu kanan jika c == d
function dindaFuzzyTrapesium($x, $a, $b, $c, $d)
{
    if ($x < $a || $x > $d) {
        return 0;
    }

    if ($x >= $b && $x <= $c) {
        return 1;
    }

    if ($x < $b) {
        return ($x - $a) / ($b - $a);
    }

    return ($d - $x) / ($d - $c);
}

// Segitiga (a, b, c)
function dindaFuzzySegitiga($x, $a, $b, $c)
{
    if ($x <= $a || $x >= $c) {
        return 0;
    }

    if ($x == $b) {
        return 1;
    }

    if ($x < $b) {
        return ($x - $a) / ($b - $a);
    }

    return ($c - $x) / ($c - $b);
}

// ==========================================
// 2. HIMPUNAN FUZZY (parameter terpusat)
// ==========================================

// Urgensi, semesta 0-10
function dindaFuzzifikasiUrgensi($u)
{
    return [
        'rendah' => dindaFuzzyTrapesium($u, 0, 0, 2, 5),
        'sedang' => dindaFuzzySegitiga($u, 2, 5, 8),
        'tinggi' => dindaFuzzyTrapesium($u, 5, 8, 10, 10)
    ];
}

// Jumlah salinan, semesta 1-100
function dindaFuzzifikasiSalinan($n)
{
    return [
        'sedikit' => dindaFuzzyTrapesium($n, 1, 1, 10, 40),
        'sedang'  => dindaFuzzySegitiga($n, 20, 50, 80),
        'banyak'  => dindaFuzzyTrapesium($n, 60, 90, 100, 100)
    ];
}

// Prioritas (output), semesta 0-100
function dindaDerajatOutput($x, $kategori)
{
    if ($kategori === 'rendah') {
        return dindaFuzzyTrapesium($x, 0, 0, 20, 50);
    }

    if ($kategori === 'sedang') {
        return dindaFuzzySegitiga($x, 25, 50, 75);
    }

    return dindaFuzzyTrapesium($x, 50, 80, 100, 100);
}

// Pemetaan data lama (kategori) ke skor, hanya untuk pesanan lama
function dindaKonversiUrgensi($tingkat)
{
    $peta = ['rendah' => 2, 'sedang' => 5, 'tinggi' => 9];

    if (!isset($peta[$tingkat])) {
        throw new InvalidArgumentException("Tingkat urgensi tidak valid.");
    }

    return $peta[$tingkat];
}

// ==========================================
// 3. PERHITUNGAN FUZZY MAMDANI
// ==========================================

function dindaHitungPrioritas($skor_urgensi, $jumlah_salin)
{
    // Validasi domain
    if (!is_numeric($skor_urgensi)
        || $skor_urgensi < DINDA_URGENSI_MIN
        || $skor_urgensi > DINDA_URGENSI_MAX) {
        throw new InvalidArgumentException(
            "Skor urgensi harus antara 0 sampai 10."
        );
    }

    if (!is_numeric($jumlah_salin)
        || $jumlah_salin < DINDA_SALIN_MIN
        || $jumlah_salin > DINDA_SALIN_MAX) {
        throw new InvalidArgumentException(
            "Jumlah salinan harus antara 1 sampai 100."
        );
    }

    $u = (float) $skor_urgensi;
    $n = (float) $jumlah_salin;

    // Fuzzifikasi
    $mu_urgensi = dindaFuzzifikasiUrgensi($u);
    $mu_salin   = dindaFuzzifikasiSalinan($n);

    // Basis aturan: [urgensi, salinan, prioritas]
    $aturan = [
        'R1' => ['rendah', 'sedikit', 'rendah'],
        'R2' => ['rendah', 'sedang',  'rendah'],
        'R3' => ['rendah', 'banyak',  'sedang'],
        'R4' => ['sedang', 'sedikit', 'sedang'],
        'R5' => ['sedang', 'sedang',  'sedang'],
        'R6' => ['sedang', 'banyak',  'tinggi'],
        'R7' => ['tinggi', 'sedikit', 'tinggi'],
        'R8' => ['tinggi', 'sedang',  'tinggi'],
        'R9' => ['tinggi', 'banyak',  'tinggi']
    ];

    $agregasi = array_fill(0, 101, 0);
    $aturan_aktif = [];

    foreach ($aturan as $kode => $rule) {

        // Kekuatan aktivasi (operator AND = MIN)
        $alpha = min($mu_urgensi[$rule[0]], $mu_salin[$rule[1]]);

        if ($alpha <= 0) {
            continue;
        }

        $aturan_aktif[$kode] = [
            'urgensi'   => $rule[0],
            'salinan'   => $rule[1],
            'prioritas' => $rule[2],
            'alpha'     => round($alpha, 4)
        ];

        // Implikasi MIN dan agregasi MAX
        for ($x = 0; $x <= 100; $x++) {
            $hasil = min($alpha, dindaDerajatOutput($x, $rule[2]));
            $agregasi[$x] = max($agregasi[$x], $hasil);
        }
    }

    // Defuzzifikasi centroid
    $pembilang = 0;
    $penyebut  = 0;

    foreach ($agregasi as $x => $derajat) {
        $pembilang += $x * $derajat;
        $penyebut  += $derajat;
    }

    if ($penyebut <= 0) {
        throw new RuntimeException(
            "Perhitungan fuzzy tidak menghasilkan nilai."
        );
    }

    $nilai = $pembilang / $penyebut;

    // Kategori = himpunan output dengan derajat keanggotaan terbesar
    $kategori = 'rendah';
    $terbesar = -1;

    foreach (['rendah', 'sedang', 'tinggi'] as $k) {
        $derajat = dindaDerajatOutput($nilai, $k);

        if ($derajat > $terbesar) {
            $terbesar = $derajat;
            $kategori = $k;
        }
    }

    return [
        'nilai'        => round($nilai, 4),
        'kategori'     => $kategori,
        'mu_urgensi'   => array_map(fn($v) => round($v, 4), $mu_urgensi),
        'mu_salin'     => array_map(fn($v) => round($v, 4), $mu_salin),
        'aturan_aktif' => $aturan_aktif
    ];
}