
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

// Menyiapkan pesan
$pesan = "";

// Fungsi mengamankan tampilan
function aman($data) {
    return htmlspecialchars($data ?? "", ENT_QUOTES, "UTF-8");
}

// Daftar kategori dan status
$kategoriList = [
    "Bahasa Inggris",
    "Bahasa Arab",
    "Bahasa Mandarin",
    "Perkuliahan",
    "Keterampilan",
    "Pengetahuan Umum",
    "Lainnya"
];

$daftarStatus = [
    "Belum selesai",
    "Sedang berlangsung",
    "Selesai"
];

// Nilai awal form
$edit = false;
$idEdit = "";
$userEdit = "";
$namaEdit = "";
$kategoriEdit = "";
$materiEdit = "";
$targetEdit = "";
$catatanEdit = "";
$progresEdit = 0;
$statusEdit = "Belum selesai";

// Mengambil daftar pengunjung
$pengunjung = mysqli_query($conn,
    "SELECT id, user FROM users
     WHERE role = 'pengunjung'
     ORDER BY user ASC"
);

// Memproses form
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Memeriksa token keamanan
    if (
        !isset($_POST['token']) ||
        !hash_equals($_SESSION['token'], $_POST['token'])
    ) {
        die("Permintaan tidak valid.");
    }

    // Proses hapus aktivitas
    if (isset($_POST['hapus'])) {

        $id = (int) $_POST['id'];

        $query = mysqli_prepare($conn,
            "DELETE FROM aktivitas_belajar WHERE id = ?"
        );

        mysqli_stmt_bind_param($query, "i", $id);

        if (mysqli_stmt_execute($query)) {
            header("Location: aktivitas.php?pesan=hapus");
            exit;
        } else {
            $pesan = "Aktivitas gagal dihapus.";
        }

        mysqli_stmt_close($query);
    }

    // Proses tambah dan update
    elseif (isset($_POST['simpan']) || isset($_POST['update'])) {

        // Mengambil input
        $user_id = (int) $_POST['user_id'];
        $nama = trim($_POST['nama_aktivitas']);
        $kategori = trim($_POST['kategori']);
        $materi = trim($_POST['materi']);
        $target = trim($_POST['target']);
        $catatan = trim($_POST['catatan']);
        $progres = (int) $_POST['progres'];
        $status = $_POST['status'];

        // Menyimpan kembali input
        $userEdit = $user_id;
        $namaEdit = $nama;
        $kategoriEdit = $kategori;
        $materiEdit = $materi;
        $targetEdit = $target;
        $catatanEdit = $catatan;
        $progresEdit = $progres;
        $statusEdit = $status;

        // Mempertahankan mode edit jika sedang mengedit
        if (isset($_POST['update'])) {
            $edit = true;
            $idEdit = (int) $_POST['id'];
        }

        // Memeriksa akun pengunjung
        $cekUser = mysqli_prepare($conn,
            "SELECT id FROM users
             WHERE id = ? AND role = 'pengunjung'"
        );

        mysqli_stmt_bind_param($cekUser, "i", $user_id);
        mysqli_stmt_execute($cekUser);

        $hasilUser = mysqli_stmt_get_result($cekUser);
        $userValid = mysqli_num_rows($hasilUser) > 0;

        mysqli_stmt_close($cekUser);

        // Validasi input
        if (
            !$userValid ||
            $nama == "" ||
            !in_array($kategori, $kategoriList) ||
            $progres < 0 ||
            $progres > 100 ||
            !in_array($status, $daftarStatus)
        ) {
            $pesan = "Periksa kembali data aktivitas yang dimasukkan.";
        }

        // Menambahkan aktivitas
        elseif (isset($_POST['simpan'])) {

            $query = mysqli_prepare($conn,
                "INSERT INTO aktivitas_belajar
                (user_id, nama_aktivitas, kategori, materi, target,
                 catatan, progres, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $query,
                "isssssis",
                $user_id,
                $nama,
                $kategori,
                $materi,
                $target,
                $catatan,
                $progres,
                $status
            );

            if (mysqli_stmt_execute($query)) {
                header("Location: aktivitas.php?pesan=tambah");
                exit;
            } else {
                $pesan = "Aktivitas gagal disimpan.";
            }

            mysqli_stmt_close($query);
        }

        // Memperbarui aktivitas
        elseif (isset($_POST['update'])) {

            $id = (int) $_POST['id'];

            $query = mysqli_prepare($conn,
                "UPDATE aktivitas_belajar
                 SET user_id = ?,
                     nama_aktivitas = ?,
                     kategori = ?,
                     materi = ?,
                     target = ?,
                     catatan = ?,
                     progres = ?,
                     status = ?
                 WHERE id = ?"
            );

            mysqli_stmt_bind_param(
                $query,
                "isssssisi",
                $user_id,
                $nama,
                $kategori,
                $materi,
                $target,
                $catatan,
                $progres,
                $status,
                $id
            );

            if (mysqli_stmt_execute($query)) {
                header("Location: aktivitas.php?pesan=update");
                exit;
            } else {
                $pesan = "Aktivitas gagal diperbarui.";
            }

            mysqli_stmt_close($query);
        }
    }
}

// Mengambil data untuk diedit
if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $queryEdit = mysqli_prepare($conn,
        "SELECT * FROM aktivitas_belajar WHERE id = ?"
    );

    mysqli_stmt_bind_param($queryEdit, "i", $id);
    mysqli_stmt_execute($queryEdit);

    $hasilEdit = mysqli_stmt_get_result($queryEdit);
    $dataEdit = mysqli_fetch_assoc($hasilEdit);

    if ($dataEdit) {
        $edit = true;
        $idEdit = $dataEdit['id'];
        $userEdit = $dataEdit['user_id'];
        $namaEdit = $dataEdit['nama_aktivitas'];
        $kategoriEdit = $dataEdit['kategori'];
        $materiEdit = $dataEdit['materi'];
        $targetEdit = $dataEdit['target'];
        $catatanEdit = $dataEdit['catatan'];
        $progresEdit = $dataEdit['progres'];
        $statusEdit = $dataEdit['status'];
    }

    mysqli_stmt_close($queryEdit);
}

// Pencarian aktivitas
$cari = isset($_GET['cari']) ? trim($_GET['cari']) : "";

if ($cari != "") {

    $kata = "%" . $cari . "%";

    $query = mysqli_prepare($conn,
        "SELECT a.*, u.user AS username
         FROM aktivitas_belajar a
         JOIN users u ON a.user_id = u.id
         WHERE u.user LIKE ?
         OR a.nama_aktivitas LIKE ?
         OR a.kategori LIKE ?
         OR a.materi LIKE ?
         ORDER BY a.id DESC"
    );

    mysqli_stmt_bind_param(
        $query,
        "ssss",
        $kata,
        $kata,
        $kata,
        $kata
    );

} else {

    $query = mysqli_prepare($conn,
        "SELECT a.*, u.user AS username
         FROM aktivitas_belajar a
         JOIN users u ON a.user_id = u.id
         ORDER BY a.id DESC"
    );
}

mysqli_stmt_execute($query);
$hasil = mysqli_stmt_get_result($query);

// Menghitung jumlah aktivitas pengunjung
$jumlah = mysqli_query($conn,
    "SELECT COUNT(*) AS total
     FROM aktivitas_belajar a
     JOIN users u ON a.user_id = u.id
     WHERE u.role = 'pengunjung'"
);

$dataJumlah = mysqli_fetch_assoc($jumlah);
$totalAktivitas = $dataJumlah['total'] ?? 0;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Aktivitas Belajar | AKSARALITA</title>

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
            width: 43px;
            height: 43px;
            border-radius: 50%;
            border: 1px solid #E8D8D0;
            background: #FFF8EF;
            color: #A77C7E;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            cursor: pointer;
            box-shadow: 0 4px 12px rgba(89, 66, 56, .08);
        }

        .account-button:hover,
        .account-button.active {
            background: #F1E1DC;
        }

        .account-dropdown {
            display: none;
            position: absolute;
            top: 52px;
            right: 0;
            width: 190px;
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

        /* Kartu */
        .summary,
        .card {
            background: rgba(255, 252, 247, .94);
            border: 1px solid rgba(255, 255, 255, .9);
            border-radius: 18px;
            margin-bottom: 22px;
            box-shadow: 0 7px 22px rgba(89, 66, 56, .08);
        }

        .summary {
            padding: 21px 24px;
        }

        .summary-content {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .summary-icon {
            width: 46px;
            height: 46px;
            min-width: 46px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #F1E1DC;
            color: #A77C7E;
            border-radius: 50%;
            font-size: 19px;
        }

        .summary p {
            color: #927D6B;
            font-size: 12px;
        }

        .summary h2 {
            font-family: 'Cormorant Garamond', serif;
            color: #594238;
            font-size: 29px;
            font-weight: 600;
            margin-top: 2px;
        }

        .card {
            padding: 23px;
        }

        .card h3 {
            font-family: 'Lora', serif;
            font-size: 19px;
            color: #594238;
            margin-bottom: 18px;
        }

        /* Form */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 18px;
        }

        .form-group {
            margin-bottom: 17px;
            min-width: 0;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            font-size: 13px;
            margin-bottom: 8px;
            color: #594238;
        }

        input,
        textarea,
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #E6D4C3;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            color: #594238;
            outline: none;
            background: #FFFCF7;
        }

        input:focus,
        textarea:focus,
        select:focus {
            border-color: #B58DAA;
            box-shadow: 0 0 0 3px rgba(181, 141, 170, .12);
        }

        textarea {
            min-height: 85px;
            resize: vertical;
        }

        /* Tombol */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            border: none;
            padding: 11px 17px;
            background: #A77D7D;
            color: white;
            border-radius: 8px;
            cursor: pointer;
            font-family: inherit;
            font-size: 12px;
            text-decoration: none;
            transition: .3s;
        }

        .btn:hover {
            background: #805E5C;
        }

        .btn-delete {
            background: #B96E6E;
        }

        .btn-delete:hover {
            background: #994F4F;
        }

        .btn-cancel {
            background: #A89A91;
        }

        .btn-cancel:hover {
            background: #81736B;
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
            padding: 14px 10px;
            text-align: left;
            border-bottom: 1px solid #F0E8E3;
            vertical-align: middle;
        }

        th {
            color: #9A7774;
            font-weight: 700;
        }

        td {
            color: #594238;
        }

        tr:hover td {
            background: rgba(241, 225, 220, .18);
        }

        .aksi {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .aksi form {
            margin: 0;
        }

        .progress {
            color: #805E5C;
            font-weight: 700;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            background: #F1E1DC;
            color: #805E5C;
            font-size: 11px;
            white-space: nowrap;
        }

        .pesan {
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .success {
            background: #E5F2E8;
            color: #426B4B;
        }

        .error {
            background: #F8E5E5;
            color: #A34D4D;
        }

        .empty {
            text-align: center;
            color: #99847B;
            padding: 25px;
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
            .main {
                padding: 25px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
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

            .card {
                padding: 18px;
            }

            .search {
                flex-wrap: wrap;
            }

            .search input {
                flex-basis: 100%;
            }

            .summary {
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

    <a href="aktivitas.php" class="active">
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

    <!-- Header -->
    <header class="header">

        <div>
            <h1>Aktivitas Belajar</h1>
            <p>Pantau dan kelola kegiatan belajar pengunjung AKSARALITA.</p>
        </div>

        <!-- Menu Akun -->
        <div class="account-menu">

            <button type="button"
                    class="account-button"
                    id="accountButton"
                    title="Menu Akun"
                    aria-label="Buka menu akun"
                    aria-expanded="false">

                <i class="fa-solid fa-moon"></i>

            </button>

            <div class="account-dropdown" id="accountDropdown">

                <a href="pengaturan.php">
                    <i class="fa-solid fa-user-gear"></i>
                    Pengaturan Akun
                </a>

                <a href="pengaturan.php">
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

    <!-- Statistik -->
    <section class="summary">

        <div class="summary-content">

            <div class="summary-icon">
                <i class="fa-solid fa-book-reader"></i>
            </div>

            <div>
                <p>Total Aktivitas Belajar</p>
                <h2><?php echo aman($totalAktivitas); ?></h2>
            </div>

        </div>

    </section>

    <!-- Pesan berhasil -->
    <?php if (isset($_GET['pesan'])) { ?>

        <div class="pesan success">

            <?php
            if ($_GET['pesan'] == "tambah") {
                echo "Aktivitas berhasil ditambahkan.";
            } elseif ($_GET['pesan'] == "update") {
                echo "Aktivitas berhasil diperbarui.";
            } elseif ($_GET['pesan'] == "hapus") {
                echo "Aktivitas berhasil dihapus.";
            }
            ?>

        </div>

    <?php } ?>

    <!-- Pesan kesalahan -->
    <?php if ($pesan != "") { ?>

        <div class="pesan error">
            <?php echo aman($pesan); ?>
        </div>

    <?php } ?>

    <!-- Form aktivitas -->
    <section class="card">

        <h3>
            <i class="fa-solid fa-pen-to-square"></i>
            <?php echo $edit ? " Edit Aktivitas" : " Tambah Aktivitas"; ?>
        </h3>

        <form method="POST">

            <input type="hidden" name="token"
                   value="<?php echo aman($_SESSION['token']); ?>">

            <?php if ($edit) { ?>

                <input type="hidden" name="id"
                       value="<?php echo aman($idEdit); ?>">

            <?php } ?>

            <div class="form-grid">

                <div class="form-group full">

                    <label>Nama Pengunjung</label>

                    <select name="user_id" required>

                        <option value="">Pilih pengunjung</option>

                        <?php
                        mysqli_data_seek($pengunjung, 0);
                        while ($user = mysqli_fetch_assoc($pengunjung)) {
                        ?>

                            <option value="<?php echo aman($user['id']); ?>"
                                <?php echo ($userEdit == $user['id']) ? "selected" : ""; ?>>

                                <?php echo aman($user['user']); ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>

                <div class="form-group">

                    <label>Nama Aktivitas</label>

                    <input type="text"
                           name="nama_aktivitas"
                           placeholder="Contoh: Belajar Bahasa Inggris"
                           value="<?php echo aman($namaEdit); ?>"
                           required>

                </div>

                <div class="form-group">

                    <label>Kategori</label>

                    <select name="kategori" required>

                        <option value="">Pilih kategori</option>

                        <?php foreach ($kategoriList as $kategori) { ?>

                            <option value="<?php echo aman($kategori); ?>"
                                <?php echo ($kategoriEdit == $kategori) ? "selected" : ""; ?>>

                                <?php echo aman($kategori); ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>

                <div class="form-group full">

                    <label>Materi</label>

                    <input type="text"
                           name="materi"
                           placeholder="Materi yang dipelajari"
                           value="<?php echo aman($materiEdit); ?>">

                </div>

                <div class="form-group">

                    <label>Target Belajar</label>

                    <textarea name="target"
                              placeholder="Tuliskan target belajar"><?php echo aman($targetEdit); ?></textarea>

                </div>

                <div class="form-group">

                    <label>Catatan</label>

                    <textarea name="catatan"
                              placeholder="Catatan tambahan"><?php echo aman($catatanEdit); ?></textarea>

                </div>

                <div class="form-group">

                    <label>Progres (%)</label>

                    <input type="number"
                           name="progres"
                           min="0"
                           max="100"
                           value="<?php echo aman($progresEdit); ?>"
                           required>

                </div>

                <div class="form-group">

                    <label>Status</label>

                    <select name="status" required>

                        <?php foreach ($daftarStatus as $status) { ?>

                            <option value="<?php echo aman($status); ?>"
                                <?php echo ($statusEdit == $status) ? "selected" : ""; ?>>

                                <?php echo aman($status); ?>

                            </option>

                        <?php } ?>

                    </select>

                </div>

            </div>

            <?php if ($edit) { ?>

                <button type="submit" name="update" class="btn">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Perubahan
                </button>

                <a href="aktivitas.php" class="btn btn-cancel">
                    <i class="fa-solid fa-xmark"></i>
                    Batal
                </a>

            <?php } else { ?>

                <button type="submit" name="simpan" class="btn">
                    <i class="fa-solid fa-plus"></i>
                    Tambah Aktivitas
                </button>

            <?php } ?>

        </form>

    </section>

    <!-- Daftar aktivitas -->
    <section class="card">

        <h3>
            <i class="fa-solid fa-list"></i>
            Daftar Aktivitas Pengunjung
        </h3>

        <!-- Form pencarian -->
        <form method="GET" class="search">

            <input type="text"
                   name="cari"
                   placeholder="Cari nama pengunjung, aktivitas, atau materi..."
                   value="<?php echo aman($cari); ?>">

            <button type="submit" class="btn">
                <i class="fa-solid fa-magnifying-glass"></i>
                Cari
            </button>

            <a href="aktivitas.php" class="btn btn-cancel">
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
                        <th>Aktivitas</th>
                        <th>Kategori</th>
                        <th>Materi</th>
                        <th>Progres</th>
                        <th>Status</th>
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
                                    <?php echo aman($data['username']); ?>
                                </td>

                                <td>
                                    <?php echo aman($data['nama_aktivitas']); ?>
                                </td>

                                <td>
                                    <?php echo aman($data['kategori']); ?>
                                </td>

                                <td>
                                    <?php echo aman($data['materi']); ?>
                                </td>

                                <td class="progress">
                                    <?php echo aman($data['progres']); ?>%
                                </td>

                                <td>
                                    <span class="status">
                                        <?php echo aman($data['status']); ?>
                                    </span>
                                </td>

                                <td>

                                    <div class="aksi">

                                        <a href="aktivitas.php?edit=<?php echo (int) $data['id']; ?>"
                                           class="btn">

                                            <i class="fa-solid fa-pen"></i>
                                            Edit

                                        </a>

                                        <form method="POST"
                                              onsubmit="return confirm('Yakin ingin menghapus aktivitas ini?')">

                                            <input type="hidden"
                                                   name="token"
                                                   value="<?php echo aman($_SESSION['token']); ?>">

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
                            <td colspan="8" class="empty">
                                <i class="fa-solid fa-book-open"></i>
                                <br><br>
                                Belum ada aktivitas belajar yang tersedia.
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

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

// Membuka dan menutup menu akun
accountButton.addEventListener('click', function() {

    accountDropdown.classList.toggle('show');

    const terbuka = accountDropdown.classList.contains('show');

    accountButton.classList.toggle('active', terbuka);
    accountButton.setAttribute('aria-expanded', terbuka);

});

// Menutup menu saat klik di luar
document.addEventListener('click', function(event) {

    if (!event.target.closest('.account-menu')) {

        accountDropdown.classList.remove('show');
        accountButton.classList.remove('active');
        accountButton.setAttribute('aria-expanded', 'false');

    }

});
</script>

</body>
</html>
