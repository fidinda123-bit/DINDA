
<?php
require_once __DIR__ . "/../config/koneksi.php";

$nim = "240306039";
$password_uji = "DindaAdmin1@2026";

$stmt = $conn->prepare(
    "SELECT password FROM users
     WHERE nim = ? AND kode_admin = 'admin1' AND role = 'admin'
     LIMIT 1"
);

$stmt->bind_param("s", $nim);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $data = $result->fetch_assoc();

    if (password_verify($password_uji, $data["password"])) {
        echo "BERHASIL: Password baru cocok dengan hash database.";
    } else {
        echo "GAGAL: Password baru tidak cocok dengan hash database.";
    }
} else {
    echo "Data Admin 1 tidak ditemukan.";
}

$stmt->close();
?>
