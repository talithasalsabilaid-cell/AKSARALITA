```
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

// Mengambil foto profil admin
$id = (int) $_SESSION['id'];

$queryFoto = mysqli_prepare(
    $conn,
    "SELECT foto FROM users WHERE id = ? AND role = 'admin'"
);

mysqli_stmt_bind_param($queryFoto, "i", $id);
mysqli_stmt_execute($queryFoto);

$hasilFoto = mysqli_stmt_get_result($queryFoto);
$dataFoto = mysqli_fetch_assoc($hasilFoto);

mysqli_stmt_close($queryFoto);

$fotoAdmin = !empty($dataFoto['foto'])
    ? "../" . $dataFoto['foto']
    : "";

// Membuat token keamanan
if (!isset($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

// Menyiapkan pesan
$pesan = "";
$status = "";

// Memproses perubahan password
if (isset($_POST['ubah'])) {

    // Memeriksa token keamanan
    if (
        !isset($_POST['token']) ||
        !hash_equals($_SESSION['token'], $_POST['token'])
    ) {
        die("Permintaan tidak valid.");
    }

    // Mengambil data formulir
    $passwordLama = $_POST['password_lama'] ?? "";
    $passwordBaru = $_POST['password_baru'] ?? "";
    $konfirmasi = $_POST['konfirmasi'] ?? "";

    // Memeriksa input kosong
    if (
        $passwordLama == "" ||
        $passwordBaru == "" ||
        $konfirmasi == ""
    ) {
        $pesan = "Semua kolom password wajib diisi.";
        $status = "error";

    } elseif ($passwordBaru != $konfirmasi) {
        $pesan = "Konfirmasi password baru tidak sesuai.";
        $status = "error";

    } elseif (strlen($passwordBaru) < 8) {
        $pesan = "Password baru minimal 8 karakter.";
        $status = "error";

    } else {

        // Mengambil password admin dari database
        $query = mysqli_prepare(
            $conn,
            "SELECT pass FROM users WHERE id = ? AND role = 'admin'"
        );

        if ($query) {

            mysqli_stmt_bind_param($query, "i", $id);
            mysqli_stmt_execute($query);

            $hasil = mysqli_stmt_get_result($query);
            $data = mysqli_fetch_assoc($hasil);

            mysqli_stmt_close($query);

            // Memeriksa password lama
            $passwordBenar = false;

            if ($data) {

                // Memeriksa password yang sudah menggunakan hash baru
                if (password_verify($passwordLama, $data['pass'])) {

                    $passwordBenar = true;

                }
                // Memeriksa password lama yang masih menggunakan MD5
                elseif (hash_equals($data['pass'], md5($passwordLama))) {

                    $passwordBenar = true;
                }
            }

            if ($passwordBenar) {

                // Mengenkripsi password baru
                $passwordHash = password_hash(
                    $passwordBaru,
                    PASSWORD_DEFAULT
                );

                // Memperbarui password admin
                $queryUpdate = mysqli_prepare(
                    $conn,
                    "UPDATE users SET pass = ? WHERE id = ? AND role = 'admin'"
                );

                if ($queryUpdate) {

                    mysqli_stmt_bind_param(
                        $queryUpdate,
                        "si",
                        $passwordHash,
                        $id
                    );

                    if (mysqli_stmt_execute($queryUpdate)) {

                        $pesan = "Password berhasil diperbarui.";
                        $status = "success";

                        // Memperbarui token keamanan
                        $_SESSION['token'] = bin2hex(random_bytes(32));

                    } else {

                        $pesan = "Password gagal diperbarui.";
                        $status = "error";
                    }

                    mysqli_stmt_close($queryUpdate);

                } else {

                    $pesan = "Terjadi kesalahan saat memperbarui password.";
                    $status = "error";
                }

            } else {

                $pesan = "Password lama yang dimasukkan salah.";
                $status = "error";
            }

        } else {

            $pesan = "Terjadi kesalahan saat mengambil data password.";
            $status = "error";
        }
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
            background: #f8f4f0;
            color: #55443f;
        }

        /* Sidebar */
        .sidebar {
            width: 232px;
            height: 100vh;
            background: #594238;
            position: fixed;
            top: 0;
            left: 0;
            padding: 28px 10px;
            color: white;
            overflow-y: auto;
            z-index: 10;
        }

        .brand {
            text-align: center;
            margin-bottom: 35px;
            padding-bottom: 22px;
            border-bottom: 1px solid rgba(255,255,255,.15);
        }

        .brand h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 30px;
            letter-spacing: 1.5px;
        }

        .brand p {
            font-size: 10px;
            color: #e4d0c5;
            letter-spacing: 1.5px;
        }

        .menu-title {
            font-size: 10px;
            color: #d2b8a9;
            margin: 23px 12px 12px;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 13px;
            text-decoration: none;
            color: #f8eee8;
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

        .sidebar a:hover {
            background: rgba(255,255,255,.13);
            color: white;
        }

        /* Konten utama */
        .main {
            margin-left: 232px;
            min-height: 100vh;
            padding: 25px 28px;
            background:
                linear-gradient(rgba(248,244,238,.80), rgba(248,244,238,.80)),
                url('../assets/images/login.png') center/cover fixed;
            display: flex;
            flex-direction: column;
        }

        /* Header */
        .header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 28px;
            gap: 20px;
        }

        .header h1 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 35px;
            color: #594238;
        }

        .header p {
            color: #927d6b;
            font-size: 13px;
            margin-top: 3px;
        }

        /* Profil admin */
        .profile {
            position: relative;
        }

        .profile-button {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            border: 2px solid #fff;
            background: #b58daa;
            overflow: hidden;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 18px;
            box-shadow: 0 3px 10px rgba(70,45,35,.12);
        }

        .profile-button img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .profile-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 55px;
            width: 190px;
            background: white;
            border-radius: 10px;
            padding: 8px;
            box-shadow: 0 5px 20px rgba(70,45,35,.15);
            z-index: 20;
        }

        .profile-menu.show {
            display: block;
        }

        .profile-menu a {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 11px;
            color: #594238;
            font-size: 12px;
            text-decoration: none;
            border-radius: 7px;
        }

        .profile-menu a:hover {
            background: #f7efe9;
        }

        .profile-menu .logout {
            color: #a34d4d;
        }

        /* Kartu keamanan */
        .security-card {
            width: 100%;
            background: rgba(255,252,247,.96);
            border: 1px solid rgba(255,255,255,.9);
            border-radius: 17px;
            overflow: hidden;
            box-shadow: 0 5px 22px rgba(70,45,35,.07);
        }

        /* Banner kartu */
        .card-banner {
            height: 145px;
            background: linear-gradient(110deg, #654d42, #a48775);
            position: relative;
            overflow: hidden;
        }

        .card-banner::before,
        .card-banner::after {
            content: "";
            position: absolute;
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 50%;
        }

        .card-banner::before {
            width: 240px;
            height: 240px;
            right: -55px;
            top: -110px;
        }

        .card-banner::after {
            width: 130px;
            height: 130px;
            right: 100px;
            bottom: -90px;
        }

        /* Isi kartu */
        .card-content {
            padding: 0 27px 27px;
            position: relative;
        }

        .lock-icon {
            width: 80px;
            height: 80px;
            border-radius: 19px;
            background: #f1e4d5;
            border: 4px solid #fffaf4;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #856b59;
            font-size: 29px;
            margin-top: -40px;
            position: relative;
            margin-bottom: 20px;
        }

        .card-content h3 {
            font-family: 'Lora', serif;
            font-size: 21px;
            color: #594238;
            margin-bottom: 7px;
        }

        .info {
            font-size: 12px;
            color: #a08773;
            line-height: 1.7;
            margin-bottom: 25px;
        }

        /* Pesan */
        .pesan {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 13px;
            line-height: 1.6;
        }

        .success {
            background: #e5f2e8;
            color: #426b4b;
        }

        .error {
            background: #f8e5e5;
            color: #a34d4d;
        }

        .pesan i {
            margin-right: 6px;
        }

        /* Form */
        .form-group {
            margin-bottom: 19px;
        }

        label {
            display: block;
            font-size: 12px;
            margin-bottom: 8px;
            font-weight: 700;
            color: #725747;
        }

        .password-box {
            position: relative;
        }

        .password-box input {
            width: 100%;
            padding: 12px 43px 12px 14px;
            border: 1px solid #e7d8ca;
            border-radius: 9px;
            font-family: inherit;
            font-size: 12px;
            outline: none;
            color: #594238;
            background: #fffdfa;
            transition: .3s;
        }

        .password-box input:focus {
            border-color: #b58d7b;
            box-shadow: 0 0 0 3px rgba(181,141,123,.10);
        }

        .password-box input::placeholder {
            color: #aa9b90;
        }

        .toggle-password {
            position: absolute;
            right: 14px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: none;
            color: #a08773;
            cursor: pointer;
            font-size: 14px;
        }

        .hint {
            font-size: 10px;
            color: #a08773;
            margin-top: 7px;
        }

        /* Tombol */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: none;
            padding: 12px 20px;
            background: #594238;
            color: white;
            border-radius: 9px;
            cursor: pointer;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            transition: .3s;
        }

        .btn:hover {
            background: #806253;
            transform: translateY(-1px);
        }

        /* Catatan */
        .catatan {
            margin-top: 20px;
            font-size: 11px;
            color: #927d6b;
            line-height: 1.7;
            padding: 14px 15px;
            background: #f2e7da;
            border: 1px solid #ead8c6;
            border-radius: 9px;
        }

        .catatan i {
            margin-right: 7px;
        }

        /* Footer */
        .footer {
            text-align: center;
            color: #a18d83;
            font-size: 11px;
            margin-top: auto;
            padding-top: 35px;
        }

        /* Tampilan responsif */
        @media (max-width: 700px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                padding: 18px 12px;
            }

            .brand {
                margin-bottom: 20px;
            }

            .sidebar a {
                display: inline-flex;
                margin-right: 3px;
                padding: 10px;
            }

            .main {
                margin-left: 0;
                padding: 20px 14px;
                min-height: 100vh;
                background-attachment: scroll;
            }

            .header h1 {
                font-size: 29px;
            }

            .card-banner {
                height: 115px;
            }

            .card-content {
                padding: 0 18px 20px;
            }

            .lock-icon {
                width: 68px;
                height: 68px;
                font-size: 24px;
            }

            .btn {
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
                <h1>Ubah Password</h1>
                <p>Perbarui password akun administrator AKSARALITA.</p>
            </div>

            <!-- Profil admin -->
            <div class="profile">

                <button
                    type="button"
                    class="profile-button"
                    onclick="toggleProfile()"
                >
                    <?php if ($fotoAdmin != "") { ?>
                        <img
                            src="<?php echo htmlspecialchars($fotoAdmin); ?>"
                            alt="Foto Profil Admin"
                        >
                    <?php } else { ?>
                        <i class="fa-solid fa-user"></i>
                    <?php } ?>
                </button>

                <div class="profile-menu" id="profileMenu">

                    <a href="pengaturan.php">
                        <i class="fa-solid fa-gear"></i>
                        Pengaturan Akun
                    </a>

                    <a href="ubah_password.php">
                        <i class="fa-solid fa-lock"></i>
                        Ubah Password
                    </a>

                    <a href="../logout.php" class="logout">
                        <i class="fa-solid fa-right-from-bracket"></i>
                        Keluar
                    </a>

                </div>

            </div>

        </header>

        <!-- Kartu keamanan -->
        <section class="security-card">

            <div class="card-banner"></div>

            <div class="card-content">

                <div class="lock-icon">
                    <i class="fa-solid fa-lock"></i>
                </div>

                <h3>Keamanan Akun</h3>

                <p class="info">
                    Gunakan password yang kuat dan mudah kamu ingat.
                    Pastikan password baru berbeda dari password sebelumnya.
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

                <!-- Form ubah password -->
                <form method="POST" action="ubah_password.php">

                    <input
                        type="hidden"
                        name="token"
                        value="<?php echo htmlspecialchars($_SESSION['token']); ?>"
                    >

                    <div class="form-group">

                        <label for="password_lama">
                            Password Lama
                        </label>

                        <div class="password-box">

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
                                onclick="togglePassword('password_lama', this)"
                            >
                                <i class="fa-solid fa-eye"></i>
                            </button>

                        </div>

                    </div>

                    <div class="form-group">

                        <label for="password_baru">
                            Password Baru
                        </label>

                        <div class="password-box">

                            <input
                                type="password"
                                id="password_baru"
                                name="password_baru"
                                placeholder="Masukkan password baru"
                                autocomplete="new-password"
                                minlength="8"
                                required
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                onclick="togglePassword('password_baru', this)"
                            >
                                <i class="fa-solid fa-eye"></i>
                            </button>

                        </div>

                        <p class="hint">
                            Password baru minimal 8 karakter.
                        </p>

                    </div>

                    <div class="form-group">

                        <label for="konfirmasi">
                            Konfirmasi Password Baru
                        </label>

                        <div class="password-box">

                            <input
                                type="password"
                                id="konfirmasi"
                                name="konfirmasi"
                                placeholder="Masukkan kembali password baru"
                                autocomplete="new-password"
                                minlength="8"
                                required
                            >

                            <button
                                type="button"
                                class="toggle-password"
                                onclick="togglePassword('konfirmasi', this)"
                            >
                                <i class="fa-solid fa-eye"></i>
                            </button>

                        </div>

                    </div>

                    <button type="submit" name="ubah" class="btn">
                        <i class="fa-solid fa-floppy-disk"></i>
                        Simpan Password
                    </button>

                </form>

                <p class="catatan">
                    <i class="fa-solid fa-shield-halved"></i>
                    Jangan membagikan password kepada siapa pun.
                    Pastikan password baru hanya diketahui oleh pemilik akun.
                </p>

            </div>

        </section>

        <!-- Footer -->
        <footer class="footer">
            © 2026 AKSARALITA · A Little Space to Learn and Grow.
        </footer>

    </main>

    <script>
        // Menampilkan dan menyembunyikan password
        function togglePassword(id, tombol) {

            const input = document.getElementById(id);
            const icon = tombol.querySelector("i");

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

        // Membuka dan menutup menu profil
        function toggleProfile() {
            document.getElementById("profileMenu").classList.toggle("show");
        }

        // Menutup menu profil ketika klik di luar
        document.addEventListener("click", function(event) {

            const profile = document.querySelector(".profile");
            const menu = document.getElementById("profileMenu");

            if (!profile.contains(event.target)) {
                menu.classList.remove("show");
            }

        });
    </script>

</body>
</html>
```