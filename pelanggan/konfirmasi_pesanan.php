
<?php
session_start();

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
// 2. MEMASTIKAN REQUEST POST
// ==========================================

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: buat_pesanan.php");
    exit;
}

// ==========================================
// 3. MENGAMBIL DATA FORMULIR
// ==========================================

$nama_dokumen = trim($_POST["nama_dokumen"] ?? "");
$jenis_dokumen = strtolower(trim($_POST["jenis_dokumen"] ?? ""));

$skor_urgensi = filter_var(
    $_POST["skor_urgensi"] ?? null,
    FILTER_VALIDATE_FLOAT
);

// Menentukan kategori berdasarkan skor urgensi
$urgensi = "";

if ($skor_urgensi !== false && $skor_urgensi !== null) {
    $skor_urgensi = round($skor_urgensi, 1);

    $urgensi = $skor_urgensi < 3.5
        ? "rendah"
        : ($skor_urgensi <= 6.5 ? "sedang" : "tinggi");
}

$jenis_cetak = $_POST["jenis_cetak"] ?? "";
$jumlah_salin = (int) ($_POST["jumlah_salin"] ?? 0);

$jenis_kertas = $_POST["jenis_kertas"] ?? "";
$penjilidan = $_POST["penjilidan"] ?? "tanpa_jilid";
$catatan = trim($_POST["catatan"] ?? "");

// ==========================================
// 4. VALIDASI DATA
// ==========================================

$cetak_valid = ["hitam_putih", "berwarna"];
$kertas_valid = ["A4", "F4", "A3"];

$penjilidan_valid = [
    "tanpa_jilid",
    "lakban",
    "spiral",
    "softcover",
    "hardcover"
];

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

if (
    $nama_dokumen === "" ||
    !in_array($jenis_dokumen, $format_valid, true) ||
    $skor_urgensi === false ||
    $skor_urgensi === null ||
    $skor_urgensi < 0 ||
    $skor_urgensi > 10 ||
    !in_array($urgensi, ["rendah", "sedang", "tinggi"], true) ||
    !in_array($jenis_cetak, $cetak_valid, true) ||
    !in_array($jenis_kertas, $kertas_valid, true) ||
    !in_array($penjilidan, $penjilidan_valid, true) ||
    $jumlah_salin < 1 ||
    $jumlah_salin > 100
) {
    die("Data pesanan tidak valid. Silakan kembali ke formulir.");
}

// ==========================================
// 5. PEMERIKSAAN FILE DOKUMEN
// ==========================================

if (
    !isset($_FILES["dokumen"]) ||
    $_FILES["dokumen"]["error"] !== UPLOAD_ERR_OK
) {
    die("Upload dokumen gagal. Silakan kembali dan upload ulang.");
}

$file = $_FILES["dokumen"];

// Memastikan file tidak kosong.
// Tidak ada batas maksimal ukuran file dari aplikasi.
if ($file["size"] <= 0) {
    die("File dokumen kosong atau tidak valid.");
}

// Mengambil ekstensi file
$ekstensi = strtolower(
    pathinfo($file["name"], PATHINFO_EXTENSION)
);

// Memastikan ekstensi sesuai pilihan pelanggan
if ($ekstensi !== $jenis_dokumen) {
    die("Format file tidak sesuai dengan format dokumen yang dipilih.");
}

// ==========================================
// 6. VALIDASI MIME TYPE FILE
// ==========================================

$mime_valid = [
    "pdf" => [
        "application/pdf"
    ],

    "doc" => [
        "application/msword",
        "application/x-ole-storage",
        "application/CDFV2"
    ],

    "docx" => [
        "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
        "application/zip"
    ],

    "xls" => [
        "application/vnd.ms-excel",
        "application/x-ole-storage",
        "application/CDFV2"
    ],

    "xlsx" => [
        "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
        "application/zip"
    ],

    "ppt" => [
        "application/vnd.ms-powerpoint",
        "application/x-ole-storage",
        "application/CDFV2"
    ],

    "pptx" => [
        "application/vnd.openxmlformats-officedocument.presentationml.presentation",
        "application/zip"
    ],

    "jpg" => [
        "image/jpeg"
    ],

    "jpeg" => [
        "image/jpeg"
    ],

    "png" => [
        "image/png"
    ]
];

// Memeriksa MIME menggunakan PHP Fileinfo
if (!class_exists("finfo")) {
    die("Fitur pemeriksaan file tidak tersedia pada server.");
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file["tmp_name"]);

if (
    $mime === false ||
    !in_array($mime, $mime_valid[$ekstensi], true)
) {
    die("Isi file tidak sesuai dengan format yang dipilih atau file tidak valid.");
}

// ==========================================
// 7. PEMERIKSAAN FILE OFFICE MODERN
// ==========================================

// DOCX, XLSX, dan PPTX merupakan file ZIP
// yang memiliki struktur dokumen khusus.

if (in_array($ekstensi, ["docx", "xlsx", "pptx"], true)) {

    if (!class_exists("ZipArchive")) {
        die("Ekstensi PHP ZipArchive belum aktif. Hubungi administrator server.");
    }

    $zip = new ZipArchive();

    if ($zip->open($file["tmp_name"]) !== true) {
        die("File Office tidak valid atau rusak.");
    }

    $dokumen_internal = [
        "docx" => "word/document.xml",
        "xlsx" => "xl/workbook.xml",
        "pptx" => "ppt/presentation.xml"
    ];

    $valid_zip = (
        $zip->locateName("[Content_Types].xml") !== false &&
        $zip->locateName($dokumen_internal[$ekstensi]) !== false
    );

    $zip->close();

    if (!$valid_zip) {
        die("Struktur dokumen Office tidak sesuai atau file rusak.");
    }
}

// ==========================================
// 8. MEMBUAT FOLDER PENYIMPANAN
// ==========================================

$folder = dirname(__DIR__) . DIRECTORY_SEPARATOR
        . "uploads" . DIRECTORY_SEPARATOR
        . "documents" . DIRECTORY_SEPARATOR;

if (!is_dir($folder)) {
    if (!mkdir($folder, 0755, true) && !is_dir($folder)) {
        die("Folder penyimpanan dokumen gagal dibuat.");
    }
}

if (!is_writable($folder)) {
    die("Folder uploads/documents tidak dapat ditulisi.");
}

// ==========================================
// 9. MENYIMPAN FILE DENGAN NAMA ACAK
// ==========================================

$nama_simpan = bin2hex(random_bytes(16)) . "." . $ekstensi;

$tujuan = $folder . $nama_simpan;

if (!move_uploaded_file($file["tmp_name"], $tujuan)) {
    die("File gagal disimpan. Silakan coba kembali.");
}

// ==========================================
// 10. MENYIMPAN DATA SEMENTARA KE SESSION
// ==========================================

$_SESSION["draft_pesanan"] = [
    "nama_dokumen" => $nama_dokumen,
    "jenis_dokumen" => $jenis_dokumen,

    "tingkat_urgensi" => $urgensi,
    "skor_urgensi" => $skor_urgensi,

    "jenis_cetak" => $jenis_cetak,
    "jumlah_salin" => $jumlah_salin,
    "jenis_kertas" => $jenis_kertas,
    "penjilidan" => $penjilidan,
    "catatan" => $catatan,

    "nama_file_asli" => basename($file["name"]),
    "nama_file_simpan" => $nama_simpan,
    "tipe_file" => $mime,
    "ukuran_file" => (int) $file["size"]
];

// ==========================================
// 11. FUNGSI TAMPILAN
// ==========================================

function e($nilai)
{
    return htmlspecialchars(
        (string) $nilai,
        ENT_QUOTES,
        "UTF-8"
    );
}

function formatCetak($jenis)
{
    return $jenis === "hitam_putih"
        ? "Hitam Putih"
        : "Berwarna";
}

function formatPenjilidan($jenis)
{
    $daftar = [
        "tanpa_jilid" => "Tanpa Jilid",
        "lakban" => "Jilid Lakban",
        "spiral" => "Jilid Spiral",
        "softcover" => "Softcover",
        "hardcover" => "Hardcover"
    ];

    return $daftar[$jenis] ?? "-";
}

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

    return $daftar[$jenis] ?? "-";
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Konfirmasi Pesanan - DINDA</title>

    <style>
        body {
            margin: 0;
            padding: 25px;
            background: #EAF3FC;
            font-family: Arial, sans-serif;
            color: #263445;
        }

        .container {
            max-width: 650px;
            margin: 40px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        h1, h2 {
            color: #173B67;
        }

        .item {
            padding: 13px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .label {
            color: #64748b;
            font-size: 13px;
        }

        .value {
            font-weight: bold;
            margin-top: 5px;
            overflow-wrap: anywhere;
        }

        .info-biaya {
            background: #fff8e6;
            border: 1px solid #f5d78e;
            padding: 17px;
            border-radius: 9px;
            margin-top: 25px;
            line-height: 1.7;
            color: #795500;
        }

        .buttons {
            display: flex;
            gap: 12px;
            margin-top: 25px;
            flex-wrap: wrap;
            align-items: center;
        }

        button, .btn-kembali {
            padding: 13px 18px;
            border: none;
            border-radius: 7px;
            text-decoration: none;
            font-weight: bold;
            cursor: pointer;
            font-size: 14px;
        }

        button {
            background: #2878C8;
            color: white;
        }

        button:hover {
            background: #1d5f9f;
        }

        .btn-kembali {
            background: #e2e8f0;
            color: #334155;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Konfirmasi Pesanan</h1>

    <p>
        Silakan periksa kembali data pesanan
        sebelum mengirimkannya ke DINDA.
    </p>

    <h2>Informasi Dokumen</h2>

    <div class="item">
        <div class="label">Nama Dokumen</div>
        <div class="value"><?= e($nama_dokumen) ?></div>
    </div>

    <div class="item">
        <div class="label">Format Dokumen</div>
        <div class="value">
            <?= e(formatDokumen($jenis_dokumen)) ?>
        </div>
    </div>

    <div class="item">
        <div class="label">Nama File</div>
        <div class="value">
            <?= e(basename($file["name"])) ?>
        </div>
    </div>

    <div class="item">
        <div class="label">Ukuran File</div>
        <div class="value">
            <?= number_format($file["size"] / 1024, 2) ?> KB
        </div>
    </div>

    <h2>Informasi Pencetakan</h2>

    <div class="item">
        <div class="label">Tingkat Urgensi</div>
        <div class="value">
            <?= e(number_format($skor_urgensi, 1, ',', '.')) ?> / 10
            (<?= e(ucfirst($urgensi)) ?>)
        </div>
    </div>

    <div class="item">
        <div class="label">Jenis Cetak</div>
        <div class="value"><?= e(formatCetak($jenis_cetak)) ?></div>
    </div>

    <div class="item">
        <div class="label">Jumlah Salinan</div>
        <div class="value"><?= $jumlah_salin ?> salinan</div>
    </div>

    <div class="item">
        <div class="label">Ukuran Kertas</div>
        <div class="value"><?= e($jenis_kertas) ?></div>
    </div>

    <h2>Layanan Tambahan</h2>

    <div class="item">
        <div class="label">Penjilidan</div>
        <div class="value">
            <?= e(formatPenjilidan($penjilidan)) ?>
        </div>
    </div>

    <div class="item">
        <div class="label">Catatan Tambahan</div>
        <div class="value"><?= e($catatan ?: "-") ?></div>
    </div>

    <div class="info-biaya">

        <strong>Informasi Biaya dan Pembayaran</strong>

        <p>
            Jumlah halaman akan diperiksa oleh admin
            setelah dokumen diterima.
        </p>

        <p>
            Total biaya cetak akan dihitung berdasarkan
            jumlah halaman, jumlah salinan, jenis cetak,
            dan ukuran kertas.
        </p>

        <p>
            <strong>Metode pembayaran:</strong>
            Tunai di tempat.
        </p>

        <p>
            Pembayaran dilakukan ketika pelanggan
            mengambil pesanan.
        </p>

        <p>
            Biaya penjilidan, jika ada, akan dikonfirmasi
            oleh admin.
        </p>

    </div>

    <div class="buttons">

        <a href="buat_pesanan.php" class="btn-kembali">
            Kembali
        </a>

        <form action="simpan_pesanan.php" method="POST">
            <button type="submit">
                Konfirmasi Pesanan
            </button>
        </form>

    </div>

</div>

</body>
</html>
