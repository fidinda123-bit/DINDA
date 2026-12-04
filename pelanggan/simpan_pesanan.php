
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";
require_once __DIR__ . "/../config/fuzzy.php";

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

// ==========================================
// 2. PEMERIKSAAN METODE REQUEST
// ==========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: buat_pesanan.php");
    exit;
}

// ==========================================
// 3. MEMERIKSA DATA PESANAN
// ==========================================

if (!isset($_SESSION["draft_pesanan"])) {
    die("Data konfirmasi tidak ditemukan. Silakan buat pesanan kembali.");
}

$data = $_SESSION["draft_pesanan"];

$user_id = (int) $_SESSION["user_id"];

// ==========================================
// 4. MENGAMBIL DATA DARI KONFIRMASI
// ==========================================

$nama_dokumen = trim($data["nama_dokumen"] ?? "");
$jenis_dokumen = strtolower(trim($data["jenis_dokumen"] ?? ""));

$skor_urgensi = filter_var(
    $data["skor_urgensi"] ?? null,
    FILTER_VALIDATE_FLOAT
);

$jenis_cetak = $data["jenis_cetak"] ?? "";
$jumlah_salin = (int) ($data["jumlah_salin"] ?? 0);
$jenis_kertas = $data["jenis_kertas"] ?? "";
$penjilidan = $data["penjilidan"] ?? "tanpa_jilid";
$catatan = $data["catatan"] ?? "";

// Memvalidasi skor urgensi
if (
    $skor_urgensi === false ||
    $skor_urgensi === null ||
    $skor_urgensi < 0 ||
    $skor_urgensi > 10
) {
    die("Skor urgensi tidak valid. Silakan buat pesanan kembali.");
}

$skor_urgensi = round((float) $skor_urgensi, 1);

// Menentukan kategori berdasarkan skor urgensi
$urgensi = $skor_urgensi < 3.5
    ? "rendah"
    : ($skor_urgensi <= 6.5 ? "sedang" : "tinggi");

// Jumlah halaman belum dimasukkan admin
$jumlah_halaman = 0;

// Total biaya menunggu pemeriksaan admin
$total_biaya = 0;

// Membuat nomor pesanan
$nomor_pesanan = "DND-" . date("Ymd") . "-" .
    strtoupper(bin2hex(random_bytes(3)));

$transaksi_dimulai = false;

try {

    // ==========================================
    // 5. VALIDASI DATA PESANAN
    // ==========================================

    if ($nama_dokumen === "") {
        throw new Exception("Nama dokumen wajib diisi.");
    }

    // Format dokumen yang diperbolehkan
    $format_valid = [
        "pdf",
        "doc",
        "docx",
        "xls",
        "xlsx",
        "ppt",
        "pptx",
        "jpg",
        "jpeg",
        "png"
    ];

    if (!in_array($jenis_dokumen, $format_valid, true)) {
        throw new Exception("Format dokumen tidak valid.");
    }

    if (!in_array($urgensi, ["rendah", "sedang", "tinggi"], true)) {
        throw new Exception("Kategori urgensi tidak valid.");
    }

    if (!in_array($jenis_cetak, ["hitam_putih", "berwarna"], true)) {
        throw new Exception("Jenis cetak tidak valid.");
    }

    if ($jumlah_salin < 1 || $jumlah_salin > 100) {
        throw new Exception("Jumlah salinan harus antara 1 sampai 100.");
    }

    if (!in_array($jenis_kertas, ["A4", "F4", "A3"], true)) {
        throw new Exception("Ukuran kertas tidak valid.");
    }

    if (!in_array($penjilidan, [
        "tanpa_jilid",
        "lakban",
        "spiral",
        "softcover",
        "hardcover"
    ], true)) {
        throw new Exception("Jenis penjilidan tidak valid.");
    }

    // ==========================================
    // 6. VALIDASI INFORMASI FILE
    // ==========================================

    if (
        empty($data["nama_file_asli"]) ||
        empty($data["nama_file_simpan"]) ||
        empty($data["tipe_file"]) ||
        !isset($data["ukuran_file"])
    ) {
        throw new Exception("Informasi file dokumen tidak lengkap.");
    }

    $nama_file_asli = basename($data["nama_file_asli"]);
    $nama_file_simpan = basename($data["nama_file_simpan"]);
    $tipe_file = $data["tipe_file"];
    $ukuran_file = (int) $data["ukuran_file"];

    // Memastikan ekstensi file sesuai format dokumen
    $ekstensi_simpan = strtolower(
        pathinfo($nama_file_simpan, PATHINFO_EXTENSION)
    );

    $ekstensi_asli = strtolower(
        pathinfo($nama_file_asli, PATHINFO_EXTENSION)
    );

    if (
        $ekstensi_simpan !== $jenis_dokumen ||
        $ekstensi_asli !== $jenis_dokumen
    ) {
        throw new Exception("Format file tidak sesuai dengan data pesanan.");
    }

    // Memastikan file tidak kosong.
    // Tidak ada batas maksimal ukuran file dari aplikasi.
    if ($ukuran_file <= 0) {
        throw new Exception("File dokumen kosong atau tidak valid.");
    }

    // Memastikan file benar-benar tersimpan
    $folder = dirname(__DIR__) . DIRECTORY_SEPARATOR
            . "uploads" . DIRECTORY_SEPARATOR
            . "documents" . DIRECTORY_SEPARATOR;

    $lokasi_file = $folder . $nama_file_simpan;

    if (!is_file($lokasi_file)) {
        throw new Exception("File dokumen tidak ditemukan di penyimpanan.");
    }

    // ==========================================
    // 7. MEMULAI TRANSAKSI DATABASE
    // ==========================================

    $conn->begin_transaction();
    $transaksi_dimulai = true;

    // ==========================================
    // 8. MENYIMPAN PESANAN UTAMA
    // ==========================================

    $stmt = $conn->prepare(
        "INSERT INTO orders
        (
            user_id,
            nomor_pesanan,
            nama_dokumen,
            jenis_dokumen,
            tingkat_urgensi,
            skor_urgensi,
            jenis_cetak,
            jumlah_salin,
            jumlah_halaman,
            jenis_kertas,
            catatan,
            total_biaya
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    $stmt->bind_param(
        "issssdsiissd",
        $user_id,
        $nomor_pesanan,
        $nama_dokumen,
        $jenis_dokumen,
        $urgensi,
        $skor_urgensi,
        $jenis_cetak,
        $jumlah_salin,
        $jumlah_halaman,
        $jenis_kertas,
        $catatan,
        $total_biaya
    );

    $stmt->execute();

    $order_id = $conn->insert_id;

    $stmt->close();

    // ==========================================
    // 9. MENYIMPAN INFORMASI FILE DOKUMEN
    // ==========================================

    $stmt_file = $conn->prepare(
        "INSERT INTO order_files
        (
            order_id,
            nama_file_asli,
            nama_file_simpan,
            tipe_file,
            ukuran_file
        )
        VALUES (?, ?, ?, ?, ?)"
    );

    $stmt_file->bind_param(
        "isssi",
        $order_id,
        $nama_file_asli,
        $nama_file_simpan,
        $tipe_file,
        $ukuran_file
    );

    $stmt_file->execute();

    $stmt_file->close();

    // ==========================================
    // 10. MENGHITUNG PRIORITAS FUZZY MAMDANI
    // ==========================================

    // Menggunakan skor urgensi numerik 0-10
    // sebagai input perhitungan Fuzzy Mamdani.

    $hasil_fuzzy = dindaHitungPrioritas(
        $skor_urgensi,
        $jumlah_salin
    );

    $nilai_prioritas = $hasil_fuzzy["nilai"];
    $kategori_prioritas = $hasil_fuzzy["kategori"];

    // ==========================================
    // 11. MENYIMPAN HASIL FUZZY
    // ==========================================

    $stmt_fuzzy = $conn->prepare(
        "INSERT INTO fuzzy_results
        (
            order_id,
            nilai_prioritas,
            kategori_prioritas
        )
        VALUES (?, ?, ?)"
    );

    $stmt_fuzzy->bind_param(
        "ids",
        $order_id,
        $nilai_prioritas,
        $kategori_prioritas
    );

    $stmt_fuzzy->execute();

    $stmt_fuzzy->close();

    // ==========================================
    // 12. MEMBUAT DATA PEMBAYARAN
    // ==========================================

    // Pembayaran dilakukan secara tunai
    // ketika pelanggan mengambil pesanan.

    $jumlah_bayar = 0;
    $status_pembayaran = "belum_dibayar";

    $stmt_pembayaran = $conn->prepare(
        "INSERT INTO payments
        (
            order_id,
            metode_pembayaran,
            jumlah_bayar,
            status_pembayaran
        )
        VALUES (?, 'tunai', ?, ?)"
    );

    $stmt_pembayaran->bind_param(
        "ids",
        $order_id,
        $jumlah_bayar,
        $status_pembayaran
    );

    $stmt_pembayaran->execute();

    $stmt_pembayaran->close();

    // ==========================================
    // 13. MENYELESAIKAN TRANSAKSI
    // ==========================================

    $conn->commit();
    $transaksi_dimulai = false;

    // Menghapus data sementara setelah berhasil
    unset($_SESSION["draft_pesanan"]);

} catch (Throwable $e) {

    // Membatalkan transaksi jika terjadi kesalahan
    if ($transaksi_dimulai) {
        $conn->rollback();
    }

    error_log("DINDA simpan pesanan: " . $e->getMessage());

    die(
        "Pesanan gagal disimpan. Silakan periksa data pesanan dan coba kembali."
    );
}

// ==========================================
// 14. FUNGSI FORMAT DOKUMEN
// ==========================================

function formatDokumen($jenis)
{
    $daftar = [
        "pdf" => "PDF (.pdf)",
        "doc" => "Microsoft Word (.doc)",
        "docx" => "Microsoft Word (.docx)",
        "xls" => "Microsoft Excel (.xls)",
        "xlsx" => "Microsoft Excel (.xlsx)",
        "ppt" => "Microsoft PowerPoint (.ppt)",
        "pptx" => "Microsoft PowerPoint (.pptx)",
        "jpg" => "Gambar (.jpg)",
        "jpeg" => "Gambar (.jpeg)",
        "png" => "Gambar (.png)"
    ];

    return $daftar[$jenis] ?? "Dokumen";
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pesanan Berhasil - DINDA</title>

    <style>
        body {
            margin: 0;
            background: #EAF3FC;
            font-family: Arial, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 500px;
            width: 100%;
            padding: 35px;
            text-align: center;
            background: white;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        h1 {
            color: #173B67;
        }

        .nomor {
            background: #EAF3FC;
            padding: 15px;
            border-radius: 8px;
            font-weight: bold;
            color: #173B67;
            margin: 20px 0;
        }

        .prioritas {
            background: #f1f5f9;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            color: #263b5e;
        }

        .kategori {
            font-weight: bold;
            text-transform: capitalize;
        }

        .pembayaran {
            background: #fff8e6;
            border: 1px solid #f5d78e;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            color: #795500;
            line-height: 1.6;
        }

        a {
            display: inline-block;
            background: #2878C8;
            color: white;
            text-decoration: none;
            padding: 13px 20px;
            border-radius: 7px;
            font-weight: bold;
            margin-top: 15px;
        }

        a:hover {
            background: #1d5f9f;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Pesanan Berhasil Dibuat!</h1>

    <p>
        Data pesanan kamu sudah berhasil disimpan
        ke dalam sistem DINDA.
    </p>

    <div class="nomor">
        Nomor Pesanan:<br>
        <?= htmlspecialchars($nomor_pesanan, ENT_QUOTES, "UTF-8") ?>
    </div>

    <p>
        Status pesanan:
        <strong>Menunggu</strong>
    </p>

    <p>
        Format dokumen:
        <strong>
            <?= htmlspecialchars(
                formatDokumen($jenis_dokumen),
                ENT_QUOTES,
                "UTF-8"
            ) ?>
        </strong>
    </p>

    <div class="prioritas">

        <strong>Hasil Prioritas Pencetakan</strong>

        <p>
            Tingkat Urgensi:
            <strong>
                <?= htmlspecialchars(
                    ucfirst($urgensi),
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>
                (<?= number_format($skor_urgensi, 1, ',', '.') ?> / 10)
            </strong>
        </p>

        <p>
            Nilai Prioritas:
            <strong>
                <?= number_format($nilai_prioritas, 4, ',', '.') ?>
            </strong>
        </p>

        <p>
            Kategori:
            <span class="kategori">
                <?= htmlspecialchars($kategori_prioritas, ENT_QUOTES, "UTF-8") ?>
            </span>
        </p>

    </div>

    <div class="pembayaran">

        <strong>Informasi Pembayaran</strong>

        <p>
            Metode pembayaran: Tunai di tempat.
        </p>

        <p>
            Status pembayaran: <strong>Belum Dibayar</strong>
        </p>

        <p>
            Total biaya akan ditentukan setelah admin
            memeriksa jumlah halaman dokumen.
        </p>

        <p>
            Pembayaran dilakukan ketika pesanan
            diambil di lokasi DINDA.
        </p>

    </div>

    <a href="dashboard.php">
        Kembali ke Dashboard
    </a>

</div>

</body>
</html>

<?php
$conn->close();
?>
