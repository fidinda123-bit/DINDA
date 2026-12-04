
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// ==========================================
// 1. MEMASTIKAN HANYA ADMIN YANG DAPAT AKSES
// ==========================================

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

// ==========================================
// 2. MENGAMBIL DATA LAYANAN
// ==========================================

$query = "SELECT * FROM services ORDER BY created_at DESC";
$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data layanan: " . mysqli_error($conn));
}

// Menghitung jumlah layanan
$total_layanan = mysqli_num_rows($result);

// ==========================================
// 3. FUNGSI FORMAT RUPIAH
// ==========================================

function formatRupiah($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Layanan - DINDA</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f5f9;
            color: #1e293b;
        }

        .container {
            padding: 30px;
            max-width: 1400px;
            margin: auto;
        }

        /* HEADER HALAMAN */

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .header h2 {
            font-size: 25px;
            color: #1e293b;
        }

        .header p {
            color: #64748b;
            margin-top: 7px;
            font-size: 14px;
        }

        /* TOMBOL */

        .btn {
            display: inline-block;
            padding: 11px 16px;
            border-radius: 7px;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: #2563eb;
            color: white;
        }

        .btn-primary:hover {
            background: #1d4ed8;
        }

        /* RINGKASAN */

        .summary {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            max-width: 280px;
        }

        .summary p {
            color: #64748b;
            font-size: 14px;
        }

        .summary h3 {
            font-size: 27px;
            margin-top: 10px;
            color: #2563eb;
        }

        /* TABEL */

        .table-card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            overflow-x: auto;
        }

        .table-card h3 {
            margin-bottom: 20px;
            color: #1e293b;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th, td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
            font-size: 13px;
        }

        th {
            background: #f8fafc;
            color: #475569;
        }

        tr:hover td {
            background: #f8fafc;
        }

        /* STATUS LAYANAN */

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .aktif {
            background: #dcfce7;
            color: #15803d;
        }

        .nonaktif {
            background: #fee2e2;
            color: #b91c1c;
        }

        /* AKSI */

        .action {
            display: flex;
            gap: 7px;
        }

        .btn-edit {
            background: #fef3c7;
            color: #92400e;
        }

        .btn-edit:hover {
            background: #fde68a;
        }

        .btn-delete {
            background: #fee2e2;
            color: #b91c1c;
        }

        .btn-delete:hover {
            background: #fecaca;
        }

        .empty {
            text-align: center;
            padding: 35px;
            color: #64748b;
        }

        /* RESPONSIVE */

        @media (max-width: 600px) {

            .container {
                padding: 18px;
            }

            .header h2 {
                font-size: 21px;
            }

        }

    </style>

</head>

<body>

    <!-- ==================================
         NAVBAR ADMIN BERSAMA
    =================================== -->

    <?php include __DIR__ . "/includes/navbar.php"; ?>


    <main class="container">

        <!-- ==================================
             HEADER HALAMAN
        =================================== -->

        <div class="header">

            <div>
                <h2>Manajemen Layanan</h2>

                <p>
                    Kelola layanan pencetakan dokumen pada sistem DINDA.
                </p>
            </div>

            <a href="tambah_layanan.php" class="btn btn-primary">
                + Tambah Layanan
            </a>

        </div>


        <!-- ==================================
             RINGKASAN LAYANAN
        =================================== -->

        <div class="summary">

            <p>Total Layanan</p>

            <h3><?= $total_layanan; ?></h3>

        </div>


        <!-- ==================================
             TABEL DATA LAYANAN
        =================================== -->

        <div class="table-card">

            <h3>Daftar Layanan Pencetakan</h3>

            <table>

                <thead>

                    <tr>
                        <th>No.</th>
                        <th>Nama Layanan</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($total_layanan > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($layanan = mysqli_fetch_assoc($result)): ?>

                            <?php
                            $status_layanan = $layanan['status'] ?? 'nonaktif';
                            ?>

                            <tr>

                                <td>
                                    <?= $no++; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($layanan['nama_layanan']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($layanan['kategori'] ?? '-'); ?>
                                </td>

                                <td>
                                    <?= formatRupiah($layanan['harga']); ?>
                                </td>

                                <td>

                                    <span class="badge <?= $status_layanan === 'aktif' ? 'aktif' : 'nonaktif'; ?>">

                                        <?= htmlspecialchars(ucfirst($status_layanan)); ?>

                                    </span>

                                </td>

                                <td>
                                    <?= htmlspecialchars($layanan['created_at'] ?? '-'); ?>
                                </td>

                                <td>

                                    <div class="action">

                                        <!-- TOMBOL EDIT -->

                                        <a
                                            href="edit_layanan.php?id=<?= (int)$layanan['id']; ?>"
                                            class="btn btn-edit">

                                            Edit

                                        </a>


                                        <!-- TOMBOL HAPUS -->

                                        <a
                                            href="hapus_layanan.php?id=<?= (int)$layanan['id']; ?>"
                                            class="btn btn-delete"
                                            onclick="return confirm('Apakah kamu yakin ingin menghapus layanan ini?');">

                                            Hapus

                                        </a>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>

                            <td colspan="7" class="empty">

                                Belum ada layanan yang tersedia.
                                Silakan tambahkan layanan baru.

                            </td>

                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </main>

</body>

</html>
