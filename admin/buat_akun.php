
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// Halaman ini hanya boleh diakses dari komputer lokal
$ip = $_SERVER["REMOTE_ADDR"] ?? "";

if (!in_array($ip, ["127.0.0.1", "::1"], true)) {
    http_response_code(403);
    exit("Akses ditolak.");
}

if (empty($_SESSION["token_buat_admin"])) {
    $_SESSION["token_buat_admin"] = bin2hex(random_bytes(32));
}

$pesan = "";
$berhasil = false;

// Periksa akun admin yang sudah dibuat
$jumlah_admin = 0;

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM users
    WHERE kode_admin IN ('admin1', 'admin2')
");

$jumlah_admin = (int) $result->fetch_assoc()["total"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["token"] ?? "";

    if (!hash_equals($_SESSION["token_buat_admin"], $token)) {
        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";

    } elseif ($jumlah_admin >= 2) {
        $pesan = "Kedua akun administrator sudah dibuat.";

    } else {

        $nama = trim($_POST["nama_lengkap"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $nim = trim($_POST["nim"] ?? "");
        $kode_admin = $_POST["kode_admin"] ?? "";
        $password = $_POST["password"] ?? "";

        if (
            $nama === "" ||
            $email === "" ||
            $nim === "" ||
            $password === ""
        ) {
            $pesan = "Semua kolom wajib diisi.";

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $pesan = "Format email tidak valid.";

        } elseif (strlen($nim) > 30) {
            $pesan = "NIM maksimal 30 karakter.";

        } elseif (strlen($password) < 8) {
            $pesan = "Password minimal 8 karakter.";

        } elseif (!in_array($kode_admin, ["admin1", "admin2"], true)) {
            $pesan = "Pilihan akun administrator tidak valid.";

        } else {

            try {
                // Pastikan akun yang dipilih belum dibuat
                $cek = $conn->prepare("
                    SELECT id FROM users
                    WHERE kode_admin = ?
                       OR nim = ?
                       OR email = ?
                    LIMIT 1
                ");

                $cek->bind_param("sss", $kode_admin, $nim, $email);
                $cek->execute();

                $sudah_ada = $cek->get_result()->num_rows > 0;
                $cek->close();

                if ($sudah_ada) {
                    $pesan = "Kode admin, NIM, atau email sudah digunakan.";

                } else {

                    // Mengamankan password sebelum disimpan
                    $password_hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $role = "admin";
                    $status = "aktif";

                    $stmt = $conn->prepare("
                        INSERT INTO users
                        (
                            nama_lengkap,
                            email,
                            nim,
                            kode_admin,
                            password,
                            role,
                            status
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "sssssss",
                        $nama,
                        $email,
                        $nim,
                        $kode_admin,
                        $password_hash,
                        $role,
                        $status
                    );

                    $stmt->execute();
                    $stmt->close();

                    $berhasil = true;
                    $pesan = "Akun administrator berhasil dibuat.";

                    // Perbarui jumlah akun
                    $jumlah_admin++;
                }

            } catch (Throwable $e) {
                $pesan = "Akun gagal dibuat. Periksa kembali data dan struktur database.";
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
    <title>Buat Akun Administrator DINDA</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 25px;
            font-family: Arial, sans-serif;
            background: #EAF3FC;
            color: #173B67;
        }

        .container {
            max-width: 500px;
            margin: 35px auto;
            padding: 30px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        h2 {
            text-align: center;
        }

        .keterangan {
            text-align: center;
            color: #64748b;
            font-size: 14px;
            line-height: 1.6;
        }

        label {
            display: block;
            margin-top: 16px;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font-size: 14px;
        }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 24px;
            border: none;
            border-radius: 7px;
            background: #16865d;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #116b4a;
        }

        .pesan {
            padding: 12px;
            margin: 15px 0;
            border-radius: 7px;
            background: #fee2e2;
            color: #991b1b;
            font-size: 14px;
        }

        .sukses {
            background: #dcfce7;
            color: #166534;
        }

        .info {
            padding: 12px;
            margin-top: 18px;
            background: #eff6ff;
            border-radius: 7px;
            font-size: 13px;
            color: #1e40af;
        }

        .kembali {
            display: block;
            margin-top: 20px;
            text-align: center;
            text-decoration: none;
            color: #2878C8;
        }
    </style>
</head>

<body>

<div class="container">

    <h2>Buat Akun Administrator</h2>

    <p class="keterangan">
        Isi identitas untuk membuat akun administrator DINDA.
    </p>

    <?php if ($pesan !== ""): ?>
        <div class="pesan <?= $berhasil ? 'sukses' : ''; ?>">
            <?= htmlspecialchars($pesan); ?>
        </div>
    <?php endif; ?>

    <?php if ($jumlah_admin < 2): ?>

        <form method="POST">

            <input
                type="hidden"
                name="token"
                value="<?= htmlspecialchars($_SESSION["token_buat_admin"]); ?>"
            >

            <label>Pilih Akun</label>

            <select name="kode_admin" required>
                <option value="">-- Pilih Administrator --</option>
                <option value="admin1">Admin 1</option>
                <option value="admin2">Admin 2</option>
            </select>

            <label>Nama Lengkap</label>
            <input
                type="text"
                name="nama_lengkap"
                placeholder="Masukkan nama lengkap"
                required
            >

            <label>Email</label>
            <input
                type="email"
                name="email"
                placeholder="Masukkan email"
                required
            >

            <label>NIM</label>
            <input
                type="text"
                name="nim"
                placeholder="Masukkan NIM"
                required
            >

            <label>Password</label>
            <input
                type="password"
                name="password"
                placeholder="Buat password minimal 8 karakter"
                minlength="8"
                required
            >

            <button type="submit">SIMPAN AKUN ADMIN</button>

        </form>

        <div class="info">
            Akun administrator yang berhasil dibuat:
            <strong><?= $jumlah_admin; ?> dari 2 akun</strong>.
        </div>

    <?php else: ?>

        <div class="info">
            Kedua akun administrator sudah tersedia.
            Pembuatan akun baru melalui halaman ini telah ditutup.
        </div>

    <?php endif; ?>

    <a href="login.php" class="kembali">
        Kembali ke Login Administrator
    </a>

</div>

</body>
</html>
