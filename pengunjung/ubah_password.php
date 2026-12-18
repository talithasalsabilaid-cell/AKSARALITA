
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

// Membuat token keamanan
if (!isset($_SESSION['password_token'])) {
    $_SESSION['password_token'] = bin2hex(random_bytes(32));
}

// Menyiapkan pesan
$pesan = "";
$status = "";

// Memproses formulir ubah password
if (isset($_POST['ubah'])) {

    // Memeriksa token keamanan
    if (
        !isset($_POST['password_token']) ||
        !hash_equals($_SESSION['password_token'], $_POST['password_token'])
    ) {
        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $status = "error";

    } else {

        // Mengambil input password
        $password_lama = $_POST['password_lama'] ?? "";
        $password_baru = $_POST['password_baru'] ?? "";
        $konfirmasi_password = $_POST['konfirmasi_password'] ?? "";

        // Memeriksa input kosong
        if (
            $password_lama == "" ||
            $password_baru == "" ||
            $konfirmasi_password == ""
        ) {
            $pesan = "Semua kolom password wajib diisi.";
            $status = "error";

        } elseif (strlen($password_baru) < 8) {
            $pesan = "Password baru minimal 8 karakter.";
            $status = "error";

        } elseif ($password_baru != $konfirmasi_password) {
            $pesan = "Konfirmasi password baru tidak sesuai.";
            $status = "error";

        } elseif ($password_lama == $password_baru) {
            $pesan = "Password baru harus berbeda dari password lama.";
            $status = "error";

        } else {

            // Mengambil password pengguna dari database
            $query_password = mysqli_prepare(
                $conn,
                "SELECT pass
                 FROM users
                 WHERE id = ? AND role = 'pengunjung'"
            );

            if ($query_password) {

                mysqli_stmt_bind_param(
                    $query_password,
                    "i",
                    $user_id
                );

                mysqli_stmt_execute($query_password);

                $hasil_password = mysqli_stmt_get_result($query_password);
                $data_password = mysqli_fetch_assoc($hasil_password);

                mysqli_stmt_close($query_password);

                // Memeriksa data akun
                if (!$data_password) {

                    $pesan = "Data akun tidak ditemukan.";
                    $status = "error";

                } else {

                    // Memeriksa password lama
                    $password_benar = false;

                    // Memeriksa password dengan hash baru
                    if (password_verify($password_lama, $data_password['pass'])) {

                        $password_benar = true;

                    }
                    // Memeriksa password lama yang masih menggunakan MD5
                    elseif (hash_equals($data_password['pass'], md5($password_lama))) {

                        $password_benar = true;
                    }

                    if ($password_benar) {

                        // Mengenkripsi password baru
                        $password_terenkripsi = password_hash(
                            $password_baru,
                            PASSWORD_DEFAULT
                        );

                        // Memperbarui password pengguna
                        $query_update = mysqli_prepare(
                            $conn,
                            "UPDATE users
                             SET pass = ?
                             WHERE id = ? AND role = 'pengunjung'"
                        );

                        if ($query_update) {

                            mysqli_stmt_bind_param(
                                $query_update,
                                "si",
                                $password_terenkripsi,
                                $user_id
                            );

                            if (mysqli_stmt_execute($query_update)) {

                                $pesan = "Password berhasil diperbarui.";
                                $status = "success";

                                // Membuat token keamanan baru
                                $_SESSION['password_token'] = bin2hex(random_bytes(32));

                            } else {

                                $pesan = "Password gagal diperbarui. Silakan coba kembali.";
                                $status = "error";
                            }

                            mysqli_stmt_close($query_update);

                        } else {

                            $pesan = "Terjadi kesalahan saat memperbarui password.";
                            $status = "error";
                        }

                    } else {

                        $pesan = "Password lama yang kamu masukkan salah.";
                        $status = "error";
                    }
                }

            } else {

                $pesan = "Terjadi kesalahan saat mengambil data akun.";
                $status = "error";
            }
        }
    }
}

// Mengambil username dan foto profil
$query_user = mysqli_prepare(
    $conn,
    "SELECT user, foto
     FROM users
     WHERE id = ? AND role = 'pengunjung'"
);

if (!$query_user) {
    die("Terjadi kesalahan saat mengambil data pengguna.");
}

mysqli_stmt_bind_param($query_user, "i", $user_id);
mysqli_stmt_execute($query_user);

$hasil_user = mysqli_stmt_get_result($query_user);
$data_user = mysqli_fetch_assoc($hasil_user);

mysqli_stmt_close($query_user);

// Memeriksa data pengguna
if (!$data_user) {
    session_unset();
    session_destroy();
    header("Location: ../login.php");
    exit;
}

// Menyiapkan username dan foto
$username = $data_user['user'];
$foto = $data_user['foto'] ?? "";

// Menyiapkan foto profil
$fotoTampil = "";

if ($foto != "") {

    $namaFoto = basename($foto);
    $lokasiFoto = __DIR__ . "/../uploads/profil/" . $namaFoto;

    if (is_file($lokasiFoto)) {
        $fotoTampil = "../uploads/profil/" . rawurlencode($namaFoto);
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Ubah Password | AKSARALITA</title>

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

        /* Foto profil */
        .profile-button {
            width: 48px;
            height: 48px;
            border: 2px solid #E8D8C8;
            border-radius: 50%;
            background: #EFE2D2;
            color: #594238;
            font-size: 20px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            flex-shrink: 0;
        }

        .profile-button img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* Banner */
        .password-banner {
            height: 150px;
            background: linear-gradient(
                120deg,
                #594238,
                #806858,
                #A88A75
            );
            border-radius: 18px 18px 0 0;
            position: relative;
            overflow: hidden;
        }

        .password-banner::before {
            content: "";
            position: absolute;
            width: 250px;
            height: 250px;
            border: 1px solid rgba(255,255,255,.15);
            border-radius: 50%;
            right: -55px;
            top: -115px;
        }

        .password-banner::after {
            content: "";
            position: absolute;
            width: 150px;
            height: 150px;
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 50%;
            right: 100px;
            bottom: -110px;
        }

        /* Kartu utama */
        .password-card {
            background: rgba(255, 252, 247, .94);
            border: 1px solid rgba(255,255,255,.9);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(89,66,56,.09);
            margin-bottom: 24px;
            backdrop-filter: blur(12px);
        }

        .password-content {
            padding: 28px;
        }

        .password-icon {
            width: 76px;
            height: 76px;
            border-radius: 20px;
            background: #EFE2D2;
            color: #806858;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin-top: -65px;
            position: relative;
            z-index: 2;
            border: 5px solid #FFFCF7;
            box-sizing: content-box;
        }

        .password-content h2 {
            font-size: 23px;
            margin-top: 18px;
            margin-bottom: 7px;
        }

        .description {
            color: #927D6B;
            font-size: 13px;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        /* Pesan */
        .message {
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

        .password-input {
            position: relative;
        }

        .password-input input {
            width: 100%;
            padding: 12px 45px 12px 14px;
            border: 1px solid #E5D8C9;
            border-radius: 9px;
            font-family: 'Nunito Sans', sans-serif;
            font-size: 13px;
            color: #594238;
            background: #FFFCF7;
            outline: none;
            transition: .2s;
        }

        .password-input input:focus {
            border-color: #A88A75;
            box-shadow: 0 0 0 3px rgba(168,138,117,.13);
        }

        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: transparent;
            color: #A18A75;
            cursor: pointer;
            font-size: 15px;
        }

        .form-note {
            display: block;
            color: #A18A75;
            font-size: 11px;
            margin-top: 7px;
            line-height: 1.6;
        }

        /* Tombol */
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

        /* Informasi keamanan */
        .security-note {
            background: #F2E8DC;
            border: 1px solid #E5D8C9;
            border-radius: 10px;
            padding: 15px;
            margin-top: 22px;
            color: #806858;
            font-size: 12px;
            line-height: 1.7;
        }

        .security-note i {
            margin-right: 7px;
        }

        /* Footer */
        .footer {
            text-align: center;
            color: #927D6B;
            font-size: 11px;
            padding: 20px 10px 5px;
        }

        /* Responsif */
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

            .header h1 {
                font-size: 23px;
            }

            .header p {
                font-size: 12px;
            }

            .profile-button {
                width: 43px;
                height: 43px;
            }

            .password-banner {
                height: 125px;
            }

            .password-content {
                padding: 20px;
            }

            .password-icon {
                width: 65px;
                height: 65px;
                font-size: 27px;
                margin-top: -55px;
            }

            .password-content h2 {
                font-size: 20px;
            }

            .btn-save {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<!-- Sidebar -->
<aside class="sidebar">

    <div class="brand">
        <h2>AKSARALITA</h2>
        <p>YOUR LITTLE LEARNING SPACE</p>
    </div>

    <p class="menu-title">MENU UTAMA</p>

    <a href="index.php">
        <i class="fa-solid fa-house"></i>
        Beranda
    </a>

    <a href="perpustakaan.php">
        <i class="fa-solid fa-book-open"></i>
        Perpustakaan
    </a>

    <a href="aktivitas.php">
        <i class="fa-solid fa-book-reader"></i>
        Aktivitas Belajar
    </a>

    <a href="catatan.php">
        <i class="fa-solid fa-pen-to-square"></i>
        Catatan
    </a>

</aside>

<!-- Konten utama -->
<main class="main">

    <!-- Header -->
    <header class="header">

        <div>
            <h1>Ubah Password</h1>
            <p>Perbarui password untuk menjaga keamanan akunmu.</p>
        </div>

        <!-- Ikon profil -->
        <a href="pengaturan.php" class="profile-button" title="Pengaturan Akun">

            <?php if ($fotoTampil != "") { ?>

                <img
                    src="<?php echo htmlspecialchars($fotoTampil); ?>"
                    alt="Foto profil"
                >

            <?php } else { ?>

                <i class="fa-solid fa-user"></i>

            <?php } ?>

        </a>

    </header>

    <!-- Kartu ubah password -->
    <section class="password-card">

        <div class="password-banner"></div>

        <div class="password-content">

            <div class="password-icon">
                <i class="fa-solid fa-lock"></i>
            </div>

            <h2>Keamanan Akun</h2>

            <p class="description">
                Gunakan password yang kuat dan mudah kamu ingat.
                Pastikan password baru berbeda dari password sebelumnya.
            </p>

            <!-- Pesan -->
            <?php if ($pesan != "") { ?>

                <div class="message <?php echo htmlspecialchars($status); ?>">

                    <?php if ($status == "success") { ?>

                        <i class="fa-solid fa-circle-check"></i>

                    <?php } else { ?>

                        <i class="fa-solid fa-circle-exclamation"></i>

                    <?php } ?>

                    <?php echo htmlspecialchars($pesan); ?>

                </div>

            <?php } ?>

            <!-- Form password -->
            <form method="POST" action="ubah_password.php">

                <input
                    type="hidden"
                    name="password_token"
                    value="<?php echo htmlspecialchars($_SESSION['password_token']); ?>"
                >

                <!-- Password lama -->
                <div class="form-group">

                    <label for="password_lama">
                        Password Lama
                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            id="password_lama"
                            name="password_lama"
                            placeholder="Masukkan password lama"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            onclick="togglePassword('password_lama', 'icon_lama')"
                            aria-label="Tampilkan password lama"
                        >
                            <i class="fa-solid fa-eye" id="icon_lama"></i>
                        </button>

                    </div>

                </div>

                <!-- Password baru -->
                <div class="form-group">

                    <label for="password_baru">
                        Password Baru
                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            id="password_baru"
                            name="password_baru"
                            placeholder="Masukkan password baru"
                            minlength="8"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            onclick="togglePassword('password_baru', 'icon_baru')"
                            aria-label="Tampilkan password baru"
                        >
                            <i class="fa-solid fa-eye" id="icon_baru"></i>
                        </button>

                    </div>

                    <small class="form-note">
                        Password baru minimal 8 karakter.
                    </small>

                </div>

                <!-- Konfirmasi password -->
                <div class="form-group">

                    <label for="konfirmasi_password">
                        Konfirmasi Password Baru
                    </label>

                    <div class="password-input">

                        <input
                            type="password"
                            id="konfirmasi_password"
                            name="konfirmasi_password"
                            placeholder="Masukkan kembali password baru"
                            minlength="8"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            onclick="togglePassword('konfirmasi_password', 'icon_konfirmasi')"
                            aria-label="Tampilkan konfirmasi password"
                        >
                            <i class="fa-solid fa-eye" id="icon_konfirmasi"></i>
                        </button>

                    </div>

                </div>

                <!-- Tombol simpan -->
                <button type="submit" name="ubah" class="btn-save">
                    <i class="fa-solid fa-floppy-disk"></i>
                    Simpan Password
                </button>

            </form>

            <!-- Informasi -->
            <div class="security-note">
                <i class="fa-solid fa-shield-halved"></i>
                Jangan membagikan password kepada siapa pun.
                Pastikan password baru hanya diketahui oleh pemilik akun.
            </div>

        </div>

    </section>

    <!-- Footer -->
    <footer class="footer">
        © 2026 AKSARALITA · Your little space to grow.
    </footer>

</main>

<script>

// Menampilkan dan menyembunyikan password
function togglePassword(inputId, iconId) {

    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);

    if (input.type === "password") {

        input.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");

    } else {

        input.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");

    }
}

</script>

</body>
</html>
