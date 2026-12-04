
<?php
$halaman_aktif = basename($_SERVER['PHP_SELF']);
$nama_admin = $_SESSION['nama_lengkap'] ?? 'Administrator';
?>

<style>
    * {
        box-sizing: border-box;
    }

    body {
        margin: 0;
        padding-left: 270px !important;
    }

    /* SIDEBAR ADMIN */
    .navbar-admin {
        position: fixed;
        top: 0;
        left: 0;
        width: 250px;
        height: 100vh;
        background: #172033;
        color: white;
        padding: 25px 18px;
        display: flex;
        flex-direction: column;
        z-index: 999;
        overflow-y: auto;
        box-shadow: 3px 0 15px rgba(0, 0, 0, 0.08);
    }

    /* BRAND */
    .navbar-admin .brand {
        font-size: 25px;
        font-weight: 800;
        letter-spacing: 1px;
        color: white;
        margin-bottom: 5px;
    }

    .navbar-admin .brand-subtitle {
        font-size: 11px;
        color: #94a3b8;
        letter-spacing: 2px;
    }

    .navbar-admin .admin-info {
        margin-top: 25px;
        margin-bottom: 25px;
        padding: 15px;
        background: #253249;
        border-radius: 10px;
        border: 1px solid #334155;
    }

    .navbar-admin .admin-label {
        color: #94a3b8;
        font-size: 11px;
        margin-bottom: 6px;
    }

    .navbar-admin .admin-name {
        color: #ffffff;
        font-size: 13px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    /* JUDUL MENU */
    .navbar-admin .menu-title {
        color: #64748b;
        font-size: 10px;
        font-weight: bold;
        letter-spacing: 1.5px;
        margin: 5px 10px 12px;
    }

    /* DAFTAR MENU */
    .navbar-admin .menu {
        display: flex;
        flex-direction: column;
        gap: 7px;
    }

    .navbar-admin .menu a {
        display: flex;
        align-items: center;
        gap: 12px;
        color: #cbd5e1;
        text-decoration: none;
        padding: 12px 13px;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 500;
        transition: 0.2s;
    }

    .navbar-admin .menu a:hover {
        background: #293750;
        color: white;
        transform: translateX(3px);
    }

    .navbar-admin .menu a.active {
        background: #2563eb;
        color: white;
        box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
    }

    .navbar-admin .menu-icon {
        width: 22px;
        text-align: center;
        font-size: 17px;
    }

    /* LOGOUT */
    .navbar-admin .logout {
        margin-top: auto;
        padding-top: 25px;
    }

    .navbar-admin .menu a.logout-link {
        background: #3b2530;
        color: #fca5a5;
    }

    .navbar-admin .menu a.logout-link:hover {
        background: #991b1b;
        color: white;
    }

    .navbar-admin .footer-sidebar {
        color: #64748b;
        font-size: 10px;
        text-align: center;
        margin-top: 20px;
        padding-top: 15px;
        border-top: 1px solid #334155;
    }

    /* TAMPILAN HP */
    @media (max-width: 768px) {
        body {
            padding-left: 0 !important;
        }

        .navbar-admin {
            position: relative;
            width: 100%;
            height: auto;
            min-height: auto;
            padding: 20px 15px;
        }

        .navbar-admin .admin-info {
            margin-top: 15px;
            margin-bottom: 20px;
        }

        .navbar-admin .menu {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 7px;
        }

        .navbar-admin .menu a {
            padding: 11px 9px;
            font-size: 12px;
        }

        .navbar-admin .menu a:hover {
            transform: none;
        }

        .navbar-admin .logout {
            margin-top: 15px;
            padding-top: 0;
        }

        .navbar-admin .footer-sidebar {
            margin-top: 15px;
        }
    }
</style>

<header class="navbar-admin">

    <div>
        <div class="brand">DINDA</div>
        <div class="brand-subtitle">ADMINISTRATOR PANEL</div>
    </div>

    <div class="admin-info">
        <div class="admin-label">LOGIN SEBAGAI</div>

        <div class="admin-name">
            <?= htmlspecialchars($nama_admin, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    </div>

    <div class="menu-title">MENU UTAMA</div>

    <nav class="menu">

        <a href="dashboard.php"
           class="<?= $halaman_aktif === 'dashboard.php' ? 'active' : ''; ?>">
            <span class="menu-icon">⌂</span>
            <span>Beranda</span>
        </a>

        <a href="pesanan.php"
           class="<?= $halaman_aktif === 'pesanan.php' ? 'active' : ''; ?>">
            <span class="menu-icon">▤</span>
            <span>Kelola Pesanan</span>
        </a>

        <a href="pelanggan.php"
           class="<?= $halaman_aktif === 'pelanggan.php' ? 'active' : ''; ?>">
            <span class="menu-icon">♙</span>
            <span>Pelanggan</span>
        </a>

        <a href="layanan.php"
           class="<?= $halaman_aktif === 'layanan.php' ? 'active' : ''; ?>">
            <span class="menu-icon">⚙</span>
            <span>Manajemen Layanan</span>
        </a>

        <a href="prioritas.php"
           class="<?= $halaman_aktif === 'prioritas.php' ? 'active' : ''; ?>">
            <span class="menu-icon">◈</span>
            <span>Prioritas Fuzzy</span>
        </a>

        <a href="laporan.php"
           class="<?= $halaman_aktif === 'laporan.php' ? 'active' : ''; ?>">
            <span class="menu-icon">▥</span>
            <span>Laporan</span>
        </a>

        <a href="pengaturan.php"
           class="<?= $halaman_aktif === 'pengaturan.php' ? 'active' : ''; ?>">
            <span class="menu-icon">⚙</span>
            <span>Pengaturan</span>
        </a>

    </nav>

    <div class="logout">
        <a href="../logout.php" class="logout-link">
            <span class="menu-icon">↪</span>
            <span>Logout</span>
        </a>
    </div>

    <div class="footer-sidebar">
        DINDA ADMIN PANEL<br>
        Sistem Informasi Layanan Dokumen
    </div>

</header>
