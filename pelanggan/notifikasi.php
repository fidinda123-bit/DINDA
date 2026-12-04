
<?php
session_start();

require_once __DIR__ . "/../config/koneksi.php";

// ==========================================
// 1. PEMERIKSAAN LOGIN PELANGGAN
// ==========================================

if (
    !isset($_SESSION["user_id"]) ||
    ($_SESSION["role"] ?? "") !== "pelanggan"
) {
    header("Location: ../login.php");
    exit;
}

$user_id = (int) $_SESSION["user_id"];

// ==========================================
// 2. MENGAMBIL RIWAYAT NOTIFIKASI PESANAN
// ==========================================

$query = "
    SELECT
        order_status_history.*,
        orders.nomor_pesanan,
        orders.nama_dokumen
    FROM order_status_history
    INNER JOIN orders
        ON order_status_history.order_id = orders.id
    WHERE orders.user_id = ?
    ORDER BY order_status_history.changed_at DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

// ==========================================
// 3. FUNGSI BANTU
// ==========================================

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function formatStatus($status)
{
    $daftar = [
        "menunggu" => "Menunggu",
        "diproses" => "Sedang Diproses",
        "siap_diambil" => "Siap Diambil",
        "selesai" => "Selesai",
        "ditolak" => "Ditolak"
    ];

    return $daftar[$status] ?? ucfirst(str_replace("_", " ", $status));
}

function pesanNotifikasi($status)
{
    $pesan = [
        "menunggu" => "Pesanan Anda telah diterima dan sedang menunggu pemeriksaan.",
        "diproses" => "Pesanan Anda sedang diproses oleh administrator.",
        "siap_diambil" => "Pesanan Anda sudah siap untuk diambil.",
        "selesai" => "Pesanan Anda telah selesai.",
        "ditolak" => "Mohon maaf, pesanan Anda ditolak oleh administrator."
    ];

    return $pesan[$status] ?? "Status pesanan Anda telah diperbarui.";
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Pesanan - DINDA</title>

    <style>
        * {
            box-sizing: border-box;
        }

        .notifikasi-container {
            padding: 30px;
            max-width: 1100px;
            margin: auto;
        }

        .judul-halaman {
            margin-bottom: 8px;
            color: #172033;
        }

        .deskripsi {
            color: #64748b;
            margin-bottom: 25px;
        }

        .notifikasi-card {
            background: white;
            border: 1px solid #e2e8f0;
            border-left: 5px solid #1d65b5;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .notifikasi-card.ditolak {
            border-left-color: #dc2626;
        }

        .notifikasi-card.selesai {
            border-left-color: #16a34a;
        }

        .notifikasi-card.si ap_diambil {
            border-left-color: #0891b2;
        }

        .notifikasi-atas {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .nomor-pesanan {
            font-weight: bold;
            color: #172033;
        }

        .tanggal {
            font-size: 13px;
            color: #64748b;
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 12px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .status.selesai {
            background: #dcfce7;
            color: #166534;
        }

        .status.ditolak {
            background: #fee2e2;
            color: #991b1b;
        }

        .status.si ap_diambil {
            background: #cffafe;
            color: #155e75;
        }

        .nama-dokumen {
            color: #475569;
            font-size: 14px;
            margin-bottom: 8px;
        }

        .isi-notifikasi {
            color: #334155;
            line-height: 1.6;
            margin: 0;
        }

        .keterangan {
            margin-top: 12px;
            padding: 10px 12px;
            background: #f1f5f9;
            border-radius: 7px;
            color: #475569;
            font-size: 13px;
        }

        .kosong {
            background: white;
            padding: 40px 20px;
            text-align: center;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            color: #64748b;
        }

        @media (max-width: 768px) {
            .notifikasi-container {
                padding: 20px 15px;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . "/navbar.php"; ?>

<main class="notifikasi-container">

    <h2 class="judul-halaman">Notifikasi Pesanan</h2>

    <p class="deskripsi">
        Informasi terbaru mengenai perubahan status pesanan Anda.
    </p>

    <?php if ($result->num_rows > 0): ?>

        <?php while ($notifikasi = $result->fetch_assoc()): ?>

            <?php
                $status = $notifikasi["status_baru"];
                $kelas = in_array($status, ["selesai", "ditolak", "siap_diambil"], true)
                    ? $status
                    : "";
            ?>

            <div class="notifikasi-card <?= e($kelas) ?>">

                <div class="notifikasi-atas">
                    <span class="nomor-pesanan">
                        Pesanan: <?= e($notifikasi["nomor_pesanan"]) ?>
                    </span>

                    <span class="tanggal">
                        <?= e(date("d-m-Y H:i", strtotime($notifikasi["changed_at"]))) ?>
                    </span>
                </div>

                <span class="status <?= e($kelas) ?>">
                    <?= e(formatStatus($status)) ?>
                </span>

                <div class="nama-dokumen">
                    Dokumen: <?= e($notifikasi["nama_dokumen"]) ?>
                </div>

                <p class="isi-notifikasi">
                    <?= e(pesanNotifikasi($status)) ?>
                </p>

                <?php if (!empty($notifikasi["keterangan"])): ?>
                    <div class="keterangan">
                        <strong>Keterangan:</strong>
                        <?= e($notifikasi["keterangan"]) ?>
                    </div>
                <?php endif; ?>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="kosong">
            <h3>Belum Ada Notifikasi</h3>
            <p>
                Perubahan status pesanan Anda akan ditampilkan di halaman ini.
            </p>
        </div>

    <?php endif; ?>

</main>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
