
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

$nama = $_SESSION["nama_lengkap"] ?? "Admin";

// ==========================================
// 2. MENGHITUNG DATA DASHBOARD
// ==========================================

// Total pesanan
$query_total = $conn->query(
    "SELECT COUNT(*) AS total FROM orders"
);
$total_pesanan = (int) $query_total->fetch_assoc()["total"];

// Total pelanggan
$query_pelanggan = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'pelanggan'"
);
$total_pelanggan = (int) $query_pelanggan->fetch_assoc()["total"];

// Pesanan menunggu
$query_menunggu = $conn->query(
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE status = 'menunggu'"
);
$total_menunggu = (int) $query_menunggu->fetch_assoc()["total"];

// Pesanan diproses
$query_diproses = $conn->query(
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE status = 'diproses'"
);
$total_diproses = (int) $query_diproses->fetch_assoc()["total"];

// Pesanan siap diambil
$query_siap = $conn->query(
    "SELECT COUNT(*) AS total
     FROM orders
     WHERE status = 'siap_diambil'"
);
$total_siap = (int) $query_siap->fetch_assoc()["total"];

// ==========================================
// 3. MENGAMBIL LIMA PESANAN TERBARU
// ==========================================

$query_pesanan = $conn->query(
    "SELECT
        orders.id,
        orders.nomor_pesanan,
        orders.nama_dokumen,
        orders.status,
        orders.created_at,
        users.nama_lengkap
     FROM orders
     INNER JOIN users ON orders.user_id = users.id
     ORDER BY orders.created_at DESC
     LIMIT 5"
);

// ==========================================
// 4. MENGAMBIL PESANAN YANG MENUNGGU
// ==========================================

$query_notifikasi = $conn->query(
    "SELECT
        orders.id,
        orders.nomor_pesanan,
        orders.nama_dokumen,
        orders.created_at,
        users.nama_lengkap
     FROM orders
     INNER JOIN users ON orders.user_id = users.id
     WHERE orders.status = 'menunggu'
     ORDER BY orders.created_at DESC
     LIMIT 5"
);

// ==========================================
// 5. FUNGSI BANTU
// ==========================================

function e($data)
{
    return htmlspecialchars(
        (string) ($data ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

function formatStatus($status)
{
    $daftar_status = [
        "menunggu" => "Menunggu",
        "diproses" => "Diproses",
        "siap_diambil" => "Siap Diambil",
        "selesai" => "Selesai",
        "ditolak" => "Ditolak"
    ];

    return $daftar_status[$status] ?? $status;
}

function warnaStatus($status)
{
    $warna = [
        "menunggu" => "menunggu",
        "diproses" => "diproses",
        "siap_diambil" => "siap",
        "selesai" => "selesai",
        "ditolak" => "ditolak"
    ];

    return $warna[$status] ?? "";
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Beranda Admin - DINDA</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f3f6fb;
            color: #1e293b;
        }

        /* KONTEN UTAMA */

        .container {
            max-width: 1200px;
            margin: 35px auto;
            padding: 0 25px;
        }

        .judul {
            margin-bottom: 25px;
        }

        .judul h1 {
            color: #123b70;
            font-size: 27px;
            margin-bottom: 8px;
        }

        .judul p {
            color: #64748b;
            font-size: 14px;
        }

        /* NOTIFIKASI PESANAN BARU */

        .notifikasi-admin {
            background: #fff8e7;
            border: 1px solid #f5d58a;
            border-left: 5px solid #e5a000;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
        }

        .notifikasi-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .notifikasi-header h2 {
            color: #805500;
            font-size: 18px;
            margin: 0;
        }

        .jumlah-notifikasi {
            background: #e5a000;
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .notifikasi-admin p {
            color: #785b20;
            font-size: 14px;
            line-height: 1.6;
        }

        .daftar-notifikasi {
            margin-top: 15px;
        }

        .item-notifikasi {
            background: white;
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 9px;
            border: 1px solid #f0e2bf;
        }

        .item-notifikasi strong {
            display: block;
            color: #243b64;
            margin-bottom: 5px;
            font-size: 13px;
        }

        .item-notifikasi span {
            color: #64748b;
            font-size: 12px;
        }

        .btn-notifikasi {
            display: inline-block;
            background: #243b64;
            color: white;
            text-decoration: none;
            padding: 10px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: bold;
            margin-top: 10px;
        }

        .btn-notifikasi:hover {
            background: #172b4d;
        }

        .notifikasi-kosong {
            background: #ecfdf5;
            border: 1px solid #bbf7d0;
            border-left: 5px solid #16a34a;
            border-radius: 10px;
            padding: 17px 20px;
            margin-bottom: 25px;
            color: #166534;
            font-size: 14px;
        }

        /* STATISTIK */

        .statistik {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .card-statistik {
            background: white;
            padding: 23px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        }

        .card-statistik p {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .card-statistik h2 {
            color: #123b70;
            font-size: 28px;
        }

        /* TABEL PESANAN */

        .card-pesanan {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
            overflow-x: auto;
        }

        .card-pesanan h2 {
            color: #123b70;
            font-size: 20px;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
        }

        th {
            background: #f8fafc;
            color: #475569;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
            background: #e2e8f0;
            color: #334155;
        }

        .status.menunggu {
            background: #fff3cd;
            color: #856404;
        }

        .status.diproses {
            background: #cce5ff;
            color: #004085;
        }

        .status.siap {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status.selesai {
            background: #d4edda;
            color: #155724;
        }

        .status.ditolak {
            background: #f8d7da;
            color: #721c24;
        }

        .kosong {
            text-align: center;
            color: #64748b;
            padding: 25px;
        }

        /* RESPONSIVE */

        @media (max-width: 900px) {
            .statistik {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 768px) {
            .container {
                margin: 25px auto;
                padding: 0 15px;
            }

            .statistik {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .card-pesanan {
                padding: 18px;
            }
        }

        @media (max-width: 450px) {
            .statistik {
                grid-template-columns: 1fr;
            }

            .judul h1 {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<?php
// ==========================================
// 6. MEMANGGIL SIDEBAR ADMIN
// ==========================================

require_once __DIR__ . "/includes/navbar.php";
?>

<main class="container">

    <div class="judul">
        <h1>
            Selamat Datang, <?= e($nama) ?>!
        </h1>

        <p>
            Selamat datang di DINDA (Digital Intelligent Document Administration).
            Kelola pesanan pencetakan dokumen, pantau proses pengerjaan,
            dan atur layanan pencetakan melalui dashboard admin ini.
        </p>
    </div>

    <!-- ==================================
         NOTIFIKASI PESANAN BARU
    =================================== -->

    <?php if ($total_menunggu > 0): ?>

        <section class="notifikasi-admin">

            <div class="notifikasi-header">

                <h2>🔔 Pesanan Baru Menunggu Pemeriksaan</h2>

                <span class="jumlah-notifikasi">
                    <?= number_format($total_menunggu) ?> Pesanan
                </span>

            </div>

            <p>
                Terdapat <?= number_format($total_menunggu) ?>
                pesanan yang masih menunggu pemeriksaan admin.
                Silakan periksa daftar pesanan berikut.
            </p>

            <div class="daftar-notifikasi">

                <?php while ($notifikasi = $query_notifikasi->fetch_assoc()): ?>

                    <div class="item-notifikasi">

                        <strong>
                            <?= e($notifikasi["nomor_pesanan"]) ?>
                        </strong>

                        <span>
                            Pelanggan:
                            <?= e($notifikasi["nama_lengkap"]) ?>
                            |
                            Dokumen:
                            <?= e($notifikasi["nama_dokumen"]) ?>
                            |
                            Tanggal:
                            <?= e(date(
                                "d-m-Y H:i",
                                strtotime($notifikasi["created_at"])
                            )) ?>
                        </span>

                    </div>

                <?php endwhile; ?>

            </div>

            <a href="pesanan.php" class="btn-notifikasi">
                Periksa Semua Pesanan
            </a>

        </section>

    <?php else: ?>

        <div class="notifikasi-kosong">
            <strong>✓ Tidak Ada Pesanan yang Menunggu.</strong>
            <br>
            Semua pesanan baru sudah diperiksa atau diproses.
        </div>

    <?php endif; ?>

    <!-- ==================================
         STATISTIK DASHBOARD
    =================================== -->

    <section class="statistik">

        <div class="card-statistik">
            <p>Total Pesanan</p>
            <h2><?= number_format($total_pesanan) ?></h2>
        </div>

        <div class="card-statistik">
            <p>Total Pelanggan</p>
            <h2><?= number_format($total_pelanggan) ?></h2>
        </div>

        <div class="card-statistik">
            <p>Pesanan Menunggu</p>
            <h2><?= number_format($total_menunggu) ?></h2>
        </div>

        <div class="card-statistik">
            <p>Pesanan Diproses</p>
            <h2><?= number_format($total_diproses) ?></h2>
        </div>

        <div class="card-statistik">
            <p>Siap Diambil</p>
            <h2><?= number_format($total_siap) ?></h2>
        </div>

    </section>

    <!-- ==================================
         LIMA PESANAN TERBARU
    =================================== -->

    <section class="card-pesanan">

        <h2>Lima Pesanan Terbaru</h2>

        <table>

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nomor Pesanan</th>
                    <th>Nama Pelanggan</th>
                    <th>Nama Dokumen</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($query_pesanan && $query_pesanan->num_rows > 0): ?>

                    <?php $no = 1; ?>

                    <?php while ($row = $query_pesanan->fetch_assoc()): ?>

                        <tr>

                            <td><?= $no++ ?></td>

                            <td>
                                <?= e($row["nomor_pesanan"]) ?>
                            </td>

                            <td>
                                <?= e($row["nama_lengkap"]) ?>
                            </td>

                            <td>
                                <?= e($row["nama_dokumen"]) ?>
                            </td>

                            <td>
                                <span class="status <?= e(warnaStatus($row["status"])) ?>">
                                    <?= e(formatStatus($row["status"])) ?>
                                </span>
                            </td>

                            <td>
                                <?= e(date(
                                    "d-m-Y",
                                    strtotime($row["created_at"])
                                )) ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="kosong">
                            Belum ada pesanan masuk.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </section>

</main>

</body>
</html>

<?php
$conn->close();
?>
