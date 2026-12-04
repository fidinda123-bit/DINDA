
<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
$nama_pelanggan = $_SESSION['nama_lengkap'] ?? 'Pelanggan';
?>

<style>
    body {
        margin: 0;
        padding-left: 270px !important;
        background: #F3F7FC;
        color: #263445;
        font-family: Arial, sans-serif;
    }

    .pelanggan-sidebar {
        position: fixed;
        top: 0;
        left: 0;
        width: 250px;
        height: 100vh;
        background: #172033;
        color: white;
        padding: 25px 18px;
        box-sizing: border-box;
        z-index: 1000;
        overflow-y: auto;
    }

    .pelanggan-brand {
        font-size: 26px;
        font-weight: bold;
        letter-spacing: 1px;
        margin-bottom: 5px;
    }

    .pelanggan-subtitle {
        font-size: 11px;
        color: #94A3B8;
        letter-spacing: 1px;
        margin-bottom: 30px;
    }

    .pelanggan-info {
        padding: 13px;
        background: #25334B;
        border-radius: 8px;
        margin-bottom: 25px;
        font-size: 13px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .pelanggan-menu-title {
        font-size: 11px;
        color: #94A3B8;
        margin: 20px 10px 10px;
        letter-spacing: 1px;
    }

    .pelanggan-menu a {
        display: block;
        padding: 12px 14px;
        margin-bottom: 6px;
        border-radius: 7px;
        color: #CBD5E1;
        text-decoration: none;
        font-size: 14px;
        transition: 0.2s;
    }

    .pelanggan-menu a:hover {
        background: #25334B;
        color: white;
    }

    .pelanggan-menu a.active {
        background: #2878C8;
        color: white;
        font-weight: bold;
    }

    .pelanggan-menu .logout {
        margin-top: 25px;
        color: #FCA5A5;
    }

    .pelanggan-menu .logout:hover {
        background: #7F1D1D;
        color: white;
    }

    @media (max-width: 768px) {
        body {
            padding-left: 0 !important;
        }

        .pelanggan-sidebar {
            position: relative;
            width: 100%;
            height: auto;
            padding: 20px;
        }

        .pelanggan-info {
            margin-bottom: 15px;
        }

        .pelanggan-menu {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 5px;
        }

        .pelanggan-menu-title {
            grid-column: 1 / -1;
        }

        .pelanggan-menu a {
            margin-bottom: 0;
        }

        .pelanggan-menu .logout {
            margin-top: 0;
        }
    }
</style>

<aside class="pelanggan-sidebar">

    <div class="pelanggan-brand">DINDA</div>

    <div class="pelanggan-subtitle">
        CUSTOMER PANEL
    </div>

    <div class="pelanggan-info">
        <strong>PELANGGAN</strong><br>
        <?= htmlspecialchars($nama_pelanggan, ENT_QUOTES, 'UTF-8') ?>
    </div>

    <div class="pelanggan-menu-title">
        MENU UTAMA
    </div>

    <nav class="pelanggan-menu">

        <a href="dashboard.php"
           class="<?= $halaman_aktif === 'dashboard.php' ? 'active' : '' ?>">
            ▣ Beranda
        </a>

        <a href="buat_pesanan.php"
           class="<?= $halaman_aktif === 'buat_pesanan.php' ? 'active' : '' ?>">
            ✚ Buat Pesanan
        </a>

        <a href="pesanan_saya.php"
           class="<?= $halaman_aktif === 'pesanan_saya.php' ? 'active' : '' ?>">
            ▤ Pesanan Saya
        </a>

        <a href="notifikasi.php"
           class="<?= $halaman_aktif === 'notifikasi.php' ? 'active' : '' ?>">
            🔔 Notifikasi
        </a>

        <a href="pengaturan.php"
           class="<?= $halaman_aktif === 'pengaturan.php' ? 'active' : '' ?>">
            ⚙ Pengaturan
        </a>

        <a href="../logout.php" class="logout">
            ⇥ Logout
        </a>

    </nav>

</aside>
