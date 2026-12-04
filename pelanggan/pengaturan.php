
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// ==========================================
// 1. PEMERIKSAAN LOGIN PELANGGAN
// ==========================================

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'pelanggan'
) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION['user_id'];

$pesan = "";
$jenis_pesan = "";

// ==========================================
// 2. MENGAMBIL DATA PELANGGAN
// ==========================================

$stmt = $conn->prepare(
    "SELECT nama_lengkap, email, no_hp, alamat
     FROM users
     WHERE id = ? AND role = 'pelanggan'"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

if (!$user) {
    die("Data akun tidak ditemukan.");
}

// ==========================================
// 3. PROSES PERUBAHAN PROFIL
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['simpan_profil'])
) {

    $nama = trim($_POST['nama_lengkap'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if ($nama === '' || $email === '') {

        $pesan = "Nama lengkap dan email wajib diisi.";
        $jenis_pesan = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $pesan = "Format email tidak valid.";
        $jenis_pesan = "error";

    } else {

        // Memeriksa email akun lain
        $cek = $conn->prepare(
            "SELECT id FROM users
             WHERE email = ? AND id != ?"
        );

        $cek->bind_param("si", $email, $user_id);
        $cek->execute();

        $email_ada = $cek->get_result()->num_rows > 0;

        $cek->close();

        if ($email_ada) {

            $pesan = "Email sudah digunakan oleh akun lain.";
            $jenis_pesan = "error";

        } else {

            // Menyimpan perubahan profil
            $update = $conn->prepare(
                "UPDATE users
                 SET nama_lengkap = ?,
                     email = ?,
                     no_hp = ?,
                     alamat = ?
                 WHERE id = ? AND role = 'pelanggan'"
            );

            $update->bind_param(
                "ssssi",
                $nama,
                $email,
                $no_hp,
                $alamat,
                $user_id
            );

            if ($update->execute()) {

                // Memperbarui session pelanggan
                $_SESSION['nama_lengkap'] = $nama;
                $_SESSION['email'] = $email;

                // Memperbarui data yang ditampilkan
                $user['nama_lengkap'] = $nama;
                $user['email'] = $email;
                $user['no_hp'] = $no_hp;
                $user['alamat'] = $alamat;

                $pesan = "Pengaturan akun berhasil diperbarui.";
                $jenis_pesan = "success";

            } else {

                $pesan = "Gagal memperbarui akun. Silakan coba lagi.";
                $jenis_pesan = "error";

            }

            $update->close();
        }
    }
}

// ==========================================
// 4. PROSES GANTI PASSWORD
// ==========================================

if (
    $_SERVER['REQUEST_METHOD'] === 'POST' &&
    isset($_POST['ganti_password'])
) {

    $password_lama = $_POST['password_lama'] ?? '';
    $password_baru = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    if (
        $password_lama === '' ||
        $password_baru === '' ||
        $konfirmasi_password === ''
    ) {

        $pesan = "Semua kolom password wajib diisi.";
        $jenis_pesan = "error";

    } elseif (strlen($password_baru) < 8) {

        $pesan = "Password baru minimal 8 karakter.";
        $jenis_pesan = "error";

    } elseif ($password_baru !== $konfirmasi_password) {

        $pesan = "Konfirmasi password baru tidak cocok.";
        $jenis_pesan = "error";

    } else {

        // Memeriksa password lama
        $cek_password = $conn->prepare(
            "SELECT password
             FROM users
             WHERE id = ? AND role = 'pelanggan'"
        );

        $cek_password->bind_param("i", $user_id);
        $cek_password->execute();

        $data_password = $cek_password->get_result()->fetch_assoc();

        $cek_password->close();

        if (
            !$data_password ||
            !password_verify(
                $password_lama,
                $data_password['password']
            )
        ) {

            $pesan = "Password lama yang dimasukkan salah.";
            $jenis_pesan = "error";

        } else {

            // Mengenkripsi password baru
            $password_hash = password_hash(
                $password_baru,
                PASSWORD_DEFAULT
            );

            // Menyimpan password baru
            $update_password = $conn->prepare(
                "UPDATE users
                 SET password = ?
                 WHERE id = ? AND role = 'pelanggan'"
            );

            $update_password->bind_param(
                "si",
                $password_hash,
                $user_id
            );

            if ($update_password->execute()) {

                $pesan = "Password berhasil diperbarui.";
                $jenis_pesan = "success";

            } else {

                $pesan = "Gagal memperbarui password.";
                $jenis_pesan = "error";

            }

            $update_password->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pengaturan Akun - DINDA</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        .container {
            max-width: 850px;
            margin: 35px auto;
            padding: 0 20px;
        }

        .judul {
            margin-bottom: 22px;
        }

        .judul h1 {
            color: #123b70;
            font-size: 27px;
            margin-bottom: 8px;
        }

        .judul p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.5;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.06);
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            font-size: 14px;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 14px;
            outline: none;
            background: white;
        }

        input:focus, textarea:focus {
            border-color: #2563eb;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        .pesan {
            padding: 13px;
            border-radius: 7px;
            margin-bottom: 20px;
            font-size: 14px;
            line-height: 1.5;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn {
            background: #123b70;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 7px;
            cursor: pointer;
            font-size: 14px;
            font-weight: bold;
        }

        .btn:hover {
            background: #1d4f91;
        }

        .pemisah {
            margin: 30px 0;
            border: 0;
            border-top: 1px solid #e2e8f0;
        }

        .subjudul {
            margin-bottom: 20px;
            color: #123b70;
            font-size: 19px;
        }

        @media (max-width: 600px) {
            .container {
                margin: 20px auto;
                padding: 0 12px;
            }

            .card {
                padding: 20px;
            }

            .judul h1 {
                font-size: 23px;
            }

            .btn {
                width: 100%;
            }
        }
    </style>

</head>

<body>

<?php
// ==========================================
// 5. MEMANGGIL SIDEBAR PELANGGAN
// ==========================================

require_once __DIR__ . "/navbar.php";
?>

<main class="container">

    <div class="judul">

        <h1>Pengaturan Akun</h1>

        <p>
            Kelola informasi akun pelanggan DINDA.
        </p>

    </div>

    <section class="card">

        <?php if ($pesan !== ""): ?>

            <div class="pesan <?= htmlspecialchars($jenis_pesan, ENT_QUOTES, 'UTF-8') ?>">

                <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') ?>

            </div>

        <?php endif; ?>

        <!-- ================================== -->
        <!-- FORM EDIT PROFIL -->
        <!-- ================================== -->

        <form method="POST" action="">

            <div class="form-group">

                <label>Nama Lengkap</label>

                <input
                    type="text"
                    name="nama_lengkap"
                    value="<?= htmlspecialchars($user['nama_lengkap'], ENT_QUOTES, 'UTF-8') ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Email</label>

                <input
                    type="email"
                    name="email"
                    value="<?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label>Nomor HP</label>

                <input
                    type="text"
                    name="no_hp"
                    value="<?= htmlspecialchars($user['no_hp'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                >

            </div>

            <div class="form-group">

                <label>Alamat</label>

                <textarea name="alamat"><?= htmlspecialchars($user['alamat'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

            </div>

            <button
                type="submit"
                name="simpan_profil"
                class="btn"
            >
                Simpan Perubahan
            </button>

        </form>

        <hr class="pemisah">

        <!-- ================================== -->
        <!-- FORM GANTI PASSWORD -->
        <!-- ================================== -->

        <h3 class="subjudul">Ganti Password</h3>

        <form method="POST" action="">

            <div class="form-group">

                <label>Password Lama</label>

                <input
                    type="password"
                    name="password_lama"
                    required
                >

            </div>

            <div class="form-group">

                <label>Password Baru</label>

                <input
                    type="password"
                    name="password_baru"
                    minlength="8"
                    required
                >

            </div>

            <div class="form-group">

                <label>Konfirmasi Password Baru</label>

                <input
                    type="password"
                    name="konfirmasi_password"
                    minlength="8"
                    required
                >

            </div>

            <button
                type="submit"
                name="ganti_password"
                class="btn"
            >
                Perbarui Password
            </button>

        </form>

    </section>

</main>

</body>
</html>
