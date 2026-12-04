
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
    header("Location: login.php");
    exit;
}

// ==========================================
// 2. CSRF TOKEN
// ==========================================

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrf_token = $_SESSION["csrf_token"];

$pesan = "";
$jenis_pesan = "";

// ==========================================
// 3. DAFTAR STATUS DAN ALUR PESANAN
// ==========================================

$daftar_status = [
    "menunggu" => "Menunggu",
    "diproses" => "Sedang Diproses",
    "siap_diambil" => "Siap Diambil",
    "selesai" => "Selesai",
    "ditolak" => "Ditolak"
];

$alur_status = [
    "menunggu" => ["diproses", "ditolak"],
    "diproses" => ["siap_diambil", "ditolak"],
    "siap_diambil" => ["selesai"],
    "selesai" => [],
    "ditolak" => []
];

$daftar_urgensi = [
    "rendah" => "Rendah",
    "sedang" => "Sedang",
    "tinggi" => "Tinggi"
];

// ==========================================
// 4. MENGAMBIL FILTER PENCARIAN
// ==========================================

$keyword = trim($_GET["keyword"] ?? "");

$filter_status = $_GET["status"] ?? "";
$filter_urgensi = $_GET["urgensi"] ?? "";

// Memastikan filter status valid
if (!array_key_exists($filter_status, $daftar_status)) {
    $filter_status = "";
}

// Memastikan filter urgensi valid
if (!array_key_exists($filter_urgensi, $daftar_urgensi)) {
    $filter_urgensi = "";
}

// ==========================================
// 5. PROSES PERUBAHAN STATUS PESANAN
// ==========================================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";
    $id_pesanan = (int) ($_POST["id_pesanan"] ?? 0);
    $status_baru = $_POST["status_baru"] ?? "";
    $keterangan = trim($_POST["keterangan"] ?? "");

    if (!hash_equals($csrf_token, $token)) {

        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $jenis_pesan = "error";

    } elseif ($id_pesanan <= 0) {

        $pesan = "ID pesanan tidak valid.";
        $jenis_pesan = "error";

    } elseif (!array_key_exists($status_baru, $daftar_status)) {

        $pesan = "Status pesanan tidak valid.";
        $jenis_pesan = "error";

    } elseif ($status_baru === "ditolak" && $keterangan === "") {

        $pesan = "Alasan penolakan wajib diisi.";
        $jenis_pesan = "error";

    } else {

        try {

            $conn->begin_transaction();

            // Mengambil status pesanan dan mengunci baris
            $stmt = $conn->prepare("
                SELECT status
                FROM orders
                WHERE id = ?
                FOR UPDATE
            ");

            $stmt->bind_param("i", $id_pesanan);
            $stmt->execute();

            $hasil = $stmt->get_result();
            $pesanan = $hasil->fetch_assoc();

            $stmt->close();

            if (!$pesanan) {
                throw new Exception("Pesanan tidak ditemukan.");
            }

            $status_lama = $pesanan["status"];

            // Memeriksa perubahan status yang diperbolehkan
            if (
                !isset($alur_status[$status_lama]) ||
                !in_array($status_baru, $alur_status[$status_lama], true)
            ) {
                throw new Exception(
                    "Perubahan status tidak diperbolehkan."
                );
            }

            // Memperbarui status pesanan
            $stmt = $conn->prepare("
                UPDATE orders
                SET status = ?
                WHERE id = ?
            ");

            $stmt->bind_param("si", $status_baru, $id_pesanan);
            $stmt->execute();
            $stmt->close();

            // Menyimpan riwayat perubahan status
            $admin_id = (int) $_SESSION["user_id"];

            $stmt = $conn->prepare("
                INSERT INTO order_status_history
                (
                    order_id,
                    admin_id,
                    status_sebelumnya,
                    status_baru,
                    keterangan
                )
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "iisss",
                $id_pesanan,
                $admin_id,
                $status_lama,
                $status_baru,
                $keterangan
            );

            $stmt->execute();
            $stmt->close();

            // Menyimpan seluruh perubahan
            $conn->commit();

            $pesan = "Status pesanan berhasil diperbarui.";
            $jenis_pesan = "success";

        } catch (Throwable $e) {

            $conn->rollback();

            $pesan = $e->getMessage();
            $jenis_pesan = "error";
        }
    }
}

// ==========================================
// 6. MENGAMBIL DATA PESANAN DENGAN FILTER
// ==========================================

$keyword_like = "%" . $keyword . "%";

$query = "
    SELECT
        orders.*,
        users.nama_lengkap
    FROM orders
    INNER JOIN users
        ON orders.user_id = users.id
    WHERE
        (
            ? = ''
            OR orders.nomor_pesanan LIKE ?
            OR users.nama_lengkap LIKE ?
            OR orders.nama_dokumen LIKE ?
        )
        AND (? = '' OR orders.status = ?)
        AND (? = '' OR orders.tingkat_urgensi = ?)
    ORDER BY orders.created_at DESC
";

$stmt_data = $conn->prepare($query);

$stmt_data->bind_param(
    "ssssssss",
    $keyword,
    $keyword_like,
    $keyword_like,
    $keyword_like,
    $filter_status,
    $filter_status,
    $filter_urgensi,
    $filter_urgensi
);

$stmt_data->execute();

$result = $stmt_data->get_result();

// ==========================================
// 7. FUNGSI BANTU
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
    $daftar = [
        "menunggu" => "Menunggu",
        "diproses" => "Sedang Diproses",
        "siap_diambil" => "Siap Diambil",
        "selesai" => "Selesai",
        "ditolak" => "Ditolak"
    ];

    return $daftar[$status] ?? ucfirst($status);
}

function formatUrgensi($urgensi)
{
    $daftar = [
        "rendah" => "Rendah",
        "sedang" => "Sedang",
        "tinggi" => "Tinggi"
    ];

    return $daftar[$urgensi] ?? ucfirst($urgensi);
}

function rupiah($angka)
{
    return "Rp " . number_format(
        (float) $angka,
        0,
        ",",
        "."
    );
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

    return $warna[$status] ?? "menunggu";
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Kelola Pesanan - DINDA</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .container {
            max-width: 1400px;
            margin: 35px auto;
            padding: 0 25px;
        }

        .header {
            margin-bottom: 25px;
        }

        .header h1 {
            margin: 0 0 8px;
            color: #243b64;
            font-size: 27px;
        }

        .header p {
            margin: 0;
            color: #777;
            font-size: 14px;
        }

        /* PESAN */

        .pesan {
            padding: 14px 18px;
            margin-bottom: 20px;
            border-radius: 7px;
            font-size: 14px;
        }

        .pesan.success {
            background: #d4edda;
            color: #155724;
        }

        .pesan.error {
            background: #f8d7da;
            color: #721c24;
        }

        /* FILTER */

        .filter-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        }

        .filter-card h3 {
            margin: 0 0 15px;
            color: #243b64;
            font-size: 16px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr auto auto;
            gap: 12px;
            align-items: end;
        }

        .filter-group label {
            display: block;
            margin-bottom: 7px;
            font-size: 12px;
            font-weight: bold;
            color: #475569;
        }

        .filter-group input,
        .filter-group select {
            width: 100%;
            padding: 11px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 13px;
            background: white;
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #2563eb;
        }

        .btn-filter,
        .btn-reset {
            display: inline-block;
            padding: 11px 16px;
            border-radius: 6px;
            text-decoration: none;
            text-align: center;
            border: none;
            cursor: pointer;
            font-size: 13px;
            font-weight: bold;
            white-space: nowrap;
        }

        .btn-filter {
            background: #243b64;
            color: white;
        }

        .btn-filter:hover {
            background: #172b4d;
        }

        .btn-reset {
            background: #e5e7eb;
            color: #374151;
        }

        .btn-reset:hover {
            background: #d1d5db;
        }

        .hasil-filter {
            margin-top: 15px;
            color: #64748b;
            font-size: 13px;
        }

        /* TABEL */

        .card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th, td {
            padding: 13px 12px;
            text-align: left;
            border-bottom: 1px solid #eee;
            vertical-align: middle;
        }

        th {
            background: #f5f7fb;
            color: #344767;
            font-size: 13px;
            white-space: nowrap;
        }

        td {
            font-size: 13px;
        }

        .nomor {
            font-weight: bold;
            color: #243b64;
        }

        /* LABEL STATUS */

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            white-space: nowrap;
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

        /* FORM AKSI */

        .form-aksi {
            min-width: 210px;
        }

        .form-aksi select,
        .form-aksi textarea {
            width: 100%;
            padding: 9px;
            margin-bottom: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 12px;
            font-family: Arial, sans-serif;
        }

        .form-aksi select:focus,
        .form-aksi textarea:focus {
            outline: none;
            border-color: #2563eb;
        }

        .form-aksi textarea {
            min-height: 65px;
            resize: vertical;
            display: none;
        }

        /* TOMBOL */

        .btn {
            display: inline-block;
            border: none;
            border-radius: 5px;
            padding: 9px 13px;
            cursor: pointer;
            font-size: 12px;
            font-weight: bold;
        }

        .btn-simpan {
            width: 100%;
            background: #243b64;
            color: white;
        }

        .btn-simpan:hover {
            background: #172b4d;
        }

        .kosong {
            padding: 35px;
            text-align: center;
            color: #777;
        }

        /* RESPONSIVE */

        @media (max-width: 1000px) {
            .filter-form {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .filter-keyword {
                grid-column: 1 / -1;
            }
        }

        @media (max-width: 768px) {
            .container {
                margin: 25px auto;
                padding: 0 12px;
            }

            .header h1 {
                font-size: 23px;
            }

            .card,
            .filter-card {
                padding: 12px;
            }

            .filter-form {
                grid-template-columns: 1fr;
            }

            .filter-keyword {
                grid-column: auto;
            }

            .btn-filter,
            .btn-reset {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<?php
// ==========================================
// 8. MEMANGGIL SIDEBAR ADMIN
// ==========================================

require_once __DIR__ . "/includes/navbar.php";
?>

<main class="container">

    <div class="header">

        <h1>Kelola Pesanan</h1>

        <p>
            Kelola, cari, dan perbarui status pesanan pelanggan DINDA.
        </p>

    </div>

    <?php if ($pesan !== ""): ?>

        <div class="pesan <?= e($jenis_pesan) ?>">
            <?= e($pesan) ?>
        </div>

    <?php endif; ?>

    <!-- ==================================
         FORM PENCARIAN DAN FILTER
    =================================== -->

    <div class="filter-card">

        <h3>Pencarian dan Filter Pesanan</h3>

        <form method="GET" class="filter-form">

            <div class="filter-group filter-keyword">

                <label for="keyword">
                    Cari Pesanan
                </label>

                <input
                    type="text"
                    id="keyword"
                    name="keyword"
                    placeholder="Nomor pesanan, nama pelanggan, atau dokumen..."
                    value="<?= e($keyword) ?>"
                >

            </div>

            <div class="filter-group">

                <label for="status">
                    Filter Status
                </label>

                <select name="status" id="status">

                    <option value="">Semua Status</option>

                    <?php foreach ($daftar_status as $nilai => $label): ?>

                        <option
                            value="<?= e($nilai) ?>"
                            <?= $filter_status === $nilai ? "selected" : "" ?>
                        >
                            <?= e($label) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <div class="filter-group">

                <label for="urgensi">
                    Filter Urgensi
                </label>

                <select name="urgensi" id="urgensi">

                    <option value="">Semua Urgensi</option>

                    <?php foreach ($daftar_urgensi as $nilai => $label): ?>

                        <option
                            value="<?= e($nilai) ?>"
                            <?= $filter_urgensi === $nilai ? "selected" : "" ?>
                        >
                            <?= e($label) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

            </div>

            <button type="submit" class="btn-filter">
                Cari / Filter
            </button>

            <a href="pesanan.php" class="btn-reset">
                Reset
            </a>

        </form>

        <div class="hasil-filter">
            Data yang ditampilkan:
            <strong><?= $result->num_rows ?></strong> pesanan.
        </div>

    </div>

    <!-- ==================================
         TABEL PESANAN
    =================================== -->

    <div class="card">

        <div class="table-wrapper">

            <table>

                <thead>

                    <tr>
                        <th>No.</th>
                        <th>Nomor Pesanan</th>
                        <th>Pelanggan</th>
                        <th>Nama Dokumen</th>
                        <th>Urgensi</th>
                        <th>Total Biaya</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php $no = 1; ?>

                    <?php while ($row = $result->fetch_assoc()): ?>

                        <?php
                            $status_sekarang = $row["status"] ?? "menunggu";

                            $pilihan_status =
                                $alur_status[$status_sekarang] ?? [];
                        ?>

                        <tr>

                            <td><?= $no++ ?></td>

                            <td class="nomor">
                                <?= e($row["nomor_pesanan"]) ?>
                            </td>

                            <td>
                                <?= e($row["nama_lengkap"]) ?>
                            </td>

                            <td>
                                <?= e($row["nama_dokumen"]) ?>
                            </td>

                            <td>
                                <?= e(
                                    formatUrgensi(
                                        $row["tingkat_urgensi"]
                                    )
                                ) ?>
                            </td>

                            <td>
                                <?= e(rupiah($row["total_biaya"])) ?>
                            </td>

                            <td>

                                <span class="status <?= e(warnaStatus($status_sekarang)) ?>">
                                    <?= e(formatStatus($status_sekarang)) ?>
                                </span>

                            </td>

                            <td>

                                <form
                                    method="POST"
                                    class="form-aksi"
                                    onsubmit="return konfirmasiPerubahan(this);"
                                >

                                    <input
                                        type="hidden"
                                        name="csrf_token"
                                        value="<?= e($csrf_token) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="id_pesanan"
                                        value="<?= (int) $row["id"] ?>"
                                    >

                                    <?php if (!empty($pilihan_status)): ?>

                                        <select
                                            name="status_baru"
                                            class="pilih-status"
                                            required
                                        >

                                            <option value="">
                                                Pilih Status
                                            </option>

                                            <?php foreach ($pilihan_status as $status): ?>

                                                <option value="<?= e($status) ?>">
                                                    <?= e(formatStatus($status)) ?>
                                                </option>

                                            <?php endforeach; ?>

                                        </select>

                                        <textarea
                                            name="keterangan"
                                            class="alasan-penolakan"
                                            placeholder="Tuliskan alasan penolakan..."
                                        ></textarea>

                                        <button
                                            type="submit"
                                            class="btn btn-simpan"
                                        >
                                            Simpan Perubahan
                                        </button>

                                    <?php else: ?>

                                        <span style="color:#888;">
                                            Tidak ada aksi
                                        </span>

                                    <?php endif; ?>

                                </form>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>

                        <td colspan="8" class="kosong">
                            Tidak ada pesanan yang sesuai dengan pencarian atau filter.
                        </td>

                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</main>

<script>

// ==========================================
// 9. MENAMPILKAN ALASAN PENOLAKAN
// ==========================================

document.querySelectorAll(".pilih-status").forEach(function(select) {

    select.addEventListener("change", function() {

        const form = this.closest("form");

        const textarea = form.querySelector(
            ".alasan-penolakan"
        );

        if (this.value === "ditolak") {

            textarea.style.display = "block";
            textarea.required = true;

        } else {

            textarea.style.display = "none";
            textarea.required = false;
            textarea.value = "";

        }

    });

});

// ==========================================
// 10. KONFIRMASI PERUBAHAN STATUS
// ==========================================

function konfirmasiPerubahan(form) {

    const select = form.querySelector(".pilih-status");

    const textarea = form.querySelector(
        ".alasan-penolakan"
    );

    if (!select.value) {

        alert("Silakan pilih status pesanan terlebih dahulu.");

        return false;
    }

    if (
        select.value === "ditolak" &&
        textarea.value.trim() === ""
    ) {

        alert("Alasan penolakan wajib diisi.");

        textarea.focus();

        return false;
    }

    const namaStatus =
        select.options[select.selectedIndex].text;

    return confirm(
        "Apakah Anda yakin ingin mengubah status pesanan menjadi " +
        namaStatus + "?"
    );
}

</script>

</body>
</html>

<?php
$stmt_data->close();
$conn->close();
?>
