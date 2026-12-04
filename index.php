
<?php
session_start();

require_once __DIR__ . "/config/koneksi.php";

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
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>DINDA - Sistem Pemesanan Percetakan</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #EAF3FC;
            color: #173B67;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            background: #173B67;
            color: white;
            padding: 22px 8%;
        }

        .logo {
            font-size: 27px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .subtitle {
            font-size: 13px;
            margin-top: 5px;
            color: #dbeafe;
        }

        main {
            flex: 1;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 45px 20px;
        }

        .container {
            width: 100%;
            max-width: 850px;
            text-align: center;
        }

        .container h1 {
            font-size: 32px;
            margin-bottom: 12px;
        }

        .deskripsi {
            color: #64748b;
            line-height: 1.7;
            margin-bottom: 35px;
        }

        .pilihan {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 25px;
        }

        .card {
            background: white;
            padding: 35px 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.07);
            transition: 0.3s;
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.12);
        }

        .ikon {
            font-size: 45px;
            margin-bottom: 15px;
        }

        .card h2 {
            margin-bottom: 12px;
        }

        .card p {
            color: #64748b;
            font-size: 14px;
            line-height: 1.7;
            min-height: 48px;
        }

        .tombol {
            display: inline-block;
            text-decoration: none;
            color: white;
            padding: 13px 25px;
            border-radius: 7px;
            font-weight: bold;
            margin-top: 18px;
        }

        .pelanggan {
            background: #2878C8;
        }

        .pelanggan:hover {
            background: #1d5fa5;
        }

        .admin {
            background: #16865d;
        }

        .admin:hover {
            background: #116b4a;
        }

        footer {
            text-align: center;
            padding: 18px;
            background: #173B67;
            color: #dbeafe;
            font-size: 13px;
        }

        @media (max-width: 600px) {
            .pilihan {
                grid-template-columns: 1fr;
            }

            .container h1 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

<header>
    <div class="logo">DINDA</div>
    <div class="subtitle">
        Sistem Penentuan Prioritas Pencetakan Dokumen
    </div>
</header>

<main>

    <div class="container">

        <h1>Selamat Datang di DINDA</h1>

        <p class="deskripsi">
            Layanan pemesanan pencetakan dokumen secara online.
            Silakan pilih jenis akun untuk melanjutkan.
        </p>

        <div class="pilihan">

            <!-- Pilihan Pelanggan -->
            <div class="card">

                <div class="ikon">👤</div>

                <h2>Pelanggan</h2>

                <p>
                    Buat pesanan pencetakan dokumen,
                    unggah file, dan pantau status pesanan kamu.
                </p>

                <a href="login.php" class="tombol pelanggan">
                    Masuk sebagai Pelanggan
                </a>

                <p>
                    Belum memiliki akun?
                    <a href="register.php">Daftar sekarang</a>
                </p>

            </div>

            <!-- Pilihan Administrator -->
            <div class="card">

                <div class="ikon">🛡️</div>

                <h2>Administrator</h2>

                <p>
                    Kelola pesanan pelanggan, layanan percetakan,
                    dan penentuan prioritas pencetakan.
                </p>

                <a href="admin/login.php" class="tombol admin">
                    Masuk sebagai Admin
                </a>

                <p>
                    Akses khusus administrator DINDA.
                </p>

            </div>

        </div>

    </div>

</main>

<footer>
    &copy; <?= date("Y") ?> DINDA. Sistem Pemesanan Percetakan Dokumen.
</footer>

</body>
</html>
