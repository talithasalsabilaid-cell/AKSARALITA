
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

// Token keamanan
if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

$token = $_SESSION['token'];
$pesan = "";

// Fungsi mengamankan tampilan
function aman($data) {
    return htmlspecialchars($data ?? "", ENT_QUOTES, "UTF-8");
}

// Menghapus catatan
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['hapus'])) {

    // Memeriksa token
    if (
        !isset($_POST['token']) ||
        !hash_equals($token, $_POST['token'])
    ) {
        die("Permintaan tidak valid.");
    }

    $id = (int) $_POST['id'];

    $queryHapus = mysqli_prepare($conn,
        "DELETE FROM catatan WHERE id = ?"
    );

    mysqli_stmt_bind_param($queryHapus, "i", $id);

    if (mysqli_stmt_execute($queryHapus)) {
        header("Location: catatan.php?pesan=hapus");
        exit;
    } else {
        $pesan = "Catatan gagal dihapus.";
    }

    mysqli_stmt_close($queryHapus);
}

// Pencarian catatan
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : "";

if ($cari != "") {

    $kata = "%" . $cari . "%";

    $query = mysqli_prepare($conn,
        "SELECT catatan.*, users.user
         FROM catatan
         LEFT JOIN users ON catatan.user_id = users.id
         WHERE catatan.judul LIKE ?
         OR catatan.isi LIKE ?
         OR users.user LIKE ?
         ORDER BY catatan.id DESC"
    );

    mysqli_stmt_bind_param($query, "sss", $kata, $kata, $kata);

} else {

    $query = mysqli_prepare($conn,
        "SELECT catatan.*, users.user
         FROM catatan
         LEFT JOIN users ON catatan.user_id = users.id
         ORDER BY catatan.id DESC"
    );
}

mysqli_stmt_execute($query);
$hasil = mysqli_stmt_get_result($query);

// Menghitung jumlah catatan
$jumlah = mysqli_query($conn,
    "SELECT COUNT(*) AS total FROM catatan"
);

$dataJumlah = mysqli_fetch_assoc($jumlah);
$totalCatatan = $dataJumlah['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Catatan | AKSARALITA</title>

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
            z-index: 100;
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
            transition: .2s;
        }

        .sidebar a i {
            width: 17px;
            text-align: center;
            font-size: 15px;
            color: #d9b8c5;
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
        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 28px;
            gap: 20px;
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

        .moon-btn {
            width: 43px;
            height: 43px;
            border: none;
            border-radius: 50%;
            background: #f1e2df;
            color: #a77d7d;
            font-size: 17px;
            cursor: pointer;
            box-shadow: 0 3px 12px rgba(70,45,35,.08);
            transition: .2s;
        }

        .moon-btn:hover {
            background: #e8d2d0;
            transform: translateY(-2px);
        }

        .dropdown {
            display: none;
            position: absolute;
            top: 52px;
            right: 0;
            width: 185px;
            background: #fffaf5;
            border: 1px solid #eadbd3;
            border-radius: 12px;
            padding: 9px;
            box-shadow: 0 8px 25px rgba(70,45,35,.12);
            z-index: 200;
        }

        .dropdown.show {
            display: block;
        }

        .dropdown a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px;
            color: #725b54;
            text-decoration: none;
            font-size: 12px;
            border-radius: 7px;
        }

        .dropdown a i {
            width: 15px;
            color: #a77d7d;
        }

        .dropdown a:hover {
            background: #f3e8e3;
        }

        .dropdown .logout {
            color: #b96e6e;
        }

        /* Statistik */
        .summary {
            background: #fffdfb;
            padding: 23px;
            border-radius: 16px;
            margin-bottom: 22px;
            box-shadow: 0 3px 15px rgba(70,45,35,.05);
            display: flex;
            align-items: center;
            gap: 17px;
        }

        .summary-icon {
            width: 48px;
            height: 48px;
            background: #f1e2df;
            color: #a77d7d;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
        }

        .summary p {
            color: #99847b;
            font-size: 13px;
        }

        .summary h2 {
            font-family: 'Lora', serif;
            color: #805e5c;
            font-size: 27px;
            margin-top: 5px;
        }

        /* Card */
        .card {
            background: #fffdfb;
            padding: 23px;
            border-radius: 16px;
            margin-bottom: 22px;
            box-shadow: 0 3px 15px rgba(70,45,35,.05);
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
        }

        input {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #e6d9d1;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            color: #55443f;
            outline: none;
            background: #fff;
        }

        input:focus {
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
            border-radius: 8px;
            cursor: pointer;
            font-family: inherit;
            font-size: 12px;
            text-decoration: none;
            white-space: nowrap;
            transition: .2s;
        }

        .btn:hover {
            background: #805e5c;
        }

        .btn-delete {
            background: #b96e6e;
        }

        .btn-delete:hover {
            background: #985858;
        }

        .btn-cancel {
            background: #a89a91;
        }

        /* Tabel */
        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            min-width: 750px;
        }

        th, td {
            padding: 14px 11px;
            text-align: left;
            border-bottom: 1px solid #f0e8e3;
            vertical-align: top;
        }

        th {
            color: #9a7774;
            font-weight: 700;
            white-space: nowrap;
        }

        td {
            color: #66534d;
        }

        tbody tr:hover {
            background: #fdf8f4;
        }

        .isi {
            max-width: 350px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            line-height: 1.6;
        }

        .tanggal {
            white-space: nowrap;
            color: #99847b;
        }

        .pesan {
            padding: 13px 16px;
            border-radius: 9px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .success {
            background: #e5f2e8;
            color: #426b4b;
        }

        .error {
            background: #f8e5e5;
            color: #a34d4d;
        }

        .empty {
            text-align: center;
            color: #99847b;
            padding: 30px;
        }

        /* Responsif */
        @media (max-width: 900px) {
            .sidebar {
                width: 210px;
            }

            .main {
                margin-left: 210px;
                padding: 22px;
            }
        }

        @media (max-width: 700px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                padding: 20px;
            }

            .brand {
                margin-bottom: 20px;
            }

            .main {
                margin-left: 0;
                padding: 18px;
            }

            .top-header {
                align-items: center;
            }

            .header h1 {
                font-size: 30px;
            }

            .search {
                flex-wrap: wrap;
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
        <i class="fa-solid fa-book-open-reader"></i>
        Aktivitas Belajar
    </a>

    <a href="catatan.php" class="active">
        <i class="fa-solid fa-pen-to-square"></i>
        Catatan
    </a>

    <p class="menu-title">AKTIVITAS SISTEM</p>

    <a href="riwayat.php">
        <i class="fa-solid fa-clock-rotate-left"></i>
        Riwayat Login
    </a>

</aside>

<!-- Konten utama -->
<main class="main">

    <!-- Header -->
    <div class="top-header">

        <header class="header">
            <h1>Catatan Pengunjung</h1>
            <p>Pantau catatan yang dibuat oleh pengunjung AKSARALITA.</p>
        </header>

        <!-- Menu akun kanan atas -->
        <div class="account-menu">

            <button type="button" class="moon-btn" onclick="bukaMenu()">
                <i class="fa-solid fa-moon"></i>
            </button>

            <div class="dropdown" id="menuAkun">

                <a href="pengaturan.php">
                    <i class="fa-solid fa-user-gear"></i>
                    Pengaturan Akun
                </a>

                <a href="password.php">
                    <i class="fa-solid fa-key"></i>
                    Ubah Password
                </a>

                <a href="../logout.php"
                   class="logout"
                   onclick="return confirm('Yakin ingin keluar dari AKSARALITA?')">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Keluar
                </a>

            </div>

        </div>

    </div>

    <!-- Statistik -->
    <section class="summary">

        <div class="summary-icon">
            <i class="fa-solid fa-note-sticky"></i>
        </div>

        <div>
            <p>Total Catatan Tersimpan</p>
            <h2><?php echo aman($totalCatatan); ?></h2>
        </div>

    </section>

    <!-- Pesan berhasil -->
    <?php if (isset($_GET['pesan']) && $_GET['pesan'] == "hapus") { ?>

        <div class="pesan success">
            <i class="fa-solid fa-circle-check"></i>
            Catatan berhasil dihapus.
        </div>

    <?php } ?>

    <!-- Pesan kesalahan -->
    <?php if ($pesan != "") { ?>

        <div class="pesan error">
            <?php echo aman($pesan); ?>
        </div>

    <?php } ?>

    <!-- Daftar catatan -->
    <section class="card">

        <h3>Daftar Catatan</h3>

        <!-- Pencarian -->
        <form method="GET" class="search">

            <input
                type="text"
                name="cari"
                placeholder="Cari judul, isi, atau nama pengunjung..."
                value="<?php echo aman($cari); ?>"
            >

            <button type="submit" class="btn">
                <i class="fa-solid fa-magnifying-glass"></i>
                Cari
            </button>

            <a href="catatan.php" class="btn btn-cancel">
                <i class="fa-solid fa-rotate-left"></i>
                Reset
            </a>

        </form>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Pengunjung</th>
                        <th>Judul Catatan</th>
                        <th>Isi Catatan</th>
                        <th>Tanggal</th>
                        <th>Aksi</th>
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
                                    echo aman(
                                        $data['user'] ?? 'Pengunjung tidak ditemukan'
                                    );
                                    ?>
                                </td>

                                <td>
                                    <?php echo aman($data['judul']); ?>
                                </td>

                                <td class="isi">
                                    <?php echo aman($data['isi']); ?>
                                </td>

                                <td class="tanggal">
                                    <?php
                                    if (!empty($data['tanggal'])) {
                                        echo date(
                                            'd-m-Y H:i',
                                            strtotime($data['tanggal'])
                                        );
                                    } else {
                                        echo "-";
                                    }
                                    ?>
                                </td>

                                <td>

                                    <form method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus catatan ini?')">

                                        <input
                                            type="hidden"
                                            name="token"
                                            value="<?php echo aman($token); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?php echo aman($data['id']); ?>"
                                        >

                                        <button
                                            type="submit"
                                            name="hapus"
                                            class="btn btn-delete"
                                        >
                                            <i class="fa-solid fa-trash"></i>
                                            Hapus
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="6" class="empty">
                                <i class="fa-regular fa-folder-open"></i>
                                <br><br>
                                Belum ada catatan yang tersedia.
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

<script>
    // Membuka dan menutup menu akun
    function bukaMenu() {
        document.getElementById("menuAkun").classList.toggle("show");
    }

    // Menutup menu ketika klik di luar dropdown
    document.addEventListener("click", function(event) {
        const menu = document.getElementById("menuAkun");
        const tombol = document.querySelector(".moon-btn");

        if (!menu.contains(event.target) && !tombol.contains(event.target)) {
            menu.classList.remove("show");
        }
    });
</script>

</body>
</html>
