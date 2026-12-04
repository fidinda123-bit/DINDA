
<?php
session_start();

require_once __DIR__ . "/config/koneksi.php";

$pesan = "";
$identitas = "";

// Jika sudah login, arahkan sesuai role
if (isset($_SESSION["user_id"])) {

    if (($_SESSION["role"] ?? "") === "admin") {
        header("Location: admin/dashboard.php");
        exit;
    }

    if (($_SESSION["role"] ?? "") === "pelanggan") {
        header("Location: pelanggan/dashboard.php");
        exit;
    }
}

// Proses login khusus pelanggan
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $identitas = trim($_POST["identitas"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($identitas === "" || $password === "") {

        $pesan = "Email dan password wajib diisi.";

    } else {

        // Cari akun khusus pelanggan berdasarkan email
        $stmt = $conn->prepare("
            SELECT id, nama_lengkap, email, password, role, status
            FROM users
            WHERE email = ?
              AND role = 'pelanggan'
            LIMIT 1
        ");

        if (!$stmt) {

            $pesan = "Terjadi kesalahan pada sistem login.";

        } else {

            $stmt->bind_param("s", $identitas);
            $stmt->execute();

            $hasil = $stmt->get_result();
            $user = $hasil->fetch_assoc();

            $stmt->close();

            // Verifikasi akun pelanggan
            if (
                $user &&
                password_verify($password, $user["password"]) &&
                $user["status"] === "aktif"
            ) {

                // Perbarui session
                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["id"];
                $_SESSION["nama_lengkap"] = $user["nama_lengkap"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["role"] = $user["role"];

                // Masuk ke dashboard pelanggan
                header("Location: pelanggan/dashboard.php");
                exit;

            } else {

                $pesan = "Email atau password salah, atau akun belum aktif.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login Pelanggan - DINDA</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #EAF3FC;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
            background: white;
            padding: 35px;
            border-radius: 14px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
        }

        h2 {
            text-align: center;
            color: #173B67;
            margin-bottom: 8px;
        }

        .deskripsi {
            text-align: center;
            color: #64748b;
            font-size: 14px;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-top: 16px;
            margin-bottom: 7px;
            font-weight: bold;
            color: #334155;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 14px;
        }

        input:focus {
            outline: none;
            border-color: #16865d;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 25px;
            border: none;
            border-radius: 7px;
            background: #2878C8;
            color: white;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #1d5f9e;
        }

        .pesan {
            padding: 12px;
            background: #fee2e2;
            color: #b91c1c;
            border-radius: 7px;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .daftar {
            text-align: center;
            margin-top: 18px;
            font-size: 13px;
            color: #64748b;
        }

        .daftar a {
            color: #2878C8;
            text-decoration: none;
            font-weight: bold;
        }

        .kembali {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #2878C8;
            text-decoration: none;
            font-size: 14px;
        }

    </style>

</head>

<body>

<div class="login-container">

    <h2>LOGIN PELANGGAN DINDA</h2>

    <p class="deskripsi">
        Silakan masuk menggunakan akun pelanggan yang sudah terdaftar.
    </p>

    <?php if ($pesan !== ""): ?>

        <div class="pesan">
            <?= htmlspecialchars($pesan, ENT_QUOTES, "UTF-8"); ?>
        </div>

    <?php endif; ?>

    <form method="POST">

        <label for="identitas">Email</label>

        <input
            type="email"
            name="identitas"
            id="identitas"
            placeholder="Masukkan email"
            value="<?= htmlspecialchars($identitas, ENT_QUOTES, "UTF-8"); ?>"
            required
        >

        <label for="password">Password</label>

        <input
            type="password"
            name="password"
            id="password"
            placeholder="Masukkan password"
            required
        >

        <button type="submit">LOGIN</button>

    </form>

    <div class="daftar">
        Belum memiliki akun?
        <a href="register.php">Daftar sekarang</a>
    </div>

    <a href="index.php" class="kembali">
        Kembali ke Halaman Utama
    </a>

</div>

</body>
</html>
