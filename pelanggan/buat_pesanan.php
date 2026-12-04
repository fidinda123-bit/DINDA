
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

$pesan_error = "";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Pesanan - DINDA</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f3f7fc;
            color: #263445;
        }

        .main-content {
            padding: 30px;
            max-width: 1100px;
            margin: auto;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            margin: 0 0 8px;
            color: #172033;
        }

        .page-header p {
            color: #667085;
            margin: 0;
            line-height: 1.6;
        }

        .form-container {
            background: white;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.06);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #d0d5dd;
            border-radius: 7px;
            font-size: 14px;
            background: white;
        }

        .form-group input[type="range"] {
            padding: 0;
            accent-color: #1769c2;
            cursor: pointer;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #2878d0;
        }

        .form-group small {
            display: block;
            margin-top: 7px;
            color: #667085;
            line-height: 1.5;
        }

        .btn-submit {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 8px;
            background: #1769c2;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-submit:hover {
            background: #1256a3;
        }

        .peringatan {
            background: #fff8e6;
            border: 1px solid #f5d78e;
            border-radius: 8px;
            padding: 13px;
            margin-bottom: 20px;
            color: #795500;
            font-size: 14px;
            line-height: 1.6;
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 18px;
            }

            .form-container {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<?php
// ==========================================
// 2. SIDEBAR PELANGGAN
// ==========================================

require_once __DIR__ . "/navbar.php";
?>

<main class="main-content">

    <div class="page-header">
        <h1>Buat Pesanan Cetak</h1>
        <p>
            Silakan isi formulir berikut untuk membuat pesanan
            layanan percetakan DINDA.
        </p>
    </div>

    <div class="form-container">

        <div class="peringatan">
            <strong>Perhatian:</strong>
            DINDA menerima beberapa format dokumen, yaitu PDF,
            Word, Excel, PowerPoint, dan gambar.
            Pastikan dokumen yang diunggah sudah siap dicetak.
            Jika dokumen masih memerlukan perubahan atau revisi,
            silakan datang langsung ke lokasi DINDA dan berkonsultasi
            dengan admin.
        </div>

        <form
            action="konfirmasi_pesanan.php"
            method="POST"
            enctype="multipart/form-data"
        >

            <!-- NAMA DOKUMEN -->
            <div class="form-group">
                <label for="nama_dokumen">Nama Dokumen</label>

                <input
                    type="text"
                    id="nama_dokumen"
                    name="nama_dokumen"
                    placeholder="Contoh: Laporan Praktikum"
                    required
                    maxlength="150"
                >
            </div>

            <!-- FORMAT DOKUMEN -->
            <div class="form-group">
                <label for="jenis_dokumen">Format Dokumen</label>

                <select
                    id="jenis_dokumen"
                    name="jenis_dokumen"
                    required
                >
                    <option value="">-- Pilih Format Dokumen --</option>
                    <option value="pdf">PDF (.pdf)</option>
                    <option value="doc">Word (.doc)</option>
                    <option value="docx">Word (.docx)</option>
                    <option value="xls">Excel (.xls)</option>
                    <option value="xlsx">Excel (.xlsx)</option>
                    <option value="ppt">PowerPoint (.ppt)</option>
                    <option value="pptx">PowerPoint (.pptx)</option>
                    <option value="jpg">Gambar (.jpg)</option>
                    <option value="jpeg">Gambar (.jpeg)</option>
                    <option value="png">Gambar (.png)</option>
                </select>

                <small>
                    Pilih format dokumen sesuai dengan file
                    yang akan diunggah.
                </small>
            </div>

            <!-- UPLOAD FILE -->
            <div class="form-group">
                <label for="dokumen">Upload File Dokumen</label>

                <input
                    type="file"
                    id="dokumen"
                    name="dokumen"
                    accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png"
                    required
                >

                <small>
                    Format yang diterima: PDF, DOC, DOCX, XLS,
                    XLSX, PPT, PPTX, JPG, JPEG, dan PNG.
                    Pastikan dokumen sudah siap dicetak.
                </small>
            </div>

            <!-- SKOR URGENSI -->
            <div class="form-group">
                <label for="skor_urgensi">
                    Tingkat Urgensi:
                    <span id="nilai_urgensi">5,0</span> / 10
                    (<span id="label_urgensi">Sedang</span>)
                </label>

                <input
                    type="range"
                    id="skor_urgensi"
                    name="skor_urgensi"
                    min="0"
                    max="10"
                    step="0.5"
                    value="5"
                    required
                >

                <small>
                    Geser untuk menentukan seberapa mendesak dokumen
                    dibutuhkan. 0 = tidak mendesak (masih beberapa hari),
                    5 = cukup mendesak, 10 = sangat mendesak
                    (dibutuhkan hari ini).
                </small>
            </div>

            <!-- JENIS CETAK -->
            <div class="form-group">
                <label for="jenis_cetak">Jenis Cetak</label>

                <select
                    id="jenis_cetak"
                    name="jenis_cetak"
                    required
                >
                    <option value="">-- Pilih Jenis Cetak --</option>
                    <option value="hitam_putih">Hitam Putih</option>
                    <option value="berwarna">Berwarna</option>
                </select>
            </div>

            <!-- JUMLAH SALINAN -->
            <div class="form-group">
                <label for="jumlah_salin">Jumlah Salinan</label>

                <input
                    type="number"
                    id="jumlah_salin"
                    name="jumlah_salin"
                    min="1"
                    max="100"
                    value="1"
                    required
                >

                <small>
                    Masukkan berapa salinan dokumen yang ingin dicetak.
                    Bukan jumlah halaman.
                </small>
            </div>

            <!-- UKURAN KERTAS -->
            <div class="form-group">
                <label for="jenis_kertas">Ukuran Kertas</label>

                <select
                    id="jenis_kertas"
                    name="jenis_kertas"
                    required
                >
                    <option value="">-- Pilih Ukuran Kertas --</option>
                    <option value="A4">A4</option>
                    <option value="F4">F4</option>
                    <option value="A3">A3</option>
                </select>
            </div>

            <!-- PENJILIDAN -->
            <div class="form-group">
                <label for="penjilidan">Jenis Penjilidan</label>

                <select
                    id="penjilidan"
                    name="penjilidan"
                    required
                >
                    <option value="tanpa_jilid">Tanpa Jilid</option>
                    <option value="lakban">Jilid Lakban</option>
                    <option value="spiral">Jilid Spiral</option>
                    <option value="softcover">Softcover</option>
                    <option value="hardcover">Hardcover</option>
                </select>

                <small>
                    Biaya penjilidan akan dikonfirmasi langsung
                    oleh admin apabila diperlukan.
                </small>
            </div>

            <!-- CATATAN -->
            <div class="form-group">
                <label for="catatan">Catatan Tambahan</label>

                <textarea
                    id="catatan"
                    name="catatan"
                    placeholder="Tuliskan catatan tambahan jika ada..."
                ></textarea>

                <small>
                    Contoh: informasi halaman tertentu atau permintaan
                    khusus terkait pencetakan.
                </small>
            </div>

            <!-- TOMBOL -->
            <button type="submit" class="btn-submit">
                Lanjutkan ke Konfirmasi Pesanan
            </button>

        </form>

    </div>

</main>

<script>
    const slider = document.getElementById("skor_urgensi");
    const nilai = document.getElementById("nilai_urgensi");
    const label = document.getElementById("label_urgensi");

    function perbaruiUrgensi() {
        const v = parseFloat(slider.value);

        nilai.textContent = v.toFixed(1).replace(".", ",");

        label.textContent = v < 3.5
            ? "Rendah"
            : (v <= 6.5 ? "Sedang" : "Tinggi");
    }

    slider.addEventListener("input", perbaruiUrgensi);
    perbaruiUrgensi();
</script>

</body>
</html>
