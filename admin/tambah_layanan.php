
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// Memastikan hanya admin yang dapat mengakses halaman
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$pesan = "";
$jenis_pesan = "";

// Memproses data ketika formulir dikirim
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama_layanan = trim($_POST['nama_layanan'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $harga = trim($_POST['harga'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($nama_layanan === '' || $harga === '') {
        $pesan = "Nama layanan dan harga wajib diisi.";
        $jenis_pesan = "error";

    } elseif (!is_numeric($harga) || $harga < 0) {
        $pesan = "Harga harus berupa angka yang valid.";
        $jenis_pesan = "error";

    } else {

        $status = "aktif";

        $query = "INSERT INTO services
                  (nama_layanan, kategori, harga, deskripsi, status)
                  VALUES (?, ?, ?, ?, ?)";

        $stmt = mysqli_prepare($conn, $query);

        if ($stmt) {
            mysqli_stmt_bind_param(
                $stmt,
                "ssdss",
                $nama_layanan,
                $kategori,
                $harga,
                $deskripsi,
                $status
            );

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                header("Location: layanan.php?pesan=tambah_berhasil");
                exit;
            } else {
                $pesan = "Gagal menyimpan layanan: " . mysqli_stmt_error($stmt);
                $jenis_pesan = "error";
            }

            mysqli_stmt_close($stmt);

        } else {
            $pesan = "Gagal menyiapkan query: " . mysqli_error($conn);
            $jenis_pesan = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Layanan - DINDA</title>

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
            max-width: 700px;
            margin: 35px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        h2 {
            margin-top: 0;
            color: #263b5e;
        }

        .deskripsi {
            color: #777;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        .tombol {
            display: inline-block;
            padding: 12px 20px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        .simpan {
            background: #263b5e;
            color: white;
        }

        .simpan:hover {
            background: #1e2f4d;
        }

        .kembali {
            background: #e5e7eb;
            color: #333;
            margin-left: 8px;
        }

        .kembali:hover {
            background: #d1d5db;
        }

        .pesan {
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 6px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        @media (max-width: 768px) {
            .container {
                margin: 20px 15px;
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<?php include __DIR__ . "/includes/navbar.php"; ?>

<div class="container">

    <h2>Tambah Layanan</h2>

    <p class="deskripsi">
        Masukkan informasi layanan pencetakan dokumen yang tersedia.
    </p>

    <?php if ($pesan !== ''): ?>
        <div class="pesan <?= htmlspecialchars($jenis_pesan) ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Nama Layanan</label>
        <input
            type="text"
            name="nama_layanan"
            placeholder="Contoh: Print Hitam Putih"
            required
            value="<?= htmlspecialchars($_POST['nama_layanan'] ?? '') ?>"
        >

        <label>Kategori</label>
        <select name="kategori">
            <option value="">Pilih Kategori</option>
            <option value="Dokumen">Dokumen</option>
            <option value="Foto">Foto</option>
            <option value="Jilid">Jilid</option>
            <option value="Lainnya">Lainnya</option>
        </select>

        <label>Harga (Rp)</label>
        <input
            type="number"
            name="harga"
            min="0"
            step="0.01"
            placeholder="Contoh: 500"
            required
            value="<?= htmlspecialchars($_POST['harga'] ?? '') ?>"
        >

        <label>Deskripsi</label>
        <textarea
            name="deskripsi"
            placeholder="Masukkan keterangan layanan..."
        ><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>

        <button type="submit" class="tombol simpan">
            Simpan Layanan
        </button>

        <a href="layanan.php" class="tombol kembali">
            Kembali
        </a>

    </form>

</div>

</body>
</html>
