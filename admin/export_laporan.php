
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
// 2. MENGAMBIL DATA LAPORAN
// ==========================================

$query = $conn->query("
    SELECT
        o.nomor_pesanan,
        u.nama_lengkap,
        o.nama_dokumen,
        o.jenis_dokumen,
        o.tingkat_urgensi,
        o.jenis_cetak,
        o.jumlah_salin,
        o.total_biaya,
        o.status,
        o.created_at,
        p.metode_pembayaran,
        p.status_pembayaran,
        p.jumlah_bayar,
        f.nilai_prioritas,
        f.kategori_prioritas
    FROM orders o
    LEFT JOIN users u ON o.user_id = u.id
    LEFT JOIN payments p ON o.id = p.order_id
    LEFT JOIN fuzzy_results f ON o.id = f.order_id
    ORDER BY o.created_at DESC
");

if (!$query) {
    die("Gagal mengambil data laporan: " . $conn->error);
}

// ==========================================
// 3. PENGAMAN DATA CSV
// ==========================================

function amanCSV($nilai)
{
    $nilai = (string) ($nilai ?? "");

    // Mencegah data dibaca sebagai formula Excel
    if (preg_match('/^[\s]*[=+\-@]/u', $nilai)) {
        return "'" . $nilai;
    }

    return $nilai;
}

// ==========================================
// 4. MEMBUAT FILE CSV
// ==========================================

$nama_file = "laporan_dinda_" . date("Y-m-d") . ".csv";

header("Content-Type: text/csv; charset=UTF-8");
header(
    "Content-Disposition: attachment; filename=\"$nama_file\""
);
header("Pragma: no-cache");
header("Expires: 0");

$output = fopen("php://output", "w");

// BOM UTF-8 agar karakter terbaca di Excel
fwrite($output, "\xEF\xBB\xBF");

// ==========================================
// 5. HEADER KOLOM
// ==========================================

fputcsv($output, [
    "Nomor Pesanan",
    "Nama Pelanggan",
    "Nama Dokumen",
    "Jenis Dokumen",
    "Tingkat Urgensi",
    "Jenis Cetak",
    "Jumlah Salinan",
    "Total Biaya",
    "Status Pesanan",
    "Tanggal Pesanan",
    "Metode Pembayaran",
    "Status Pembayaran",
    "Jumlah Bayar",
    "Nilai Prioritas Fuzzy",
    "Kategori Prioritas Fuzzy"
], ",");

// ==========================================
// 6. MENULIS DATA KE CSV
// ==========================================

while ($row = $query->fetch_assoc()) {

    fputcsv($output, [
        amanCSV($row["nomor_pesanan"]),
        amanCSV($row["nama_lengkap"]),
        amanCSV($row["nama_dokumen"]),
        amanCSV($row["jenis_dokumen"]),
        amanCSV($row["tingkat_urgensi"]),
        amanCSV($row["jenis_cetak"]),
        (int) $row["jumlah_salin"],
        (float) $row["total_biaya"],
        amanCSV($row["status"]),
        $row["created_at"],
        amanCSV($row["metode_pembayaran"]),
        amanCSV($row["status_pembayaran"]),
        $row["jumlah_bayar"] !== null
            ? (float) $row["jumlah_bayar"]
            : "",
        $row["nilai_prioritas"] !== null
            ? (float) $row["nilai_prioritas"]
            : "",
        amanCSV($row["kategori_prioritas"])
    ], ",");
}

// ==========================================
// 7. MENUTUP FILE
// ==========================================

fclose($output);
$query->free();
$conn->close();

exit;
?>
