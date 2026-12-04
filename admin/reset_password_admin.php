
<?php
require_once __DIR__ . "/../config/koneksi.php";

$nim = "240306040";
$password = "DindaAdmin2@2026";

$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare(
    "UPDATE users
     SET password = ?
     WHERE nim = ?
     AND kode_admin = 'admin2'
     AND role = 'admin'
     AND status = 'aktif'"
);

$stmt->bind_param("ss", $hash, $nim);

if ($stmt->execute() && $stmt->affected_rows === 1) {

    $cek = $conn->prepare(
        "SELECT password FROM users
         WHERE nim = ?
         AND kode_admin = 'admin2'
         AND role = 'admin'"
    );

    $cek->bind_param("s", $nim);
    $cek->execute();

    $data = $cek->get_result()->fetch_assoc();

    if ($data && password_verify($password, $data["password"])) {
        echo "BERHASIL: Password Admin 2 berhasil diperbarui dan diverifikasi.";
    } else {
        echo "GAGAL: Verifikasi password Admin 2 tidak berhasil.";
    }

    $cek->close();

} else {
    echo "GAGAL: Password Admin 2 tidak berhasil diperbarui.";
}

$stmt->close();
?>
