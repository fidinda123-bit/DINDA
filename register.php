
<?php
require_once __DIR__ . "/config/koneksi.php";

$pesan = "";
$jenis_pesan = "";

$nama = "";
$email = "";
$no_hp = "";
$alamat = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST["nama_lengkap"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $no_hp = trim($_POST["no_hp"] ?? "");
    $alamat = trim($_POST["alamat"] ?? "");
    $password = $_POST["password"] ?? "";
    $konfirmasi = $_POST["konfirmasi_password"] ?? "";

    if (
        $nama === "" || $email === "" ||
        $password === "" || $konfirmasi === ""
    ) {
        $pesan = "Mohon lengkapi semua data wajib.";
        $jenis_pesan = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan = "Format email tidak valid.";
        $jenis_pesan = "error";

    } elseif (strlen($password) < 8) {
        $pesan = "Password minimal harus 8 karakter.";
        $jenis_pesan = "error";

    } elseif ($password !== $konfirmasi) {
        $pesan = "Konfirmasi password tidak sama.";
        $jenis_pesan = "error";

    } else {

        $cek = $conn->prepare(
            "SELECT id FROM users WHERE email = ?"
        );
        $cek->bind_param("s", $email);
        $cek->execute();
        $hasil = $cek->get_result();

        if ($hasil->num_rows > 0) {
            $pesan = "Email sudah terdaftar.";
            $jenis_pesan = "error";

        } else {
            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users
                (nama_lengkap, email, password, no_hp, alamat, role)
                VALUES (?, ?, ?, ?, ?, 'pelanggan')"
            );

            $stmt->bind_param(
                "sssss",
                $nama,
                $email,
                $password_hash,
                $no_hp,
                $alamat
            );

            if ($stmt->execute()) {
                header("Location: login.php?daftar=berhasil");
                exit;
            } else {
                $pesan = "Registrasi gagal. Silakan coba kembali.";
                $jenis_pesan = "error";
            }

            $stmt->close();
        }

        $cek->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - DINDA</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: #EAF3FC;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
        }

        .container {
            width: 100%;
            max-width: 480px;
            background: white;
            padding: 35px;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        .logo {
            text-align: center;
            color: #173B67;
            font-size: 30px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #64748b;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin: 14px 0 7px;
            color: #263445;
            font-weight: bold;
            font-size: 14px;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 14px;
        }

        input:focus, textarea:focus {
            outline: none;
            border-color: #2878C8;
        }

        textarea {
            resize: vertical;
            min-height: 75px;
        }

        button {
            width: 100%;
            margin-top: 23px;
            padding: 13px;
            background: #2878C8;
            color: white;
            border: none;
            border-radius: 7px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #173B67;
        }

        .pesan {
            padding: 11px;
            border-radius: 7px;
            margin-bottom: 15px;
            font-size: 14px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .footer {
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            color: #64748b;
        }

        .footer a {
            color: #2878C8;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="logo">DINDA</div>
    <div class="subtitle">
        Buat akun untuk mulai menggunakan layanan pencetakan dokumen.
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="pesan <?= htmlspecialchars($jenis_pesan) ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">

        <label>Nama Lengkap *</label>
        <input type="text" name="nama_lengkap"
            value="<?= htmlspecialchars($nama) ?>" required>

        <label>Email *</label>
        <input type="email" name="email"
            value="<?= htmlspecialchars($email) ?>" required>

        <label>Nomor HP</label>
        <input type="text" name="no_hp"
            value="<?= htmlspecialchars($no_hp) ?>">

        <label>Alamat</label>
        <textarea name="alamat"><?= htmlspecialchars($alamat) ?></textarea>

        <label>Password *</label>
        <input type="password" name="password"
            minlength="8" required>

        <label>Konfirmasi Password *</label>
        <input type="password" name="konfirmasi_password"
            minlength="8" required>

        <button type="submit">Daftar Sekarang</button>

    </form>

    <div class="footer">
        Sudah memiliki akun?
        <a href="login.php">Login di sini</a>
    </div>

</div>

</body>
</html>
