
<?php
// Memulai session
session_start();

// Koneksi database
require_once "../config.php";

// Memeriksa hak akses admin
if (!isset($_SESSION['id']) || $_SESSION['role'] != "admin") {
    header("Location: ../login.php");
    exit;
}

// Mengambil data akun admin
$id_admin = (int) $_SESSION['id'];

$query_admin = mysqli_query($conn, "
    SELECT user, foto
    FROM users
    WHERE id = '$id_admin' AND role = 'admin'
");

$data_admin = mysqli_fetch_assoc($query_admin);

$username_admin = $data_admin['user'] ?? 'Admin';
$foto_admin = $data_admin['foto'] ?? '';

// Memeriksa apakah foto profil admin tersedia
$foto_tersedia = false;
$lokasi_foto = '';

if ($foto_admin != '') {
    // Lokasi file foto di dalam folder project AKSARALITA
    $file_foto = __DIR__ . '/../' . ltrim($foto_admin, '/\\');

    if (is_file($file_foto)) {
        $foto_tersedia = true;
        $lokasi_foto = '../' . ltrim($foto_admin, '/\\');
    }
}

// Mengambil jumlah pengunjung
$query_pengunjung_total = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM users
    WHERE role = 'pengunjung'
");

$total_pengunjung = 0;

if ($query_pengunjung_total) {
    $total_pengunjung = mysqli_fetch_assoc($query_pengunjung_total)['total'] ?? 0;
}

// Mengambil jumlah buku
$query_buku_total = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM buku
");

$total_buku = 0;

if ($query_buku_total) {
    $total_buku = mysqli_fetch_assoc($query_buku_total)['total'] ?? 0;
}

// Mengambil jumlah aktivitas belajar
$query_aktivitas_total = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM aktivitas_belajar
    JOIN users ON aktivitas_belajar.user_id = users.id
    WHERE users.role = 'pengunjung'
");

$total_aktivitas = 0;

if ($query_aktivitas_total) {
    $total_aktivitas = mysqli_fetch_assoc($query_aktivitas_total)['total'] ?? 0;
}

// Mengambil jumlah catatan
$query_catatan_total = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM catatan
    JOIN users ON catatan.user_id = users.id
    WHERE users.role = 'pengunjung'
");

$total_catatan = 0;

if ($query_catatan_total) {
    $total_catatan = mysqli_fetch_assoc($query_catatan_total)['total'] ?? 0;
}

// Menyiapkan grafik pengunjung selama 7 hari
$labels_pengunjung = [];
$jumlah_pengunjung = [];

for ($i = 6; $i >= 0; $i--) {
    $tanggal = date('Y-m-d', strtotime("-$i days"));

    $labels_pengunjung[] = date('d/m', strtotime($tanggal));
    $jumlah_pengunjung[$tanggal] = 0;
}

// Mengambil jumlah login pengunjung
$query_grafik_pengunjung = mysqli_query($conn, "
    SELECT DATE(log_login.waktu) AS tanggal, COUNT(*) AS total
    FROM log_login
    JOIN users ON log_login.user_id = users.id
    WHERE users.role = 'pengunjung'
    AND log_login.aktivitas = 'Login'
    AND log_login.waktu >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(log_login.waktu)
");

if ($query_grafik_pengunjung) {
    while ($data = mysqli_fetch_assoc($query_grafik_pengunjung)) {
        if (isset($jumlah_pengunjung[$data['tanggal']])) {
            $jumlah_pengunjung[$data['tanggal']] = (int) $data['total'];
        }
    }
}

// Menyiapkan data materi belajar terpopuler
$nama_materi = [];
$jumlah_materi = [];

$query_grafik_materi = mysqli_query($conn, "
    SELECT aktivitas_belajar.materi, COUNT(*) AS total
    FROM aktivitas_belajar
    JOIN users ON aktivitas_belajar.user_id = users.id
    WHERE users.role = 'pengunjung'
    AND aktivitas_belajar.materi IS NOT NULL
    AND aktivitas_belajar.materi != ''
    GROUP BY aktivitas_belajar.materi
    ORDER BY total DESC, aktivitas_belajar.materi ASC
    LIMIT 5
");

if ($query_grafik_materi) {
    while ($data = mysqli_fetch_assoc($query_grafik_materi)) {
        $nama_materi[] = $data['materi'];
        $jumlah_materi[] = (int) $data['total'];
    }
}

// Jika belum ada materi
if (count($nama_materi) == 0) {
    $nama_materi[] = "Belum ada materi";
    $jumlah_materi[] = 0;
}

// Menyiapkan data status aktivitas
$label_aktivitas = [
    "Belum dimulai",
    "Sedang berlangsung",
    "Selesai"
];

$jumlah_aktivitas = [0, 0, 0];

$query_grafik_aktivitas = mysqli_query($conn, "
    SELECT aktivitas_belajar.status, COUNT(*) AS total
    FROM aktivitas_belajar
    JOIN users ON aktivitas_belajar.user_id = users.id
    WHERE users.role = 'pengunjung'
    GROUP BY aktivitas_belajar.status
");

if ($query_grafik_aktivitas) {
    while ($data = mysqli_fetch_assoc($query_grafik_aktivitas)) {
        $status = strtolower(trim($data['status']));
        $total = (int) $data['total'];

        if ($status == "belum dimulai" || $status == "belum selesai") {
            $jumlah_aktivitas[0] += $total;
        } elseif ($status == "sedang berlangsung") {
            $jumlah_aktivitas[1] += $total;
        } elseif ($status == "selesai") {
            $jumlah_aktivitas[2] += $total;
        }
    }
}

// Menyiapkan data progres membaca
$label_membaca = ["Masih berlangsung", "Selesai"];
$jumlah_membaca = [0, 0];

$query_grafik_membaca = mysqli_query($conn, "
    SELECT aktivitas_belajar.status, COUNT(*) AS total
    FROM aktivitas_belajar
    JOIN users ON aktivitas_belajar.user_id = users.id
    WHERE users.role = 'pengunjung'
    AND aktivitas_belajar.kategori = 'Reading & Literature'
    GROUP BY aktivitas_belajar.status
");

if ($query_grafik_membaca) {
    while ($data = mysqli_fetch_assoc($query_grafik_membaca)) {
        if (strtolower(trim($data['status'])) == "selesai") {
            $jumlah_membaca[1] += (int) $data['total'];
        } else {
            $jumlah_membaca[0] += (int) $data['total'];
        }
    }
}

// Mengubah data PHP menjadi JSON
$labels_pengunjung_json = json_encode($labels_pengunjung);
$jumlah_pengunjung_json = json_encode(array_values($jumlah_pengunjung));

$nama_materi_json = json_encode(
    $nama_materi,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);

$jumlah_materi_json = json_encode($jumlah_materi);
$label_aktivitas_json = json_encode($label_aktivitas);
$jumlah_aktivitas_json = json_encode($jumlah_aktivitas);
$label_membaca_json = json_encode($label_membaca);
$jumlah_membaca_json = json_encode($jumlah_membaca);

// Memeriksa apakah grafik memiliki data
$ada_aktivitas = array_sum($jumlah_aktivitas) > 0;
$ada_membaca = array_sum($jumlah_membaca) > 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin | AKSARALITA</title>

    <!-- Font AKSARALITA -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Lora:wght@400;500;600;700&family=Nunito+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Nunito Sans', sans-serif;
            background: #F7EFE7;
            color: #594238;
        }

        /* Sidebar */
        .sidebar {
            width: 235px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            padding: 30px 16px;
            background: #594238;
            color: #FFF8EF;
            overflow-y: auto;
            z-index: 10;
        }

        .brand {
            text-align: center;
            margin-bottom: 45px;
        }

        .brand h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 31px;
            letter-spacing: 2px;
            color: #FFF8EF;
        }

        .brand p {
            font-size: 10px;
            letter-spacing: 2px;
            color: #D9C5B3;
        }

        .menu-title {
            font-size: 10px;
            color: #CDB8A7;
            margin: 22px 12px 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #F5EBDD;
            text-decoration: none;
            padding: 12px;
            border-radius: 9px;
            margin-bottom: 5px;
            font-size: 13px;
            transition: .3s;
        }

        .sidebar a i {
            width: 19px;
            text-align: center;
            font-size: 15px;
            color: #D9B9C9;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #AD8585;
            color: white;
        }

        .sidebar a:hover i,
        .sidebar a.active i {
            color: #FFF8EF;
        }

        /* Konten utama */
        .main {
            margin-left: 235px;
            min-height: 100vh;
            padding: 30px;
            background:
                linear-gradient(
                    rgba(250, 245, 238, .83),
                    rgba(250, 245, 238, .89)
                ),
                url('../images/login.png') center/cover fixed;
        }

        /* Header */
        .header {
            margin-bottom: 27px;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
        }

        .header h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 38px;
            color: #594238;
        }

        .header p {
            font-size: 13px;
            color: #927D6B;
            margin-top: 3px;
        }

        /* Menu akun */
        .account-menu {
            position: relative;
        }

        .account-button {
            width: 48px;
            height: 48px;
            min-width: 48px;
            border-radius: 50%;
            border: 2px solid #E8D8D0;
            background: #FFF8EF;
            color: #A77C7E;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            cursor: pointer;
            overflow: hidden;
            padding: 0;
            box-shadow: 0 4px 12px rgba(89, 66, 56, .10);
            transition: .3s;
        }

        .account-button img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            border-radius: 50%;
        }

        .account-button:hover,
        .account-button.active {
            background: #F1E1DC;
        }

        .account-dropdown {
            display: none;
            position: absolute;
            top: 53px;
            right: 0;
            width: 210px;
            background: #FFF8EF;
            border: 1px solid #E8D8D0;
            border-radius: 12px;
            padding: 8px;
            box-shadow: 0 6px 20px rgba(89, 66, 56, .12);
            z-index: 20;
        }

        .account-dropdown.show {
            display: block;
        }

        .account-name {
            padding: 10px;
            border-bottom: 1px solid #E8D8D0;
            margin-bottom: 5px;
        }

        .account-name strong {
            display: block;
            font-size: 13px;
            color: #594238;
        }

        .account-name span {
            font-size: 11px;
            color: #927D6B;
        }

        .account-dropdown a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            color: #594238;
            text-decoration: none;
            font-size: 12px;
            border-radius: 8px;
        }

        .account-dropdown a:hover {
            background: #F1E1DC;
        }

        .account-dropdown i {
            width: 18px;
            color: #A77C7E;
        }

        /* Kartu ringkasan */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 17px;
            margin-bottom: 23px;
        }

        .summary-card {
            min-width: 0;
            min-height: 96px;
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 19px;
            background: rgba(255, 252, 247, .94);
            border: 1px solid rgba(255,255,255,.9);
            border-radius: 17px;
            box-shadow: 0 6px 20px rgba(89, 66, 56, .08);
        }

        .summary-icon {
            width: 46px;
            height: 46px;
            min-width: 46px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #F1E1DC;
            color: #A77C7E;
            font-size: 19px;
        }

        .summary-info p {
            color: #927D6B;
            font-size: 12px;
            margin-bottom: 3px;
        }

        .summary-info h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 29px;
            font-weight: 600;
            color: #594238;
        }

        /* Grafik */
        .chart-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .chart-card {
            min-width: 0;
            min-height: 325px;
            padding: 22px;
            background: rgba(255, 252, 247, .94);
            border: 1px solid rgba(255,255,255,.9);
            border-radius: 19px;
            box-shadow: 0 7px 22px rgba(89, 66, 56, .08);
        }

        .chart-card h3 {
            font-family: 'Lora', serif;
            font-size: 19px;
            color: #594238;
            margin-bottom: 7px;
        }

        .chart-card p {
            font-size: 11px;
            line-height: 1.6;
            color: #927D6B;
            margin-bottom: 16px;
        }

        .chart-area {
            width: 100%;
            height: 235px;
            position: relative;
        }

        .empty-note {
            text-align: center;
            color: #A58E80;
            font-size: 12px;
            margin-top: 8px;
        }

        footer {
            text-align: center;
            color: #927D6B;
            font-size: 11px;
            margin-top: 28px;
            padding-bottom: 8px;
        }

        /* Tablet */
        @media (max-width: 1100px) {
            .summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .chart-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Handphone */
        @media (max-width: 700px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
                padding: 20px 15px;
            }

            .brand {
                margin-bottom: 20px;
            }

            .sidebar a {
                display: inline-flex;
                margin: 2px;
            }

            .main {
                margin-left: 0;
                padding: 20px 15px;
                background-attachment: scroll;
            }

            .header h1 {
                font-size: 31px;
            }

            .summary-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .summary-card {
                padding: 13px;
                gap: 9px;
            }

            .summary-icon {
                width: 38px;
                height: 38px;
                min-width: 38px;
                font-size: 16px;
            }

            .summary-info p {
                font-size: 10px;
            }

            .summary-info h2 {
                font-size: 25px;
            }

            .chart-card {
                padding: 17px;
                min-height: 300px;
            }

            .chart-area {
                height: 220px;
            }
        }
    </style>
</head>

<body>

<!-- Sidebar -->
<aside class="sidebar">

    <div class="brand">
        <h2>AKSARALITA</h2>
        <p>ADMINISTRATOR</p>
    </div>

    <p class="menu-title">Menu Utama</p>

    <a href="index.php" class="active">
        <i class="fa-solid fa-house"></i>
        <span>Dashboard</span>
    </a>

    <a href="pengunjung.php">
        <i class="fa-solid fa-users"></i>
        <span>Data Pengunjung</span>
    </a>

    <a href="buku.php">
        <i class="fa-solid fa-book-open"></i>
        <span>Perpustakaan</span>
    </a>

    <a href="aktivitas.php">
        <i class="fa-solid fa-book-reader"></i>
        <span>Aktivitas Belajar</span>
    </a>

    <a href="catatan.php">
        <i class="fa-solid fa-pen-to-square"></i>
        <span>Catatan</span>
    </a>

    <p class="menu-title">Aktivitas Sistem</p>

    <a href="riwayat.php">
        <i class="fa-solid fa-clock-rotate-left"></i>
        <span>Riwayat Login</span>
    </a>

</aside>

<!-- Konten utama -->
<main class="main">

    <header class="header">

        <div>
            <h1>Dashboard Admin</h1>
            <p>Selamat datang di ruang pengelolaan AKSARALITA.</p>
        </div>

        <!-- Menu Akun -->
        <div class="account-menu">

            <button type="button"
                    class="account-button"
                    id="accountButton"
                    title="Menu Akun"
                    aria-label="Buka menu akun"
                    aria-expanded="false">

                <?php if ($foto_tersedia) { ?>
                    <img src="<?php echo htmlspecialchars($lokasi_foto, ENT_QUOTES, 'UTF-8'); ?>"
                         alt="Foto profil <?php echo htmlspecialchars($username_admin, ENT_QUOTES, 'UTF-8'); ?>">
                <?php } else { ?>
                    <i class="fa-solid fa-user"></i>
                <?php } ?>

            </button>

            <div class="account-dropdown" id="accountDropdown">

                <div class="account-name">
                    <strong><?php echo htmlspecialchars($username_admin); ?></strong>
                    <span>Administrator AKSARALITA</span>
                </div>

                <a href="pengaturan.php">
                    <i class="fa-solid fa-user-gear"></i>
                    Pengaturan Akun
                </a>

                <a href="ubah_password.php">
                    <i class="fa-solid fa-key"></i>
                    Ubah Password
                </a>

                <a href="../logout.php"
                   onclick="return confirm('Yakin ingin keluar?')">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Keluar
                </a>

            </div>

        </div>

    </header>

    <!-- Ringkasan data -->
    <section class="summary-grid">

        <div class="summary-card">
            <div class="summary-icon">
                <i class="fa-solid fa-users"></i>
            </div>

            <div class="summary-info">
                <p>Total Pengunjung</p>
                <h2><?php echo $total_pengunjung; ?></h2>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">
                <i class="fa-solid fa-book-open"></i>
            </div>

            <div class="summary-info">
                <p>Total Buku</p>
                <h2><?php echo $total_buku; ?></h2>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">
                <i class="fa-solid fa-book-reader"></i>
            </div>

            <div class="summary-info">
                <p>Total Aktivitas</p>
                <h2><?php echo $total_aktivitas; ?></h2>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-icon">
                <i class="fa-solid fa-pen-to-square"></i>
            </div>

            <div class="summary-info">
                <p>Total Catatan</p>
                <h2><?php echo $total_catatan; ?></h2>
            </div>
        </div>

    </section>

    <!-- Grafik Dashboard -->
    <section class="chart-grid">

        <div class="chart-card">
            <h3>Grafik Pengunjung</h3>
            <p>Jumlah aktivitas login pengunjung selama 7 hari terakhir.</p>

            <div class="chart-area">
                <canvas id="grafikPengunjung"></canvas>
            </div>
        </div>

        <div class="chart-card">
            <h3>Materi Belajar Terpopuler</h3>
            <p>Materi yang paling sering dicatat dalam aktivitas belajar pengunjung.</p>

            <div class="chart-area">
                <canvas id="grafikMateri"></canvas>
            </div>
        </div>

        <div class="chart-card">
            <h3>Status Aktivitas Belajar</h3>
            <p>Perbandingan status seluruh aktivitas belajar pengunjung.</p>

            <div class="chart-area">
                <canvas id="grafikAktivitas"></canvas>
            </div>

            <?php if (!$ada_aktivitas) { ?>
                <div class="empty-note">
                    Belum ada aktivitas belajar dari pengunjung.
                </div>
            <?php } ?>
        </div>

        <div class="chart-card">
            <h3>Progres Membaca</h3>
            <p>Perbandingan aktivitas membaca yang selesai dan masih berlangsung.</p>

            <div class="chart-area">
                <canvas id="grafikMembaca"></canvas>
            </div>

            <?php if (!$ada_membaca) { ?>
                <div class="empty-note">
                    Belum ada aktivitas membaca.
                </div>
            <?php } ?>
        </div>

    </section>

    <footer>
        © 2026 AKSARALITA · A Little Space to Learn and Grow.
    </footer>

</main>

<script>
// Mengatur menu akun
const accountButton = document.getElementById('accountButton');
const accountDropdown = document.getElementById('accountDropdown');

accountButton.addEventListener('click', function(event) {
    event.stopPropagation();

    accountDropdown.classList.toggle('show');

    const terbuka = accountDropdown.classList.contains('show');

    accountButton.classList.toggle('active', terbuka);
    accountButton.setAttribute('aria-expanded', terbuka);
});

// Menutup menu saat klik di luar menu
document.addEventListener('click', function(event) {
    if (!event.target.closest('.account-menu')) {
        accountDropdown.classList.remove('show');
        accountButton.classList.remove('active');
        accountButton.setAttribute('aria-expanded', 'false');
    }
});

// Warna grafik
const warnaTeks = '#806858';
const warnaGaris = 'rgba(128, 104, 88, .12)';

// Pengaturan umum grafik
Chart.defaults.font.family = 'Nunito Sans';
Chart.defaults.color = warnaTeks;

// Membuat label menjadi beberapa baris
function pecahLabel(teks, batas = 15) {
    let kata = teks.split(' ');
    let baris = [];
    let sementara = '';

    kata.forEach(function(item) {
        if ((sementara + ' ' + item).trim().length > batas) {
            if (sementara != '') {
                baris.push(sementara);
            }

            sementara = item;
        } else {
            sementara = (sementara + ' ' + item).trim();
        }
    });

    if (sementara != '') {
        baris.push(sementara);
    }

    return baris;
}

// Grafik 1: Pengunjung
new Chart(document.getElementById('grafikPengunjung'), {
    type: 'line',

    data: {
        labels: <?php echo $labels_pengunjung_json; ?>,

        datasets: [{
            label: 'Jumlah Login',
            data: <?php echo $jumlah_pengunjung_json; ?>,
            borderColor: '#B58DAA',
            backgroundColor: 'rgba(181, 141, 170, .18)',
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            pointRadius: 4,
            pointHoverRadius: 6,
            pointBackgroundColor: '#B58DAA',
            pointBorderColor: '#FFF8EF',
            pointBorderWidth: 2
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                position: 'top',

                labels: {
                    boxWidth: 30,
                    padding: 15
                }
            }
        },

        scales: {
            x: {
                grid: {
                    display: false
                }
            },

            y: {
                beginAtZero: true,

                ticks: {
                    precision: 0
                },

                grid: {
                    color: warnaGaris
                }
            }
        }
    }
});

// Grafik 2: Materi Belajar Terpopuler
new Chart(document.getElementById('grafikMateri'), {
    type: 'bar',

    data: {
        labels: <?php echo $nama_materi_json; ?>,

        datasets: [{
            label: 'Jumlah Aktivitas',
            data: <?php echo $jumlah_materi_json; ?>,

            backgroundColor: [
                '#C9A6BC',
                '#B58DAA',
                '#D9B9C9',
                '#A98AA5',
                '#E2C8D5'
            ],

            borderRadius: 8,
            borderSkipped: false
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                display: false
            }
        },

        scales: {
            x: {
                ticks: {
                    autoSkip: false,
                    maxRotation: 0,
                    minRotation: 0,

                    callback: function(value) {
                        let teks = this.getLabelForValue(value);
                        return pecahLabel(teks, 14);
                    },

                    font: {
                        size: 10
                    }
                },

                grid: {
                    display: false
                }
            },

            y: {
                beginAtZero: true,

                ticks: {
                    precision: 0
                },

                grid: {
                    color: warnaGaris
                }
            }
        }
    }
});

// Grafik 3: Status Aktivitas Belajar
new Chart(document.getElementById('grafikAktivitas'), {
    type: 'doughnut',

    data: {
        labels: <?php echo $label_aktivitas_json; ?>,

        datasets: [{
            data: <?php
                echo $ada_aktivitas
                    ? $jumlah_aktivitas_json
                    : '[1, 0, 0]';
            ?>,

            backgroundColor: [
                '#D9C5B3',
                '#B58DAA',
                '#A5B59B'
            ],

            borderColor: '#FFF8EF',
            borderWidth: 3,
            hoverOffset: 7
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                position: 'bottom',

                labels: {
                    padding: 17,
                    usePointStyle: true,
                    pointStyle: 'circle'
                }
            }
        },

        cutout: '62%'
    }
});

// Grafik 4: Progres Membaca
new Chart(document.getElementById('grafikMembaca'), {
    type: 'pie',

    data: {
        labels: <?php echo $label_membaca_json; ?>,

        datasets: [{
            data: <?php
                echo $ada_membaca
                    ? $jumlah_membaca_json
                    : '[1, 0]';
            ?>,

            backgroundColor: [
                '#D9B9C9',
                '#A5B59B'
            ],

            borderColor: '#FFF8EF',
            borderWidth: 3,
            hoverOffset: 7
        }]
    },

    options: {
        responsive: true,
        maintainAspectRatio: false,

        plugins: {
            legend: {
                position: 'bottom',

                labels: {
                    padding: 17,
                    usePointStyle: true,
                    pointStyle: 'circle'
                }
            }
        }
    }
});
</script>

</body>
</html>
