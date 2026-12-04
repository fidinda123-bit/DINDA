<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// ==========================================
// 1. PEMERIKSAAN LOGIN PELANGGAN
// ==========================================

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "pelanggan"
) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];
$nama = $_SESSION["nama_lengkap"] ?? "Pelanggan";

// ==========================================
// 2. MENGHITUNG STATISTIK PESANAN
// ==========================================

$stmt = $conn->prepare(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'menunggu') AS menunggu,
        SUM(status = 'diproses') AS diproses,
        SUM(status = 'siap_diambil') AS siap_diambil
     FROM orders
     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$statistik = $stmt->get_result()->fetch_assoc();

$stmt->close();

// ==========================================
// 3. MENGAMBIL LIMA PESANAN TERBARU
// ==========================================

$stmt = $conn->prepare(
    "SELECT
        nomor_pesanan,
        nama_dokumen,
        tingkat_urgensi,
        status,
        total_biaya,
        created_at
     FROM orders
     WHERE user_id = ?
     ORDER BY created_at DESC
     LIMIT 5"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$pesanan = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Pelanggan - DINDA</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        main {
            max-width: 1150px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .welcome {
            background: white;
            padding: 28px;
            border-radius: 12px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .welcome h1 {
            color: #173B67;
            margin-top: 0;
        }

        .welcome p {
            color: #64748b;
            line-height: 1.6;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        .card p {
            color: #64748b;
            font-size: 14px;
        }

        .card h2 {
            color: #173B67;
            font-size: 30px;
            margin: 10px 0 0;
        }

        .section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
            overflow-x: auto;
        }

        .section h2 {
            color: #173B67;
            margin-top: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th, td {
            text-align: left;
            padding: 14px 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
        }

        th {
            color: #64748b;
            background: #F8FAFC;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #64748b;
        }

        .status {
            display: inline-block;
            background: #EAF3FC;
            color: #173B67;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 12px;
        }

        @media (max-width: 1000px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            main {
                margin: 20px auto;
                padding: 0 12px;
            }

            .stats {
                grid-template-columns: 1fr;
            }

            .welcome {
                padding: 20px;
            }

            .section {
                padding: 18px;
            }
        }
    </style>

</head>

<body>

<?php
// Memanggil sidebar pelanggan
require_once __DIR__ . "/navbar.php";
?>

<main>

    <!-- ================================== -->
    <!-- SELAMAT DATANG -->
    <!-- ================================== -->

    <section class="welcome">
    <h1>
        Selamat Datang, <?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>!
    </h1>

    <p>
        Selamat datang di DINDA (Digital Intelligent Document Administration).
        Kelola kebutuhan pencetakan dokumen dengan mudah, pantau status pesanan,
        dan lihat prioritas pencetakan melalui dashboard ini.
    </p>

</section>

    <!-- ================================== -->
    <!-- STATISTIK PESANAN -->
    <!-- ================================== -->

    <section class="stats">

        <div class="card">
            <p>Total Pesanan</p>
            <h2>
                <?= (int)($statistik["total"] ?? 0) ?>
            </h2>
        </div>

        <div class="card">
            <p>Menunggu</p>
            <h2>
                <?= (int)($statistik["menunggu"] ?? 0) ?>
            </h2>
        </div>

        <div class="card">
            <p>Sedang Diproses</p>
            <h2>
                <?= (int)($statistik["diproses"] ?? 0) ?>
            </h2>
        </div>

        <div class="card">
            <p>Siap Diambil</p>
            <h2>
                <?= (int)($statistik["siap_diambil"] ?? 0) ?>
            </h2>
        </div>

    </section>

    <!-- ================================== -->
    <!-- PESANAN TERBARU -->
    <!-- ================================== -->

    <section class="section">

        <h2>Pesanan Terbaru</h2>

        <table>

            <thead>
                <tr>
                    <th>No. Pesanan</th>
                    <th>Nama Dokumen</th>
                    <th>Urgensi</th>
                    <th>Status</th>
                    <th>Total Biaya</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($pesanan->num_rows > 0): ?>

                    <?php while ($row = $pesanan->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= htmlspecialchars($row["nomor_pesanan"], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["nama_dokumen"], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(ucfirst($row["tingkat_urgensi"]), ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <span class="status">
                                    <?= htmlspecialchars(
                                        ucfirst(str_replace("_", " ", $row["status"])),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>
                            </td>

                            <td>
                                Rp <?= number_format((float)$row["total_biaya"], 0, ",", ".") ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty">
                            Belum ada pesanan.
                            Silakan buat pesanan pertama kamu.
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
$stmt->close();
?>

