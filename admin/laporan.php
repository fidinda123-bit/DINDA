
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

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
// 2. FUNGSI BANTU
// ==========================================

// Mengamankan output
function aman($data)
{
    return htmlspecialchars(
        (string) ($data ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Format rupiah
function rupiah($angka)
{
    return "Rp " . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
}

// ==========================================
// 3. RINGKASAN PESANAN
// ==========================================

$query_pesanan = $conn->query("
    SELECT
        COUNT(*) AS total_pesanan,
        COALESCE(SUM(status = 'menunggu'), 0) AS menunggu,
        COALESCE(SUM(status = 'diproses'), 0) AS diproses,
        COALESCE(SUM(status = 'siap_diambil'), 0) AS siap_diambil,
        COALESCE(SUM(status = 'selesai'), 0) AS selesai,
        COALESCE(SUM(status = 'ditolak'), 0) AS ditolak
    FROM orders
");

if (!$query_pesanan) {
    die("Gagal mengambil ringkasan pesanan: " . $conn->error);
}

$pesanan = $query_pesanan->fetch_assoc();

// ==========================================
// 4. RINGKASAN PEMBAYARAN
// ==========================================

$query_pembayaran = $conn->query("
    SELECT
        COUNT(*) AS total_pembayaran,
        COALESCE(SUM(status_pembayaran = 'lunas'), 0) AS jumlah_lunas,
        COALESCE(SUM(status_pembayaran = 'belum_dibayar'), 0) AS belum_dibayar,

        COALESCE(
            SUM(
                CASE
                    WHEN status_pembayaran = 'lunas'
                    THEN jumlah_bayar
                    ELSE 0
                END
            ), 0
        ) AS total_pendapatan,

        COALESCE(
            SUM(
                CASE
                    WHEN status_pembayaran = 'belum_dibayar'
                    THEN jumlah_bayar
                    ELSE 0
                END
            ), 0
        ) AS total_belum_dibayar

    FROM payments
");

if (!$query_pembayaran) {
    die("Gagal mengambil ringkasan pembayaran: " . $conn->error);
}

$pembayaran = $query_pembayaran->fetch_assoc();

// ==========================================
// 5. RINGKASAN HASIL FUZZY
// ==========================================

$query_fuzzy = $conn->query("
    SELECT
        COUNT(*) AS total_hasil,
        COALESCE(SUM(kategori_prioritas = 'tinggi'), 0) AS prioritas_tinggi,
        COALESCE(SUM(kategori_prioritas = 'sedang'), 0) AS prioritas_sedang,
        COALESCE(SUM(kategori_prioritas = 'rendah'), 0) AS prioritas_rendah
    FROM fuzzy_results
");

if (!$query_fuzzy) {
    die("Gagal mengambil ringkasan fuzzy: " . $conn->error);
}

$fuzzy = $query_fuzzy->fetch_assoc();

// ==========================================
// 6. RIWAYAT PESANAN
// ==========================================

$query_riwayat = $conn->query("
    SELECT
        o.id,
        o.nomor_pesanan,
        o.nama_dokumen,
        o.jenis_dokumen,
        o.tingkat_urgensi,
        o.jenis_cetak,
        o.jumlah_salin,
        o.status,
        o.total_biaya,
        o.created_at,
        u.nama_lengkap,
        p.metode_pembayaran,
        p.status_pembayaran,
        f.nilai_prioritas,
        f.kategori_prioritas
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN payments p ON o.id = p.order_id
    LEFT JOIN fuzzy_results f ON o.id = f.order_id
    ORDER BY o.created_at DESC
    LIMIT 50
");

if (!$query_riwayat) {
    die("Gagal mengambil riwayat pesanan: " . $conn->error);
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan - DINDA Admin</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
        }

        .container {
            width: 95%;
            max-width: 1400px;
            margin: 30px auto;
        }

        .judul {
            margin-bottom: 25px;
        }

        .judul h1 {
            margin: 0 0 8px;
            font-size: 27px;
            color: #123b70;
        }

        .judul p {
            margin: 0;
            color: #64748b;
        }

        .bagian {
            margin-bottom: 30px;
        }

        .bagian h2 {
            font-size: 19px;
            margin-bottom: 15px;
            color: #123b70;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .card .label {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .card .angka {
            font-size: 25px;
            font-weight: bold;
            color: #1e293b;
        }

        .card .keterangan {
            color: #94a3b8;
            font-size: 12px;
            margin-top: 8px;
        }

        .tabel-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .tabel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 18px;
            flex-wrap: wrap;
        }

        .tabel-header h2 {
            margin: 0;
            font-size: 19px;
            color: #123b70;
        }

        .tombol {
            display: inline-block;
            border: none;
            padding: 10px 16px;
            border-radius: 7px;
            background: #2563eb;
            color: white;
            cursor: pointer;
            font-weight: bold;
            font-size: 13px;
            text-decoration: none;
        }

        .tombol:hover {
            background: #1d4ed8;
        }

        .tombol-export {
            display: inline-block;
            border: none;
            padding: 10px 16px;
            border-radius: 7px;
            background: #15803d;
            color: white;
            text-decoration: none;
            cursor: pointer;
            font-weight: bold;
            font-size: 13px;
        }

        .tombol-export:hover {
            background: #166534;
        }

        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
        }

        th, td {
            padding: 13px 12px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
            white-space: nowrap;
        }

        th {
            background: #f8fafc;
            color: #475569;
        }

        .status {
            display: inline-block;
            padding: 5px 9px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            background: #e2e8f0;
            color: #334155;
        }

        .status.selesai,
        .status.lunas,
        .status.tinggi {
            background: #dcfce7;
            color: #166534;
        }

        .status.ditolak {
            background: #fee2e2;
            color: #991b1b;
        }

        .status.diproses,
        .status.sedang {
            background: #fef3c7;
            color: #92400e;
        }

        .status.menunggu,
        .status.belum_dibayar,
        .status.rendah {
            background: #e0f2fe;
            color: #075985;
        }

        .kosong {
            text-align: center;
            color: #64748b;
            padding: 25px;
        }

        @media print {

            body {
                background: white;
            }

            .navbar-admin,
            .tombol,
            .tombol-export,
            .no-print {
                display: none !important;
            }

            .container {
                width: 100%;
                max-width: none;
                margin: 0;
            }

            .card,
            .tabel-card {
                box-shadow: none;
                border: 1px solid #ddd;
                break-inside: avoid;
            }

        }

        @media (max-width: 600px) {

            .judul h1 {
                font-size: 22px;
            }

            .container {
                width: 92%;
            }

        }

    </style>

</head>

<body>

<?php
// Memanggil sidebar Admin
require_once __DIR__ . "/includes/navbar.php";
?>

<div class="container">

    <!-- JUDUL -->

    <div class="judul">

        <h1>Laporan DINDA</h1>

        <p>
            Ringkasan pesanan, pembayaran, dan hasil penentuan prioritas pencetakan.
        </p>

    </div>

    <!-- ==================================
         RINGKASAN PESANAN
    =================================== -->

    <div class="bagian">

        <h2>Ringkasan Pesanan</h2>

        <div class="grid">

            <div class="card">
                <div class="label">Total Pesanan</div>
                <div class="angka">
                    <?= (int)$pesanan['total_pesanan']; ?>
                </div>
                <div class="keterangan">Seluruh pesanan masuk</div>
            </div>

            <div class="card">
                <div class="label">Menunggu</div>
                <div class="angka">
                    <?= (int)$pesanan['menunggu']; ?>
                </div>
            </div>

            <div class="card">
                <div class="label">Diproses</div>
                <div class="angka">
                    <?= (int)$pesanan['diproses']; ?>
                </div>
            </div>

            <div class="card">
                <div class="label">Siap Diambil</div>
                <div class="angka">
                    <?= (int)$pesanan['siap_diambil']; ?>
                </div>
            </div>

            <div class="card">
                <div class="label">Selesai</div>
                <div class="angka">
                    <?= (int)$pesanan['selesai']; ?>
                </div>
            </div>

            <div class="card">
                <div class="label">Ditolak</div>
                <div class="angka">
                    <?= (int)$pesanan['ditolak']; ?>
                </div>
            </div>

        </div>

    </div>

    <!-- ==================================
         LAPORAN PEMBAYARAN
    =================================== -->

    <div class="bagian">

        <h2>Laporan Pembayaran</h2>

        <div class="grid">

            <div class="card">
                <div class="label">Total Pendapatan Lunas</div>

                <div class="angka" style="font-size:21px;">
                    <?= rupiah($pembayaran['total_pendapatan']); ?>
                </div>

                <div class="keterangan">
                    Akumulasi pembayaran berstatus lunas
                </div>
            </div>

            <div class="card">
                <div class="label">Pembayaran Belum Lunas</div>

                <div class="angka">
                    <?= (int)$pembayaran['belum_dibayar']; ?>
                </div>

                <div class="keterangan">
                    Jumlah transaksi belum dibayar
                </div>
            </div>

            <div class="card">
                <div class="label">Nilai Belum Dibayar</div>

                <div class="angka" style="font-size:21px;">
                    <?= rupiah($pembayaran['total_belum_dibayar']); ?>
                </div>
            </div>

            <div class="card">
                <div class="label">Total Transaksi</div>

                <div class="angka">
                    <?= (int)$pembayaran['total_pembayaran']; ?>
                </div>
            </div>

        </div>

    </div>

    <!-- ==================================
         LAPORAN FUZZY
    =================================== -->

    <div class="bagian">

        <h2>Laporan Prioritas Fuzzy</h2>

        <div class="grid">

            <div class="card">
                <div class="label">Total Hasil Fuzzy</div>

                <div class="angka">
                    <?= (int)$fuzzy['total_hasil']; ?>
                </div>
            </div>

            <div class="card">
                <div class="label">Prioritas Tinggi</div>

                <div class="angka">
                    <?= (int)$fuzzy['prioritas_tinggi']; ?>
                </div>
            </div>

            <div class="card">
                <div class="label">Prioritas Sedang</div>

                <div class="angka">
                    <?= (int)$fuzzy['prioritas_sedang']; ?>
                </div>
            </div>

            <div class="card">
                <div class="label">Prioritas Rendah</div>

                <div class="angka">
                    <?= (int)$fuzzy['prioritas_rendah']; ?>
                </div>
            </div>

        </div>

    </div>

    <!-- ==================================
         RIWAYAT PESANAN
    =================================== -->

    <div class="tabel-card">

        <div class="tabel-header">

            <h2>Riwayat Pesanan Terbaru</h2>

            <div class="no-print" style="display:flex;gap:10px;flex-wrap:wrap;">

                <a href="export_laporan.php" class="tombol-export">
                    Export Excel (CSV)
                </a>

                <button class="tombol" onclick="window.print()">
                    Cetak Laporan
                </button>

            </div>

        </div>

        <div class="table-responsive">

            <table>

                <thead>

                    <tr>
                        <th>No.</th>
                        <th>Nomor Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Nama Dokumen</th>
                        <th>Urgensi</th>
                        <th>Jumlah Salinan</th>
                        <th>Total Biaya</th>
                        <th>Status Pesanan</th>
                        <th>Pembayaran</th>
                        <th>Prioritas Fuzzy</th>
                        <th>Nilai Prioritas</th>
                        <th>Tanggal</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($query_riwayat->num_rows > 0): ?>

                    <?php $no = 1; ?>

                    <?php while ($row = $query_riwayat->fetch_assoc()): ?>

                        <tr>

                            <td><?= $no++; ?></td>

                            <td>
                                <?= aman($row['nomor_pesanan']); ?>
                            </td>

                            <td>
                                <?= aman($row['nama_lengkap'] ?: '-'); ?>
                            </td>

                            <td>
                                <?= aman($row['nama_dokumen']); ?>
                            </td>

                            <td>

                                <span class="status <?= aman($row['tingkat_urgensi']); ?>">
                                    <?= aman(ucfirst($row['tingkat_urgensi'])); ?>
                                </span>

                            </td>

                            <td>
                                <?= (int)$row['jumlah_salin']; ?>
                            </td>

                            <td>
                                <?= rupiah($row['total_biaya']); ?>
                            </td>

                            <td>

                                <span class="status <?= aman($row['status']); ?>">
                                    <?= aman(
                                        str_replace(
                                            '_',
                                            ' ',
                                            ucfirst($row['status'] ?? '-')
                                        )
                                    ); ?>
                                </span>

                            </td>

                            <td>

                                <span class="status <?= aman($row['status_pembayaran'] ?? ''); ?>">
                                    <?= aman(
                                        str_replace(
                                            '_',
                                            ' ',
                                            ucfirst($row['status_pembayaran'] ?? '-')
                                        )
                                    ); ?>
                                </span>

                            </td>

                            <td>

                                <?php if ($row['kategori_prioritas']): ?>

                                    <span class="status <?= aman($row['kategori_prioritas']); ?>">
                                        <?= aman(ucfirst($row['kategori_prioritas'])); ?>
                                    </span>

                                <?php else: ?>

                                    -

                                <?php endif; ?>

                            </td>

                            <td>

                                <?= $row['nilai_prioritas'] !== null
                                    ? number_format(
                                        (float)$row['nilai_prioritas'],
                                        4,
                                        ',',
                                        '.'
                                    )
                                    : '-'; ?>

                            </td>

                            <td>

                                <?= $row['created_at']
                                    ? date(
                                        'd-m-Y H:i',
                                        strtotime($row['created_at'])
                                    )
                                    : '-'; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="12" class="kosong">
                            Belum ada data pesanan.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <p style="font-size:12px;color:#64748b;margin-top:15px;">
            Menampilkan maksimal 50 pesanan terbaru.
            Untuk mengunduh seluruh data, gunakan tombol Export Excel (CSV).
        </p>

    </div>

</div>

</body>
</html>

<?php
$conn->close();
?>
