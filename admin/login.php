
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

$pesan = "";
$jenis_pesan = "";

if (isset($_SESSION["user_id"]) && ($_SESSION["role"] ?? "") === "admin") {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $kode_admin = $_POST["kode_admin"] ?? "";
    $nim = trim($_POST["nim"] ?? "");
    $password = $_POST["password"] ?? "";

    if (
        !in_array($kode_admin, ["admin1", "admin2"], true) ||
        $nim === "" ||
        $password === ""
    ) {
        $pesan = "Silakan pilih akun admin dan isi NIM serta password.";
        $jenis_pesan = "error";
    } else {

        $stmt = $conn->prepare(
            "SELECT id, nama_lengkap, email, nim, password, role, status, kode_admin
             FROM users
             WHERE nim = ? AND kode_admin = ? AND role = 'admin'
             LIMIT 1"
        );

        $stmt->bind_param("ss", $nim, $kode_admin);
        $stmt->execute();

        $hasil = $stmt->get_result();

        if ($hasil->num_rows === 1) {

            $admin = $hasil->fetch_assoc();

            if (
                $admin["status"] === "aktif" &&
                password_verify($password, $admin["password"])
            ) {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $admin["id"];
                $_SESSION["nama_lengkap"] = $admin["nama_lengkap"];
                $_SESSION["email"] = $admin["email"];
                $_SESSION["role"] = $admin["role"];
                $_SESSION["kode_admin"] = $admin["kode_admin"];

                header("Location: dashboard.php");
                exit;

            } else {
                $pesan = "NIM atau password salah, atau akun tidak aktif.";
                $jenis_pesan = "error";
            }

        } else {
            $pesan = "NIM atau password salah.";
            $jenis_pesan = "error";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Administrator - DINDA</title>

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
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 430px;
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
        }

        .subtitle {
            text-align: center;
            color: #64748b;
            font-size: 13px;
            line-height: 1.6;
            margin: 10px 0 25px;
        }

        label {
            display: block;
            margin: 16px 0 7px;
            font-size: 14px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 13px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 14px;
            background: white;
        }

        button {
            width: 100%;
            margin-top: 24px;
            padding: 13px;
            border: none;
            border-radius: 7px;
            background: #16865d;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #116b4a;
        }

        .pesan {
            padding: 12px;
            border-radius: 7px;
            margin-bottom: 15px;
            font-size: 13px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        .footer {
            text-align: center;
            margin-top: 22px;
            font-size: 13px;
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
        LOGIN ADMINISTRATOR
        <br>
        Silakan pilih akun administrator dan masukkan identitas login.
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="pesan <?= htmlspecialchars($jenis_pesan) ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Pilih Akun Administrator</label>
        <select name="kode_admin" required>
            <option value="">-- Pilih Akun Admin --</option>
            <option value="admin1"
                <?= (($_POST["kode_admin"] ?? "") === "admin1") ? "selected" : "" ?>>
                Admin 1
            </option>
            <option value="admin2"
                <?= (($_POST["kode_admin"] ?? "") === "admin2") ? "selected" : "" ?>>
                Admin 2
            </option>
        </select>

        <label>NIM</label>
        <input
            type="text"
            name="nim"
            placeholder="Masukkan NIM administrator"
            value="<?= htmlspecialchars($_POST["nim"] ?? "") ?>"
            required
        >

        <label>Password</label>
        <input
            type="password"
            name="password"
            placeholder="Masukkan password"
            required
        >

        <button type="submit">Login Administrator</button>

    </form>

    <div class="footer">
        <a href="../index.php">Kembali ke Halaman Utama</a>
    </div>

</div>

</body>
</html>
