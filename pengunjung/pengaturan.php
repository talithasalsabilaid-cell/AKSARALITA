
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

// Mengambil ID pengguna
$user_id = (int) $_SESSION['id'];

// Token keamanan
if (!isset($_SESSION['profile_token'])) {
    $_SESSION['profile_token'] = bin2hex(random_bytes(32));
}

// Menyiapkan pesan
$pesan = "";
$status = "";

// Lokasi folder foto profil
$folderFoto = __DIR__ . "/../uploads/profil/";

// Membuat folder jika belum tersedia
if (!is_dir($folderFoto)) {
    mkdir($folderFoto, 0755, true);
}

// Mengambil data pengguna
$query_user = mysqli_prepare($conn,
    "SELECT user, nama_lengkap, bio, foto
     FROM users
     WHERE id = ? AND role = 'pengunjung'"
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

// Mengambil data profil
$username = $data_user['user'];
$nama_lengkap = $data_user['nama_lengkap'] ?? "";
$bio = $data_user['bio'] ?? "";
$foto = $data_user['foto'] ?? "";

// Memeriksa apakah foto tersedia
$lokasiFoto = "../" . ltrim($foto, "/");

$fotoTersedia = (
    !empty($foto) &&
    is_file(__DIR__ . "/../" . ltrim($foto, "/"))
);

// Memproses formulir
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Memeriksa token keamanan
    if (
        !isset($_POST['profile_token']) ||
        !hash_equals($_SESSION['profile_token'], $_POST['profile_token'])
    ) {
        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $status = "error";

    } else {

        // Mengambil input pengguna
        $nama_baru = trim($_POST['nama_lengkap'] ?? "");
        $bio_baru = trim($_POST['bio'] ?? "");

        // Validasi nama lengkap
        if ($nama_baru == "") {
            $pesan = "Nama lengkap tidak boleh kosong.";
            $status = "error";

        } elseif (strlen($nama_baru) > 300) {
            $pesan = "Nama lengkap terlalu panjang.";
            $status = "error";

        } elseif (strlen($bio_baru) > 3000) {
            $pesan = "Tentang Saya maksimal 1000 karakter.";
            $status = "error";

        } else {

            // Mempertahankan foto lama
            $foto_baru = $foto;
            $uploadBerhasil = true;

            // Memeriksa apakah pengguna mengunggah foto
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

                    // Memeriksa tipe file
                    $fileTmp = $_FILES['foto']['tmp_name'];
                    $fileInfo = finfo_open(FILEINFO_MIME_TYPE);
                    $mimeType = finfo_file($fileInfo, $fileTmp);
                    finfo_close($fileInfo);

                    $tipeDiizinkan = [
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp'
                    ];

                    // Memastikan file benar-benar gambar
                    $gambarValid = getimagesize($fileTmp);

                    if (
                        !isset($tipeDiizinkan[$mimeType]) ||
                        $gambarValid === false
                    ) {
                        $pesan = "Format foto harus JPG, PNG, atau WEBP.";
                        $status = "error";
                        $uploadBerhasil = false;

                    } else {

                        // Membuat nama file acak
                        $ekstensi = $tipeDiizinkan[$mimeType];
                        $namaFile = bin2hex(random_bytes(16)) . "." . $ekstensi;

                        // Menyimpan foto
                        if (move_uploaded_file($fileTmp, $folderFoto . $namaFile)) {
                            $foto_baru = "uploads/profil/" . $namaFile;
                        } else {
                            $pesan = "Foto tidak dapat disimpan.";
                            $status = "error";
                            $uploadBerhasil = false;
                        }
                    }
                }
            }

            // Menyimpan perubahan profil
            if ($uploadBerhasil) {

                $query_update = mysqli_prepare($conn,
                    "UPDATE users
                     SET nama_lengkap = ?, bio = ?, foto = ?
                     WHERE id = ? AND role = 'pengunjung'"
                );

                mysqli_stmt_bind_param(
                    $query_update,
                    "sssi",
                    $nama_baru,
                    $bio_baru,
                    $foto_baru,
                    $user_id
                );

                if (mysqli_stmt_execute($query_update)) {

                    // Menghapus foto lama jika diganti
                    if (
                        $foto != "" &&
                        $foto != $foto_baru &&
                        strpos($foto, "uploads/profil/") === 0
                    ) {
                        $fotoLama = $folderFoto . basename($foto);

                        if (is_file($fotoLama)) {
                            unlink($fotoLama);
                        }
                    }

                    // Memperbarui data tampilan
                    $nama_lengkap = $nama_baru;
                    $bio = $bio_baru;
                    $foto = $foto_baru;

                    $lokasiFoto = "../" . ltrim($foto, "/");

                    $fotoTersedia = (
                        !empty($foto) &&
                        is_file(__DIR__ . "/../" . ltrim($foto, "/"))
                    );

                    $pesan = "Profil berhasil diperbarui.";
                    $status = "success";

                } else {
                    $pesan = "Profil gagal diperbarui. Silakan coba kembali.";
                    $status = "error";
                }
            }
        }
    }
}

// Nama tampilan
$namaTampilan = !empty($nama_lengkap) ? $nama_lengkap : $username;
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

        /* Ikon profil */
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
        }

        .account-button img {
            width: 100%;
            height: 100%;
            object-fit: cover;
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
        }

        .account-dropdown a:hover {
            background: #F2E8DC;
        }

        .account-dropdown a i {
            width: 19px;
            text-align: center;
        }

        .account-dropdown .logout-link {
            color: #A45F56;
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
            margin-bottom: 23px;
        }

        .page-heading h3 {
            font-size: 26px;
            margin-bottom: 5px;
        }

        .page-heading p {
            color: #927D6B;
            margin: 0;
        }

        /* Kartu profil */
        .profile-card {
            background: rgba(255, 252, 247, .92);
            border: 1px solid rgba(255,255,255,.9);
            border-radius: 19px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(89, 66, 56, .09);
            margin-bottom: 25px;
        }

        .profile-banner {
            height: 155px;
            background: linear-gradient(
                120deg,
                #594238,
                #806858,
                #A88A75
            );
            position: relative;
        }

        .profile-banner::after {
            content: "";
            position: absolute;
            width: 250px;
            height: 250px;
            border: 1px solid rgba(255,255,255,.15);
            border-radius: 50%;
            right: -50px;
            top: -110px;
        }

        .profile-content {
            padding: 0 30px 28px;
        }

        .profile-avatar {
            width: 118px;
            height: 118px;
            border-radius: 50%;
            border: 5px solid #FFFCF7;
            background: #EFE2D2;
            color: #806858;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-top: -59px;
            position: relative;
            z-index: 2;
            box-shadow: 0 4px 15px rgba(89,66,56,.12);
        }

        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-avatar i {
            font-size: 48px;
        }

        .profile-name {
            margin-top: 13px;
            margin-bottom: 4px;
            font-size: 24px;
        }

        .profile-username {
            color: #9B8068;
            font-size: 13px;
        }

        .profile-description {
            color: #927D6B;
            font-size: 13px;
            margin-top: 10px;
            margin-bottom: 0;
        }

        /* Form */
        .form-card {
            background: rgba(255, 252, 247, .92);
            border: 1px solid rgba(255,255,255,.9);
            border-radius: 18px;
            padding: 27px;
            box-shadow: 0 7px 22px rgba(89, 66, 56, .08);
        }

        .form-card h4 {
            font-size: 20px;
            margin-bottom: 5px;
        }

        .form-description {
            color: #927D6B;
            font-size: 13px;
            margin-bottom: 23px;
        }

        .form-label {
            color: #654C3B;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .form-control {
            border: 1px solid #E5D8C9;
            border-radius: 9px;
            padding: 11px 13px;
            color: #594238;
            background: #FFFCF7;
            font-family: 'Nunito Sans', sans-serif;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #A88A75;
            box-shadow: 0 0 0 3px rgba(168,138,117,.13);
        }

        .form-control[readonly] {
            background: #F1E9DF;
            color: #927D6B;
        }

        textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .form-text {
            color: #A18A75;
            font-size: 11px;
            margin-top: 7px;
        }

        .photo-input {
            padding: 9px;
        }

        /* Tombol */
        .btn-save {
            background: #594238;
            color: #FFF8EF;
            border: none;
            border-radius: 9px;
            padding: 11px 22px;
            font-family: 'Nunito Sans', sans-serif;
            font-size: 13px;
            font-weight: 700;
            transition: .2s;
        }

        .btn-save:hover {
            background: #806858;
            color: #FFF8EF;
            transform: translateY(-2px);
        }

        /* Pesan */
        .alert-profile {
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #E9F2E7;
            color: #55734F;
            border: 1px solid #D5E6D1;
        }

        .alert-error {
            background: #F8E9E5;
            color: #934B43;
            border: 1px solid #EED2CC;
        }

        /* Footer */
        .app-footer {
            background: rgba(255, 250, 242, .94);
            color: #806858;
            border-top: 1px solid #E8D9C7;
            font-family: 'Nunito Sans', sans-serif;
        }

        @media (max-width: 600px) {
            .brand-title {
                font-size: 22px;
            }

            .account-button {
                width: 43px;
                height: 43px;
            }

            .profile-content {
                padding: 0 20px 23px;
            }

            .form-card {
                padding: 20px;
            }

            .profile-banner {
                height: 125px;
            }

            .profile-avatar {
                width: 100px;
                height: 100px;
                margin-top: -50px;
            }
        }
    </style>
</head>

<body class="layout-fixed sidebar-expand-lg">

<div class="app-wrapper">

    <!-- Navbar -->
    <nav class="app-header navbar navbar-expand">
        <div class="container-fluid">

            <a class="nav-link" href="#" data-lte-toggle="sidebar">
                <i class="fa-solid fa-bars"></i>
            </a>

            <span class="brand-title">AKSARALITA</span>

            <!-- Menu profil -->
            <div class="account-area">

                <button
                    type="button"
                    class="account-button"
                    id="accountButton"
                    title="Menu Akun"
                    aria-label="Menu Akun"
                    aria-expanded="false"
                >

                    <?php if ($fotoTersedia) { ?>

                        <img
                            src="<?php echo htmlspecialchars($lokasiFoto); ?>"
                            alt="Foto profil"
                        >

                    <?php } else { ?>

                        <i class="fa-solid fa-user"></i>

                    <?php } ?>

                </button>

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
                        <a href="index.php" class="nav-link">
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

                <!-- Judul halaman -->
                <div class="page-heading">
                    <h3>Pengaturan Akun</h3>
                    <p>Kelola informasi profil dan identitas akunmu.</p>
                </div>

                <!-- Pesan -->
                <?php if ($pesan != "") { ?>

                    <div class="alert-profile <?php echo $status == 'success' ? 'alert-success' : 'alert-error'; ?>">
                        <i class="fa-solid <?php echo $status == 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                        <?php echo htmlspecialchars($pesan); ?>
                    </div>

                <?php } ?>

                <!-- Kartu profil -->
                <div class="profile-card">

                    <div class="profile-banner"></div>

                    <div class="profile-content">

                        <div class="profile-avatar">

                            <?php if ($fotoTersedia) { ?>

                                <img
                                    src="<?php echo htmlspecialchars($lokasiFoto); ?>"
                                    alt="Foto profil"
                                >

                            <?php } else { ?>

                                <i class="fa-solid fa-user"></i>

                            <?php } ?>

                        </div>

                        <h3 class="profile-name">
                            <?php echo htmlspecialchars($namaTampilan); ?>
                        </h3>

                        <div class="profile-username">
                            <i class="fa-solid fa-at"></i>
                            <?php echo htmlspecialchars($username); ?>
                        </div>

                        <p class="profile-description">
                            <?php
                            echo !empty($bio)
                                ? htmlspecialchars($bio)
                                : "Belum ada deskripsi tentang dirimu.";
                            ?>
                        </p>

                    </div>

                </div>

                <!-- Form pengaturan akun -->
                <div class="form-card">

                    <h4>Informasi Profil</h4>

                    <p class="form-description">
                        Perbarui informasi akunmu agar profil terlihat lebih personal.
                    </p>

                    <form
                        action="pengaturan.php"
                        method="POST"
                        enctype="multipart/form-data"
                    >

                        <input
                            type="hidden"
                            name="profile_token"
                            value="<?php echo htmlspecialchars($_SESSION['profile_token']); ?>"
                        >

                        <!-- Foto profil -->
                        <div class="mb-4">

                            <label class="form-label">
                                Foto Profil
                            </label>

                            <input
                                type="file"
                                name="foto"
                                class="form-control photo-input"
                                accept=".jpg,.jpeg,.png,.webp"
                            >

                            <div class="form-text">
                                Format JPG, PNG, atau WEBP. Ukuran maksimal 2 MB.
                            </div>

                        </div>

                        <!-- Nama lengkap -->
                        <div class="mb-4">

                            <label class="form-label">
                                Nama Lengkap
                            </label>

                            <input
                                type="text"
                                name="nama_lengkap"
                                class="form-control"
                                value="<?php echo htmlspecialchars($nama_lengkap); ?>"
                                maxlength="100"
                                placeholder="Masukkan nama lengkap"
                                required
                            >

                        </div>

                        <!-- Username -->
                        <div class="mb-4">

                            <label class="form-label">
                                Username
                            </label>

                            <input
                                type="text"
                                class="form-control"
                                value="<?php echo htmlspecialchars($username); ?>"
                                readonly
                            >

                            <div class="form-text">
                                Username digunakan untuk masuk ke akun dan tidak dapat diubah di sini.
                            </div>

                        </div>

                        <!-- Bio -->
                        <div class="mb-4">

                            <label class="form-label">
                                Tentang Saya
                            </label>

                            <textarea
                                name="bio"
                                class="form-control"
                                maxlength="1000"
                                placeholder="Ceritakan sedikit tentang dirimu..."
                            ><?php echo htmlspecialchars($bio); ?></textarea>

                            <div class="form-text">
                                Maksimal 1000 karakter.
                            </div>

                        </div>

                        <!-- Tombol simpan -->
                        <button type="submit" class="btn-save">
                            <i class="fa-solid fa-floppy-disk me-1"></i>
                            Simpan Perubahan
                        </button>

                    </form>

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

    // Membuka dan menutup dropdown
    accountButton.addEventListener('click', function(event) {
        event.stopPropagation();

        accountDropdown.classList.toggle('show');

        const terbuka = accountDropdown.classList.contains('show');
        accountButton.setAttribute('aria-expanded', terbuka);
    });

    // Menutup dropdown jika klik di luar
    document.addEventListener('click', function(event) {
        if (
            !accountButton.contains(event.target) &&
            !accountDropdown.contains(event.target)
        ) {
            accountDropdown.classList.remove('show');
            accountButton.setAttribute('aria-expanded', 'false');
        }
    });

    // Menutup dropdown dengan tombol Escape
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            accountDropdown.classList.remove('show');
            accountButton.setAttribute('aria-expanded', 'false');
        }
    });
</script>

</body>
</html>
