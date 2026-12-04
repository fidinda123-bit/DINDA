
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// ==========================================
// 1. CEK HAK AKSES ADMIN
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
// 2. TOKEN KEAMANAN
// ==========================================

if (empty($_SESSION['csrf_pelanggan'])) {
    $_SESSION['csrf_pelanggan'] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION['csrf_pelanggan'];

$pesan = "";
$jenis_pesan = "";

// ==========================================
// 3. PROSES AKTIF / NONAKTIFKAN PELANGGAN
// ==========================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ubah_status'])) {

    $token_dikirim = $_POST['csrf_token'] ?? '';

    if (!hash_equals($csrf_token, $token_dikirim)) {
        die("Permintaan tidak valid. Silakan muat ulang halaman.");
    }

    $pelanggan_id = (int) ($_POST['pelanggan_id'] ?? 0);

    if ($pelanggan_id <= 0) {
        die("ID pelanggan tidak valid.");
    }

    // Mengambil status pelanggan
    $stmt = $conn->prepare("
        SELECT status
        FROM users
        WHERE id = ? AND role = 'pelanggan'
    ");

    $stmt->bind_param("i", $pelanggan_id);
    $stmt->execute();

    $data_pelanggan = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$data_pelanggan) {
        header("Location: pelanggan.php?pesan=tidak_ditemukan");
        exit;
    }

    // Membalik status pelanggan
    $status_sekarang = $data_pelanggan['status'];

    $status_baru = ($status_sekarang === 'aktif')
        ? 'nonaktif'
        : 'aktif';

    // Memperbarui status
    $stmt = $conn->prepare("
        UPDATE users
        SET status = ?
        WHERE id = ? AND role = 'pelanggan'
    ");

    $stmt->bind_param("si", $status_baru, $pelanggan_id);

    if ($stmt->execute()) {
        $stmt->close();

        header("Location: pelanggan.php?pesan=status_berhasil");
        exit;
    } else {
        $stmt->close();
        $pesan = "Gagal memperbarui status pelanggan.";
        $jenis_pesan = "error";
    }
}

// ==========================================
// 4. PESAN NOTIFIKASI
// ==========================================

if (isset($_GET['pesan'])) {

    if ($_GET['pesan'] === 'status_berhasil') {
        $pesan = "Status akun pelanggan berhasil diperbarui.";
        $jenis_pesan = "success";
    } elseif ($_GET['pesan'] === 'tidak_ditemukan') {
        $pesan = "Data pelanggan tidak ditemukan.";
        $jenis_pesan = "error";
    }
}

// ==========================================
// 5. MENGHITUNG JUMLAH PELANGGAN
// ==========================================

$query_total = "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'aktif' THEN 1 ELSE 0 END) AS aktif,
        SUM(CASE WHEN status = 'nonaktif' THEN 1 ELSE 0 END) AS nonaktif
    FROM users
    WHERE role = 'pelanggan'
";

$result_total = mysqli_query($conn, $query_total);

if (!$result_total) {
    die("Gagal menghitung pelanggan: " . mysqli_error($conn));
}

$statistik = mysqli_fetch_assoc($result_total);

$total_pelanggan = (int) ($statistik['total'] ?? 0);
$total_aktif = (int) ($statistik['aktif'] ?? 0);
$total_nonaktif = (int) ($statistik['nonaktif'] ?? 0);

// ==========================================
// 6. MENGAMBIL DATA SELURUH PELANGGAN
// ==========================================

$query_pelanggan = "
    SELECT
        id,
        nama_lengkap,
        email,
        no_hp,
        alamat,
        status,
        created_at
    FROM users
    WHERE role = 'pelanggan'
    ORDER BY created_at DESC
";

$result_pelanggan = mysqli_query($conn, $query_pelanggan);

if (!$result_pelanggan) {
    die("Gagal mengambil data pelanggan: " . mysqli_error($conn));
}

// ==========================================
// 7. MENGAMBIL DETAIL PELANGGAN JIKA DIPILIH
// ==========================================

$detail_pelanggan = null;
$result_riwayat = null;

if (isset($_GET['detail'])) {

    $detail_id = (int) $_GET['detail'];

    if ($detail_id > 0) {

        $stmt = $conn->prepare("
            SELECT
                id,
                nama_lengkap,
                email,
                no_hp,
                alamat,
                status,
                created_at
            FROM users
            WHERE id = ? AND role = 'pelanggan'
        ");

        $stmt->bind_param("i", $detail_id);
        $stmt->execute();

        $detail_pelanggan = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Mengambil riwayat pesanan pelanggan
        if ($detail_pelanggan) {

            $stmt = $conn->prepare("
                SELECT
                    nomor_pesanan,
                    nama_dokumen,
                    status,
                    total_biaya,
                    created_at
                FROM orders
                WHERE user_id = ?
                ORDER BY created_at DESC
            ");

            $stmt->bind_param("i", $detail_id);
            $stmt->execute();

            $result_riwayat = $stmt->get_result();
        }
    }
}

// ==========================================
// 8. FUNGSI FORMAT STATUS
// ==========================================

function statusPelanggan($status)
{
    if ($status === 'aktif') {
        return 'Aktif';
    }

    return 'Nonaktif';
}

function statusPesanan($status)
{
    $daftar_status = [
        'menunggu' => 'Menunggu',
        'diproses' => 'Diproses',
        'siap_diambil' => 'Siap Diambil',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak'
    ];

    return $daftar_status[$status] ?? ucfirst($status);
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Pelanggan - DINDA</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        .container {
            width: 95%;
            max-width: 1400px;
            margin: 30px auto;
        }

        .header {
            margin-bottom: 25px;
        }

        .header h1 {
            font-size: 26px;
            margin-bottom: 8px;
        }

        .header p {
            color: #64748b;
            font-size: 14px;
        }

        /* Statistik */

        .statistik {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .stat-card h3 {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 12px;
        }

        .stat-card h2 {
            font-size: 28px;
        }

        .stat-total h2 {
            color: #2563eb;
        }

        .stat-aktif h2 {
            color: #16a34a;
        }

        .stat-nonaktif h2 {
            color: #dc2626;
        }

        /* Notifikasi */

        .alert {
            padding: 14px 18px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert.success {
            background: #dcfce7;
            color: #166534;
        }

        .alert.error {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Tabel */

        .table-container {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            overflow-x: auto;
        }

        .table-header {
            margin-bottom: 20px;
        }

        .table-header h2 {
            font-size: 19px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th {
            background: #1e293b;
            color: white;
            padding: 13px;
            text-align: left;
            font-size: 13px;
        }

        td {
            padding: 13px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
        }

        tr:hover td {
            background: #f8fafc;
        }

        /* Badge */

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .badge-aktif {
            background: #dcfce7;
            color: #166534;
        }

        .badge-nonaktif {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Tombol */

        .aksi {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            border: none;
            padding: 8px 11px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn-detail {
            background: #2563eb;
            color: white;
        }

        .btn-detail:hover {
            background: #1d4ed8;
        }

        .btn-aktif {
            background: #dcfce7;
            color: #166534;
        }

        .btn-aktif:hover {
            background: #bbf7d0;
        }

        .btn-nonaktif {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn-nonaktif:hover {
            background: #fecaca;
        }

        .kosong {
            text-align: center;
            padding: 30px;
            color: #64748b;
        }

        /* Detail pelanggan */

        .detail-container {
            background: white;
            margin-top: 25px;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .detail-container h2 {
            margin-bottom: 20px;
            font-size: 20px;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .detail-item {
            background: #f8fafc;
            padding: 15px;
            border-radius: 7px;
        }

        .detail-item small {
            display: block;
            color: #64748b;
            margin-bottom: 7px;
        }

        .detail-item strong {
            font-size: 14px;
            overflow-wrap: anywhere;
        }

        .riwayat-title {
            margin: 25px 0 15px;
        }

        .btn-kembali {
            background: #64748b;
            color: white;
            margin-bottom: 20px;
        }

        .btn-kembali:hover {
            background: #475569;
        }

        @media (max-width: 768px) {
            .statistik {
                grid-template-columns: 1fr;
            }

            .detail-grid {
                grid-template-columns: 1fr;
            }

            .header h1 {
                font-size: 22px;
            }
        }
    </style>

</head>

<body>

    <!-- NAVBAR ADMIN BERSAMA -->
    <?php include __DIR__ . "/includes/navbar.php"; ?>

    <main class="container">

        <!-- JUDUL HALAMAN -->

        <div class="header">
            <h1>Manajemen Pelanggan</h1>
            <p>
                Kelola data akun dan pantau aktivitas pelanggan DINDA.
            </p>
        </div>

        <!-- NOTIFIKASI -->

        <?php if ($pesan !== ''): ?>
            <div class="alert <?= htmlspecialchars($jenis_pesan); ?>">
                <?= htmlspecialchars($pesan); ?>
            </div>
        <?php endif; ?>

        <!-- STATISTIK PELANGGAN -->

        <section class="statistik">

            <div class="stat-card stat-total">
                <h3>Total Pelanggan</h3>
                <h2><?= $total_pelanggan; ?></h2>
            </div>

            <div class="stat-card stat-aktif">
                <h3>Pelanggan Aktif</h3>
                <h2><?= $total_aktif; ?></h2>
            </div>

            <div class="stat-card stat-nonaktif">
                <h3>Pelanggan Nonaktif</h3>
                <h2><?= $total_nonaktif; ?></h2>
            </div>

        </section>

        <!-- TABEL PELANGGAN -->

        <section class="table-container">

            <div class="table-header">
                <h2>Daftar Pelanggan</h2>
            </div>

            <table>

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>No. HP</th>
                        <th>Alamat</th>
                        <th>Status</th>
                        <th>Tanggal Daftar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result_pelanggan) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($pelanggan = mysqli_fetch_assoc($result_pelanggan)): ?>

                            <?php
                            $status = $pelanggan['status'] ?? 'nonaktif';
                            ?>

                            <tr>

                                <td><?= $no++; ?></td>

                                <td>
                                    <?= htmlspecialchars($pelanggan['nama_lengkap']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($pelanggan['email']); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($pelanggan['no_hp'] ?? '-'); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($pelanggan['alamat'] ?? '-'); ?>
                                </td>

                                <td>
                                    <span class="badge <?= $status === 'aktif' ? 'badge-aktif' : 'badge-nonaktif'; ?>">
                                        <?= htmlspecialchars(statusPelanggan($status)); ?>
                                    </span>
                                </td>

                                <td>
                                    <?= !empty($pelanggan['created_at'])
                                        ? date('d-m-Y', strtotime($pelanggan['created_at']))
                                        : '-'; ?>
                                </td>

                                <td>

                                    <div class="aksi">

                                        <!-- TOMBOL DETAIL -->

                                        <a
                                            href="pelanggan.php?detail=<?= (int)$pelanggan['id']; ?>"
                                            class="btn btn-detail">
                                            Detail
                                        </a>

                                        <!-- TOMBOL UBAH STATUS -->

                                        <form method="POST"
                                              action="pelanggan.php"
                                              onsubmit="return confirm('Apakah kamu yakin ingin mengubah status akun pelanggan ini?');">

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= htmlspecialchars($csrf_token); ?>">

                                            <input
                                                type="hidden"
                                                name="pelanggan_id"
                                                value="<?= (int)$pelanggan['id']; ?>">

                                            <button
                                                type="submit"
                                                name="ubah_status"
                                                class="btn <?= $status === 'aktif' ? 'btn-nonaktif' : 'btn-aktif'; ?>">

                                                <?= $status === 'aktif'
                                                    ? 'Nonaktifkan'
                                                    : 'Aktifkan'; ?>

                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8" class="kosong">
                                Belum ada pelanggan yang terdaftar.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </section>

        <!-- DETAIL PELANGGAN DAN RIWAYAT PESANAN -->

        <?php if (isset($_GET['detail'])): ?>

            <?php if ($detail_pelanggan): ?>

                <section class="detail-container">

                    <a href="pelanggan.php" class="btn btn-kembali">
                        Kembali ke Daftar Pelanggan
                    </a>

                    <h2>Detail Akun Pelanggan</h2>

                    <div class="detail-grid">

                        <div class="detail-item">
                            <small>Nama Lengkap</small>
                            <strong>
                                <?= htmlspecialchars($detail_pelanggan['nama_lengkap']); ?>
                            </strong>
                        </div>

                        <div class="detail-item">
                            <small>Email</small>
                            <strong>
                                <?= htmlspecialchars($detail_pelanggan['email']); ?>
                            </strong>
                        </div>

                        <div class="detail-item">
                            <small>Nomor HP</small>
                            <strong>
                                <?= htmlspecialchars($detail_pelanggan['no_hp'] ?? '-'); ?>
                            </strong>
                        </div>

                        <div class="detail-item">
                            <small>Status Akun</small>
                            <strong>
                                <?= htmlspecialchars(statusPelanggan($detail_pelanggan['status'] ?? 'nonaktif')); ?>
                            </strong>
                        </div>

                        <div class="detail-item">
                            <small>Alamat</small>
                            <strong>
                                <?= htmlspecialchars($detail_pelanggan['alamat'] ?? '-'); ?>
                            </strong>
                        </div>

                        <div class="detail-item">
                            <small>Tanggal Registrasi</small>
                            <strong>
                                <?= !empty($detail_pelanggan['created_at'])
                                    ? date('d-m-Y H:i', strtotime($detail_pelanggan['created_at']))
                                    : '-'; ?>
                            </strong>
                        </div>

                    </div>

                    <!-- RIWAYAT PESANAN -->

                    <h2 class="riwayat-title">
                        Riwayat Pesanan Pelanggan
                    </h2>

                    <div style="overflow-x:auto;">

                        <table>

                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nomor Pesanan</th>
                                    <th>Nama Dokumen</th>
                                    <th>Status Pesanan</th>
                                    <th>Total Biaya</th>
                                    <th>Tanggal Pesanan</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($result_riwayat && $result_riwayat->num_rows > 0): ?>

                                    <?php $no_riwayat = 1; ?>

                                    <?php while ($riwayat = $result_riwayat->fetch_assoc()): ?>

                                        <tr>

                                            <td><?= $no_riwayat++; ?></td>

                                            <td>
                                                <?= htmlspecialchars($riwayat['nomor_pesanan']); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars($riwayat['nama_dokumen']); ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(statusPesanan($riwayat['status'])); ?>
                                            </td>

                                            <td>
                                                Rp <?= number_format((float)$riwayat['total_biaya'], 0, ',', '.'); ?>
                                            </td>

                                            <td>
                                                <?= !empty($riwayat['created_at'])
                                                    ? date('d-m-Y H:i', strtotime($riwayat['created_at']))
                                                    : '-'; ?>
                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="6" class="kosong">
                                            Pelanggan ini belum memiliki pesanan.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </section>

            <?php else: ?>

                <section class="detail-container">
                    <p>Data pelanggan yang diminta tidak ditemukan.</p>
                    <br>
                    <a href="pelanggan.php" class="btn btn-kembali">
                        Kembali ke Daftar Pelanggan
                    </a>
                </section>

            <?php endif; ?>

        <?php endif; ?>

    </main>

</body>
</html>
