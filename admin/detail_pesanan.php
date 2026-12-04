
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// ==========================================
// 1. PEMERIKSAAN LOGIN ADMIN
// ==========================================

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

// ==========================================
// 2. MEMBUAT TOKEN CSRF
// ==========================================

if (empty($_SESSION["csrf_detail_pesanan"])) {
    $_SESSION["csrf_detail_pesanan"] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION["csrf_detail_pesanan"];

// ==========================================
// 3. MENGAMBIL ID PESANAN
// ==========================================

$order_id = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($order_id <= 0) {
    header("Location: pesanan.php");
    exit;
}

// ==========================================
// 4. FUNGSI FORMAT TAMPILAN
// ==========================================

function formatStatus($status) {
    $daftar_status = [
        "menunggu" => "Menunggu",
        "diproses" => "Sedang Diproses",
        "siap_diambil" => "Siap Diambil",
        "selesai" => "Selesai",
        "ditolak" => "Ditolak"
    ];

    return $daftar_status[$status] ?? ucfirst($status);
}

function formatUrgensi($urgensi) {
    $daftar_urgensi = [
        "rendah" => "Rendah",
        "sedang" => "Sedang",
        "tinggi" => "Tinggi"
    ];

    return $daftar_urgensi[$urgensi] ?? ucfirst($urgensi);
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

// ==========================================
// 5. MENGAMBIL DATA PESANAN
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
    LIMIT 1
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $order_id);
$stmt->execute();

$result = $stmt->get_result();
$pesanan = $result->fetch_assoc();

$stmt->close();

if (!$pesanan) {
    header("Location: pesanan.php?pesan=tidak_ditemukan");
    exit;
}

// ==========================================
// 6. PROSES INPUT JUMLAH HALAMAN DAN BIAYA
// ==========================================

$pesan_sukses = "";
$pesan_error = "";

if (isset($_GET["tersimpan"]) && $_GET["tersimpan"] === "1") {
    $pesan_sukses = "Jumlah halaman dan total biaya berhasil disimpan.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token_dikirim = $_POST["csrf_token"] ?? "";

    if (!hash_equals($csrf_token, $token_dikirim)) {

        $pesan_error = "Permintaan tidak valid. Silakan muat ulang halaman.";

    } else {

        $jumlah_halaman = filter_var(
            $_POST["jumlah_halaman"] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $jumlah_halaman === false ||
            $jumlah_halaman === null ||
            $jumlah_halaman < 1 ||
            $jumlah_halaman > 100000
        ) {

            $pesan_error = "Jumlah halaman harus berupa angka antara 1 sampai 100.000.";

        } else {

            $jenis_cetak = $pesanan["jenis_cetak"];
            $jenis_kertas = $pesanan["jenis_kertas"];
            $jumlah_salin = (int) $pesanan["jumlah_salin"];

            // Menentukan tarif berdasarkan jenis cetak dan kertas
            if (
                in_array($jenis_kertas, ["A4", "F4"], true) &&
                $jenis_cetak === "hitam_putih"
            ) {

                $tarif = 500;

            } elseif (
                in_array($jenis_kertas, ["A4", "F4"], true) &&
                $jenis_cetak === "berwarna"
            ) {

                $tarif = 2000;

            } elseif (
                $jenis_kertas === "A3" &&
                $jenis_cetak === "hitam_putih"
            ) {

                $tarif = 1500;

            } elseif (
                $jenis_kertas === "A3" &&
                $jenis_cetak === "berwarna"
            ) {

                $tarif = 3500;

            } else {

                $tarif = 0;
            }

            if ($tarif <= 0 || $jumlah_salin < 1) {

                $pesan_error = "Data jenis cetak, ukuran kertas, atau jumlah salinan tidak valid.";

            } else {

                // Menghitung total biaya
                $total_biaya = $jumlah_halaman * $jumlah_salin * $tarif;

                // Menyimpan jumlah halaman dan total biaya
                $query_update = "
                    UPDATE orders
                    SET
                        jumlah_halaman = ?,
                        total_biaya = ?
                    WHERE id = ?
                    LIMIT 1
                ";

                $stmt_update = $conn->prepare($query_update);
                $stmt_update->bind_param(
                    "idi",
                    $jumlah_halaman,
                    $total_biaya,
                    $order_id
                );

                if ($stmt_update->execute()) {

                    $stmt_update->close();

                    // Kembali ke halaman detail setelah berhasil
                    header(
                        "Location: detail_pesanan.php?id=" .
                        $order_id .
                        "&tersimpan=1"
                    );
                    exit;

                } else {

                    $pesan_error = "Gagal menyimpan biaya pesanan.";

                    $stmt_update->close();
                }
            }
        }
    }
}

// ==========================================
// 7. MENGAMBIL FILE DOKUMEN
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
// 8. MENGAMBIL RIWAYAT STATUS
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
// 9. MENENTUKAN TARIF UNTUK DITAMPILKAN
// ==========================================

$tarif_tampilan = 0;

if (
    in_array($pesanan["jenis_kertas"], ["A4", "F4"], true) &&
    $pesanan["jenis_cetak"] === "hitam_putih"
) {
    $tarif_tampilan = 500;

} elseif (
    in_array($pesanan["jenis_kertas"], ["A4", "F4"], true) &&
    $pesanan["jenis_cetak"] === "berwarna"
) {
    $tarif_tampilan = 2000;

} elseif (
    $pesanan["jenis_kertas"] === "A3" &&
    $pesanan["jenis_cetak"] === "hitam_putih"
) {
    $tarif_tampilan = 1500;

} elseif (
    $pesanan["jenis_kertas"] === "A3" &&
    $pesanan["jenis_cetak"] === "berwarna"
) {
    $tarif_tampilan = 3500;
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Pesanan - DINDA Admin</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #263449;
        }

        header {
            background: #142b4a;
            color: white;
            padding: 18px 6%;
        }

        header h2 {
            margin-bottom: 15px;
        }

        nav {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 12px;
        }

        nav a {
            color: white;
            text-decoration: none;
            font-size: 14px;
            padding: 8px 12px;
            border-radius: 5px;
        }

        nav a:hover {
            background: #24466f;
        }

        nav a.active {
            background: #1d65b5;
            font-weight: bold;
        }

        .container {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 20px;
        }

        .top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }

        .top h1 {
            font-size: 25px;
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

        .btn-save {
            background: #16834a;
        }

        .btn-save:hover {
            background: #116638;
        }

        .card {
            background: white;
            padding: 22px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .card h2 {
            font-size: 18px;
            margin-bottom: 18px;
            color: #142b4a;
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
        }

        .status {
            display: inline-block;
            background: #e8f1ff;
            color: #1d65b5;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        .urgensi {
            display: inline-block;
            background: #fff1df;
            color: #a65c00;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        .file-item {
            padding: 14px 0;
            border-bottom: 1px solid #edf0f5;
        }

        .file-item:last-child {
            border-bottom: none;
        }

        .file-item p {
            margin-top: 5px;
            color: #78869a;
            font-size: 13px;
        }

        .history-item {
            border-left: 3px solid #1d65b5;
            padding: 5px 0 15px 15px;
            margin-left: 5px;
        }

        .history-item p {
            margin-top: 5px;
            font-size: 13px;
            color: #68778b;
        }

        .empty {
            color: #78869a;
            font-size: 14px;
        }

        .notice {
            padding: 13px 16px;
            border-radius: 7px;
            margin-bottom: 18px;
            font-size: 14px;
        }

        .notice-success {
            background: #e8f7ee;
            color: #176b3a;
            border: 1px solid #b8e4c8;
        }

        .notice-error {
            background: #fff0f0;
            color: #a12626;
            border: 1px solid #f0c1c1;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
            font-weight: bold;
            color: #263449;
        }

        .form-group input {
            width: 100%;
            max-width: 400px;
            padding: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 15px;
        }

        .form-group input:focus {
            outline: none;
            border-color: #1d65b5;
        }

        .info-tarif {
            background: #f1f6fc;
            padding: 15px;
            border-radius: 7px;
            margin-bottom: 18px;
            line-height: 1.7;
            font-size: 14px;
        }

        .hasil-biaya {
            background: #eef5ff;
            padding: 18px;
            border-radius: 8px;
            margin-top: 15px;
            margin-bottom: 18px;
        }

        .hasil-biaya small {
            display: block;
            color: #68778b;
            margin-bottom: 7px;
        }

        .hasil-biaya strong {
            color: #173b67;
            font-size: 24px;
        }

        .catatan-pembayaran {
            color: #68778b;
            font-size: 13px;
            line-height: 1.6;
            margin-top: 12px;
        }

        @media (max-width: 650px) {
            .detail-grid {
                grid-template-columns: 1fr;
            }

            .top h1 {
                font-size: 21px;
            }

            header {
                padding: 18px 5%;
            }

            nav {
                gap: 5px;
            }

            nav a {
                font-size: 13px;
            }

            .card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<header>
    <h2>DINDA - Admin</h2>

    <nav>
        <a href="dashboard.php">Dashboard</a>

        <a href="pesanan.php" class="active">
            Kelola Pesanan
        </a>

        <a href="pelanggan.php">Pelanggan</a>

        <a href="../logout.php">Logout</a>
    </nav>
</header>

<div class="container">

    <div class="top">
        <h1>Detail Pesanan</h1>

        <a href="pesanan.php" class="btn">
            Kembali ke Pesanan
        </a>
    </div>

    <?php if ($pesan_sukses !== ""): ?>
        <div class="notice notice-success">
            <?= e($pesan_sukses) ?>
        </div>
    <?php endif; ?>

    <?php if ($pesan_error !== ""): ?>
        <div class="notice notice-error">
            <?= e($pesan_error) ?>
        </div>
    <?php endif; ?>

    <!-- INFORMASI PESANAN -->

    <div class="card">

        <h2>Informasi Pesanan</h2>

        <div class="detail-grid">

            <div class="detail-item">
                <small>Nomor Pesanan</small>
                <strong><?= e($pesanan["nomor_pesanan"]) ?></strong>
            </div>

            <div class="detail-item">
                <small>Tanggal Pesanan</small>
                <strong><?= e($pesanan["created_at"]) ?></strong>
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
                <strong>
                    <?= e(formatJenisCetak($pesanan["jenis_cetak"])) ?>
                </strong>
            </div>

            <div class="detail-item">
                <small>Ukuran Kertas</small>
                <strong><?= e($pesanan["jenis_kertas"] ?? "-") ?></strong>
            </div>

            <div class="detail-item">
                <small>Jumlah Salinan</small>
                <strong><?= (int) $pesanan["jumlah_salin"] ?> salinan</strong>
            </div>

            <div class="detail-item">
                <small>Jumlah Halaman</small>
                <strong>
                    <?= (int) $pesanan["jumlah_halaman"] ?> halaman
                </strong>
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

    <!-- INFORMASI PELANGGAN -->

    <div class="card">

        <h2>Informasi Pelanggan</h2>

        <div class="detail-grid">

            <div class="detail-item">
                <small>Nama Lengkap</small>
                <strong><?= e($pesanan["nama_lengkap"]) ?></strong>
            </div>

            <div class="detail-item">
                <small>Email</small>
                <strong><?= e($pesanan["email"]) ?></strong>
            </div>

            <div class="detail-item">
                <small>Nomor HP</small>
                <strong><?= e($pesanan["no_hp"]) ?></strong>
            </div>

            <div class="detail-item">
                <small>Alamat</small>
                <strong><?= e($pesanan["alamat"]) ?></strong>
            </div>

        </div>

    </div>

    <!-- PERHITUNGAN BIAYA -->

    <div class="card">

        <h2>Perhitungan Biaya Cetak</h2>

        <div class="info-tarif">

            <strong>Tarif cetak yang berlaku:</strong><br>

            Hitam putih A4/F4: Rp500 per halaman<br>
            Berwarna A4/F4: Rp2.000 per halaman<br>
            Hitam putih A3: Rp1.500 per halaman<br>
            Berwarna A3: Rp3.500 per halaman

            <br><br>

            Jumlah halaman diperiksa oleh admin berdasarkan file PDF pelanggan.
            Masukkan jumlah halaman setelah melakukan pemeriksaan dokumen.

        </div>

        <div class="detail-grid" style="margin-bottom:20px;">

            <div class="detail-item">
                <small>Jenis Cetak</small>
                <strong>
                    <?= e(formatJenisCetak($pesanan["jenis_cetak"])) ?>
                </strong>
            </div>

            <div class="detail-item">
                <small>Ukuran Kertas</small>
                <strong><?= e($pesanan["jenis_kertas"] ?? "-") ?></strong>
            </div>

            <div class="detail-item">
                <small>Jumlah Salinan</small>
                <strong><?= (int) $pesanan["jumlah_salin"] ?> salinan</strong>
            </div>

            <div class="detail-item">
                <small>Tarif per Halaman</small>
                <strong><?= e(formatRupiah($tarif_tampilan)) ?></strong>
            </div>

        </div>

        <form method="POST" action="detail_pesanan.php?id=<?= (int) $order_id ?>">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= e($csrf_token) ?>"
            >

            <div class="form-group">

                <label for="jumlah_halaman">
                    Masukkan Jumlah Halaman PDF
                </label>

                <input
                    type="number"
                    name="jumlah_halaman"
                    id="jumlah_halaman"
                    min="1"
                    max="100000"
                    value="<?= (int) $pesanan["jumlah_halaman"] > 0
                        ? (int) $pesanan["jumlah_halaman"]
                        : "" ?>"
                    placeholder="Contoh: 20"
                    required
                >

            </div>

            <button type="submit" class="btn btn-save">
                Simpan dan Hitung Total Biaya
            </button>

        </form>

        <div class="hasil-biaya">

            <small>Total Biaya Saat Ini</small>

            <strong>
                <?= e(formatRupiah($pesanan["total_biaya"])) ?>
            </strong>

        </div>

        <p class="catatan-pembayaran">
            Pembayaran dilakukan secara tunai saat pelanggan mengambil
            dokumen. Status pembayaran hanya diubah menjadi Lunas setelah
            admin menerima uang dari pelanggan.
        </p>

    </div>

    <!-- FILE DOKUMEN -->

    <div class="card">

        <h2>File Dokumen</h2>

        <?php if (count($daftar_file) > 0): ?>

            <?php foreach ($daftar_file as $file): ?>

                <div class="file-item">

                    <strong>
                        <?= e($file["nama_file_asli"]) ?>
                    </strong>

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

    <div class="card">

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
                        Admin:
                        <?= e($item["nama_admin"] ?? "Tidak diketahui") ?>
                    </p>

                    <p>
                        Keterangan:
                        <?= e($item["keterangan"] ?: "-") ?>
                    </p>

                    <p>
                        Waktu:
                        <?= e($item["changed_at"]) ?>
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
