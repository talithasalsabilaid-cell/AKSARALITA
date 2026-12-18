
<?php
// Memulai session
session_start();

// Memeriksa login dan role pengguna
if (!isset($_SESSION['id']) || $_SESSION['role'] != "pengunjung") {
    header("Location: ../login.php");
    exit;
}

// Koneksi database
require_once "../config.php";

// Mengambil data pengguna yang sedang login
$user_id = (int) $_SESSION['id'];

$query_user = mysqli_prepare($conn,
    "SELECT user, foto FROM users WHERE id = ? AND role = 'pengunjung'"
);
mysqli_stmt_bind_param($query_user, "i", $user_id);
mysqli_stmt_execute($query_user);

$data_user = mysqli_fetch_assoc(
    mysqli_stmt_get_result($query_user)
);

// Jika akun tidak ditemukan
if (!$data_user) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit;
}

// Mengambil username dan foto profil terbaru
$username = $data_user['user'];
$_SESSION['username'] = $username;

$foto_profil = $data_user['foto'] ?? '';
$lokasi_foto = "../" . ltrim($foto_profil, '/');

// Memeriksa apakah file foto tersedia
$foto_tersedia = (
    !empty($foto_profil) &&
    is_file(__DIR__ . "/../" . ltrim($foto_profil, '/'))
);

// Menghitung jumlah buku
$query_buku = mysqli_query($conn,
    "SELECT COUNT(*) AS total FROM buku"
);
$data_buku = mysqli_fetch_assoc($query_buku);
$total_buku = $data_buku['total'];

// Menghitung aktivitas belajar
$query_aktivitas = mysqli_prepare($conn,
    "SELECT COUNT(*) AS total
     FROM aktivitas_belajar WHERE user_id = ?"
);
mysqli_stmt_bind_param($query_aktivitas, "i", $user_id);
mysqli_stmt_execute($query_aktivitas);

$data_aktivitas = mysqli_fetch_assoc(
    mysqli_stmt_get_result($query_aktivitas)
);
$total_aktivitas = $data_aktivitas['total'];

// Menghitung catatan
$query_catatan = mysqli_prepare($conn,
    "SELECT COUNT(*) AS total
     FROM catatan WHERE user_id = ?"
);
mysqli_stmt_bind_param($query_catatan, "i", $user_id);
mysqli_stmt_execute($query_catatan);

$data_catatan = mysqli_fetch_assoc(
    mysqli_stmt_get_result($query_catatan)
);
$total_catatan = $data_catatan['total'];

// Mengambil aktivitas terbaru
$query_terbaru = mysqli_prepare($conn,
    "SELECT * FROM aktivitas_belajar
     WHERE user_id = ?
     ORDER BY tanggal DESC LIMIT 5"
);
mysqli_stmt_bind_param($query_terbaru, "i", $user_id);
mysqli_stmt_execute($query_terbaru);

$data_terbaru = mysqli_stmt_get_result($query_terbaru);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AKSARALITA | Atithi</title>

    <!-- Font AKSARALITA -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Lora:wght@400;500;600;700&family=Nunito+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- CSS AdminLTE -->
    <link rel="stylesheet" href="../assets/adminlte/css/adminlte.css">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Nunito Sans', sans-serif;
            background: #F7EFE3;
            color: #59483C;
        }

        h1, h2, h3, h4 {
            font-family: 'Lora', serif;
            color: #594238;
        }

        /* Navbar */
        .app-header {
            background: rgba(255, 250, 242, .92) !important;
            backdrop-filter: blur(12px);
            border-bottom: 1px solid #E8D9C7;
            position: relative;
            z-index: 1050;
        }

        .navbar .container-fluid {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .brand-title {
            font-family: 'Cormorant Garamond', serif;
            font-size: 28px;
            font-weight: 700;
            color: #594238;
            letter-spacing: 1px;
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
        }

        /* Tombol profil */
        .account-area {
            position: relative;
            margin-left: auto;
        }

        .account-button {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            border: 2px solid #E8D8C8;
            background: #EFE2D2;
            color: #594238;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            padding: 0;
            cursor: pointer;
            transition: .25s;
        }

        .account-button:hover {
            border-color: #A98B73;
            transform: scale(1.04);
        }

        .account-button img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }

        .account-button i {
            font-size: 23px;
        }

        /* Dropdown akun */
        .account-dropdown {
            display: none;
            position: absolute;
            top: 59px;
            right: 0;
            width: 225px;
            background: #FFFCF7;
            border: 1px solid #E8D9C7;
            border-radius: 13px;
            padding: 9px;
            box-shadow: 0 10px 28px rgba(65, 45, 35, .16);
            z-index: 2000;
        }

        .account-dropdown.show {
            display: block;
            animation: dropdownFade .2s ease;
        }

        @keyframes dropdownFade {
            from {
                opacity: 0;
                transform: translateY(-7px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .account-info {
            padding: 10px 12px;
            border-bottom: 1px solid #EFE5D9;
            margin-bottom: 6px;
        }

        .account-info strong {
            display: block;
            color: #594238;
            font-size: 14px;
        }

        .account-info small {
            color: #A18A75;
            font-size: 12px;
        }

        .account-dropdown a {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 11px 12px;
            border-radius: 8px;
            text-decoration: none;
            color: #654C3B;
            font-size: 13px;
            font-weight: 600;
            transition: .2s;
        }

        .account-dropdown a:hover {
            background: #F2E8DC;
            color: #594238;
        }

        .account-dropdown a i {
            width: 19px;
            text-align: center;
            font-size: 15px;
        }

        .account-dropdown .logout-link {
            color: #A45F56;
        }

        .account-dropdown .logout-link:hover {
            background: #F8E9E5;
            color: #934B43;
        }

        /* Sidebar */
        .app-sidebar, .sidebar-brand {
            background: #594238 !important;
            color: #FFF8EF !important;
        }

        .sidebar-brand {
            border-bottom: 1px solid #806858;
            padding: 18px;
        }

        .brand-text {
            font-family: 'Cormorant Garamond', serif;
            font-size: 30px;
            font-weight: 700;
            letter-spacing: 1px;
        }

        .app-sidebar .nav-link {
            color: #F5EBDD !important;
            margin: 4px 8px;
            border-radius: 9px;
            padding: 11px 14px;
            font-size: 14px;
        }

        .app-sidebar .nav-link:hover,
        .app-sidebar .nav-link.active {
            background: #806858 !important;
        }

        .app-sidebar .nav-link i {
            width: 22px;
            margin-right: 7px;
            text-align: center;
        }

        /* Background halaman */
        .app-main {
            background:
                linear-gradient(
                    rgba(250, 245, 236, .88),
                    rgba(250, 245, 236, .92)
                ),
                url('../assets/images/login.png') center/cover fixed;
        }

        .app-content {
            min-height: 85vh;
        }

        /* Judul halaman */
        .page-heading {
            margin-bottom: 22px;
        }

        .page-heading h3 {
            font-size: 26px;
            margin-bottom: 5px;
        }

        .page-heading p {
            color: #927D6B;
            margin: 0;
        }

        /* Kartu sambutan */
        .welcome-card {
            position: relative;
            overflow: hidden;
            background: linear-gradient(
                120deg,
                rgba(255, 250, 242, .94),
                rgba(235, 220, 201, .88)
            );
            border: 1px solid rgba(255,255,255,.85);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 23px;
            box-shadow: 0 8px 25px rgba(89, 66, 56, .09);
            backdrop-filter: blur(14px);
        }

        .welcome-card h2 {
            font-size: 30px;
            margin-bottom: 8px;
        }

        .welcome-card p {
            color: #806858;
            margin: 0;
        }

        .welcome-label {
            color: #9B8068;
            font-size: 12px;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }

        /* Kartu ringkasan */
        .summary-card {
            height: 100%;
            padding: 22px;
            background: rgba(255, 252, 247, .84);
            border: 1px solid rgba(255,255,255,.9);
            border-radius: 17px;
            box-shadow: 0 7px 22px rgba(89, 66, 56, .08);
            backdrop-filter: blur(12px);
            transition: .3s;
        }

        .summary-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 11px 25px rgba(89, 66, 56, .13);
        }

        .summary-icon {
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            background: #EFE2D2;
            font-size: 21px;
            margin-bottom: 13px;
        }

        .summary-card p {
            color: #927D6B;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .summary-card h3 {
            font-size: 30px;
            margin: 0;
        }

        /* Kartu aktivitas */
        .content-card {
            background: rgba(255, 252, 247, .88);
            border: 1px solid rgba(255,255,255,.9);
            border-radius: 18px;
            padding: 23px;
            margin-top: 22px;
            box-shadow: 0 7px 22px rgba(89, 66, 56, .08);
            backdrop-filter: blur(12px);
        }

        .content-card h4 {
            font-size: 21px;
            margin-bottom: 17px;
        }

        .activity-item {
            padding: 15px 0;
            border-bottom: 1px solid #EFE5D9;
        }

        .activity-item:last-child {
            border-bottom: none;
        }

        .activity-name {
            font-weight: 700;
            color: #654C3B;
        }

        .activity-category {
            font-size: 12px;
            color: #A18A75;
        }

        .activity-status {
            font-size: 12px;
            color: #806858;
            margin-top: 4px;
        }

        .empty {
            text-align: center;
            padding: 25px 10px;
            color: #927D6B;
        }

        /* Footer */
        .app-footer {
            background: rgba(255, 250, 242, .94);
            color: #806858;
            border-top: 1px solid #E8D9C7;
            font-family: 'Nunito Sans', sans-serif;
        }

        @media (max-width: 600px) {
            .welcome-card {
                padding: 22px;
            }

            .welcome-card h2 {
                font-size: 24px;
            }

            .brand-title {
                font-size: 22px;
            }

            .account-button {
                width: 43px;
                height: 43px;
            }

            .account-dropdown {
                width: 210px;
            }
        }
    </style>
</head>

<body class="layout-fixed sidebar-expand-lg">

<div class="app-wrapper">

    <!-- Navbar -->
    <nav class="app-header navbar navbar-expand">
        <div class="container-fluid">

            <!-- Tombol sidebar -->
            <a class="nav-link" href="#" data-lte-toggle="sidebar">
                <i class="fa-solid fa-bars"></i>
            </a>

            <!-- Judul website -->
            <span class="brand-title">AKSARALITA</span>

            <!-- Ikon profil dan dropdown akun -->
            <div class="account-area">

                <button
                    type="button"
                    class="account-button"
                    id="accountButton"
                    title="Menu Akun"
                    aria-label="Menu Akun"
                    aria-expanded="false"
                >

                    <?php if ($foto_tersedia) { ?>

                        <img
                            src="<?php echo htmlspecialchars($lokasi_foto); ?>"
                            alt="Foto profil"
                        >

                    <?php } else { ?>

                        <i class="fa-solid fa-user"></i>

                    <?php } ?>

                </button>

                <!-- Isi dropdown -->
                <div class="account-dropdown" id="accountDropdown">

                    <div class="account-info">
                        <strong>
                            <?php echo htmlspecialchars($username); ?>
                        </strong>
                        <small>Pengunjung AKSARALITA</small>
                    </div>

                    <a href="pengaturan.php">
                        <i class="fa-solid fa-user-gear"></i>
                        <span>Pengaturan Akun</span>
                    </a>

                    <a href="ubah_password.php">
                        <i class="fa-solid fa-lock"></i>
                        <span>Ubah Password</span>
                    </a>

                    <a
                        href="../logout.php"
                        class="logout-link"
                        onclick="return confirm('Yakin ingin keluar?')"
                    >
                        <i class="fa-solid fa-right-from-bracket"></i>
                        <span>Keluar</span>
                    </a>

                </div>

            </div>

        </div>
    </nav>

    <!-- Sidebar -->
    <aside class="app-sidebar shadow">

        <div class="sidebar-brand">
            <span class="brand-text">AKSARALITA</span>
        </div>

        <div class="sidebar-wrapper">
            <nav class="mt-3">

                <ul class="nav sidebar-menu flex-column">

                    <li class="nav-item">
                        <a href="index.php" class="nav-link active">
                            <i class="fa-solid fa-house"></i>
                            <p>Beranda</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="perpustakaan.php" class="nav-link">
                            <i class="fa-solid fa-book-open"></i>
                            <p>Perpustakaan</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="aktivitas.php" class="nav-link">
                            <i class="fa-solid fa-book-reader"></i>
                            <p>Aktivitas Belajar</p>
                        </a>
                    </li>

                    <li class="nav-item">
                        <a href="catatan.php" class="nav-link">
                            <i class="fa-solid fa-pen-to-square"></i>
                            <p>Catatan</p>
                        </a>
                    </li>

                </ul>

            </nav>
        </div>

    </aside>

    <!-- Konten utama -->
    <main class="app-main">

        <div class="app-content">
            <div class="container-fluid p-4">

                <div class="page-heading">
                    <h3>Beranda</h3>
                    <p>Selamat datang di ruang belajar AKSARALITA.</p>
                </div>

                <!-- Sambutan -->
                <div class="welcome-card">

                    <div class="welcome-label">
                        YOUR LITTLE LEARNING SPACE
                    </div>

                    <h2>
                        Welcome,
                        <?php echo htmlspecialchars($username); ?>!
                    </h2>

                    <p>
                        Setiap langkah kecil adalah bagian dari perjalanan belajar.
                    </p>

                </div>

                <!-- Ringkasan -->
                <div class="row">

                    <div class="col-md-4 mb-3">
                        <div class="summary-card">
                            <div class="summary-icon">
                                <i class="fa-solid fa-book-open"></i>
                            </div>

                            <p>Koleksi Perpustakaan</p>
                            <h3><?php echo $total_buku; ?></h3>
                        </div>
                    </div>

                    <div class="col-md-4 mb-3">
                        <div class="summary-card">
                            <div class="summary-icon">
                                <i class="fa-solid fa-book-reader"></i>
                            </div>

                            <p>Aktivitas Belajar Saya</p>
                            <h3><?php echo $total_aktivitas; ?></h3>
                        </div>
                    </div>

                    <div class="col-md-4 mb-3">
                        <div class="summary-card">
                            <div class="summary-icon">
                                <i class="fa-solid fa-pen-to-square"></i>
                            </div>

                            <p>Catatan Saya</p>
                            <h3><?php echo $total_catatan; ?></h3>
                        </div>
                    </div>

                </div>

                <!-- Aktivitas terbaru -->
                <div class="content-card">

                    <h4>Aktivitas Belajar Terbaru</h4>

                    <?php if (mysqli_num_rows($data_terbaru) > 0) { ?>

                        <?php while ($aktivitas = mysqli_fetch_assoc($data_terbaru)) { ?>

                            <div class="activity-item">

                                <div class="activity-name">
                                    <?php echo htmlspecialchars($aktivitas['nama_aktivitas']); ?>
                                </div>

                                <div class="activity-category">
                                    <?php echo htmlspecialchars($aktivitas['kategori']); ?>
                                </div>

                                <div class="activity-status">
                                    Progres:
                                    <?php echo (int) $aktivitas['progres']; ?>%
                                    ·
                                    <?php echo htmlspecialchars($aktivitas['status']); ?>
                                </div>

                            </div>

                        <?php } ?>

                    <?php } else { ?>

                        <div class="empty">
                            <h4>Belum Ada Aktivitas</h4>
                            <p>Mulai catat kegiatan belajarmu di sini.</p>
                        </div>

                    <?php } ?>

                </div>

            </div>
        </div>

    </main>

    <!-- Footer -->
    <footer class="app-footer">
        <strong>AKSARALITA</strong>
        <span class="float-end">Your little space to grow.</span>
    </footer>

</div>

<!-- JavaScript AdminLTE -->
<script src="../assets/adminlte/js/adminlte.js"></script>

<!-- JavaScript Dropdown Profil -->
<script>
    const accountButton = document.getElementById('accountButton');
    const accountDropdown = document.getElementById('accountDropdown');

    // Membuka dan menutup dropdown akun
    accountButton.addEventListener('click', function (event) {
        event.stopPropagation();

        accountDropdown.classList.toggle('show');

        const terbuka = accountDropdown.classList.contains('show');
        accountButton.setAttribute('aria-expanded', terbuka);
    });

    // Menutup dropdown jika klik di luar menu
    document.addEventListener('click', function (event) {
        if (
            !accountButton.contains(event.target) &&
            !accountDropdown.contains(event.target)
        ) {
            accountDropdown.classList.remove('show');
            accountButton.setAttribute('aria-expanded', 'false');
        }
    });

    // Menutup dropdown dengan tombol Escape
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            accountDropdown.classList.remove('show');
            accountButton.setAttribute('aria-expanded', 'false');
        }
    });
</script>

</body>
</html>
