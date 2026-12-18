
<?php
// Memulai session
session_start();

// Memeriksa login pengguna
if (!isset($_SESSION['username'])) {
    header("location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AKSARALITA | Dashboard</title>

    <!-- Font AKSARALITA -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Lora:wght@400;500;600;700&family=Nunito+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS AdminLTE -->
    <link rel="stylesheet" href="assets/adminlte/css/adminlte.css">

    <style>
        /* Tampilan utama */
        body {
            font-family: 'Nunito Sans', sans-serif;
            background-color: #FFF8EF;
            color: #594238;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Lora', serif;
            color: #594238;
        }

        /* Navbar */
        .app-header {
            background-color: #FFF8EF !important;
            border-bottom: 1px solid #E8D8C8;
        }

        .app-header .navbar-text {
            font-family: 'Cormorant Garamond', serif;
            font-size: 25px;
            font-weight: 700;
            color: #594238;
        }

        .app-header .nav-link {
            color: #594238;
        }

        /* Sidebar */
        .app-sidebar, .sidebar-brand {
            background-color: #594238 !important;
            color: #FFF8EF !important;
        }

        .sidebar-brand {
            border-bottom: 1px solid #80675B;
        }

        .brand-text {
            font-family: 'Cormorant Garamond', serif;
            font-size: 30px;
            font-weight: 700;
        }

        .app-sidebar .nav-link {
            font-family: 'Nunito Sans', sans-serif;
            color: #F8EEE5 !important;
            margin: 3px 7px;
            border-radius: 8px;
        }

        .app-sidebar .nav-link:hover,
        .app-sidebar .nav-link.active {
            background-color: #74564A !important;
        }

        /* Konten dashboard */
        .app-main {
            background-color: #FFF8EF;
        }

        .welcome-card {
            background-color: white;
            padding: 25px;
            border: 1px solid #F0E4D9;
            border-radius: 15px;
        }

        /* Footer */
        .app-footer {
            background-color: white;
            color: #594238;
            border-top: 1px solid #E8D8C8;
            font-family: 'Nunito Sans', sans-serif;
        }
    </style>
</head>

<body class="layout-fixed sidebar-expand-lg">

    <div class="app-wrapper">

        <!-- Navbar -->
        <nav class="app-header navbar navbar-expand bg-body">
            <div class="container-fluid">

                <a class="nav-link" href="#" data-lte-toggle="sidebar">
                    ☰
                </a>

                <span class="navbar-text">
                    AKSARALITA
                </span>

            </div>
        </nav>

        <!-- Sidebar -->
        <aside class="app-sidebar shadow">

            <div class="sidebar-brand">
                <span class="brand-text">AKSARALITA</span>
            </div>

            <div class="sidebar-wrapper">
                <nav class="mt-2">
                    <ul class="nav sidebar-menu flex-column">

                        <li class="nav-item">
                            <a href="index.php" class="nav-link active">
                                <p>Beranda</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <p>Perpustakaan</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <p>Aktivitas Belajar</p>
                            </a>
                        </li>

                        <li class="nav-item">
                            <a href="#" class="nav-link">
                                <p>Catatan</p>
                            </a>
                        </li>

                    </ul>
                </nav>
            </div>

        </aside>

        <!-- Konten utama -->
        <main class="app-main">

            <div class="app-content-header">
                <div class="container-fluid">
                    <h3>Beranda</h3>
                </div>
            </div>

            <div class="app-content">
                <div class="container-fluid">

                    <div class="welcome-card shadow-sm">
                        <h3>
                            Selamat Datang,
                            <?php echo $_SESSION['username']; ?>!
                        </h3>
                    </div>

                </div>
            </div>

        </main>

        <!-- Footer -->
        <footer class="app-footer">
            <strong>AKSARALITA</strong>
        </footer>

    </div>

    <!-- JavaScript AdminLTE -->
    <script src="assets/adminlte/js/adminlte.js"></script>

</body>
</html>
