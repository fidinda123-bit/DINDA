
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// ==========================================
// 1. PEMERIKSAAN LOGIN PELANGGAN
// ==========================================

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "pelanggan"
) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

// ==========================================
// 2. MENGAMBIL ID PESANAN
// ==========================================

$order_id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($order_id <= 0) {
    header("Location: pesanan_saya.php");
    exit;
}

// ==========================================
// 3. MENGAMBIL DETAIL PESANAN DAN PELANGGAN
// ==========================================

$query = "
    SELECT
        orders.*,
        users.nama_lengkap,
        users.email,
        users.no_hp,
        users.alamat
    FROM orders
    INNER JOIN users
        ON orders.user_id = users.id
    WHERE orders.id = ?
    AND orders.user_id = ?
    LIMIT 1
";

$stmt = $conn->prepare($query);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();

$result = $stmt->get_result();
$pesanan = $result->fetch_assoc();

$stmt->close();

if (!$pesanan) {
    header("Location: pesanan_saya.php?pesan=tidak_ditemukan");
    exit;
}

// ==========================================
// 4. MENGAMBIL FILE DOKUMEN
// ==========================================

$query_file = "
    SELECT *
    FROM order_files
    WHERE order_id = ?
    ORDER BY id DESC
";

$stmt_file = $conn->prepare($query_file);
$stmt_file->bind_param("i", $order_id);
$stmt_file->execute();

$result_file = $stmt_file->get_result();
$daftar_file = $result_file->fetch_all(MYSQLI_ASSOC);

$stmt_file->close();

// ==========================================
// 5. MENGAMBIL RIWAYAT STATUS PESANAN
// ==========================================

$query_riwayat = "
    SELECT
        order_status_history.*,
        users.nama_lengkap AS nama_admin
    FROM order_status_history
    LEFT JOIN users
        ON order_status_history.admin_id = users.id
    WHERE order_status_history.order_id = ?
    ORDER BY order_status_history.changed_at DESC
";

$stmt_riwayat = $conn->prepare($query_riwayat);
$stmt_riwayat->bind_param("i", $order_id);
$stmt_riwayat->execute();

$result_riwayat = $stmt_riwayat->get_result();
$riwayat = $result_riwayat->fetch_all(MYSQLI_ASSOC);

$stmt_riwayat->close();

// ==========================================
// 6. MENGAMBIL INFORMASI PEMBAYARAN
// ==========================================

$query_pembayaran = "
    SELECT
        status_pembayaran,
        jumlah_bayar,
        metode_pembayaran
    FROM payments
    WHERE order_id = ?
";

$stmt_pembayaran = $conn->prepare($query_pembayaran);
$stmt_pembayaran->bind_param("i", $order_id);
$stmt_pembayaran->execute();

$result_pembayaran = $stmt_pembayaran->get_result();
$daftar_pembayaran = $result_pembayaran->fetch_all(MYSQLI_ASSOC);

$stmt_pembayaran->close();

// ==========================================
// 7. FUNGSI FORMAT TAMPILAN
// ==========================================

function formatStatus($status) {
    $daftar = [
        "menunggu" => "Menunggu",
        "diproses" => "Sedang Diproses",
        "siap_diambil" => "Siap Diambil",
        "selesai" => "Selesai",
        "ditolak" => "Ditolak"
    ];

    return $daftar[$status] ?? ucfirst($status);
}

function formatUrgensi($urgensi) {
    $daftar = [
        "rendah" => "Rendah",
        "sedang" => "Sedang",
        "tinggi" => "Tinggi"
    ];

    return $daftar[$urgensi] ?? ucfirst($urgensi);
}

function formatJenisCetak($jenis) {
    return $jenis === "hitam_putih"
        ? "Hitam Putih"
        : "Berwarna";
}

function formatUkuranFile($ukuran) {
    if ($ukuran === null) {
        return "-";
    }

    if ($ukuran >= 1048576) {
        return number_format($ukuran / 1048576, 2) . " MB";
    }

    return number_format($ukuran / 1024, 2) . " KB";
}

function formatRupiah($angka) {
    return "Rp " . number_format(
        (float) $angka,
        0,
        ",",
        "."
    );
}

function e($value) {
    return htmlspecialchars(
        (string) ($value ?? "-"),
        ENT_QUOTES,
        "UTF-8"
    );
}

function formatTanggal($tanggal) {
    if (empty($tanggal)) {
        return "-";
    }

    $waktu = strtotime($tanggal);

    if ($waktu === false) {
        return "-";
    }

    return date("d-m-Y H:i", $waktu);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Pesanan - DINDA</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 1100px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        h1 {
            color: #173B67;
            font-size: 25px;
        }

        .top-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            background: #1d65b5;
            color: white;
            padding: 10px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            border: none;
            cursor: pointer;
        }

        .btn:hover {
            background: #174f91;
        }

        .btn-print {
            background: #16834a;
        }

        .btn-print:hover {
            background: #116638;
        }

        .card {
            background: white;
            padding: 22px;
            margin-bottom: 20px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .card h2 {
            font-size: 18px;
            margin-bottom: 18px;
            color: #173B67;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .detail-item {
            border-bottom: 1px solid #edf0f5;
            padding-bottom: 12px;
            overflow-wrap: anywhere;
        }

        .detail-item small {
            display: block;
            color: #78869a;
            margin-bottom: 6px;
        }

        .detail-item strong {
            font-size: 14px;
            color: #263449;
        }

        .status {
            display: inline-block;
            background: #e8f1ff;
            color: #1d65b5;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .urgensi {
            display: inline-block;
            background: #fff1df;
            color: #a65c00;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .file-item {
            padding: 14px 0;
            border-bottom: 1px solid #edf0f5;
        }

        .file-item:last-child {
            border-bottom: none;
        }

        .file-item p {
            margin-top: 6px;
            color: #78869a;
            font-size: 13px;
        }

        .history-item {
            border-left: 3px solid #1d65b5;
            padding: 5px 0 15px 15px;
            margin-left: 5px;
        }

        .history-item strong {
            color: #173B67;
        }

        .history-item p {
            margin-top: 6px;
            font-size: 13px;
            color: #68778b;
            line-height: 1.5;
        }

        .empty {
            color: #78869a;
            font-size: 14px;
            padding: 8px 0;
        }

        /* BUKTI TRANSAKSI */

        .receipt-header {
            text-align: center;
            border-bottom: 2px solid #173B67;
            padding-bottom: 18px;
            margin-bottom: 20px;
        }

        .receipt-header h2 {
            font-size: 25px;
            margin-bottom: 8px;
            color: #173B67;
        }

        .receipt-header p {
            font-size: 13px;
            color: #68778b;
            margin-top: 5px;
        }

        .receipt-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .receipt-table th,
        .receipt-table td {
            padding: 12px;
            border: 1px solid #e2e8f0;
            text-align: left;
            font-size: 14px;
        }

        .receipt-table th {
            background: #f1f5f9;
            color: #173B67;
            width: 38%;
        }

        .receipt-total {
            margin-top: 20px;
            padding: 18px;
            background: #eef5ff;
            border-radius: 8px;
            text-align: right;
        }

        .receipt-total small {
            display: block;
            color: #68778b;
            margin-bottom: 8px;
        }

        .receipt-total strong {
            color: #173B67;
            font-size: 23px;
        }

        .receipt-footer {
            margin-top: 25px;
            padding-top: 15px;
            border-top: 1px dashed #aab5c3;
            text-align: center;
            color: #68778b;
            font-size: 12px;
            line-height: 1.6;
        }

        .payment-item {
            padding: 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .payment-item p {
            font-size: 13px;
            margin-top: 6px;
            color: #526176;
        }

        @media (max-width: 650px) {
            .container {
                margin: 20px auto;
                padding: 0 12px;
            }

            .detail-grid {
                grid-template-columns: 1fr;
            }

            .top h1 {
                font-size: 21px;
            }

            .card {
                padding: 18px;
            }

            .receipt-table th,
            .receipt-table td {
                padding: 9px;
                font-size: 12px;
            }
        }

        /* PENGATURAN CETAK */

        @media print {

            @page {
                size: A4;
                margin: 15mm;
            }

            body * {
                visibility: hidden !important;
            }

            #bukti-transaksi,
            #bukti-transaksi * {
                visibility: visible !important;
            }

            #bukti-transaksi {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
                margin: 0;
                padding: 20px;
                box-shadow: none;
                border: none;
                border-radius: 0;
            }

            .no-print {
                display: none !important;
            }

            .receipt-total {
                background: #eef5ff !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .receipt-table th {
                background: #f1f5f9 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>

<body>

<?php
require_once __DIR__ . "/navbar.php";
?>

<div class="container">

    <div class="top no-print">

        <h1>Detail Pesanan</h1>

        <div class="top-actions">

            <a href="pesanan_saya.php" class="btn">
                Kembali ke Pesanan
            </a>

            <button
                type="button"
                class="btn btn-print"
                onclick="window.print()"
            >
                Cetak Bukti Transaksi
            </button>

        </div>

    </div>

    <!-- BUKTI TRANSAKSI -->

    <div class="card" id="bukti-transaksi">

        <div class="receipt-header">

            <h2>DINDA</h2>

            <p><strong>BUKTI TRANSAKSI PESANAN</strong></p>

            <p>Kebutuhan dokumen dan layanan cetak</p>

            <p>
                Nomor Pesanan:
                <strong><?= e($pesanan["nomor_pesanan"]) ?></strong>
            </p>

        </div>

        <h2>Informasi Pelanggan</h2>

        <table class="receipt-table">

            <tr>
                <th>Nama Pelanggan</th>
                <td><?= e($pesanan["nama_lengkap"]) ?></td>
            </tr>

            <tr>
                <th>Email</th>
                <td><?= e($pesanan["email"]) ?></td>
            </tr>

            <tr>
                <th>Nomor HP</th>
                <td><?= e($pesanan["no_hp"]) ?></td>
            </tr>

            <tr>
                <th>Alamat</th>
                <td><?= e($pesanan["alamat"]) ?></td>
            </tr>

        </table>

        <h2 style="margin-top:25px;">Rincian Pesanan</h2>

        <table class="receipt-table">

            <tr>
                <th>Nomor Pesanan</th>
                <td><?= e($pesanan["nomor_pesanan"]) ?></td>
            </tr>

            <tr>
                <th>Tanggal Pesanan</th>
                <td><?= e(formatTanggal($pesanan["created_at"])) ?></td>
            </tr>

            <tr>
                <th>Nama Dokumen</th>
                <td><?= e($pesanan["nama_dokumen"]) ?></td>
            </tr>

            <tr>
                <th>Jenis Dokumen</th>
                <td><?= e($pesanan["jenis_dokumen"]) ?></td>
            </tr>

            <tr>
                <th>Tingkat Urgensi</th>
                <td><?= e(formatUrgensi($pesanan["tingkat_urgensi"])) ?></td>
            </tr>

            <tr>
                <th>Jenis Cetak</th>
                <td><?= e(formatJenisCetak($pesanan["jenis_cetak"])) ?></td>
            </tr>

            <tr>
                <th>Jumlah Salinan</th>
                <td><?= (int) $pesanan["jumlah_salin"] ?> salinan</td>
            </tr>

            <tr>
                <th>Status Pesanan</th>
                <td><?= e(formatStatus($pesanan["status"])) ?></td>
            </tr>

            <tr>
                <th>Catatan</th>
                <td><?= e($pesanan["catatan"] ?: "Tidak ada catatan") ?></td>
            </tr>

        </table>

        <div class="receipt-total">

            <small>Total Biaya Pesanan</small>

            <strong>
                <?= e(formatRupiah($pesanan["total_biaya"])) ?>
            </strong>

        </div>

        <h2 style="margin-top:25px;">Informasi Pembayaran</h2>

        <?php if (count($daftar_pembayaran) > 0): ?>

            <?php foreach ($daftar_pembayaran as $pembayaran): ?>

                <table class="receipt-table" style="margin-bottom:12px;">

                    <tr>
                        <th>Metode Pembayaran</th>
                        <td><?= e($pembayaran["metode_pembayaran"]) ?></td>
                    </tr>

                    <tr>
                        <th>Status Pembayaran</th>
                        <td><?= e($pembayaran["status_pembayaran"]) ?></td>
                    </tr>

                    <tr>
                        <th>Jumlah Pembayaran</th>
                        <td><?= e(formatRupiah($pembayaran["jumlah_bayar"])) ?></td>
                    </tr>

                </table>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty">
                Belum terdapat data pembayaran untuk pesanan ini.
            </p>

        <?php endif; ?>

        <div class="receipt-footer">

            <p>
                Terima kasih telah menggunakan layanan DINDA.
            </p>

            <p>
                Bukti transaksi ini dibuat secara otomatis oleh sistem DINDA.
            </p>

            <p>
                Dicetak pada: <?= date("d-m-Y H:i") ?>
            </p>

        </div>

    </div>

    <!-- INFORMASI PESANAN -->

    <div class="card no-print">

        <h2>Informasi Pesanan</h2>

        <div class="detail-grid">

            <div class="detail-item">
                <small>Nomor Pesanan</small>
                <strong><?= e($pesanan["nomor_pesanan"]) ?></strong>
            </div>

            <div class="detail-item">
                <small>Tanggal Pesanan</small>
                <strong><?= e(formatTanggal($pesanan["created_at"])) ?></strong>
            </div>

            <div class="detail-item">
                <small>Nama Dokumen</small>
                <strong><?= e($pesanan["nama_dokumen"]) ?></strong>
            </div>

            <div class="detail-item">
                <small>Jenis Dokumen</small>
                <strong><?= e($pesanan["jenis_dokumen"]) ?></strong>
            </div>

            <div class="detail-item">
                <small>Tingkat Urgensi</small>
                <span class="urgensi">
                    <?= e(formatUrgensi($pesanan["tingkat_urgensi"])) ?>
                </span>
            </div>

            <div class="detail-item">
                <small>Jenis Cetak</small>
                <strong><?= e(formatJenisCetak($pesanan["jenis_cetak"])) ?></strong>
            </div>

            <div class="detail-item">
                <small>Jumlah Salinan</small>
                <strong><?= (int) $pesanan["jumlah_salin"] ?> salinan</strong>
            </div>

            <div class="detail-item">
                <small>Status Pesanan</small>
                <span class="status">
                    <?= e(formatStatus($pesanan["status"])) ?>
                </span>
            </div>

            <div class="detail-item">
                <small>Total Biaya</small>
                <strong><?= e(formatRupiah($pesanan["total_biaya"])) ?></strong>
            </div>

            <div class="detail-item">
                <small>Catatan Pesanan</small>
                <strong>
                    <?= e($pesanan["catatan"] ?: "Tidak ada catatan") ?>
                </strong>
            </div>

        </div>

    </div>

    <!-- FILE DOKUMEN -->

    <div class="card no-print">

        <h2>File Dokumen</h2>

        <?php if (count($daftar_file) > 0): ?>

            <?php foreach ($daftar_file as $file): ?>

                <div class="file-item">

                    <strong><?= e($file["nama_file_asli"]) ?></strong>

                    <p>
                        Tipe: <?= e($file["tipe_file"]) ?>
                        |
                        Ukuran:
                        <?= e(formatUkuranFile($file["ukuran_file"])) ?>
                    </p>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty">
                Belum ada file dokumen.
            </p>

        <?php endif; ?>

    </div>

    <!-- RIWAYAT STATUS -->

    <div class="card no-print">

        <h2>Riwayat Status Pesanan</h2>

        <?php if (count($riwayat) > 0): ?>

            <?php foreach ($riwayat as $item): ?>

                <div class="history-item">

                    <strong>
                        <?= e(formatStatus($item["status_baru"])) ?>
                    </strong>

                    <p>
                        Sebelumnya:
                        <?= e(
                            $item["status_sebelumnya"]
                                ? formatStatus($item["status_sebelumnya"])
                                : "Belum ada"
                        ) ?>
                    </p>

                    <p>
                        Keterangan:
                        <?= e($item["keterangan"] ?: "-") ?>
                    </p>

                    <p>
                        Diperbarui oleh:
                        <?= e($item["nama_admin"] ?? "Administrator") ?>
                    </p>

                    <p>
                        Waktu:
                        <?= e(formatTanggal($item["changed_at"])) ?>
                    </p>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <p class="empty">
                Belum ada riwayat perubahan status pesanan.
            </p>

        <?php endif; ?>

    </div>

</div>

</body>
</html>

<?php
$conn->close();
?>
