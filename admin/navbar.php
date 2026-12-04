
<?php
// Menentukan halaman yang sedang dibuka
$halaman_aktif = basename($_SERVER['PHP_SELF']);

// Mengambil nama admin dari session
$nama_admin = $_SESSION['nama_lengkap'] ?? 'Administrator';
?>

<style>
    .navbar-admin {
        background: #1e293b;
        color: white;
        padding: 16px 30px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
    }

    .navbar-admin .brand {
        font-size: 21px;
        font-weight: bold;
        letter-spacing: 1px;
    }

    .navbar-admin .admin-info {
        font-size: 13px;
        color: #cbd5e1;
        margin-top: 5px;
    }

    .navbar-admin .menu {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .navbar-admin .menu a {
        color: #e2e8f0;
        text-decoration: none;
        padding: 9px 13px;
        border-radius: 6px;
        font-size: 14px;
        transition: 0.2s;
    }

    .navbar-admin .menu a:hover {
        background: #334155;
        color: white;
    }

    .navbar-admin .menu a.active {
        background: #2563eb;
        color: white;
    }

    .navbar-admin .menu a.logout {
        background: #dc2626;
        color: white;
    }

    .navbar-admin .menu a.logout:hover {
        background: #b91c1c;
    }

    @media (max-width: 768px) {
        .navbar-admin {
            padding: 15px;
            flex-direction: column;
            align-items: flex-start;
        }

        .navbar-admin .menu {
            width: 100%;
        }

        .navbar-admin .menu a {
            font-size: 12px;
            padding: 8px 10px;
        }
    }
</style>

<header class="navbar-admin">

    <div>
        <div class="brand">DINDA ADMIN</div>
        <div class="admin-info">
            Selamat datang, <?= htmlspecialchars($nama_admin); ?>
        </div>
    </div>

    <nav class="menu">

        <a href="dashboard.php"
           class="<?= $halaman_aktif === 'dashboard.php' ? 'active' : ''; ?>">
            Beranda
        </a>

        <a href="pesanan.php"
           class="<?= $halaman_aktif === 'pesanan.php' ? 'active' : ''; ?>">
            Kelola Pesanan
        </a>

        <a href="pelanggan.php"
           class="<?= $halaman_aktif === 'pelanggan.php' ? 'active' : ''; ?>">
            Pelanggan
        </a>

        <a href="layanan.php"
           class="<?= $halaman_aktif === 'layanan.php' ? 'active' : ''; ?>">
            Manajemen Layanan
        </a>

        <a href="prioritas.php"
           class="<?= $halaman_aktif === 'prioritas.php' ? 'active' : ''; ?>">
            Prioritas Fuzzy
        </a>

        <a href="laporan.php"
           class="<?= $halaman_aktif === 'laporan.php' ? 'active' : ''; ?>">
            Laporan
        </a>

        <a href="pengaturan.php"
           class="<?= $halaman_aktif === 'pengaturan.php' ? 'active' : ''; ?>">
            Pengaturan
        </a>

        <a href="../logout.php" class="logout">
            Logout
        </a>

    </nav>

</header>
