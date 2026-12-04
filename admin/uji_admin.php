
<?php
require_once __DIR__ . "/../config/koneksi.php";

$hasil_uji = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $kode_admin = trim($_POST["kode_admin"] ?? "");
    $nim = trim($_POST["nim"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = $conn->prepare(
        "SELECT id, nama_lengkap, nim, kode_admin, password, role, status
         FROM users
         WHERE nim = ? AND kode_admin = ? AND role = 'admin'
         LIMIT 1"
    );

    $stmt->bind_param("ss", $nim, $kode_admin);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows === 1) {

        $admin = $result->fetch_assoc();

        $password_cocok = password_verify(
            $password,
            $admin["password"]
        );

        $hasil_uji .= "<h3>Data Admin Ditemukan</h3>";
        $hasil_uji .= "Nama: " . htmlspecialchars($admin["nama_lengkap"]) . "<br>";
        $hasil_uji .= "NIM cocok: YA<br>";
        $hasil_uji .= "Kode admin cocok: YA<br>";
        $hasil_uji .= "Role: " . htmlspecialchars($admin["role"]) . "<br>";
        $hasil_uji .= "Status: " . htmlspecialchars($admin["status"]) . "<br>";
        $hasil_uji .= "Password cocok: " . ($password_cocok ? "YA" : "TIDAK") . "<br>";

        if ($admin["status"] !== "aktif") {
            $hasil_uji .= "<br>Akun tidak aktif.";
        } elseif (!$password_cocok) {
            $hasil_uji .= "<br>Password tidak cocok dengan akun ini.";
        } else {
            $hasil_uji .= "<br><strong>Semua pemeriksaan berhasil.</strong>";
        }

    } else {
        $hasil_uji = "<h3>Data Admin Tidak Ditemukan</h3>";
        $hasil_uji .= "NIM, kode admin, dan role tidak cocok dengan data database.";
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pengujian Login Admin</title>
</head>
<body>

<h2>Pengujian Login Administrator DINDA</h2>

<?php if ($hasil_uji !== ""): ?>
    <div style="padding:15px; background:#eef2f7; margin-bottom:20px;">
        <?= $hasil_uji ?>
    </div>
<?php endif; ?>

<form method="POST">

    <label>Pilih Admin</label><br>
    <select name="kode_admin" required>
        <option value="">-- Pilih Admin --</option>
        <option value="admin1">Admin 1</option>
        <option value="admin2">Admin 2</option>
    </select>

    <br><br>

    <label>NIM</label><br>
    <input type="text" name="nim" required>

    <br><br>

    <label>Password</label><br>
    <input type="password" name="password" required>

    <br><br>

    <button type="submit">Uji Login</button>

</form>

</body>
</html>
