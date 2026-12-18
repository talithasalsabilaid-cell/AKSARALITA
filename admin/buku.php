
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
$status = "";

// Folder penyimpanan
$folderPDF = "../uploads/buku/";
$folderCover = "../uploads/cover/";

// Membuat folder jika belum tersedia
if (!is_dir($folderPDF)) {
    mkdir($folderPDF, 0775, true);
}

if (!is_dir($folderCover)) {
    mkdir($folderCover, 0775, true);
}

// Fungsi mengamankan tampilan
function aman($data) {
    return htmlspecialchars($data ?? "", ENT_QUOTES, "UTF-8");
}

// Fungsi upload PDF
function uploadPDF($namaInput, $folder) {

    if (!isset($_FILES[$namaInput]) || $_FILES[$namaInput]['error'] == 4) {
        return ["nama" => "", "error" => ""];
    }

    if ($_FILES[$namaInput]['error'] != 0) {
        return ["nama" => "", "error" => "Gagal mengunggah PDF."];
    }

    if ($_FILES[$namaInput]['size'] > 50 * 1024 * 1024) {
        return ["nama" => "", "error" => "Ukuran PDF maksimal 50 MB."];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $tipe = finfo_file($finfo, $_FILES[$namaInput]['tmp_name']);
    finfo_close($finfo);

    if ($tipe != "application/pdf") {
        return ["nama" => "", "error" => "File harus berformat PDF."];
    }

    $namaFile = bin2hex(random_bytes(12)) . ".pdf";

    if (move_uploaded_file($_FILES[$namaInput]['tmp_name'], $folder . $namaFile)) {
        return ["nama" => $namaFile, "error" => ""];
    }

    return ["nama" => "", "error" => "PDF gagal disimpan."];
}

// Fungsi upload cover
function uploadCover($namaInput, $folder) {

    if (!isset($_FILES[$namaInput]) || $_FILES[$namaInput]['error'] == 4) {
        return ["nama" => "", "error" => ""];
    }

    if ($_FILES[$namaInput]['error'] != 0) {
        return ["nama" => "", "error" => "Gagal mengunggah cover."];
    }

    if ($_FILES[$namaInput]['size'] > 5 * 1024 * 1024) {
        return ["nama" => "", "error" => "Ukuran cover maksimal 5 MB."];
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $tipe = finfo_file($finfo, $_FILES[$namaInput]['tmp_name']);
    finfo_close($finfo);

    $format = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    if (!isset($format[$tipe])) {
        return ["nama" => "", "error" => "Cover harus berformat JPG, PNG, atau WEBP."];
    }

    $namaFile = bin2hex(random_bytes(12)) . "." . $format[$tipe];

    if (move_uploaded_file($_FILES[$namaInput]['tmp_name'], $folder . $namaFile)) {
        return ["nama" => $namaFile, "error" => ""];
    }

    return ["nama" => "", "error" => "Cover gagal disimpan."];
}

// Fungsi menghapus file lama
function hapusFile($folder, $namaFile) {

    if (!empty($namaFile)) {
        $path = $folder . basename($namaFile);

        if (is_file($path)) {
            unlink($path);
        }
    }
}

// Pilihan kategori
$kategoriPilihan = [
    "Pengembangan Diri",
    "Keuangan",
    "Novel",
    "Filsafat dan Pemikiran",
    "Lainnya"
];

// Nilai awal form
$edit = false;
$idEdit = "";
$judulEdit = "";
$penulisEdit = "";
$kategoriEdit = "";
$deskripsiEdit = "";
$pdfEdit = "";
$coverEdit = "";

// Memproses form
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Memeriksa token keamanan
    if (!isset($_POST['token']) || !hash_equals($token, $_POST['token'])) {
        die("Permintaan tidak valid.");
    }

    // Proses tambah dan update
    if (isset($_POST['simpan']) || isset($_POST['update'])) {

        $judul = trim($_POST['judul'] ?? "");
        $penulis = trim($_POST['penulis'] ?? "");
        $kategori = trim($_POST['kategori'] ?? "");
        $deskripsi = trim($_POST['deskripsi'] ?? "");

        // Menyimpan input agar tidak hilang jika terjadi kesalahan
        $judulEdit = $judul;
        $penulisEdit = $penulis;
        $kategoriEdit = $kategori;
        $deskripsiEdit = $deskripsi;

        // Memeriksa input
        if (
            $judul == "" ||
            $penulis == "" ||
            !in_array($kategori, $kategoriPilihan)
        ) {
            $pesan = "Lengkapi data buku dengan benar.";
            $status = "error";
        } else {

            // Mengunggah file
            $hasilPDF = uploadPDF("file_pdf", $folderPDF);
            $hasilCover = uploadCover("cover", $folderCover);

            if ($hasilPDF['error'] != "") {
                $pesan = $hasilPDF['error'];
                $status = "error";
            } elseif ($hasilCover['error'] != "") {
                $pesan = $hasilCover['error'];
                $status = "error";
            } else {

                $pdfBaru = $hasilPDF['nama'];
                $coverBaru = $hasilCover['nama'];

                // Menambahkan buku
                if (isset($_POST['simpan'])) {

                    $query = mysqli_prepare($conn,
                        "INSERT INTO buku
                        (judul, penulis, kategori, deskripsi, cover, file_pdf)
                        VALUES (?, ?, ?, ?, ?, ?)"
                    );

                    mysqli_stmt_bind_param(
                        $query,
                        "ssssss",
                        $judul,
                        $penulis,
                        $kategori,
                        $deskripsi,
                        $coverBaru,
                        $pdfBaru
                    );

                    if (mysqli_stmt_execute($query)) {
                        header("Location: buku.php?pesan=tambah");
                        exit;
                    }

                    // Menghapus file jika penyimpanan database gagal
                    hapusFile($folderPDF, $pdfBaru);
                    hapusFile($folderCover, $coverBaru);

                    $pesan = "Buku gagal disimpan.";
                    $status = "error";

                    mysqli_stmt_close($query);
                }

                // Memperbarui buku
                elseif (isset($_POST['update'])) {

                    $id = (int) $_POST['id'];

                    $queryLama = mysqli_prepare($conn,
                        "SELECT file_pdf, cover FROM buku WHERE id = ?"
                    );

                    mysqli_stmt_bind_param($queryLama, "i", $id);
                    mysqli_stmt_execute($queryLama);

                    $dataLama = mysqli_fetch_assoc(
                        mysqli_stmt_get_result($queryLama)
                    );

                    mysqli_stmt_close($queryLama);

                    if (!$dataLama) {

                        hapusFile($folderPDF, $pdfBaru);
                        hapusFile($folderCover, $coverBaru);

                        $pesan = "Data buku tidak ditemukan.";
                        $status = "error";

                    } else {

                        $pdf = ($pdfBaru == "") ? $dataLama['file_pdf'] : $pdfBaru;
                        $cover = ($coverBaru == "") ? $dataLama['cover'] : $coverBaru;

                        $query = mysqli_prepare($conn,
                            "UPDATE buku SET
                            judul = ?,
                            penulis = ?,
                            kategori = ?,
                            deskripsi = ?,
                            cover = ?,
                            file_pdf = ?
                            WHERE id = ?"
                        );

                        mysqli_stmt_bind_param(
                            $query,
                            "ssssssi",
                            $judul,
                            $penulis,
                            $kategori,
                            $deskripsi,
                            $cover,
                            $pdf,
                            $id
                        );

                        if (mysqli_stmt_execute($query)) {

                            if ($pdfBaru != "") {
                                hapusFile($folderPDF, $dataLama['file_pdf']);
                            }

                            if ($coverBaru != "") {
                                hapusFile($folderCover, $dataLama['cover']);
                            }

                            header("Location: buku.php?pesan=update");
                            exit;
                        }

                        hapusFile($folderPDF, $pdfBaru);
                        hapusFile($folderCover, $coverBaru);

                        $pesan = "Data buku gagal diperbarui.";
                        $status = "error";

                        mysqli_stmt_close($query);
                    }
                }
            }
        }

        // Mengembalikan data edit jika validasi gagal
        if (isset($_POST['update']) && $status == "error") {
            $edit = true;
            $idEdit = (int) $_POST['id'];

            $queryEdit = mysqli_prepare($conn,
                "SELECT cover, file_pdf FROM buku WHERE id = ?"
            );

            mysqli_stmt_bind_param($queryEdit, "i", $idEdit);
            mysqli_stmt_execute($queryEdit);

            $dataEdit = mysqli_fetch_assoc(
                mysqli_stmt_get_result($queryEdit)
            );

            if ($dataEdit) {
                $coverEdit = $dataEdit['cover'];
                $pdfEdit = $dataEdit['file_pdf'];
            }

            mysqli_stmt_close($queryEdit);
        }
    }

    // Proses hapus buku
    elseif (isset($_POST['hapus'])) {

        $id = (int) $_POST['id'];

        $queryLama = mysqli_prepare($conn,
            "SELECT file_pdf, cover FROM buku WHERE id = ?"
        );

        mysqli_stmt_bind_param($queryLama, "i", $id);
        mysqli_stmt_execute($queryLama);

        $dataLama = mysqli_fetch_assoc(
            mysqli_stmt_get_result($queryLama)
        );

        mysqli_stmt_close($queryLama);

        $query = mysqli_prepare($conn,
            "DELETE FROM buku WHERE id = ?"
        );

        mysqli_stmt_bind_param($query, "i", $id);

        if (mysqli_stmt_execute($query)) {

            if ($dataLama) {
                hapusFile($folderPDF, $dataLama['file_pdf']);
                hapusFile($folderCover, $dataLama['cover']);
            }

            header("Location: buku.php?pesan=hapus");
            exit;
        }

        $pesan = "Buku gagal dihapus.";
        $status = "error";

        mysqli_stmt_close($query);
    }
}

// Mengambil data buku untuk diedit
if (isset($_GET['edit']) && $_SERVER["REQUEST_METHOD"] != "POST") {

    $id = (int) $_GET['edit'];

    $queryEdit = mysqli_prepare($conn,
        "SELECT * FROM buku WHERE id = ?"
    );

    mysqli_stmt_bind_param($queryEdit, "i", $id);
    mysqli_stmt_execute($queryEdit);

    $dataEdit = mysqli_fetch_assoc(
        mysqli_stmt_get_result($queryEdit)
    );

    if ($dataEdit) {
        $edit = true;
        $idEdit = $dataEdit['id'];
        $judulEdit = $dataEdit['judul'];
        $penulisEdit = $dataEdit['penulis'];
        $kategoriEdit = $dataEdit['kategori'];
        $deskripsiEdit = $dataEdit['deskripsi'];
        $pdfEdit = $dataEdit['file_pdf'];
        $coverEdit = $dataEdit['cover'];
    }

    mysqli_stmt_close($queryEdit);
}

// Pencarian buku
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : "";

if ($cari != "") {

    $kata = "%" . $cari . "%";

    $query = mysqli_prepare($conn,
        "SELECT * FROM buku
        WHERE judul LIKE ?
        OR penulis LIKE ?
        OR kategori LIKE ?
        ORDER BY id DESC"
    );

    mysqli_stmt_bind_param($query, "sss", $kata, $kata, $kata);

} else {

    $query = mysqli_prepare($conn,
        "SELECT * FROM buku ORDER BY id DESC"
    );
}

mysqli_stmt_execute($query);
$hasil = mysqli_stmt_get_result($query);

// Menghitung jumlah buku
$jumlah = mysqli_query($conn,
    "SELECT COUNT(*) AS total FROM buku"
);

$dataJumlah = mysqli_fetch_assoc($jumlah);
$totalBuku = $dataJumlah['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Perpustakaan | AKSARALITA</title>

    <!-- Google Fonts -->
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
            padding: 30px 16px;
            color: white;
            overflow-y: auto;
            z-index: 10;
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
            text-transform: uppercase;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #f4e9e3;
            padding: 12px 13px;
            border-radius: 9px;
            margin-bottom: 5px;
            font-size: 13px;
            transition: .2s;
        }

        .sidebar a i {
            width: 17px;
            text-align: center;
            font-size: 15px;
            color: #dfc0c9;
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

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 28px;
            gap: 15px;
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
        .profile-menu {
            position: relative;
        }

        .moon-btn {
            width: 43px;
            height: 43px;
            border: none;
            border-radius: 50%;
            background: #f1e2de;
            color: #a77d7d;
            font-size: 17px;
            cursor: pointer;
            box-shadow: 0 3px 12px rgba(70,45,35,.07);
        }

        .moon-btn:hover {
            background: #e8d1ce;
        }

        .dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 52px;
            width: 185px;
            background: #fffaf5;
            border: 1px solid #eadbd2;
            border-radius: 12px;
            padding: 8px;
            box-shadow: 0 8px 25px rgba(70,45,35,.12);
            z-index: 20;
        }

        .dropdown.show {
            display: block;
        }

        .dropdown a {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: #705b53;
            padding: 11px 9px;
            border-radius: 7px;
            font-size: 12px;
        }

        .dropdown a:hover {
            background: #f3e8e3;
        }

        .dropdown a i {
            width: 16px;
            color: #a77d7d;
        }

        /* Statistik */
        .summary {
            background: #fffaf6;
            padding: 23px;
            border-radius: 15px;
            margin-bottom: 22px;
            box-shadow: 0 3px 15px rgba(70,45,35,.05);
        }

        .summary p {
            color: #99847b;
            font-size: 13px;
        }

        .summary h2 {
            font-family: 'Lora', serif;
            color: #805e5c;
            font-size: 29px;
            margin-top: 8px;
        }

        /* Card */
        .card {
            background: #fffaf6;
            padding: 23px;
            border-radius: 15px;
            margin-bottom: 22px;
            box-shadow: 0 3px 15px rgba(70,45,35,.05);
        }

        .card h3 {
            font-family: 'Lora', serif;
            font-size: 19px;
            color: #493a36;
            margin-bottom: 19px;
        }

        /* Form */
        .form-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            font-size: 13px;
            margin-bottom: 7px;
            color: #705b53;
            font-weight: 700;
        }

        input,
        textarea,
        select {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #e6d9d1;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            outline: none;
            background: white;
            color: #55443f;
        }

        input:focus,
        textarea:focus,
        select:focus {
            border-color: #a77d7d;
            box-shadow: 0 0 0 2px rgba(167,125,125,.10);
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        input[type="file"] {
            background: #fff;
        }

        /* Tombol */
        .btn {
            display: inline-block;
            border: none;
            padding: 10px 16px;
            background: #a77d7d;
            color: white;
            border-radius: 8px;
            cursor: pointer;
            font-family: inherit;
            font-size: 12px;
            text-decoration: none;
            transition: .2s;
        }

        .btn:hover {
            background: #805e5c;
        }

        .btn-delete {
            background: #b96e6e;
        }

        .btn-delete:hover {
            background: #994f4f;
        }

        .btn-cancel {
            background: #a89a91;
        }

        .btn-pdf {
            background: #806b8c;
        }

        .btn-pdf:hover {
            background: #66516f;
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

        /* Tabel */
        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
            min-width: 850px;
        }

        th,
        td {
            padding: 14px 11px;
            text-align: left;
            border-bottom: 1px solid #f0e8e3;
            vertical-align: middle;
        }

        th {
            color: #9a7774;
            font-weight: 700;
        }

        td {
            color: #66534d;
        }

        .cover-mini {
            width: 58px;
            height: 78px;
            object-fit: cover;
            border-radius: 6px;
            box-shadow: 0 2px 7px #00000018;
        }

        .no-cover {
            width: 58px;
            height: 78px;
            border-radius: 6px;
            background: #f1e7e0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #a77d7d;
            font-size: 20px;
        }

        .aksi {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .aksi form {
            display: inline;
        }

        /* Pesan */
        .pesan {
            padding: 12px 15px;
            border-radius: 8px;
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
            padding: 25px;
        }

        .catatan {
            color: #99847b;
            font-size: 12px;
            margin-top: 7px;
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
                padding: 20px 15px;
            }

            .brand {
                margin-bottom: 20px;
            }

            .main {
                margin-left: 0;
                padding: 18px;
            }

            .topbar {
                align-items: flex-start;
            }

            .header h1 {
                font-size: 30px;
            }

            .search {
                flex-wrap: wrap;
            }

            .search input {
                flex-basis: 100%;
            }

            .card {
                padding: 17px;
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

    <a href="index.php">
        <i class="fa-solid fa-house"></i>
        Dashboard
    </a>

    <a href="pengunjung.php">
        <i class="fa-solid fa-users"></i>
        Data Pengunjung
    </a>

    <a href="buku.php" class="active">
        <i class="fa-solid fa-book-open"></i>
        Perpustakaan
    </a>

    <a href="aktivitas.php">
        <i class="fa-solid fa-book-open-reader"></i>
        Aktivitas Belajar
    </a>

    <a href="catatan.php">
        <i class="fa-solid fa-pen-to-square"></i>
        Catatan
    </a>

    <p class="menu-title">Aktivitas Sistem</p>

    <a href="riwayat.php">
        <i class="fa-solid fa-clock-rotate-left"></i>
        Riwayat Login
    </a>

</aside>

<!-- Konten utama -->
<main class="main">

    <div class="topbar">

        <header class="header">
            <h1>Perpustakaan</h1>
            <p>Kelola dan rawat koleksi bacaan AKSARALITA.</p>
        </header>

        <!-- Menu akun -->
        <div class="profile-menu">

            <button type="button" class="moon-btn" onclick="bukaMenu()">
                <i class="fa-solid fa-moon"></i>
            </button>

            <div class="dropdown" id="menuProfil">

                <a href="pengaturan.php">
                    <i class="fa-solid fa-user-gear"></i>
                    Pengaturan Akun
                </a>

                <a href="password.php">
                    <i class="fa-solid fa-key"></i>
                    Ubah Password
                </a>

                <a href="../logout.php"
                   onclick="return confirm('Yakin ingin keluar dari AKSARALITA?')">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Keluar
                </a>

            </div>

        </div>

    </div>

    <!-- Statistik -->
    <section class="summary">
        <p>Total Koleksi Buku</p>
        <h2><?php echo aman($totalBuku); ?></h2>
    </section>

    <!-- Pesan berhasil -->
    <?php if (isset($_GET['pesan'])) { ?>

        <div class="pesan success">

            <?php
            if ($_GET['pesan'] == "tambah") {
                echo "Buku berhasil ditambahkan.";
            } elseif ($_GET['pesan'] == "update") {
                echo "Data buku berhasil diperbarui.";
            } elseif ($_GET['pesan'] == "hapus") {
                echo "Buku berhasil dihapus.";
            }
            ?>

        </div>

    <?php } ?>

    <!-- Pesan kesalahan -->
    <?php if ($pesan != "") { ?>

        <div class="pesan <?php echo aman($status); ?>">
            <?php echo aman($pesan); ?>
        </div>

    <?php } ?>

    <!-- Form buku -->
    <section class="card">

        <h3>
            <?php echo $edit ? "Edit Buku" : "Tambah Buku"; ?>
        </h3>

        <form method="POST" enctype="multipart/form-data">

            <input type="hidden" name="token"
                   value="<?php echo aman($token); ?>">

            <?php if ($edit) { ?>

                <input type="hidden" name="id"
                       value="<?php echo aman($idEdit); ?>">

            <?php } ?>

            <div class="form-group">

                <label>Judul Buku</label>

                <input type="text"
                       name="judul"
                       maxlength="150"
                       value="<?php echo aman($judulEdit); ?>"
                       placeholder="Masukkan judul buku"
                       required>

            </div>

            <div class="form-group">

                <label>Penulis</label>

                <input type="text"
                       name="penulis"
                       maxlength="100"
                       value="<?php echo aman($penulisEdit); ?>"
                       placeholder="Masukkan nama penulis"
                       required>

            </div>

            <div class="form-group">

                <label>Kategori</label>

                <select name="kategori" required>

                    <option value="">Pilih kategori buku</option>

                    <?php foreach ($kategoriPilihan as $pilihan) { ?>

                        <option value="<?php echo aman($pilihan); ?>"
                            <?php echo ($kategoriEdit == $pilihan) ? "selected" : ""; ?>>

                            <?php echo aman($pilihan); ?>

                        </option>

                    <?php } ?>

                </select>

            </div>

            <div class="form-group">

                <label>Deskripsi Buku</label>

                <textarea name="deskripsi"
                          placeholder="Tuliskan deskripsi singkat buku"><?php echo aman($deskripsiEdit); ?></textarea>

            </div>

            <div class="form-group">

                <label>Cover Buku</label>

                <input type="file"
                       name="cover"
                       accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">

                <p class="catatan">
                    Format JPG, PNG, atau WEBP. Maksimal 5 MB.
                </p>

                <?php if ($edit && !empty($coverEdit)) { ?>

                    <p class="catatan">Cover saat ini:</p>

                    <img src="../uploads/cover/<?php echo rawurlencode(basename($coverEdit)); ?>"
                         class="cover-mini"
                         alt="Cover buku">

                <?php } ?>

            </div>

            <div class="form-group">

                <label>File PDF (Opsional)</label>

                <input type="file"
                       name="file_pdf"
                       accept=".pdf,application/pdf">

                <p class="catatan">
                    Format PDF, maksimal 50 MB.
                </p>

                <?php if ($edit && !empty($pdfEdit)) { ?>

                    <p class="catatan">
                        PDF saat ini:
                        <a href="../uploads/buku/<?php echo rawurlencode(basename($pdfEdit)); ?>"
                           target="_blank">
                            Lihat PDF
                        </a>
                    </p>

                <?php } ?>

            </div>

            <?php if ($edit) { ?>

                <button type="submit" name="update" class="btn">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Perubahan
                </button>

                <a href="buku.php" class="btn btn-cancel">
                    Batal
                </a>

            <?php } else { ?>

                <button type="submit" name="simpan" class="btn">
                    <i class="fa-solid fa-plus"></i>
                    Tambah Buku
                </button>

            <?php } ?>

        </form>

    </section>

    <!-- Daftar buku -->
    <section class="card">

        <h3>Daftar Koleksi Buku</h3>

        <!-- Pencarian -->
        <form method="GET" class="search">

            <input type="text"
                   name="cari"
                   placeholder="Cari judul, penulis, atau kategori..."
                   value="<?php echo aman($cari); ?>">

            <button type="submit" class="btn">
                <i class="fa-solid fa-magnifying-glass"></i>
                Cari
            </button>

            <a href="buku.php" class="btn btn-cancel">
                Reset
            </a>

        </form>

        <div class="table-wrap">

            <table>

                <tr>
                    <th>No.</th>
                    <th>Cover</th>
                    <th>Judul</th>
                    <th>Penulis</th>
                    <th>Kategori</th>
                    <th>PDF</th>
                    <th>Aksi</th>
                </tr>

                <?php if (mysqli_num_rows($hasil) > 0) { ?>

                    <?php $no = 1; ?>

                    <?php while ($data = mysqli_fetch_assoc($hasil)) { ?>

                        <tr>

                            <td><?php echo $no++; ?></td>

                            <td>

                                <?php if (!empty($data['cover'])) { ?>

                                    <img class="cover-mini"
                                         src="../uploads/cover/<?php echo rawurlencode(basename($data['cover'])); ?>"
                                         alt="Cover buku">

                                <?php } else { ?>

                                    <div class="no-cover">
                                        <i class="fa-solid fa-book"></i>
                                    </div>

                                <?php } ?>

                            </td>

                            <td><?php echo aman($data['judul']); ?></td>

                            <td><?php echo aman($data['penulis']); ?></td>

                            <td><?php echo aman($data['kategori'] ?? "-"); ?></td>

                            <td>

                                <?php if (!empty($data['file_pdf'])) { ?>

                                    <a class="btn btn-pdf"
                                       href="../uploads/buku/<?php echo rawurlencode(basename($data['file_pdf'])); ?>"
                                       target="_blank">

                                        <i class="fa-solid fa-file-pdf"></i>
                                        Lihat PDF

                                    </a>

                                <?php } else { ?>

                                    <span class="catatan">Belum tersedia</span>

                                <?php } ?>

                            </td>

                            <td>

                                <div class="aksi">

                                    <a href="buku.php?edit=<?php echo (int) $data['id']; ?>"
                                       class="btn">

                                        <i class="fa-solid fa-pen"></i>
                                        Edit

                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus buku ini?')">

                                        <input type="hidden"
                                               name="token"
                                               value="<?php echo aman($token); ?>">

                                        <input type="hidden"
                                               name="id"
                                               value="<?php echo (int) $data['id']; ?>">

                                        <button type="submit"
                                                name="hapus"
                                                class="btn btn-delete">

                                            <i class="fa-solid fa-trash"></i>
                                            Hapus

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="7" class="empty">
                            Belum ada buku yang tersedia.
                        </td>
                    </tr>

                <?php } ?>

            </table>

        </div>

    </section>

</main>

<script>
// Membuka dan menutup menu akun
function bukaMenu() {
    document.getElementById("menuProfil").classList.toggle("show");
}

// Menutup menu jika pengguna mengeklik area luar
document.addEventListener("click", function(event) {

    const menu = document.getElementById("menuProfil");
    const tombol = document.querySelector(".moon-btn");

    if (!menu.contains(event.target) && !tombol.contains(event.target)) {
        menu.classList.remove("show");
    }

});
</script>

</body>
</html>
