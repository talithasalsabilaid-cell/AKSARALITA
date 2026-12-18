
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

// Pencarian riwayat login
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : "";

// Mengambil data riwayat login
if ($cari != "") {

    $kata = "%" . $cari . "%";

    $query = mysqli_prepare(
        $conn,
        "SELECT log_login.*, users.user
         FROM log_login
         LEFT JOIN users ON log_login.user_id = users.id
         WHERE users.user LIKE ?
         OR log_login.aktivitas LIKE ?
         ORDER BY log_login.waktu DESC"
    );

    mysqli_stmt_bind_param($query, "ss", $kata, $kata);

} else {

    $query = mysqli_prepare(
        $conn,
        "SELECT log_login.*, users.user
         FROM log_login
         LEFT JOIN users ON log_login.user_id = users.id
         ORDER BY log_login.waktu DESC"
    );
}

// Menjalankan query
mysqli_stmt_execute($query);
$hasil = mysqli_stmt_get_result($query);

// Menghitung total riwayat login
$jumlah = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total FROM log_login"
);

$dataJumlah = mysqli_fetch_assoc($jumlah);
$totalRiwayat = $dataJumlah['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Login | AKSARALITA</title>

    <!-- Font AKSARALITA -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Lora:wght@400;500;600;700&family=Nunito+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Nunito Sans', sans-serif;
            background: #f8f4f0;
            color: #55443f;
        }

        /* Sidebar */
        .sidebar {
            width: 245px;
            height: 100vh;
            background: #493a36;
            position: fixed;
            top: 0;
            left: 0;
            padding: 30px 18px;
            color: white;
            overflow-y: auto;
        }

        .brand {
            text-align: center;
            margin-bottom: 40px;
        }

        .brand h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 32px;
            letter-spacing: 2px;
        }

        .brand p {
            font-size: 11px;
            color: #d8c3bb;
            letter-spacing: 2px;
        }

        .menu-title {
            font-size: 11px;
            color: #c4aaa0;
            margin: 22px 12px 10px;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #f4e9e3;
            padding: 12px 14px;
            border-radius: 8px;
            margin-bottom: 5px;
            font-size: 13px;
            transition: .3s;
        }

        .sidebar a i {
            width: 18px;
            text-align: center;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #a77d7d;
            color: white;
        }

        /* Konten utama */
        .main {
            margin-left: 245px;
            padding: 30px;
            min-height: 100vh;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .header h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 36px;
            color: #493a36;
        }

        .header p {
            color: #99847b;
            font-size: 13px;
            margin-top: 5px;
        }

        /* Menu akun */
        .account-menu {
            position: relative;
        }

        .account-button {
            width: 42px;
            height: 42px;
            border: none;
            border-radius: 50%;
            background: #493a36;
            color: white;
            font-size: 17px;
            cursor: pointer;
            transition: .3s;
        }

        .account-button:hover {
            background: #a77d7d;
        }

        .dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 52px;
            width: 190px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(70, 45, 35, .12);
            padding: 8px;
            z-index: 10;
        }

        .dropdown.show {
            display: block;
        }

        .dropdown a {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #55443f;
            padding: 11px;
            font-size: 12px;
            border-radius: 7px;
        }

        .dropdown a:hover {
            background: #f8f4f0;
            color: #a77d7d;
        }

        /* Statistik */
        .summary {
            background: white;
            padding: 23px;
            border-radius: 13px;
            margin-bottom: 25px;
            box-shadow: 0 3px 15px rgba(70, 45, 35, .05);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .summary p {
            color: #99847b;
            font-size: 13px;
        }

        .summary h2 {
            font-family: 'Lora', serif;
            color: #805e5c;
            font-size: 30px;
            margin-top: 8px;
        }

        .summary-icon {
            width: 55px;
            height: 55px;
            background: #f4e9e3;
            color: #a77d7d;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 23px;
        }

        /* Daftar riwayat */
        .card {
            background: white;
            padding: 25px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(70, 45, 35, .05);
        }

        .card h3 {
            font-family: 'Lora', serif;
            font-size: 19px;
            margin-bottom: 18px;
            color: #493a36;
        }

        /* Pencarian */
        .search {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }

        .search input {
            flex: 1;
            min-width: 0;
            padding: 11px 13px;
            border: 1px solid #e6d9d1;
            border-radius: 7px;
            font-family: inherit;
            font-size: 13px;
            outline: none;
        }

        .search input:focus {
            border-color: #a77d7d;
        }

        /* Tombol */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            border: none;
            padding: 10px 16px;
            background: #a77d7d;
            color: white;
            border-radius: 7px;
            cursor: pointer;
            font-family: inherit;
            font-size: 12px;
            text-decoration: none;
            white-space: nowrap;
            transition: .3s;
        }

        .btn:hover {
            background: #805e5c;
            color: white;
        }

        .btn-cancel {
            background: #a89a91;
        }

        .btn-cancel:hover {
            background: #81736b;
        }

        /* Tabel */
        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 600px;
            border-collapse: collapse;
            font-size: 13px;
        }

        th,
        td {
            padding: 14px 12px;
            text-align: left;
            border-bottom: 1px solid #f0e8e3;
        }

        th {
            color: #9a7774;
            font-weight: 700;
            background: #fcfaf8;
        }

        td {
            color: #55443f;
        }

        .activity {
            display: inline-block;
            background: #f4e9e3;
            color: #805e5c;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
        }

        .empty {
            text-align: center;
            color: #99847b;
            padding: 25px;
        }

        .info {
            color: #99847b;
            font-size: 12px;
            margin-top: 18px;
            line-height: 1.7;
        }

        /* Footer */
        .footer {
            text-align: center;
            color: #a18d83;
            font-size: 11px;
            margin-top: 30px;
        }

        /* Tampilan responsif */
        @media (max-width: 700px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                padding: 20px 15px;
            }

            .brand {
                margin-bottom: 20px;
            }

            .sidebar a {
                display: inline-flex;
                margin-right: 3px;
                padding: 10px;
            }

            .menu-title {
                margin-top: 15px;
            }

            .main {
                margin-left: 0;
                padding: 20px 15px;
            }

            .header h1 {
                font-size: 30px;
            }

            .card {
                padding: 18px;
            }

            .search {
                flex-wrap: wrap;
            }

            .search input {
                flex-basis: 100%;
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

    <p class="menu-title">MENU UTAMA</p>

    <a href="index.php">
        <i class="fa-solid fa-house"></i>
        Dashboard
    </a>

    <a href="pengunjung.php">
        <i class="fa-solid fa-users"></i>
        Data Pengunjung
    </a>

    <a href="buku.php">
        <i class="fa-solid fa-book-open"></i>
        Perpustakaan
    </a>

    <a href="aktivitas.php">
        <i class="fa-solid fa-bookmark"></i>
        Aktivitas Belajar
    </a>

    <a href="catatan.php">
        <i class="fa-solid fa-pen-to-square"></i>
        Catatin
    </a>

    <p class="menu-title">AKTIVITAS SISTEM</p>

    <a href="riwayat.php" class="active">
        <i class="fa-solid fa-clock-rotate-left"></i>
        Riwayat Login
    </a>

</aside>

<!-- Konten utama -->
<main class="main">

    <!-- Header -->
    <header class="header">

        <div>
            <h1>Riwayat Login</h1>
            <p>Catatan aktivitas masuk pengguna AKSARALITA.</p>
        </div>

        <!-- Menu akun -->
        <div class="account-menu">

            <button
                type="button"
                class="account-button"
                id="accountButton"
                aria-label="Menu akun"
            >
                <i class="fa-solid fa-moon"></i>
            </button>

            <div class="dropdown" id="accountDropdown">

                <a href="pengaturan.php">
                    <i class="fa-solid fa-user-gear"></i>
                    Pengaturan Akun
                </a>

                <a href="../logout.php"
                   onclick="return confirm('Yakin ingin keluar dari akun?')">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Keluar
                </a>

            </div>

        </div>

    </header>

    <!-- Statistik -->
    <section class="summary">

        <div>
            <p>Total Aktivitas Tercatat</p>
            <h2><?php echo (int) $totalRiwayat; ?></h2>
        </div>

        <div class="summary-icon">
            <i class="fa-solid fa-clock-rotate-left"></i>
        </div>

    </section>

    <!-- Daftar riwayat -->
    <section class="card">

        <h3>Daftar Riwayat Pengguna</h3>

        <!-- Form pencarian -->
        <form method="GET" class="search">

            <input
                type="text"
                name="cari"
                placeholder="Cari username atau aktivitas..."
                value="<?php echo htmlspecialchars($cari); ?>"
            >

            <button type="submit" class="btn">
                <i class="fa-solid fa-magnifying-glass"></i>
                Cari
            </button>

            <a href="riwayat.php" class="btn btn-cancel">
                <i class="fa-solid fa-rotate-left"></i>
                Reset
            </a>

        </form>

        <!-- Tabel riwayat -->
        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Username</th>
                        <th>Aktivitas</th>
                        <th>Waktu</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($hasil) > 0) { ?>

                        <?php $no = 1; ?>

                        <?php while ($data = mysqli_fetch_assoc($hasil)) { ?>

                            <tr>

                                <td><?php echo $no++; ?></td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        $data['user'] ?? 'Pengguna tidak ditemukan'
                                    );
                                    ?>
                                </td>

                                <td>
                                    <span class="activity">
                                        <?php echo htmlspecialchars($data['aktivitas']); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php
                                    echo htmlspecialchars(
                                        date(
                                            'd-m-Y H:i:s',
                                            strtotime($data['waktu'])
                                        )
                                    );
                                    ?>
                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="4" class="empty">
                                <i class="fa-solid fa-folder-open"></i>
                                <br><br>
                                Belum ada riwayat login yang tercatat.
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

        <p class="info">
            <i class="fa-solid fa-circle-info"></i>
            Riwayat ini digunakan admin untuk memantau aktivitas
            masuk pengguna yang tercatat di sistem AKSARALITA.
        </p>

    </section>

    <!-- Footer -->
    <footer class="footer">
        © 2026 AKSARALITA · A Little Space to Learn and Grow.
    </footer>

</main>

<!-- JavaScript menu akun -->
<script>
    const accountButton = document.getElementById("accountButton");
    const accountDropdown = document.getElementById("accountDropdown");

    accountButton.addEventListener("click", function () {
        accountDropdown.classList.toggle("show");
    });

    document.addEventListener("click", function (event) {
        if (
            !accountButton.contains(event.target) &&
            !accountDropdown.contains(event.target)
        ) {
            accountDropdown.classList.remove("show");
        }
    });
</script>

</body>
</html>

<?php
// Menutup statement
mysqli_stmt_close($query);
?>
