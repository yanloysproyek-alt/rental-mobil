<?php
include 'koneksi.php';
$pesan = "";

if (isset($_POST['daftar'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $no_telp = mysqli_real_escape_string($koneksi, $_POST['no_telp']);
    $email = mysqli_real_escape_string($koneksi, $_POST['email']);
    $password = $_POST['password']; 

    // Cek apakah email sudah terdaftar di tabel pelanggan
    $cek_email = mysqli_query($koneksi, "SELECT * FROM pelanggan WHERE email='$email'");
    if (mysqli_num_rows($cek_email) > 0) {
        $pesan = "<div class='alert-error'>⚠️ Email sudah terdaftar! Gunakan email lain.</div>";
    } else {
        // PERBAIKAN UTAMA: Nama kolom diubah menjadi no_telp_utama agar cocok dengan database Anda
        $query = mysqli_query($koneksi, "INSERT INTO pelanggan (nama, no_telp_utama, email, password) VALUES ('$nama', '$no_telp', '$email', '$password')");
        if ($query) {
            // Mengarahkan ke login.php
            $pesan = "<div class='alert-sukses'>✅ Registrasi berhasil! Silakan <a href='login.php'>Login di sini</a>.</div>";
        } else {
            $pesan = "<div class='alert-error'>❌ Registrasi gagal, coba lagi.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Pelanggan Baru - Giga Garage</title>
    <link href="https://googleapis.com" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Plus Jakarta Sans', Arial, sans-serif; }
        
        /* BACKGROUND GIF MOBIL2 & OVERLAY GELAP ELEGAN */
        body {
            background-color: #000000;
            background-image: linear-gradient(to right, rgba(0, 0, 0, 0.82) 0%, rgba(0, 0, 0, 0.45) 60%, rgba(0, 0, 0, 0.72) 100%), url('assets/mobil2.gif');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
            color: #ffffff;
            min-height: 100vh;
            overflow-x: hidden;
            position: relative;
        }

        /* Header Atas */
        .navbar {
            position: relative; z-index: 10; max-width: 1150px; margin: 0 auto;
            padding: 25px 30px; display: flex; justify-content: space-between; align-items: center;
        }
        .logo-brand {
            font-family: 'Racing Sans One', cursive, sans-serif;
            font-size: 32px; color: #facc15; text-decoration: none; letter-spacing: 2px;
            text-shadow: 0 4px 12px rgba(0,0,0,0.8);
        }
        .btn-login-atas {
            background: #111827; color: #facc15; padding: 10px 20px; text-decoration: none;
            border-radius: 6px; font-size: 13px; font-weight: 800; letter-spacing: 0.5px;
            border: 1.5px solid #facc15;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.4); transition: 0.2s;
        }
        .btn-login-atas:hover { background: #facc15; color: #111827; transform: translateY(-2px); }

        /* Kontainer Utama Kiri & Kanan */
        .main-container {
            position: relative; z-index: 5; max-width: 1150px; margin: 5px auto 0;
            padding: 10px 30px 50px; display: flex; align-items: center; justify-content: space-between; gap: 40px;
        }

        /* Kotak Registrasi Hitam-Kuning Keren */
        .regis-box {
            background: rgba(17, 24, 39, 0.94); padding: 36px 34px; border-radius: 12px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.75); width: 100%; max-width: 420px;
            border-top: 6px solid #facc15; border-left: 1px solid rgba(250, 204, 21, 0.25);
            border-right: 1px solid rgba(250, 204, 21, 0.25); border-bottom: 1px solid rgba(250, 204, 21, 0.25);
            color: #ffffff; backdrop-filter: blur(8px);
        }
        .badge-judul {
            display: inline-block; background: #facc15; color: #111827; font-size: 11px;
            font-weight: 800; padding: 4px 10px; border-radius: 4px; margin-bottom: 10px;
            letter-spacing: 0.5px;
        }
        h2 { color: #ffffff; font-size: 24px; line-height: 1.3; margin-bottom: 6px; font-weight: 800; }
        .sub { color: #9ca3af; font-size: 13px; margin-bottom: 20px; line-height: 1.45; }

        /* Alert Error & Sukses */
        .alert-error {
            background: rgba(220, 38, 38, 0.18); color: #fca5a5; padding: 10px 12px;
            border-radius: 6px; font-weight: bold; margin-bottom: 15px; text-align: center;
            font-size: 13px; border: 1px solid #ef4444;
        }
        .alert-sukses {
            background: rgba(22, 163, 74, 0.2); color: #86efac; padding: 10px 12px;
            border-radius: 6px; font-weight: bold; margin-bottom: 15px; text-align: center;
            font-size: 13px; border: 1px solid #22c55e;
        }
        .alert-sukses a { color: #facc15; text-decoration: underline; }

        /* Input Gelap Modern dengan Aksen Kuning */
        input {
            width: 100%; padding: 12px 14px; margin: 7px 0; border: 1.5px solid #374151;
            border-radius: 6px; box-sizing: border-box; font-size: 13.5px;
            background: #1f2937; color: #ffffff; transition: 0.2s;
        }
        input::placeholder { color: #9ca3af; }
        input:focus {
            outline: none; border-color: #facc15; background: #111827;
            box-shadow: 0 0 0 3px rgba(250, 204, 21, 0.2);
        }

        /* TOMBOL BERWARNA HIJAU */
        button {
            width: 100%; padding: 14px; background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
            color: #ffffff; border: none; border-radius: 6px; cursor: pointer;
            font-weight: 800; font-size: 14.5px; letter-spacing: 0.6px; margin-top: 12px;
            box-shadow: 0 8px 20px rgba(34, 197, 94, 0.35); transition: 0.2s;
        }
        button:hover {
            background: linear-gradient(135deg, #16a34a 0%, #15803d 100%);
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(34, 197, 94, 0.5);
        }

        .link { text-align: center; margin-top: 18px; font-size: 13.5px; color: #d1d5db; }
        .link a {
            color: #facc15; font-weight: 800; text-decoration: underline;
            text-decoration-color: #facc15; text-decoration-thickness: 2px;
        }
        .link a:hover { color: #fef08a; }

        /* Teks Branding Besar di Kanan */
        .hero-text-right { flex: 1; text-align: right; }
        .hero-text-right h1 {
            font-family: 'Racing Sans One', cursive, sans-serif;
            font-size: 64px; color: #facc15; letter-spacing: 3px; line-height: 1;
            text-shadow: 0 8px 25px rgba(0, 0, 0, 0.95);
        }
        .hero-text-right p {
            font-size: 14px; font-weight: 700; letter-spacing: 4px;
            color: #f3f4f6; margin-top: 8px; text-shadow: 0 4px 12px rgba(0, 0, 0, 0.95);
        }

        @media (max-width: 850px) {
            .main-container { flex-direction: column-reverse; }
            .hero-text-right { text-align: center; margin-bottom: 10px; }
            .hero-text-right h1 { font-size: 44px; }
        }
    </style>
</head>
<body>

<div class="navbar">
    <a href="login.php" class="logo-brand">GIGA GARAGE</a>
    <a href="login.php" class="btn-login-atas">MASUK AKUN</a>
</div>

<div class="main-container">
    <div class="regis-box">
        <div class="badge-judul">MEMBER BARU GIGA GARAGE</div>
        <h2>Daftar Akun</h2>
        <div class="sub">Proses cepat tanpa ribet. NIK dan KTP diisi saat booking nanti.</div>
        
        <?php echo $pesan; ?>
        
        <form method="POST" action="">
            <input type="text" name="nama" placeholder="Nama Lengkap" required>
            <input type="text" name="no_telp" placeholder="Nomor HP Utama" required>
            <input type="email" name="email" placeholder="Email Anda" required>
            <input type="password" name="password" placeholder="Buat Password" required>
            <button type="submit" name="daftar">DAFTAR SEKARANG</button>
        </form>
        <div class="link">Sudah punya akun? <a href="login.php">Login</a></div>
    </div>

    <div class="hero-text-right">
        <h1>GIGA GARAGE</h1>
        <p>JOIN & DRIVE WITH STYLE</p>
    </div>
</div>

</body>
</html>
