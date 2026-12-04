
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// Memastikan hanya admin yang dapat mengakses halaman
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Memeriksa ID layanan
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: layanan.php");
    exit;
}

// Mengambil data layanan berdasarkan ID
$query = "SELECT * FROM services WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$layanan = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$layanan) {
    die("Data layanan tidak ditemukan.");
}

$pesan = "";

// Memproses perubahan data
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama_layanan = trim($_POST['nama_layanan'] ?? '');
    $kategori = trim($_POST['kategori'] ?? '');
    $harga = trim($_POST['harga'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $status = $_POST['status'] ?? 'aktif';

    if ($nama_layanan === '' || $harga === '') {
        $pesan = "Nama layanan dan harga wajib diisi.";

    } elseif (!is_numeric($harga) || $harga < 0) {
        $pesan = "Harga harus berupa angka yang valid.";

    } elseif (!in_array($status, ['aktif', 'nonaktif'], true)) {
        $pesan = "Status layanan tidak valid.";

    } else {

        $query = "UPDATE services
                  SET nama_layanan = ?,
                      kategori = ?,
                      harga = ?,
                      deskripsi = ?,
                      status = ?
                  WHERE id = ?";

        $stmt = mysqli_prepare($conn, $query);

        mysqli_stmt_bind_param(
            $stmt,
            "sdsssi",
            $nama_layanan,
            $kategori,
            $harga,
            $deskripsi,
            $status,
            $id
        );

        if (mysqli_stmt_execute($stmt)) {
            mysqli_stmt_close($stmt);
            header("Location: layanan.php?pesan=edit_berhasil");
            exit;
        } else {
            $pesan = "Gagal memperbarui layanan: " . mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
        }
    }

    // Mempertahankan data yang baru dimasukkan jika ada kesalahan
    $layanan['nama_layanan'] = $nama_layanan;
    $layanan['kategori'] = $kategori;
    $layanan['harga'] = $harga;
    $layanan['deskripsi'] = $deskripsi;
    $layanan['status'] = $status;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Layanan - DINDA</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        .container {
            max-width: 700px;
            margin: 20px auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.08);
        }

        h2 {
            margin-top: 0;
            color: #263b5e;
        }

        label {
            display: block;
            margin: 18px 0 8px;
            font-weight: bold;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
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
            margin-top: 22px;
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

        .kembali {
            background: #e5e7eb;
            color: #333;
            margin-left: 8px;
        }

        .pesan {
            padding: 12px;
            margin-top: 18px;
            border-radius: 6px;
            background: #fee2e2;
            color: #991b1b;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Edit Layanan</h2>
    <p>Perbarui informasi layanan pencetakan dokumen.</p>

    <?php if ($pesan !== ''): ?>
        <div class="pesan">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Nama Layanan</label>
        <input
            type="text"
            name="nama_layanan"
            required
            value="<?= htmlspecialchars($layanan['nama_layanan']) ?>"
        >

        <label>Kategori</label>
        <input
            type="text"
            name="kategori"
            value="<?= htmlspecialchars($layanan['kategori'] ?? '') ?>"
            placeholder="Contoh: Dokumen, Foto, atau Jilid"
        >

        <label>Harga (Rp)</label>
        <input
            type="number"
            name="harga"
            min="0"
            step="0.01"
            required
            value="<?= htmlspecialchars((string)$layanan['harga']) ?>"
        >

        <label>Deskripsi</label>
        <textarea name="deskripsi"><?= htmlspecialchars($layanan['deskripsi'] ?? '') ?></textarea>

        <label>Status Layanan</label>
        <select name="status" required>
            <option value="aktif" <?= $layanan['status'] === 'aktif' ? 'selected' : '' ?>>
                Aktif
            </option>
            <option value="nonaktif" <?= $layanan['status'] === 'nonaktif' ? 'selected' : '' ?>>
                Nonaktif
            </option>
        </select>

        <button type="submit" class="tombol simpan">
            Simpan Perubahan
        </button>

        <a href="layanan.php" class="tombol kembali">
            Kembali
        </a>

    </form>

</div>

</body>
</html>
