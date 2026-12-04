
<?php
require_once __DIR__ . "/../config/koneksi.php";

echo "<h3>Pengujian Password Admin</h3>";

$sql = "SELECT id, nama_lengkap, nim, kode_admin, password
        FROM users
        WHERE role = 'admin'
        ORDER BY id ASC";

$result = $conn->query($sql);

while ($admin = $result->fetch_assoc()) {
    echo "<hr>";
    echo "Nama: " . htmlspecialchars($admin["nama_lengkap"]) . "<br>";
    echo "NIM: " . htmlspecialchars($admin["nim"]) . "<br>";
    echo "Kode Admin: " . htmlspecialchars($admin["kode_admin"]) . "<br>";

    echo "Format hash: ";
    echo password_get_info($admin["password"])["algoName"] . "<br>";
}
?>
