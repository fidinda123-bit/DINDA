
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../config/fuzzy.php";

// ==========================================
// 1. PEMERIKSAAN LOGIN ADMIN
// ==========================================

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

// ==========================================
// 2. TOKEN KEAMANAN
// ==========================================

if (empty($_SESSION['csrf_prioritas'])) {
    $_SESSION['csrf_prioritas'] = bin2hex(random_bytes(32));
}

$pesan = "";
$jenis_pesan = "";

// ==========================================
// 3. PROSES HITUNG PRIORITAS PESANAN
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    $order_id = filter_input(
        INPUT_POST,
        'order_id',
        FILTER_VALIDATE_INT
    );

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_prioritas'], $token)
    ) {
        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $jenis_pesan = "error";

    } elseif (!$order_id || $order_id < 1) {
        $pesan = "ID pesanan tidak valid.";
        $jenis_pesan = "error";

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id, tingkat_urgensi, skor_urgensi, jumlah_salin
             FROM orders
             WHERE id = ?"
        );

        if (!$stmt) {

            $pesan = "Gagal menyiapkan data pesanan: " . mysqli_error($conn);
            $jenis_pesan = "error";

        } else {

            mysqli_stmt_bind_param($stmt, "i", $order_id);
            mysqli_stmt_execute($stmt);

            $result_order = mysqli_stmt_get_result($stmt);
            $pesanan = mysqli_fetch_assoc($result_order);

            mysqli_stmt_close($stmt);

            if (!$pesanan) {

                $pesan = "Data pesanan tidak ditemukan.";
                $jenis_pesan = "error";

            } else {

                try {

                    // Menggunakan skor numerik jika tersedia.
                    // Jika pesanan lama, konversi kategori menjadi skor.
                    $skor = $pesanan['skor_urgensi'] !== null
                        ? (float) $pesanan['skor_urgensi']
                        : dindaKonversiUrgensi($pesanan['tingkat_urgensi']);

                    // Perhitungan Fuzzy Mamdani
                    $hasil = dindaHitungPrioritas(
                        $skor,
                        (int) $pesanan['jumlah_salin']
                    );

                    $nilai = $hasil['nilai'];
                    $kategori = $hasil['kategori'];

                    // Memeriksa hasil fuzzy sebelumnya
                    $stmt = mysqli_prepare(
                        $conn,
                        "SELECT id
                         FROM fuzzy_results
                         WHERE order_id = ?
                         ORDER BY id DESC
                         LIMIT 1"
                    );

                    if (!$stmt) {
                        throw new RuntimeException(
                            "Gagal memeriksa hasil sebelumnya: " . mysqli_error($conn)
                        );
                    }

                    mysqli_stmt_bind_param($stmt, "i", $order_id);
                    mysqli_stmt_execute($stmt);

                    $result_lama = mysqli_stmt_get_result($stmt);
                    $hasil_lama = mysqli_fetch_assoc($result_lama);

                    mysqli_stmt_close($stmt);

                    // Jika sudah ada hasil, perbarui.
                    if ($hasil_lama) {

                        $hasil_id = (int) $hasil_lama['id'];

                        $stmt = mysqli_prepare(
                            $conn,
                            "UPDATE fuzzy_results
                             SET nilai_prioritas = ?,
                                 kategori_prioritas = ?,
                                 calculated_at = CURRENT_TIMESTAMP
                             WHERE id = ?"
                        );

                        if (!$stmt) {
                            throw new RuntimeException(
                                "Gagal menyiapkan pembaruan hasil: " . mysqli_error($conn)
                            );
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            "dsi",
                            $nilai,
                            $kategori,
                            $hasil_id
                        );

                    } else {

                        // Jika belum ada hasil, simpan hasil baru.
                        $stmt = mysqli_prepare(
                            $conn,
                            "INSERT INTO fuzzy_results
                             (order_id, nilai_prioritas, kategori_prioritas)
                             VALUES (?, ?, ?)"
                        );

                        if (!$stmt) {
                            throw new RuntimeException(
                                "Gagal menyiapkan penyimpanan hasil: " . mysqli_error($conn)
                            );
                        }

                        mysqli_stmt_bind_param(
                            $stmt,
                            "ids",
                            $order_id,
                            $nilai,
                            $kategori
                        );
                    }

                    if (!mysqli_stmt_execute($stmt)) {

                        $error = mysqli_stmt_error($stmt);
                        mysqli_stmt_close($stmt);

                        throw new RuntimeException(
                            "Gagal menyimpan hasil fuzzy: " . $error
                        );
                    }

                    mysqli_stmt_close($stmt);

                    header("Location: prioritas.php?pesan=berhasil");
                    exit;

                } catch (Throwable $ex) {

                    $pesan = "Perhitungan gagal: " . $ex->getMessage();
                    $jenis_pesan = "error";
                }
            }
        }
    }
}

// ==========================================
// 4. PESAN SETELAH BERHASIL MENGHITUNG
// ==========================================

if (
    isset($_GET['pesan']) &&
    $_GET['pesan'] === 'berhasil'
) {
    $pesan = "Perhitungan fuzzy berhasil disimpan.";
    $jenis_pesan = "success";
}

// ==========================================
// 5. MENGAMBIL DATA PESANAN DAN HASIL FUZZY
// ==========================================

$query = "
    SELECT
        o.id,
        o.nomor_pesanan,
        o.nama_dokumen,
        o.tingkat_urgensi,
        o.skor_urgensi,
        o.jumlah_salin,
        o.status,
        o.created_at,
        fr.nilai_prioritas,
        fr.kategori_prioritas,
        fr.calculated_at
    FROM orders o
    LEFT JOIN (
        SELECT f.*
        FROM fuzzy_results f
        INNER JOIN (
            SELECT
                order_id,
                MAX(id) AS id_terbaru
            FROM fuzzy_results
            GROUP BY order_id
        ) terbaru
            ON f.id = terbaru.id_terbaru
    ) fr
        ON o.id = fr.order_id
    ORDER BY
        CASE
            WHEN fr.nilai_prioritas IS NULL THEN 1
            ELSE 0
        END,
        fr.nilai_prioritas DESC,
        o.created_at ASC
";

$result_pesanan = mysqli_query($conn, $query);

if (!$result_pesanan) {
    die("Gagal mengambil data pesanan: " . mysqli_error($conn));
}

$daftar_pesanan = [];

while ($row = mysqli_fetch_assoc($result_pesanan)) {
    $daftar_pesanan[] = $row;
}

// ==========================================
// 6. MENGHITUNG STATISTIK PRIORITAS
// ==========================================

$total_pesanan = count($daftar_pesanan);

$total_terhitung = 0;
$total_belum = 0;

$jumlah_kategori = [
    'rendah' => 0,
    'sedang' => 0,
    'tinggi' => 0
];

$total_nilai = 0;

foreach ($daftar_pesanan as $row) {

    if ($row['nilai_prioritas'] !== null) {

        $total_terhitung++;

        $nilai = (float) $row['nilai_prioritas'];
        $total_nilai += $nilai;

        $kategori = strtolower(
            $row['kategori_prioritas'] ?? ''
        );

        if (isset($jumlah_kategori[$kategori])) {
            $jumlah_kategori[$kategori]++;
        }

    } else {

        $total_belum++;
    }
}

$rata_rata = $total_terhitung > 0
    ? $total_nilai / $total_terhitung
    : 0;

// ==========================================
// 7. MENYIAPKAN DATA DIAGRAM DONAT
// ==========================================

$warna_kategori = [
    'rendah' => '#3986d4',
    'sedang' => '#e6a23c',
    'tinggi' => '#20a477'
];

$bagian_donut = [];
$posisi_awal = 0;

if ($total_terhitung > 0) {

    foreach ($jumlah_kategori as $kategori => $jumlah) {

        if ($jumlah <= 0) {
            continue;
        }

        $persentase = ($jumlah / $total_terhitung) * 100;
        $posisi_akhir = $posisi_awal + $persentase;

        $warna = $warna_kategori[$kategori];

        $bagian_donut[] =
            $warna . " " .
            $posisi_awal . "% " .
            $posisi_akhir . "%";

        $posisi_awal = $posisi_akhir;
    }

    $gradient_donut = implode(", ", $bagian_donut);

} else {

    $gradient_donut = "#e5e7eb 0% 100%";
}

// ==========================================
// 8. FUNGSI BANTU TAMPILAN
// ==========================================

function e($data)
{
    return htmlspecialchars(
        (string) ($data ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

function formatStatus($status)
{
    $daftar = [
        'menunggu' => 'Menunggu',
        'diproses' => 'Sedang Diproses',
        'siap_diambil' => 'Siap Diambil',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak'
    ];

    return $daftar[$status] ?? ucfirst($status);
}

function formatKategori($kategori)
{
    $daftar = [
        'rendah' => 'Rendah',
        'sedang' => 'Sedang',
        'tinggi' => 'Tinggi'
    ];

    return $daftar[$kategori] ?? 'Belum Ada';
}

function penjelasanPrioritas($kategori, $nilai)
{
    if ($kategori === 'tinggi') {

        return "Pesanan ini memiliki tingkat prioritas tinggi "
            . "dengan nilai " . number_format($nilai, 2, ',', '.')
            . "%. Pesanan dapat dipertimbangkan untuk didahulukan "
            . "dalam proses pencetakan.";

    } elseif ($kategori === 'sedang') {

        return "Pesanan ini memiliki tingkat prioritas sedang "
            . "dengan nilai " . number_format($nilai, 2, ',', '.')
            . "%. Pesanan dapat diproses setelah pesanan yang "
            . "memiliki tingkat prioritas lebih tinggi.";

    } else {

        return "Pesanan ini memiliki tingkat prioritas rendah "
            . "dengan nilai " . number_format($nilai, 2, ',', '.')
            . "%. Pesanan dapat dijadwalkan setelah pesanan "
            . "dengan prioritas sedang dan tinggi.";
    }
}

function warnaKategori($kategori)
{
    $warna = [
        'rendah' => 'rendah',
        'sedang' => 'sedang',
        'tinggi' => 'tinggi'
    ];

    return $warna[$kategori] ?? 'belum';
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Prioritas Fuzzy - DINDA</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #303846;
        }

        .container {
            max-width: 1250px;
            margin: 30px auto;
            padding: 20px;
        }

        .judul {
            color: #263b5e;
            margin: 0 0 8px;
            font-size: 26px;
        }

        .deskripsi {
            color: #788395;
            margin: 0 0 25px;
            line-height: 1.6;
        }

        .pesan {
            padding: 14px 18px;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .section {
            margin-bottom: 25px;
        }

        .section-title {
            color: #263b5e;
            margin: 0 0 15px;
            font-size: 19px;
        }

        .section-description {
            color: #7b8494;
            font-size: 13px;
            margin: -7px 0 18px;
            line-height: 1.6;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 22px;
            box-shadow: 0 3px 14px rgba(0,0,0,0.045);
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 14px rgba(0,0,0,0.045);
            border-left: 4px solid #2563eb;
        }

        .summary-card.blue {
            border-left-color: #3986d4;
        }

        .summary-card.orange {
            border-left-color: #e6a23c;
        }

        .summary-card.green {
            border-left-color: #20a477;
        }

        .summary-card.gray {
            border-left-color: #94a3b8;
        }

        .summary-label {
            color: #788395;
            font-size: 12px;
            margin-bottom: 10px;
        }

        .summary-number {
            color: #263b5e;
            font-size: 25px;
            font-weight: bold;
        }

        .summary-note {
            margin-top: 7px;
            font-size: 11px;
            color: #929baa;
        }

        .analysis-grid {
            display: grid;
            grid-template-columns: 1fr 1.4fr;
            gap: 20px;
            align-items: stretch;
        }

        .donut-area {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 25px;
            flex-wrap: wrap;
            padding: 15px 0;
        }

        .donut {
            width: 190px;
            height: 190px;
            border-radius: 50%;
            background: conic-gradient(
                <?= e($gradient_donut) ?>
            );
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .donut-center {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: white;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .donut-number {
            color: #263b5e;
            font-size: 29px;
            font-weight: bold;
        }

        .donut-label {
            font-size: 11px;
            color: #8993a3;
            margin-top: 4px;
        }

        .legend {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 9px;
            font-size: 13px;
            color: #566174;
        }

        .legend-color {
            width: 12px;
            height: 12px;
            border-radius: 4px;
            flex-shrink: 0;
        }

        .legend-value {
            margin-left: auto;
            font-weight: bold;
            color: #263b5e;
        }

        .chart-note {
            color: #8490a0;
            font-size: 12px;
            line-height: 1.6;
            margin-top: 15px;
        }

        .bar-list {
            display: flex;
            flex-direction: column;
            gap: 19px;
        }

        .bar-item {
            width: 100%;
        }

        .bar-heading {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 8px;
            font-size: 12px;
        }

        .bar-name {
            color: #4b5563;
            font-weight: bold;
            overflow-wrap: anywhere;
        }

        .bar-value {
            color: #263b5e;
            font-weight: bold;
            white-space: nowrap;
        }

        .bar-track {
            height: 13px;
            width: 100%;
            background: #edf0f4;
            border-radius: 20px;
            overflow: hidden;
        }

        .bar-fill {
            height: 100%;
            border-radius: 20px;
            min-width: 0;
            transition: width 0.4s ease;
        }

        .bar-fill.rendah {
            background: #3986d4;
        }

        .bar-fill.sedang {
            background: #e6a23c;
        }

        .bar-fill.tinggi {
            background: #20a477;
        }

        .bar-category {
            margin-top: 6px;
            font-size: 11px;
            color: #8993a3;
        }

        .empty-chart {
            padding: 35px 10px;
            text-align: center;
            color: #929baa;
            font-size: 13px;
        }

        .explanation-list {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }

        .explanation-card {
            border: 1px solid #e8edf3;
            padding: 17px;
            border-radius: 10px;
            background: #fff;
        }

        .explanation-title {
            font-weight: bold;
            font-size: 14px;
            margin-bottom: 9px;
        }

        .explanation-card p {
            color: #758092;
            font-size: 12px;
            line-height: 1.7;
            margin: 0;
        }

        .text-rendah {
            color: #3986d4;
        }

        .text-sedang {
            color: #d18b22;
        }

        .text-tinggi {
            color: #20a477;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        th, td {
            padding: 14px 12px;
            border-bottom: 1px solid #edf0f4;
            text-align: left;
            font-size: 12px;
            vertical-align: middle;
        }

        th {
            background: #f7f9fc;
            color: #344767;
            font-size: 12px;
        }

        td {
            color: #596579;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: capitalize;
            white-space: nowrap;
        }

        .badge.rendah {
            background: #e0efff;
            color: #2465a6;
        }

        .badge.sedang {
            background: #fff1d6;
            color: #a36a13;
        }

        .badge.tinggi {
            background: #d9f5e9;
            color: #147a56;
        }

        .badge.belum {
            background: #f1f3f5;
            color: #788395;
        }

        .nilai-fuzzy {
            font-weight: bold;
            color: #263b5e;
            white-space: nowrap;
        }

        .progress-cell {
            min-width: 150px;
        }

        .progress-track {
            width: 100%;
            height: 9px;
            background: #edf0f4;
            border-radius: 20px;
            overflow: hidden;
            margin-top: 5px;
        }

        .progress-fill {
            height: 100%;
            border-radius: 20px;
        }

        .penjelasan-cell {
            min-width: 240px;
            line-height: 1.6;
        }

        .belum {
            color: #9ca3af;
            font-style: italic;
        }

        .btn-hitung {
            padding: 9px 13px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 11px;
            font-weight: bold;
            white-space: nowrap;
        }

        .btn-hitung:hover {
            background: #1d4ed8;
        }

        .status {
            text-transform: capitalize;
        }

        .info-box {
            background: #f7f9fc;
            border: 1px solid #e8edf3;
            border-radius: 9px;
            padding: 17px;
            color: #687487;
            font-size: 12px;
            line-height: 1.8;
        }

        .info-box strong {
            color: #344767;
        }

        @media (max-width: 900px) {
            .summary-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .analysis-grid {
                grid-template-columns: 1fr;
            }

            .explanation-list {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 550px) {
            .container {
                margin: 15px auto;
                padding: 12px;
            }

            .summary-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .summary-card {
                padding: 14px;
            }

            .summary-number {
                font-size: 21px;
            }

            .donut {
                width: 160px;
                height: 160px;
            }

            .donut-center {
                width: 105px;
                height: 105px;
            }
        }

    </style>

</head>

<body>

<?php include __DIR__ . "/includes/navbar.php"; ?>

<main class="container">

    <h2 class="judul">Manajemen Prioritas Fuzzy</h2>

    <p class="deskripsi">
        Analisis tingkat prioritas pencetakan dokumen menggunakan
        metode Fuzzy Mamdani.
    </p>

    <?php if ($pesan !== ''): ?>
        <div class="pesan <?= e($jenis_pesan) ?>">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <section class="summary-grid">

        <div class="summary-card blue">
            <div class="summary-label">Total Pesanan</div>
            <div class="summary-number"><?= $total_pesanan ?></div>
            <div class="summary-note">Seluruh pesanan yang tercatat</div>
        </div>

        <div class="summary-card green">
            <div class="summary-label">Sudah Dihitung</div>
            <div class="summary-number"><?= $total_terhitung ?></div>
            <div class="summary-note">Pesanan dengan hasil fuzzy</div>
        </div>

        <div class="summary-card gray">
            <div class="summary-label">Belum Dihitung</div>
            <div class="summary-number"><?= $total_belum ?></div>
            <div class="summary-note">Menunggu perhitungan prioritas</div>
        </div>

        <div class="summary-card orange">
            <div class="summary-label">Rata-rata Prioritas</div>
            <div class="summary-number">
                <?= number_format($rata_rata, 2, ',', '.') ?>%
            </div>
            <div class="summary-note">Rata-rata nilai hasil fuzzy</div>
        </div>

    </section>

    <section class="section">

        <h3 class="section-title">Visualisasi Hasil Prioritas</h3>

        <p class="section-description">
            Diagram berikut memperlihatkan komposisi kategori
            prioritas dan perbandingan nilai setiap pesanan.
        </p>

        <div class="analysis-grid">

            <div class="card">

                <h3 class="section-title">Komposisi Prioritas</h3>

                <p class="section-description">
                    Persentase jumlah pesanan berdasarkan kategori prioritas.
                </p>

                <div class="donut-area">

                    <div
                        class="donut"
                        role="img"
                        aria-label="Diagram komposisi kategori prioritas"
                    >
                        <div class="donut-center">
                            <div class="donut-number">
                                <?= $total_terhitung ?>
                            </div>
                            <div class="donut-label">Pesanan dihitung</div>
                        </div>
                    </div>

                    <div class="legend">

                        <div class="legend-item">
                            <span class="legend-color" style="background:#3986d4;"></span>
                            Rendah
                            <span class="legend-value">
                                <?= $jumlah_kategori['rendah'] ?>
                            </span>
                        </div>

                        <div class="legend-item">
                            <span class="legend-color" style="background:#e6a23c;"></span>
                            Sedang
                            <span class="legend-value">
                                <?= $jumlah_kategori['sedang'] ?>
                            </span>
                        </div>

                        <div class="legend-item">
                            <span class="legend-color" style="background:#20a477;"></span>
                            Tinggi
                            <span class="legend-value">
                                <?= $jumlah_kategori['tinggi'] ?>
                            </span>
                        </div>

                    </div>

                </div>

                <p class="chart-note">
                    Diagram menunjukkan perbandingan jumlah pesanan
                    pada setiap kategori dari pesanan yang sudah dihitung.
                </p>

            </div>

            <div class="card">

                <h3 class="section-title">Nilai Prioritas Setiap Pesanan</h3>

                <p class="section-description">
                    Semakin panjang batang diagram, semakin tinggi
                    nilai prioritas hasil perhitungan.
                </p>

                <?php if ($total_terhitung > 0): ?>

                    <div class="bar-list">

                        <?php foreach ($daftar_pesanan as $row): ?>

                            <?php if ($row['nilai_prioritas'] !== null): ?>

                                <?php
                                    $nilai = (float) $row['nilai_prioritas'];

                                    $kategori = strtolower(
                                        $row['kategori_prioritas'] ?? 'rendah'
                                    );

                                    $kategori_css = warnaKategori($kategori);

                                    $lebar = max(0, min(100, $nilai));
                                ?>

                                <div class="bar-item">

                                    <div class="bar-heading">
                                        <span class="bar-name">
                                            <?= e($row['nomor_pesanan']) ?>
                                        </span>

                                        <span class="bar-value">
                                            <?= number_format($nilai, 2, ',', '.') ?>%
                                        </span>
                                    </div>

                                    <div class="bar-track">
                                        <div
                                            class="bar-fill <?= e($kategori_css) ?>"
                                            style="width:<?= $lebar ?>%;"
                                        ></div>
                                    </div>

                                    <div class="bar-category">
                                        Prioritas <?= e(formatKategori($kategori)) ?>
                                    </div>

                                </div>

                            <?php endif; ?>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <div class="empty-chart">
                        Belum ada hasil perhitungan untuk ditampilkan.
                        Silakan hitung prioritas pesanan terlebih dahulu.
                    </div>

                <?php endif; ?>

            </div>

        </div>

    </section>

    <section class="section">

        <h3 class="section-title">Penjelasan Kategori Prioritas</h3>

        <p class="section-description">
            Kategori digunakan untuk membantu administrator
            memahami hasil perhitungan sistem fuzzy.
        </p>

        <div class="explanation-list">

            <div class="explanation-card">
                <div class="explanation-title text-rendah">
                    Prioritas Rendah
                </div>
                <p>
                    Pesanan memiliki nilai prioritas yang relatif rendah.
                    Pesanan dapat dijadwalkan setelah pesanan dengan
                    prioritas yang lebih tinggi.
                </p>
            </div>

            <div class="explanation-card">
                <div class="explanation-title text-sedang">
                    Prioritas Sedang
                </div>
                <p>
                    Pesanan memiliki tingkat kepentingan menengah.
                    Pesanan dapat diproses setelah mempertimbangkan
                    pesanan yang memiliki prioritas lebih tinggi.
                </p>
            </div>

            <div class="explanation-card">
                <div class="explanation-title text-tinggi">
                    Prioritas Tinggi
                </div>
                <p>
                    Pesanan memiliki tingkat prioritas tinggi dan
                    dapat dipertimbangkan untuk didahulukan dalam
                    proses pencetakan.
                </p>
            </div>

        </div>

    </section>

    <section class="section">

        <div class="card">

            <h3 class="section-title">Informasi Sistem Fuzzy</h3>

            <div class="info-box">

                <strong>Metode:</strong> Fuzzy Mamdani<br>

                <strong>Variabel input:</strong>
                Tingkat Urgensi (skor 0-10) dan Jumlah Salinan (1-100).<br>

                <strong>Variabel output:</strong>
                Prioritas Pencetakan (0-100).<br>

                <strong>Inferensi:</strong>
                MIN untuk implikasi dan MAX untuk agregasi.<br>

                <strong>Defuzzifikasi:</strong> Centroid.<br>

                <strong>Basis aturan:</strong> 9 aturan IF–THEN.

            </div>

        </div>

    </section>

    <section class="section">

        <div class="card">

            <h3 class="section-title">
                Daftar Pesanan dan Hasil Prioritas
            </h3>

            <p class="section-description">
                Administrator dapat melihat nilai, diagram,
                kategori, serta penjelasan hasil setiap pesanan.
            </p>

            <div class="table-wrapper">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nomor Pesanan</th>
                            <th>Nama Dokumen</th>
                            <th>Urgensi</th>
                            <th>Jumlah Salinan</th>
                            <th>Status Pesanan</th>
                            <th>Nilai Fuzzy</th>
                            <th>Diagram</th>
                            <th>Kategori</th>
                            <th>Penjelasan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($total_pesanan > 0): ?>

                            <?php $no = 1; ?>

                            <?php foreach ($daftar_pesanan as $row): ?>

                                <?php
                                    $sudah_dihitung =
                                        $row['nilai_prioritas'] !== null;

                                    $nilai = $sudah_dihitung
                                        ? (float) $row['nilai_prioritas']
                                        : 0;

                                    $kategori = strtolower(
                                        $row['kategori_prioritas'] ?? ''
                                    );

                                    $kategori_css = warnaKategori($kategori);

                                    $lebar = max(0, min(100, $nilai));
                                ?>

                                <tr>

                                    <td><?= $no++ ?></td>

                                    <td>
                                        <strong><?= e($row['nomor_pesanan']) ?></strong>
                                    </td>

                                    <td><?= e($row['nama_dokumen']) ?></td>

                                    <td>
                                        <?php if ($row['skor_urgensi'] !== null): ?>
                                            <?= e(
                                                number_format(
                                                    (float) $row['skor_urgensi'],
                                                    1,
                                                    ',',
                                                    '.'
                                                )
                                            ) ?> / 10
                                        <?php else: ?>
                                            <?= e($row['tingkat_urgensi']) ?>
                                        <?php endif; ?>
                                    </td>

                                    <td><?= (int) $row['jumlah_salin'] ?></td>

                                    <td class="status">
                                        <?= e(formatStatus($row['status'])) ?>
                                    </td>

                                    <td>
                                        <?php if ($sudah_dihitung): ?>
                                            <span class="nilai-fuzzy">
                                                <?= number_format($nilai, 4, ',', '.') ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="belum">Belum dihitung</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="progress-cell">

                                        <?php if ($sudah_dihitung): ?>

                                            <strong>
                                                <?= number_format($nilai, 2, ',', '.') ?>%
                                            </strong>

                                            <div class="progress-track">
                                                <div
                                                    class="progress-fill <?= e($kategori_css) ?>"
                                                    style="
                                                        width:<?= $lebar ?>%;
                                                        background:<?= e(
                                                            $kategori_css === 'rendah'
                                                                ? '#3986d4'
                                                                : (
                                                                    $kategori_css === 'sedang'
                                                                        ? '#e6a23c'
                                                                        : '#20a477'
                                                                )
                                                        ) ?>;
                                                    "
                                                ></div>
                                            </div>

                                        <?php else: ?>

                                            <span class="belum">Belum tersedia</span>

                                        <?php endif; ?>

                                    </td>

                                    <td>
                                        <?php if ($sudah_dihitung): ?>
                                            <span class="badge <?= e($kategori_css) ?>">
                                                <?= e(formatKategori($kategori)) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge belum">Belum ada</span>
                                        <?php endif; ?>
                                    </td>

                                    <td class="penjelasan-cell">

                                        <?php if ($sudah_dihitung): ?>

                                            <?= e(
                                                penjelasanPrioritas(
                                                    $kategori,
                                                    $nilai
                                                )
                                            ) ?>

                                        <?php else: ?>

                                            <span class="belum">
                                                Pesanan belum memiliki hasil
                                                perhitungan fuzzy.
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <form method="POST">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION['csrf_prioritas']) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="order_id"
                                                value="<?= (int) $row['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn-hitung"
                                            >
                                                <?= $sudah_dihitung
                                                    ? 'Hitung Ulang'
                                                    : 'Hitung Prioritas'
                                                ?>
                                            </button>

                                        </form>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="11" class="empty-chart">
                                    Belum ada pesanan yang tersedia.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </div>

    </section>

</main>

</body>
</html>
