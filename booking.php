<?php
session_start();
include 'koneksi.php';

if (!isset($_SESSION['id_pelanggan']) || $_SESSION['role'] !== 'pelanggan') {
    header("Location: login.php");
    exit();
}

$id_pelanggan = $_SESSION['id_pelanggan'];
$pesan = "";

if (isset($_POST['kirim_booking'])) {
    $id_mobil = mysqli_real_escape_string($koneksi, $_POST['id_mobil']);
    $nik = mysqli_real_escape_string($koneksi, $_POST['nik']);
    $no_telp = mysqli_real_escape_string($koneksi, $_POST['no_telp']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['alamat']);
    $tgl_ambil = mysqli_real_escape_string($koneksi, $_POST['tgl_ambil']);
    $tgl_kembali = mysqli_real_escape_string($koneksi, $_POST['tgl_kembali']);
    $jam_ambil = mysqli_real_escape_string($koneksi, $_POST['jam_ambil']);
    $jam_kembali = $jam_ambil; 

    $query_mobil = mysqli_query($koneksi, "SELECT harga_sewa FROM mobil WHERE id_mobil = '$id_mobil'");
    $data_mobil = mysqli_fetch_assoc($query_mobil);
    $harga_sewa = $data_mobil['harga_sewa'];

    $tgl1 = new DateTime($tgl_ambil);
    $tgl2 = new DateTime($tgl_kembali);
    $jarak = $tgl1->diff($tgl2);
    $jumlah_hari = $jarak->days;
    if ($jumlah_hari <= 0) { $jumlah_hari = 1; }

    $total_biaya = $jumlah_hari * $harga_sewa;
    $target_dir = "uploads/";
    
    $foto_ktp_nama = time() . "_ktp_" . $_FILES["foto_ktp"]["name"];
    move_uploaded_file($_FILES["foto_ktp"]["tmp_name"], $target_dir . $foto_ktp_nama);

    $bukti_tf_nama = time() . "_tf_" . $_FILES["bukti_transfer"]["name"];
    move_uploaded_file($_FILES["bukti_transfer"]["tmp_name"], $target_dir . $bukti_tf_nama);

    $sql_booking = "INSERT INTO booking (id_pelanggan, id_mobil, nik_booking, no_telp_pesanan, alamat_lengkap, tanggal_pengambilan, tanggal_pengembalian, jam_pengambilan, jam_pengembalian, total_biaya, foto_ktp, bukti_transfer, status_transaksi) 
                    VALUES ('$id_pelanggan', '$id_mobil', '$nik', '$no_telp', '$alamat', '$tgl_ambil', '$tgl_kembali', '$jam_ambil', '$jam_kembali', '$total_biaya', '$foto_ktp_nama', '$bukti_tf_nama', 'Menunggu Konfirmasi')";

    if (mysqli_query($koneksi, $sql_booking)) {
        $id_booking_baru = mysqli_insert_id($koneksi);
        header("Location: status.php?id=" . $id_booking_baru);
        exit();
    } else {
        $pesan = "<div class='alert error'>Gagal memproses sewa.</div>";
    }
}

$daftar_mobil = mysqli_query($koneksi, "SELECT * FROM mobil WHERE status_mobil = 'Tersedia'");

// LOGIKA BARU: Mengambil data transaksi terakhir yang dilakukan pelanggan ini untuk tombol cek status
$cek_transaksi = mysqli_query($koneksi, "SELECT id_booking FROM booking WHERE id_pelanggan = '$id_pelanggan' ORDER BY id_booking DESC LIMIT 1");
$data_transaksi = mysqli_fetch_assoc($cek_transaksi);
$id_booking_terakhir = $data_transaksi['id_booking'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Giga Garage — Sewa Mobil</title>
    <link href="https://googleapis.com" rel="stylesheet">
    <style>
        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', Arial, sans-serif; }
        body {
            background-color: #09090b;
            background-image: radial-gradient(circle at 50% 0%, rgba(250, 204, 21, 0.18), transparent 55%);
            padding: 25px 15px;
            margin: 0;
            color: #ffffff;
        }
        .container {
            max-width: 1160px;
            margin: 0 auto;
            background: #121215;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.85);
            border: 1px solid #27272a;
        }
        /* Garis Aksen Kuning-Hitam ala Garasi Otomotif */
        .hazard-bar {
            height: 8px;
            background: repeating-linear-gradient(
                -45deg,
                #facc15,
                #facc15 15px,
                #09090b 15px,
                #09090b 30px
            );
        }
        .inner-wrap { padding: 28px; }
        
        /* Header Bar */
        .top-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #18181b;
            padding: 18px 24px;
            border-radius: 12px;
            border-left: 6px solid #facc15;
            margin-bottom: 26px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .brand-logo {
            font-family: 'Racing Sans One', cursive, sans-serif;
            font-size: 30px;
            color: #ffffff;
            letter-spacing: 2px;
            margin: 0;
        }
        .brand-logo span { color: #ffffff; }
        .sub-header { font-size: 12.5px; color: #ffffff; margin-top: 2px; }

        /* Semua Tombol Warna Hijau */
        .btn-hijau-link {
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: #ffffff;
            padding: 10px 16px;
            text-decoration: none;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 800;
            display: inline-block;
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
            transition: 0.2s;
        }
        .btn-hijau-link:hover { background: #15803d; transform: translateY(-2px); }

        button {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #22c55e, #16a34a);
            color: #ffffff;
            border: none;
            font-weight: 800;
            cursor: pointer;
            border-radius: 8px;
            font-size: 15px;
            margin-top: 12px;
            letter-spacing: 0.5px;
            box-shadow: 0 6px 20px rgba(34, 197, 94, 0.4);
            transition: 0.2s;
        }
        button:hover { background: #15803d; transform: translateY(-2px); }

        /* Tata Letak 2 Kolom */
        .flex-box { display: flex; gap: 28px; align-items: flex-start; }
        .kolom-katalog { flex: 1.3; }
        .kolom-form {
            flex: 1;
            background: #18181b;
            padding: 24px;
            border-radius: 12px;
            border: 1.5px solid #27272a;
            border-top: 5px solid #facc15;
        }

        /* Input & Label */
        .form-group { margin-bottom: 14px; }
        label { display: block; font-weight: 700; margin-bottom: 6px; font-size: 12.5px; color: #ffffff; text-transform: uppercase; letter-spacing: 0.5px; }
        input, select, textarea {
            width: 100%;
            padding: 11px 13px;
            border: 1.5px solid #3f3f46;
            border-radius: 8px;
            font-size: 13.5px;
            background: #09090b;
            color: #ffffff;
            transition: 0.2s;
        }
        input::placeholder, textarea::placeholder { color: #d4d4d8; }
        input:focus, select:focus, textarea:focus {
            outline: none;
            border-color: #facc15;
            box-shadow: 0 0 0 3px rgba(250, 204, 21, 0.2);
        }
        textarea { resize: none; }
        input[type="file"] { padding: 6px 0; background: none; border: none; color: #ffffff; }

        /* Kartu Katalog Armada */
        .grid-mobil { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 16px; margin-top: 14px; }
        .card-mobil {
            background: #18181b;
            border-radius: 10px;
            overflow: hidden;
            border: 1.5px solid #27272a;
            cursor: pointer;
            transition: 0.25s;
        }
        .card-mobil:hover {
            border-color: #facc15;
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(250, 204, 21, 0.2);
        }
        .card-mobil img { width: 100%; height: 125px; object-fit: cover; display: block; }
        .card-body-katalog { padding: 12px; }
        .card-info-nama { font-size: 14.5px; font-weight: 800; color: #ffffff; margin-bottom: 6px; }
        .card-meta { display: flex; justify-content: space-between; align-items: center; margin-top: 8px; padding-top: 8px; border-top: 1px solid #27272a; }
        .card-info-plat { font-size: 11px; color: #ffffff; background: rgba(250, 204, 21, 0.12); border: 1px solid rgba(250, 204, 21, 0.4); padding: 2px 7px; border-radius: 4px; font-weight: 700; }
        .card-info-harga { font-size: 13px; font-weight: 800; color: #ffffff; }

        .alert { padding: 12px; border-radius: 8px; margin-bottom: 18px; font-weight: bold; background: #7f1d1d; color: #ffffff; font-size: 13px; border: 1px solid #ef4444; }
        @media (max-width: 850px) { .flex-box { flex-direction: column; } }
    </style>
</head>
<body>
<div class="container">
    <div class="hazard-bar"></div>
    <div class="inner-wrap">
        
        <div class="top-header">
            <div>
                <h2 class="brand-logo">GIGA <span>GARAGE</span></h2>
                <div class="sub-header">Halo, <strong style="color:#facc15;"><?php echo htmlspecialchars($_SESSION['nama'] ?? 'Pelanggan'); ?></strong> — Pilih armada terbaik untuk perjalanan Anda</div>
            </div>
            <div style="display: flex; gap: 10px;">
                <?php if ($id_booking_terakhir): ?>
                    <a href="status.php?id=<?php echo $id_booking_terakhir; ?>" class="btn-hijau-link">⏳ Cek Status Booking</a>
                <?php endif; ?>
                <a href="logout.php" class="btn-hijau-link">Logout</a>
            </div>
        </div>

        <?php echo $pesan; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <div class="flex-box">
                
                <div class="kolom-katalog">
                    <div style="background: #18181b; padding: 18px; border-radius: 12px; border: 1.5px solid #27272a; margin-bottom: 20px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label>Pilih Armada Mobil</label>
                            <select name="id_mobil" id="select_mobil" required>
                                <option value="">-- Klik atau Pilih Mobil di Bawah --</option>
                                <?php while($row = mysqli_fetch_assoc($daftar_mobil)): ?>
                                    <option value="<?php echo $row['id_mobil']; ?>"><?php echo $row['merk_mobil']; ?> - Rp <?php echo number_format($row['harga_sewa'],0,',','.'); ?> / hari</option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>

                    <label>Katalog Armada Tersedia (Klik Kartu untuk Memilih)</label>
<div class="grid-mobil">
<?php 
if (mysqli_num_rows($daftar_mobil) > 0) {
    mysqli_data_seek($daftar_mobil, 0); 
    while($img = mysqli_fetch_assoc($daftar_mobil)): 
?>
    <div class="card-mobil"
        onclick="
            document.getElementById('select_mobil').value='<?php echo $img['id_mobil']; ?>';
            bukaModalMobil(
                '<?php echo htmlspecialchars($img['merk_mobil']); ?>',
                '<?php echo $img['foto_mobil']; ?>',
                '<?php echo htmlspecialchars($img['plat_nomor']); ?>',
                <?php echo $img['harga_sewa']; ?>
            );
        "
    >
        <img src="assets/<?php echo $img['foto_mobil']; ?>" alt="Mobil">
        <div class="card-body-katalog">
            <div class="card-info-nama"><?php echo htmlspecialchars($img['merk_mobil']); ?></div>
            <div class="card-meta">
                <span class="card-info-plat"><?php echo htmlspecialchars($img['plat_nomor']); ?></span>
                <span class="card-info-harga">Rp <?php echo number_format($img['harga_sewa'], 0, ',', '.'); ?>/hr</span>
            </div>
        </div>
    </div>
<?php 
    endwhile; 
} 
?>
           </div>
            </div>

            <div class="kolom-form">
                <div class="form-group"><label>NIK KTP</label><input type="text" name="nik" placeholder="16 digit NIK" required></div>
                <div class="form-group"><label>No HP Pesanan</label><input type="text" name="no_telp" placeholder="Contoh: 08123xxx" required></div>
                <div class="form-group"><label>Alamat Lengkap</label><textarea name="alamat" rows="2" placeholder="Sesuai KTP..." required></textarea></div>
                <div class="form-group"><label>Tanggal Ambil</label><input type="date" name="tgl_ambil" required></div>
                <div class="form-group"><label>Tanggal Kembali</label><input type="date" name="tgl_kembali" required></div>
                <div class="form-group"><label>Jam Pengambilan</label><input type="time" name="jam_ambil" required></div>
                <div class="form-group"><label>Foto KTP</label><input type="file" name="foto_ktp" accept="image/*" required></div>
                
                <div class="form-group">
                    <label>Informasi Rekening Pembayaran</label>
                    <div style="background: #e2f0d9; border: 1px solid #a9d18e; color: #385723; padding: 10px; border-radius: 4px; font-size: 13px; margin-bottom: 8px; font-weight: bold; line-height: 1.4;">
                        No. Rekening: BRI 357301038828537<br>
                        Nama : Yosef Ratzinger Yanloys Lado
                    </div>
                    <label>Bukti Transfer</label>
                    <input type="file" name="bukti_transfer" accept="image/*" required>
                </div>
                
                <button type="submit" name="kirim_booking">Kirim Booking</button>
            </div>
            
        </div>
    </form>
</div>
<div id="modalMobil" style="
    display:none; position:fixed; top:0; left:0; width:100%; height:100%;
    background:rgba(0,0,0,0.65); backdrop-filter:blur(2px);
    justify-content:center; align-items:center; z-index:9999;
">
    <div style="
        background:#18181b; padding:18px; border-radius:14px;
        width:85%; max-width:300px;   /* <<< DIKECILKAN */
        border:1px solid #27272a;
        box-shadow:0 10px 30px rgba(0,0,0,0.6);
        animation:fadeIn 0.25s ease;
    ">
        <h3 id="modalNama" style="margin-top:0; color:#facc15; font-size:18px; text-align:center;"></h3>

        <img id="modalFoto" src="" style="
            width:100%; height:150px; object-fit:cover;
            border-radius:8px; margin-bottom:12px;
        ">

        <p style="margin:6px 0; font-size:13px;">
            <strong>Plat Nomor:</strong> <span id="modalPlat"></span>
        </p>
        <p style="margin:6px 0; font-size:13px;">
            <strong>Harga Sewa:</strong> <span id="modalHarga"></span>
        </p>

        <button onclick="tutupModal()" style="
            margin-top:15px; width:100%; padding:10px;
            background:#22c55e; border:none; border-radius:8px;
            font-weight:bold; cursor:pointer; font-size:14px;
        ">Tutup</button>
    </div>
</div>

<style>
@keyframes fadeIn {
    from { opacity:0; transform:scale(0.9); }
    to { opacity:1; transform:scale(1); }
}
</style>
<script>
function bukaModalMobil(nama, foto, plat, harga) {
    document.getElementById('modalNama').innerText = nama;
    document.getElementById('modalFoto').src = 'assets/' + foto;
    document.getElementById('modalPlat').innerText = plat;
    document.getElementById('modalHarga').innerText = 'Rp ' + harga.toLocaleString() + ' / hari';

    document.getElementById('modalMobil').style.display = 'flex';
}

function tutupModal() {
    document.getElementById('modalMobil').style.display = 'none';
}
</script>
</body>
</html>
