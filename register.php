
<?php
// Memulai session
session_start();

// Koneksi database
require_once "config.php";

// Memeriksa apakah pengguna sudah login
if (isset($_SESSION['id'])) {

    if ($_SESSION['role'] == "admin") {
        header("Location: admin/index.php");
    } else {
        header("Location: pengunjung/index.php");
    }

    exit;
}

// Menyiapkan pesan
$pesan = "";

if (isset($_POST['daftar'])) {

    // Mengambil input
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Memeriksa input
    if ($username == "" || $password == "") {

        $pesan = "Username dan password harus diisi!";

    } elseif (strlen($password) < 8) {

        $pesan = "Password minimal 8 karakter!";

    } else {

        // Memeriksa username yang sudah digunakan
        $cek = mysqli_prepare($conn,
            "SELECT id FROM users WHERE user = ? LIMIT 1"
        );

        if ($cek) {

            mysqli_stmt_bind_param($cek, "s", $username);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);

            if (mysqli_stmt_num_rows($cek) > 0) {

                $pesan = "Username sudah digunakan! Silakan gunakan username lain.";

            } else {

                // Mengenkripsi password dengan password_hash
                $password_hash = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $role = "pengunjung";

                // Menyimpan akun ke database
                $query = mysqli_prepare($conn,
                    "INSERT INTO users (user, pass, role)
                     VALUES (?, ?, ?)"
                );

                if ($query) {

                    mysqli_stmt_bind_param(
                        $query,
                        "sss",
                        $username,
                        $password_hash,
                        $role
                    );

                    if (mysqli_stmt_execute($query)) {

                        mysqli_stmt_close($query);
                        mysqli_stmt_close($cek);

                        header("Location: login.php");
                        exit;

                    } else {

                        $pesan = "Pendaftaran gagal! Silakan coba kembali.";
                    }

                    mysqli_stmt_close($query);

                } else {

                    $pesan = "Terjadi kesalahan saat menyimpan akun.";
                }
            }

            mysqli_stmt_close($cek);

        } else {

            $pesan = "Terjadi kesalahan saat memeriksa username.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar | AKSARALITA</title>

    <!-- Font AKSARALITA -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Lora:wght@400;500;600;700&family=Nunito+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Nunito Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background:
                linear-gradient(rgba(0,0,0,.4), rgba(0,0,0,.4)),
                url('assets/images/login.png') center/cover;
        }

        .login {
            width: 300px;
            padding: 22px;
            background: rgba(255, 248, 239, .18);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,.5);
            border-radius: 15px;
            color: white;
        }

        h2 {
            font-family: 'Cormorant Garamond', serif;
            font-size: 32px;
            text-align: center;
            margin-bottom: 18px;
        }

        input {
            font-family: 'Nunito Sans', sans-serif;
            width: 100%;
            padding: 10px;
            margin: 7px 0 13px;
            border: 1px solid white;
            border-radius: 7px;
            background: rgba(255,255,255,.2);
            color: white;
        }

        input::placeholder {
            color: #eeeeee;
        }

        /* Bagian password dan tombol mata */
        .password-box {
            position: relative;
        }

        .password-box input {
            padding-right: 42px;
        }

        .lihat-password {
            position: absolute;
            right: 8px;
            top: 12px;
            width: 28px;
            height: 28px;
            padding: 0;
            background: transparent;
            color: white;
            font-size: 17px;
            cursor: pointer;
            border: none;
        }

        .lihat-password:hover {
            background: transparent;
        }

        button.daftar {
            font-family: 'Nunito Sans', sans-serif;
            font-weight: 700;
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 7px;
            background: #fff8ef;
            color: #594238;
            cursor: pointer;
        }

        button.daftar:hover {
            background: #e9c2cc;
        }

        .pesan {
            text-align: center;
            margin-bottom: 12px;
            font-size: 13px;
        }

        .login-link {
            text-align: center;
            margin-top: 15px;
            font-size: 13px;
        }

        .login-link a {
            color: white;
            font-weight: 700;
        }
    </style>
</head>

<body>

    <div class="login">

        <h2>AKSARALITA</h2>

        <?php if ($pesan != "") { ?>
            <p class="pesan">
                <?php echo htmlspecialchars($pesan); ?>
            </p>
        <?php } ?>

        <form method="POST" action="">

            <label>Username</label>

            <input
                type="text"
                name="username"
                placeholder="Buat username"
                required
            >

            <label>Password</label>

            <div class="password-box">

                <input
                    type="password"
                    name="password"
                    id="password"
                    placeholder="Minimal 8 karakter"
                    required
                    minlength="8"
                >

                <button
                    type="button"
                    class="lihat-password"
                    onclick="lihatPassword()"
                >
                    <span id="ikon">◉</span>
                </button>

            </div>

            <button type="submit" name="daftar" class="daftar">
                Daftar
            </button>

        </form>

        <p class="login-link">
            Sudah punya akun?
            <a href="login.php">Login</a>
        </p>

    </div>

    <script>
        // Menampilkan atau menyembunyikan password
        function lihatPassword() {

            var password = document.getElementById("password");
            var ikon = document.getElementById("ikon");

            if (password.type === "password") {
                password.type = "text";
                ikon.textContent = "◎";
            } else {
                password.type = "password";
                ikon.textContent = "◉";
            }
        }
    </script>

</body>
</html>
