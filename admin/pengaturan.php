
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// Memastikan hanya admin yang dapat mengakses halaman
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$admin_id = (int) $_SESSION['user_id'];

$pesan = "";
$jenis_pesan = "";

// Mengambil data admin yang sedang login
$stmt = $conn->prepare("
    SELECT nama_lengkap, email, no_hp, alamat, password
    FROM users
    WHERE id = ? AND role = 'admin'
    LIMIT 1
");

$stmt->bind_param("i", $admin_id);
$stmt->execute();
$stmt->bind_result($nama, $email, $no_hp, $alamat, $password_hash);

if (!$stmt->fetch()) {
    $stmt->close();
    exit("Data admin tidak ditemukan.");
}

$stmt->close();

// Memproses perubahan profil
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["ubah_profil"])) {

    $nama_baru = trim($_POST["nama_lengkap"] ?? "");
    $email_baru = trim($_POST["email"] ?? "");
    $no_hp_baru = trim($_POST["no_hp"] ?? "");
    $alamat_baru = trim($_POST["alamat"] ?? "");

    if ($nama_baru === "" || $email_baru === "") {
        $pesan = "Nama dan email wajib diisi.";
        $jenis_pesan = "error";

    } elseif (!filter_var($email_baru, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
        $jenis_pesan = "error";

    } else {

        // Memeriksa apakah email sudah digunakan akun lain
        $cek = $conn->prepare("
            SELECT id FROM users
            WHERE email = ? AND id <> ?
            LIMIT 1
        ");

        $cek->bind_param("si", $email_baru, $admin_id);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $pesan = "Email sudah digunakan akun lain.";
            $jenis_pesan = "error";
        } else {

            $update = $conn->prepare("
                UPDATE users
                SET nama_lengkap = ?, email = ?, no_hp = ?, alamat = ?
                WHERE id = ? AND role = 'admin'
            ");

            $update->bind_param(
                "ssssi",
                $nama_baru,
                $email_baru,
                $no_hp_baru,
                $alamat_baru,
                $admin_id
            );

            if ($update->execute()) {
                $_SESSION["nama_lengkap"] = $nama_baru;
                $_SESSION["email"] = $email_baru;

                $pesan = "Profil berhasil diperbarui.";
                $jenis_pesan = "success";

                $nama = $nama_baru;
                $email = $email_baru;
                $no_hp = $no_hp_baru;
                $alamat = $alamat_baru;
            } else {
                $pesan = "Profil gagal diperbarui.";
                $jenis_pesan = "error";
            }

            $update->close();
        }

        $cek->close();
    }
}

// Memproses perubahan password
if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["ubah_password"])) {

    $password_lama = $_POST["password_lama"] ?? "";
    $password_baru = $_POST["password_baru"] ?? "";
    $konfirmasi = $_POST["konfirmasi_password"] ?? "";

    if ($password_lama === "" || $password_baru === "" || $konfirmasi === "") {
        $pesan = "Semua kolom password wajib diisi.";
        $jenis_pesan = "error";

    } elseif (!password_verify($password_lama, $password_hash)) {
        $pesan = "Password lama tidak sesuai.";
        $jenis_pesan = "error";

    } elseif (strlen($password_baru) < 8) {
        $pesan = "Password baru minimal 8 karakter.";
        $jenis_pesan = "error";

    } elseif ($password_baru !== $konfirmasi) {
        $pesan = "Konfirmasi password baru tidak cocok.";
        $jenis_pesan = "error";

    } else {

        $hash_baru = password_hash($password_baru, PASSWORD_DEFAULT);

        $update = $conn->prepare("
            UPDATE users
            SET password = ?
            WHERE id = ? AND role = 'admin'
        ");

        $update->bind_param("si", $hash_baru, $admin_id);

        if ($update->execute()) {
            $password_hash = $hash_baru;
            $pesan = "Password berhasil diperbarui.";
            $jenis_pesan = "success";
        } else {
            $pesan = "Password gagal diperbarui.";
            $jenis_pesan = "error";
        }

        $update->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pengaturan Admin - DINDA</title>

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
    width: 94%;
    max-width: 1100px;
    margin: 30px auto;
}

.header {
    margin-bottom: 25px;
}

.header h1 {
    margin: 0 0 8px;
    font-size: 27px;
}

.header p {
    color: #64748b;
    margin: 0;
}

.kartu {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,.05);
    margin-bottom: 25px;
}

.kartu h2 {
    font-size: 19px;
    margin: 0 0 8px;
}

.keterangan {
    color: #64748b;
    font-size: 13px;
    margin-bottom: 22px;
}

.form-group {
    margin-bottom: 17px;
}

.form-group label {
    display: block;
    font-size: 14px;
    font-weight: bold;
    margin-bottom: 8px;
}

.form-group input,
.form-group textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 14px;
    font-family: Arial, sans-serif;
}

.form-group textarea {
    min-height: 85px;
    resize: vertical;
}

.form-group input:focus,
.form-group textarea:focus {
    outline: none;
    border-color: #2563eb;
}

.tombol {
    padding: 12px 20px;
    border: none;
    border-radius: 7px;
    background: #2563eb;
    color: white;
    font-weight: bold;
    cursor: pointer;
}

.tombol:hover {
    background: #1d4ed8;
}

.pesan {
    padding: 13px 16px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-size: 14px;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

@media(max-width:600px) {
    .container {
        width: 92%;
    }

    .kartu {
        padding: 18px;
    }
}
</style>
</head>

<body>

<?php include __DIR__ . "/includes/navbar.php"; ?>

<div class="container">

    <div class="header">
        <h1>Pengaturan Admin</h1>
        <p>Kelola informasi profil dan keamanan akun admin DINDA.</p>
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="pesan <?= htmlspecialchars($jenis_pesan); ?>">
            <?= htmlspecialchars($pesan); ?>
        </div>
    <?php endif; ?>

    <!-- PENGATURAN PROFIL -->
    <div class="kartu">

        <h2>Informasi Profil</h2>
        <p class="keterangan">
            Perbarui informasi pribadi akun admin yang sedang digunakan.
        </p>

        <form method="POST">

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input
                    type="text"
                    name="nama_lengkap"
                    value="<?= htmlspecialchars($nama); ?>"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-group">
                <label>Email</label>
                <input
                    type="email"
                    name="email"
                    value="<?= htmlspecialchars($email); ?>"
                    maxlength="100"
                    required
                >
            </div>

            <div class="form-group">
                <label>Nomor HP</label>
                <input
                    type="text"
                    name="no_hp"
                    value="<?= htmlspecialchars($no_hp ?? ''); ?>"
                    maxlength="20"
                >
            </div>

            <div class="form-group">
                <label>Alamat</label>
                <textarea name="alamat"><?= htmlspecialchars($alamat ?? ''); ?></textarea>
            </div>

            <button
                type="submit"
                name="ubah_profil"
                class="tombol"
            >
                Simpan Perubahan Profil
            </button>

        </form>

    </div>

    <!-- PENGATURAN PASSWORD -->
    <div class="kartu">

        <h2>Keamanan Akun</h2>
        <p class="keterangan">
            Gunakan password lama untuk membuat password baru.
        </p>

        <form method="POST">

            <div class="form-group">
                <label>Password Lama</label>
                <input
                    type="password"
                    name="password_lama"
                    autocomplete="current-password"
                    required
                >
            </div>

            <div class="form-group">
                <label>Password Baru</label>
                <input
                    type="password"
                    name="password_baru"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="form-group">
                <label>Konfirmasi Password Baru</label>
                <input
                    type="password"
                    name="konfirmasi_password"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </div>

            <button
                type="submit"
                name="ubah_password"
                class="tombol"
            >
                Ganti Password
            </button>

        </form>

    </div>

</div>

</body>
</html>
