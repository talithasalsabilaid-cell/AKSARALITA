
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

// Mengambil ID admin
$id = (int) $_SESSION['id'];

// Menyiapkan folder foto
$folderFoto = __DIR__ . "/../uploads/profil/";

// Membuat folder jika belum tersedia
if (!is_dir($folderFoto)) {
    mkdir($folderFoto, 0755, true);
}

// Membuat token keamanan
if (!isset($_SESSION['profile_token'])) {
    $_SESSION['profile_token'] = bin2hex(random_bytes(32));
}

// Menyiapkan pesan
$pesan = "";
$status = "";

// Mengambil data profil admin
$query = mysqli_prepare(
    $conn,
    "SELECT user, nama_lengkap, bio, foto
     FROM users
     WHERE id = ? AND role = 'admin'"
);

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$hasil = mysqli_stmt_get_result($query);
$profil = mysqli_fetch_assoc($hasil);

mysqli_stmt_close($query);

// Memeriksa data admin
if (!$profil) {
    die("Data profil tidak ditemukan.");
}

// Menyiapkan data profil
$username = $profil['user'];
$nama = $profil['nama_lengkap'] ?? "";
$bio = $profil['bio'] ?? "";
$foto = $profil['foto'] ?? "";

// Memproses penyimpanan profil
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Memeriksa token keamanan
    if (
        !isset($_POST['token']) ||
        !hash_equals($_SESSION['profile_token'], $_POST['token'])
    ) {
        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $status = "error";

    } else {

        // Mengambil input
        $nama = trim($_POST['nama_lengkap'] ?? "");
        $bio = trim($_POST['bio'] ?? "");

        // Memeriksa nama dan bio
        if ($nama == "") {

            $pesan = "Nama lengkap wajib diisi.";
            $status = "error";

        } elseif (strlen($nama) > 100) {

            $pesan = "Nama lengkap maksimal 100 karakter.";
            $status = "error";

        } elseif (strlen($bio) > 1000) {

            $pesan = "Deskripsi profil maksimal 1000 karakter.";
            $status = "error";

        } else {

            // Mempertahankan foto lama
            $fotoLama = $foto;
            $fotoBaru = $foto;
            $uploadBerhasil = true;
            $fileFotoBaru = "";

            // Memeriksa apakah ada foto yang diunggah
            if (
                isset($_FILES['foto']) &&
                $_FILES['foto']['error'] != UPLOAD_ERR_NO_FILE
            ) {

                if ($_FILES['foto']['error'] != UPLOAD_ERR_OK) {

                    $pesan = "Foto gagal diunggah.";
                    $status = "error";
                    $uploadBerhasil = false;

                } elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024) {

                    $pesan = "Ukuran foto maksimal 2 MB.";
                    $status = "error";
                    $uploadBerhasil = false;

                } else {

                    // Memeriksa jenis file
                    $fileTmp = $_FILES['foto']['tmp_name'];

                    $finfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mime = finfo_file($finfo, $fileTmp);
                    finfo_close($finfo);

                    $jenisFoto = [
                        "image/jpeg" => "jpg",
                        "image/png" => "png",
                        "image/webp" => "webp"
                    ];

                    // Memeriksa apakah file benar-benar gambar
                    if (
                        !isset($jenisFoto[$mime]) ||
                        getimagesize($fileTmp) === false
                    ) {

                        $pesan = "Format foto harus JPG, PNG, atau WEBP.";
                        $status = "error";
                        $uploadBerhasil = false;

                    } else {

                        // Membuat nama file acak
                        $ekstensi = $jenisFoto[$mime];
                        $namaFile = bin2hex(random_bytes(16)) . "." . $ekstensi;

                        // Menyimpan foto ke folder profil
                        if (
                            move_uploaded_file(
                                $fileTmp,
                                $folderFoto . $namaFile
                            )
                        ) {

                            // Menyimpan alamat foto relatif
                            $fotoBaru = "uploads/profil/" . $namaFile;
                            $fileFotoBaru = $folderFoto . $namaFile;

                        } else {

                            $pesan = "Foto gagal disimpan ke folder profil.";
                            $status = "error";
                            $uploadBerhasil = false;

                        }
                    }
                }
            }

            // Menyimpan data profil ke database
            if ($uploadBerhasil) {

                $queryUpdate = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET nama_lengkap = ?, bio = ?, foto = ?
                     WHERE id = ? AND role = 'admin'"
                );

                mysqli_stmt_bind_param(
                    $queryUpdate,
                    "sssi",
                    $nama,
                    $bio,
                    $fotoBaru,
                    $id
                );

                if (mysqli_stmt_execute($queryUpdate)) {

                    // Menghapus foto lama jika foto diganti
                    if ($fotoBaru != $fotoLama && $fotoLama != "") {

                        // Mendukung format nama file lama
                        $namaFotoLama = basename($fotoLama);

                        $lokasiFotoLama = $folderFoto . $namaFotoLama;

                        if (is_file($lokasiFotoLama)) {
                            unlink($lokasiFotoLama);
                        }
                    }

                    // Memperbarui data foto
                    $foto = $fotoBaru;

                    $pesan = "Profil berhasil diperbarui.";
                    $status = "success";

                    // Memperbarui token keamanan
                    $_SESSION['profile_token'] = bin2hex(random_bytes(32));

                } else {

                    $pesan = "Profil gagal diperbarui. Silakan coba kembali.";
                    $status = "error";

                    // Menghapus foto baru jika database gagal diperbarui
                    if ($fileFotoBaru != "" && is_file($fileFotoBaru)) {
                        unlink($fileFotoBaru);
                    }
                }

                mysqli_stmt_close($queryUpdate);
            }
        }
    }
}

// Menyiapkan tampilan foto profil
$fotoTampil = "";

// Mengambil nama file dari format lama maupun baru
if ($foto != "") {

    $namaFoto = basename($foto);
    $lokasiFoto = $folderFoto . $namaFoto;

    if (is_file($lokasiFoto)) {
        $fotoTampil = "../uploads/profil/" . rawurlencode($namaFoto);
    }
}

// Menyiapkan nama tampilan
$namaTampilan = $nama != "" ? $nama : $username;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Pengaturan Akun | AKSARALITA</title>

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
            background: #F7EFE3;
            color: #59483C;
        }

        h1, h2, h3, h4 {
            font-family: 'Lora', serif;
            color: #594238;
        }

        /* Sidebar */
        .sidebar {
            width: 245px;
            height: 100vh;
            background: #594238;
            position: fixed;
            top: 0;
            left: 0;
            padding: 25px 12px;
            color: #FFF8EF;
            overflow-y: auto;
            z-index: 100;
        }

        .brand {
            text-align: center;
            padding: 5px 0 24px;
            margin-bottom: 24px;
            border-bottom: 1px solid #806858;
        }

        .brand h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 32px;
            font-weight: 700;
            color: #FFF8EF;
            letter-spacing: 1px;
        }

        .brand p {
            font-size: 10px;
            color: #D8C3BB;
            letter-spacing: 2px;
            margin-top: 3px;
        }

        .menu-title {
            font-size: 10px;
            color: #C4AAA0;
            margin: 22px 13px 10px;
            letter-spacing: 1.5px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: #F5EBDD;
            padding: 12px 14px;
            border-radius: 9px;
            margin-bottom: 5px;
            font-size: 13px;
            transition: .3s;
        }

        .sidebar a i {
            width: 20px;
            text-align: center;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #806858;
            color: white;
        }

        /* Konten utama */
        .main {
            margin-left: 245px;
            min-height: 100vh;
            padding: 28px 30px;
            background:
                linear-gradient(
                    rgba(250, 245, 236, .88),
                    rgba(250, 245, 236, .92)
                ),
                url('../assets/images/login.png') center/cover fixed;
        }

        /* Header */
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 25px;
        }

        .header h1 {
            font-family: 'Lora', serif;
            font-size: 27px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .header p {
            color: #927D6B;
            font-size: 14px;
        }

        /* Menu akun */
        .account-menu {
            position: relative;
            flex-shrink: 0;
        }

        .account-button {
            width: 48px;
            height: 48px;
            border: 2px solid #E8D8C8;
            border-radius: 50%;
            background: #EFE2D2;
            color: #594238;
            font-size: 20px;
            cursor: pointer;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            transition: .3s;
        }

        .account-button:hover {
            border-color: #A88A75;
            transform: translateY(-2px);
        }

        .account-button img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .dropdown {
            display: none;
            position: absolute;
            right: 0;
            top: 58px;
            width: 225px;
            background: #FFFCF7;
            border: 1px solid #E8D9C7;
            border-radius: 13px;
            box-shadow: 0 10px 28px rgba(65, 45, 35, .16);
            padding: 9px;
            z-index: 200;
        }

        .dropdown.show {
            display: block;
        }

        .dropdown-info {
            padding: 10px 12px;
            border-bottom: 1px solid #EFE5D9;
            margin-bottom: 6px;
        }

        .dropdown-info strong {
            display: block;
            color: #594238;
            font-size: 14px;
        }

        .dropdown-info small {
            color: #A18A75;
            font-size: 11px;
        }

        .dropdown a {
            display: flex;
            align-items: center;
            gap: 11px;
            text-decoration: none;
            color: #654C3B;
            padding: 11px 12px;
            font-size: 13px;
            border-radius: 8px;
            transition: .2s;
        }

        .dropdown a:hover {
            background: #F2E8DC;
        }

        .dropdown a i {
            width: 19px;
            text-align: center;
        }

        .dropdown .logout-link {
            color: #A45F56;
        }

        /* Kartu profil */
        .profile-card {
            width: 100%;
            background: rgba(255, 252, 247, .94);
            border: 1px solid rgba(255, 255, 255, .9);
            border-radius: 19px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(89, 66, 56, .09);
            margin-bottom: 24px;
            backdrop-filter: blur(12px);
        }

        /* Banner profil */
        .profile-banner {
            height: 150px;
            background: linear-gradient(
                120deg,
                #594238,
                #806858,
                #A88A75
            );
            position: relative;
            overflow: hidden;
        }

        .profile-banner::before {
            content: "";
            position: absolute;
            width: 250px;
            height: 250px;
            border: 1px solid rgba(255, 255, 255, .15);
            border-radius: 50%;
            right: -55px;
            top: -115px;
        }

        .profile-banner::after {
            content: "";
            position: absolute;
            width: 150px;
            height: 150px;
            border: 1px solid rgba(255, 255, 255, .12);
            border-radius: 50%;
            right: 100px;
            bottom: -110px;
        }

        .profile-content {
            padding: 0 29px 28px;
        }

        /* Foto profil */
        .photo-frame {
            width: 118px;
            height: 118px;
            border-radius: 50%;
            border: 5px solid #FFFCF7;
            background: #EFE2D2;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: -59px;
            position: relative;
            z-index: 2;
            box-shadow: 0 4px 15px rgba(89, 66, 56, .12);
        }

        .photo-frame img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .photo-frame i {
            font-size: 46px;
            color: #806858;
        }

        .photo-info {
            margin-top: 12px;
        }

        .photo-info h2 {
            font-family: 'Lora', serif;
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .photo-info .username {
            color: #A18A75;
            font-size: 13px;
        }

        .photo-info .bio-preview {
            color: #927D6B;
            font-size: 13px;
            margin-top: 10px;
            line-height: 1.7;
            white-space: pre-line;
        }

        /* Kartu informasi profil */
        .form-card {
            width: 100%;
            background: rgba(255, 252, 247, .94);
            border: 1px solid rgba(255, 255, 255, .9);
            border-radius: 18px;
            padding: 27px;
            box-shadow: 0 7px 22px rgba(89, 66, 56, .08);
            backdrop-filter: blur(12px);
        }

        .section-title {
            font-family: 'Lora', serif;
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .section-info {
            color: #927D6B;
            font-size: 13px;
            margin-bottom: 25px;
            line-height: 1.7;
        }

        /* Pesan */
        .pesan {
            padding: 12px 15px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.6;
        }

        .success {
            background: #E9F2E7;
            color: #55734F;
            border: 1px solid #D5E6D1;
        }

        .error {
            background: #F8E9E5;
            color: #934B43;
            border: 1px solid #EED2CC;
        }

        /* Form */
        .form-group {
            margin-bottom: 21px;
        }

        .form-group label {
            display: block;
            color: #654C3B;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #E5D8C9;
            border-radius: 9px;
            font-family: 'Nunito Sans', sans-serif;
            font-size: 13px;
            color: #594238;
            background: #FFFCF7;
            outline: none;
            transition: .2s;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #A88A75;
            box-shadow: 0 0 0 3px rgba(168, 138, 117, .13);
        }

        .form-group input[readonly] {
            background: #F1E9DF;
            color: #927D6B;
            cursor: not-allowed;
        }

        .form-group input[type="file"] {
            padding: 9px;
            cursor: pointer;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
            line-height: 1.7;
        }

        .form-note {
            display: block;
            color: #A18A75;
            font-size: 11px;
            margin-top: 7px;
            line-height: 1.6;
        }

        /* Tombol simpan */
        .btn-save {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 12px 22px;
            background: #594238;
            color: #FFF8EF;
            border: none;
            border-radius: 9px;
            cursor: pointer;
            font-family: 'Nunito Sans', sans-serif;
            font-size: 13px;
            font-weight: 700;
            transition: .3s;
        }

        .btn-save:hover {
            background: #806858;
            color: #FFF8EF;
            transform: translateY(-2px);
        }

        /* Footer */
        .footer {
            text-align: center;
            color: #927D6B;
            font-size: 11px;
            padding: 20px 10px 5px;
        }

        /* Tampilan tablet dan HP */
        @media (max-width: 850px) {
            .sidebar {
                width: 210px;
            }

            .main {
                margin-left: 210px;
                padding: 23px 20px;
            }
        }

        @media (max-width: 600px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                padding: 18px 12px;
            }

            .brand {
                margin-bottom: 15px;
                padding-bottom: 15px;
            }

            .brand h2 {
                font-size: 28px;
            }

            .sidebar a {
                display: inline-flex;
                margin-right: 3px;
                padding: 10px;
                font-size: 11px;
            }

            .menu-title {
                margin-top: 14px;
            }

            .main {
                margin-left: 0;
                padding: 20px 14px;
            }

            .header {
                align-items: center;
                margin-bottom: 20px;
            }

            .header h1 {
                font-size: 23px;
            }

            .header p {
                font-size: 12px;
            }

            .account-button {
                width: 43px;
                height: 43px;
            }

            .profile-banner {
                height: 125px;
            }

            .profile-content {
                padding: 0 19px 23px;
            }

            .photo-frame {
                width: 100px;
                height: 100px;
                margin-top: -50px;
            }

            .photo-info h2 {
                font-size: 21px;
            }

            .form-card {
                padding: 20px;
            }

            .section-title {
                font-size: 18px;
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

    <a href="riwayat.php">
        <i class="fa-solid fa-clock-rotate-left"></i>
        Riwayat Login
    </a>

</aside>

<!-- Konten utama -->
<main class="main">

    <!-- Header -->
    <header class="header">

        <div>
            <h1>Pengaturan Akun</h1>
            <p>Kelola informasi profil dan identitas administrator AKSARALITA.</p>
        </div>

        <!-- Menu akun -->
        <div class="account-menu">

            <button
                type="button"
                class="account-button"
                id="accountButton"
                aria-label="Menu akun"
                aria-expanded="false"
            >

                <?php if ($fotoTampil != "") { ?>

                    <img
                        src="<?php echo htmlspecialchars($fotoTampil); ?>"
                        alt="Foto profil admin"
                    >

                <?php } else { ?>

                    <i class="fa-solid fa-user"></i>

                <?php } ?>

            </button>

            <div class="dropdown" id="accountDropdown">

                <div class="dropdown-info">
                    <strong><?php echo htmlspecialchars($username); ?></strong>
                    <small>Administrator AKSARALITA</small>
                </div>

                <a href="pengaturan.php">
                    <i class="fa-solid fa-user-gear"></i>
                    Pengaturan Akun
                </a>

                <a href="ubah_password.php">
                    <i class="fa-solid fa-lock"></i>
                    Ubah Password
                </a>

                <a
                    href="../logout.php"
                    class="logout-link"
                    onclick="return confirm('Yakin ingin keluar dari akun?')"
                >
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Keluar
                </a>

            </div>

        </div>

    </header>

    <!-- Kartu profil -->
    <section class="profile-card">

        <div class="profile-banner"></div>

        <div class="profile-content">

            <!-- Foto profil -->
            <div class="photo-frame">

                <?php if ($fotoTampil != "") { ?>

                    <img
                        src="<?php echo htmlspecialchars($fotoTampil); ?>"
                        alt="Foto profil admin"
                    >

                <?php } else { ?>

                    <i class="fa-solid fa-user"></i>

                <?php } ?>

            </div>

            <!-- Identitas profil -->
            <div class="photo-info">

                <h2>
                    <?php echo htmlspecialchars($namaTampilan); ?>
                </h2>

                <div class="username">
                    <i class="fa-solid fa-at"></i>
                    <?php echo htmlspecialchars($username); ?>
                </div>

                <p class="bio-preview">
                    <?php
                    echo $bio != ""
                        ? htmlspecialchars($bio)
                        : "Belum ada deskripsi tentang dirimu.";
                    ?>
                </p>

            </div>

        </div>

    </section>

    <!-- Form informasi profil -->
    <section class="form-card">

        <h3 class="section-title">
            Informasi Profil
        </h3>

        <p class="section-info">
            Perbarui informasi akunmu agar profil administrator AKSARALITA
            terlihat lebih personal.
        </p>

        <!-- Pesan -->
        <?php if ($pesan != "") { ?>

            <div class="pesan <?php echo $status; ?>">

                <?php if ($status == "success") { ?>

                    <i class="fa-solid fa-circle-check"></i>

                <?php } else { ?>

                    <i class="fa-solid fa-circle-exclamation"></i>

                <?php } ?>

                <?php echo htmlspecialchars($pesan); ?>

            </div>

        <?php } ?>

        <!-- Form profil -->
        <form
            method="POST"
            action="pengaturan.php"
            enctype="multipart/form-data"
        >

            <input
                type="hidden"
                name="token"
                value="<?php echo htmlspecialchars($_SESSION['profile_token']); ?>"
            >

            <!-- Foto profil -->
            <div class="form-group">

                <label for="foto">
                    Foto Profil
                </label>

                <input
                    type="file"
                    id="foto"
                    name="foto"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                >

                <small class="form-note">
                    Format JPG, PNG, atau WEBP. Ukuran maksimal 2 MB.
                </small>

            </div>

            <!-- Nama lengkap -->
            <div class="form-group">

                <label for="nama_lengkap">
                    Nama Lengkap
                </label>

                <input
                    type="text"
                    id="nama_lengkap"
                    name="nama_lengkap"
                    value="<?php echo htmlspecialchars($nama); ?>"
                    placeholder="Masukkan nama lengkap"
                    maxlength="100"
                    required
                >

            </div>

            <!-- Username -->
            <div class="form-group">

                <label for="username">
                    Username
                </label>

                <input
                    type="text"
                    id="username"
                    value="<?php echo htmlspecialchars($username); ?>"
                    readonly
                >

                <small class="form-note">
                    Username digunakan untuk login dan tidak dapat diubah melalui halaman ini.
                </small>

            </div>

            <!-- Tentang saya -->
            <div class="form-group">

                <label for="bio">
                    Tentang Saya
                </label>

                <textarea
                    id="bio"
                    name="bio"
                    maxlength="1000"
                    placeholder="Tuliskan sedikit tentang diri sendiri..."
                ><?php echo htmlspecialchars($bio); ?></textarea>

                <small class="form-note">
                    Maksimal 1000 karakter.
                </small>

            </div>

            <!-- Tombol simpan -->
            <button type="submit" name="simpan" class="btn-save">
                <i class="fa-solid fa-floppy-disk"></i>
                Simpan Perubahan
            </button>

        </form>

    </section>

    <!-- Footer -->
    <footer class="footer">
        © 2026 AKSARALITA · Your little space to grow.
    </footer>

</main>

<!-- JavaScript menu akun -->
<script>
    const accountButton = document.getElementById("accountButton");
    const accountDropdown = document.getElementById("accountDropdown");

    // Membuka dan menutup dropdown
    accountButton.addEventListener("click", function(event) {
        event.stopPropagation();

        accountDropdown.classList.toggle("show");

        const terbuka = accountDropdown.classList.contains("show");
        accountButton.setAttribute("aria-expanded", terbuka);
    });

    // Menutup dropdown jika klik di luar
    document.addEventListener("click", function(event) {
        if (
            !accountButton.contains(event.target) &&
            !accountDropdown.contains(event.target)
        ) {
            accountDropdown.classList.remove("show");
            accountButton.setAttribute("aria-expanded", "false");
        }
    });

    // Menutup dropdown dengan tombol Escape
    document.addEventListener("keydown", function(event) {
        if (event.key === "Escape") {
            accountDropdown.classList.remove("show");
            accountButton.setAttribute("aria-expanded", "false");
        }
    });
</script>

</body>
</html>
