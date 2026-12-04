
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
// 2. MENGAMBIL SELURUH PESANAN PELANGGAN
// ==========================================

$sql = "SELECT * FROM orders
        WHERE user_id = ?
        ORDER BY created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

// ==========================================
// 3. FORMAT STATUS PESANAN
// ==========================================

function formatStatus($status) {
    $daftar = [
        "menunggu" => "Menunggu",
        "diproses" => "Sedang Diproses",
        "siap_diambil" => "Siap Diambil",
        "selesai" => "Selesai",
        "ditolak" => "Ditolak"
    ];

    return $daftar[$status] ?? $status;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pesanan Saya - DINDA</title>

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

        .header {
            background: white;
            padding: 25px;
            border-radius: 12px;
            margin-bottom: 20px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        h1 {
            color: #173B67;
            margin-top: 0;
        }

        .header p {
            color: #64748b;
            line-height: 1.5;
        }

        .table-container {
            background: white;
            padding: 20px;
            border-radius: 12px;
            overflow-x: auto;
            box-shadow: 0 3px 12px rgba(0,0,0,0.04);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 14px;
        }

        th {
            background: #F0F6FC;
            color: #173B67;
        }

        .status {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            background: #EAF3FC;
            color: #173B67;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        /* TOMBOL LIHAT DETAIL */
        .btn-detail {
            display: inline-block;
            background: #1d65b5;
            color: white;
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 12px;
            font-weight: bold;
            white-space: nowrap;
        }

        .btn-detail:hover {
            background: #174f91;
        }

        .empty {
            padding: 30px;
            text-align: center;
            color: #64748b;
        }

        .empty h3 {
            color: #173B67;
        }

        @media (max-width: 600px) {
            .container {
                margin: 20px auto;
                padding: 0 12px;
            }

            .header {
                padding: 20px;
            }

            .table-container {
                padding: 12px;
            }
        }
    </style>

</head>

<body>

<?php
// ==========================================
// 4. MEMANGGIL SIDEBAR PELANGGAN
// ==========================================

require_once __DIR__ . "/navbar.php";
?>

<div class="container">

    <div class="header">

        <h1>Pesanan Saya</h1>

        <p>
            Berikut adalah daftar seluruh pesanan dokumen
            kamu di DINDA.
        </p>

    </div>

    <div class="table-container">

        <?php if ($result->num_rows > 0): ?>

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nomor Pesanan</th>
                        <th>Nama Dokumen</th>
                        <th>Jumlah Salinan</th>
                        <th>Tanggal Pesanan</th>
                        <th>Total Biaya</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php $no = 1; ?>

                    <?php while ($pesanan = $result->fetch_assoc()): ?>

                        <tr>

                            <td>
                                <?= $no++ ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $pesanan["nomor_pesanan"],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $pesanan["nama_dokumen"],
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </td>

                            <td>
                                <?= (int)$pesanan["jumlah_salin"] ?>
                            </td>

                            <td>
                                <?= date(
                                    "d-m-Y H:i",
                                    strtotime($pesanan["created_at"])
                                ) ?>
                            </td>

                            <td>
                                Rp <?= number_format(
                                    (float)$pesanan["total_biaya"],
                                    0,
                                    ",",
                                    "."
                                ) ?>
                            </td>

                            <td>
                                <span class="status">
                                    <?= htmlspecialchars(
                                        formatStatus($pesanan["status"]),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </span>
                            </td>

                            <!-- TOMBOL DETAIL PESANAN -->
                            <td>
                                <a
                                    href="detail_pesanan.php?id=<?= (int)$pesanan['id'] ?>"
                                    class="btn-detail"
                                >
                                    Lihat Detail
                                </a>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                </tbody>

            </table>

        <?php else: ?>

            <div class="empty">

                <h3>Belum Ada Pesanan</h3>

                <p>
                    Kamu belum memiliki pesanan dokumen.
                </p>

            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
