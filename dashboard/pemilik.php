<?php
session_start();
include '../koneksi.php';
date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'owner') {
    header("Location: ../login.php");
    exit();
}

$pesan = "";
if (isset($_POST['tambah_admin'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);

    $cek = mysqli_query($koneksi, "SELECT * FROM users WHERE username='$username'");
    if (mysqli_num_rows($cek) > 0) {
        $pesan = "<div class='alert alert-error'>⚠️ Username sudah ada!</div>";
    } else {
        mysqli_query($koneksi, "INSERT INTO users (nama, username, password, role) VALUES ('$nama', '$username', '$password', 'admin')");
        $pesan = "<div class='alert alert-sukses'>✅ Admin baru berhasil disimpan ke database!</div>";
    }
}

if (isset($_GET['hapus_admin'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['hapus_admin']);
    mysqli_query($koneksi, "DELETE FROM users WHERE id_user='$id' AND role='admin'");
    header("Location: pemilik.php");
    exit();
}

// Filter Bulan & Tahun (Default: Bulan & Tahun saat ini)
$bulan_pilih = isset($_GET['bulan']) ? $_GET['bulan'] : date('m');
$tahun_pilih = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');

$nama_bulan_list = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April',
    '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus',
    '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$label_bulan_aktif = $nama_bulan_list[$bulan_pilih] . ' ' . $tahun_pilih;

// 1. TOTAL OMZET KESELURUHAN (SEMUA WAKTU)
$data_untung = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT SUM(total_biaya) AS total FROM booking WHERE status_transaksi = 'Telah Dikonfirmasi'"));
$total_keuntungan = $data_untung['total'] ?? 0;

// 2. RINGKASAN KHUSUS BULAN INI (TOTAL MOBIL DISEWA & KEUNTUNGAN BULAN INI)
$q_ringkasan_bulan = mysqli_fetch_assoc(mysqli_query($koneksi, "
    SELECT 
        COUNT(id_booking) AS total_sewa_bulan,
        IFNULL(SUM(total_biaya), 0) AS omzet_bulan
    FROM booking 
    WHERE status_transaksi = 'Telah Dikonfirmasi' 
      AND MONTH(tanggal_pengambilan) = '$bulan_pilih' 
      AND YEAR(tanggal_pengambilan) = '$tahun_pilih'
"));
$total_sewa_bulan_ini = $q_ringkasan_bulan['total_sewa_bulan'] ?? 0;
$omzet_bulan_ini      = $q_ringkasan_bulan['omzet_bulan'] ?? 0;

// 3. DATA GRAFIK KEUNTUNGAN SETIAP BULAN (JAN - DES PADA TAHUN TERPILIH)
$data_grafik_bulanan = array_fill(1, 12, 0);
$q_grafik = mysqli_query($koneksi, "
    SELECT MONTH(tanggal_pengambilan) AS bulan_ke, SUM(total_biaya) AS total_bulanan
    FROM booking
    WHERE status_transaksi = 'Telah Dikonfirmasi' AND YEAR(tanggal_pengambilan) = '$tahun_pilih'
    GROUP BY MONTH(tanggal_pengambilan)
");
while ($g = mysqli_fetch_assoc($q_grafik)) {
    $data_grafik_bulanan[(int)$g['bulan_ke']] = (int)$g['total_bulanan'];
}
$json_grafik_pendapatan = json_encode(array_values($data_grafik_bulanan));

// 4. AMBIL DAFTAR STAF ADMIN
$daftar_admin = mysqli_query($koneksi, "SELECT * FROM users WHERE role = 'admin'");

// 5. LAPORAN PENDAPATAN PER MOBIL PADA BULAN TERPILIH (TERMASUK DENDA DARI KELOLA TRANSAKSI)
$query_performa_mobil = mysqli_query($koneksi, "
    SELECT 
        mobil.id_mobil,
        mobil.merk_mobil,
        mobil.plat_nomor,
        mobil.foto_mobil,
        COUNT(booking.id_booking) AS total_disewa,
        IFNULL(SUM(booking.total_biaya), 0) AS total_pendapatan_mobil
    FROM mobil
    LEFT JOIN booking ON mobil.id_mobil = booking.id_mobil 
        AND booking.status_transaksi = 'Telah Dikonfirmasi'
        AND MONTH(booking.tanggal_pengambilan) = '$bulan_pilih'
        AND YEAR(booking.tanggal_pengambilan) = '$tahun_pilih'
    GROUP BY mobil.id_mobil
    ORDER BY total_pendapatan_mobil DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Owner - Giga Garage</title>
    <link href="https://googleapis.com" rel="stylesheet">
    <script src="https://jsdelivr.net"></script>
    <style>
        * { box-sizing: border-box; font-family: 'Plus Jakarta Sans', Arial, sans-serif; }
        body {
            background-color: #09090b;
            background-image: radial-gradient(circle at top right, rgba(250, 204, 21, 0.14), transparent 45%),
                              radial-gradient(circle at bottom left, rgba(234, 179, 8, 0.1), transparent 45%);
            padding: 25px 15px; margin: 0; color: #111827;
        }
        .wrapper {
            max-width: 1120px; margin: 0 auto; background: #ffffff;
            border-radius: 16px; overflow: hidden;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.65);
            border-top: 6px solid #facc15;
        }
        .header {
            background: #09090b; padding: 20px 28px;
            display: flex; justify-content: space-between; align-items: center;
            border-bottom: 3px solid #facc15; flex-wrap: wrap; gap: 12px;
        }
        .brand-logo {
            font-family: 'Racing Sans One', cursive, sans-serif;
            font-size: 28px; color: #ffffff; letter-spacing: 1.5px; margin: 0;
        }
        .brand-logo span { background: #facc15; color: #09090b; padding: 2px 9px; border-radius: 5px; }
        .sub-header { font-size: 12.5px; color: #9ca3af; margin-top: 3px; }
        
        .btn-logout {
            background: #dc2626; color: #ffffff; padding: 10px 18px;
            text-decoration: none; border-radius: 7px; font-weight: 800;
            font-size: 13px; transition: 0.2s; box-shadow: 0 4px 12px rgba(220, 38, 38, 0.35);
        }
        .btn-logout:hover { background: #b91c1c; transform: translateY(-1px); }

        .content-body { padding: 28px; }

        /* Filter Bulan Kuning-Hitam */
        .filter-bar {
            background: #fefce8; padding: 14px 18px; border-radius: 10px;
            border: 1.5px solid #facc15; margin-bottom: 24px;
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 12px;
        }
        .filter-bar select {
            padding: 8px 12px; border-radius: 6px; border: 1.5px solid #111827;
            font-size: 13px; font-weight: 700; background: #ffffff; color: #111827;
        }
        .filter-bar button {
            padding: 9px 16px; border-radius: 6px; background: #16a34a;
            color: #ffffff; border: none; font-weight: 800; font-size: 13px;
            cursor: pointer; transition: 0.2s; box-shadow: 0 3px 10px rgba(22, 163, 74, 0.3);
        }
        .filter-bar button:hover { background: #15803d; }

        /* 3 Kartu Statistik Kuning - Hitam - Putih */
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; margin-bottom: 28px; }
        .stat-card { padding: 22px; border-radius: 12px; box-shadow: 0 8px 20px rgba(0,0,0,0.08); position: relative; overflow: hidden; }
        .stat-card small { font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.6px; display: block; margin-bottom: 8px; font-weight: 800; }
        .stat-card .angka { font-size: 24px; font-weight: 800; }
        
        .card-kuning { background: linear-gradient(135deg, #facc15, #eab308); color: #09090b; border: 1.5px solid #ca8a04; }
        .card-hitam { background: linear-gradient(135deg, #111827, #09090b); color: #facc15; border-bottom: 4px solid #facc15; }
        .card-putih { background: #f9fafb; color: #111827; border: 2px solid #111827; border-left: 6px solid #16a34a; }

        /* Grafik Container */
        .chart-box {
            background: #ffffff; border: 1.5px solid #e5e7eb; border-top: 5px solid #111827;
            border-radius: 12px; padding: 22px; margin-bottom: 30px;
            box-shadow: 0 6px 18px rgba(0,0,0,0.04);
        }

        .flex { display: flex; gap: 24px; margin-bottom: 10px; }
        .flex-child { flex: 1; }
        input {
            width: 100%; padding: 10px 12px; margin-bottom: 11px;
            border: 1.5px solid #cbd5e1; border-radius: 6px; font-size: 13.5px;
        }
        input:focus { outline: none; border-color: #eab308; box-shadow: 0 0 0 3px rgba(250, 204, 21, 0.25); }
        
        table { width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 13.5px; border-radius: 8px; overflow: hidden; }
        th, td { border: 1px solid #e5e7eb; padding: 11px 12px; text-align: left; }
        th { background: #111827; color: #facc15; font-weight: 800; text-transform: uppercase; font-size: 12px; letter-spacing: 0.5px; }
        tr:nth-child(even) { background: #f9fafb; }
        
        .alert { padding: 11px 14px; border-radius: 6px; margin-bottom: 15px; font-weight: bold; font-size: 13px; }
        .alert-sukses { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        
        .section-title { margin-top: 10px; color: #111827; border-left: 5px solid #facc15; padding-left: 12px; font-size: 18px; font-weight: 800; }
        .img-mobil { width: 60px; height: 42px; object-fit: cover; border-radius: 5px; border: 1.5px solid #facc15; }
        .txt-sukses { color: #16a34a; font-weight: 800; }
        .btn-simpan-admin {
            width: 100%; padding: 12px; background: #16a34a; color: #ffffff;
            border: none; cursor: pointer; font-weight: 800; border-radius: 6px;
            font-size: 13.5px; transition: 0.2s; box-shadow: 0 4px 12px rgba(22, 163, 74, 0.3);
        }
        .btn-simpan-admin:hover { background: #15803d; }
        @media (max-width: 850px) { .stats-grid, .flex { grid-template-columns: 1fr; flex-direction: column; } }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="header">
        <div>
            <h2 class="brand-logo">GIGA <span>GARAGE</span></h2>
            <div class="sub-header">Dashboard Eksekutif & Laporan Keuangan Owner</div>
        </div>
        <a href="../logout.php" onclick="return confirm('Yakin ingin keluar dari sistem?')" class="btn-logout">Logout</a>
    </div>

    <div class="content-body">
        <form method="GET" action="" class="filter-bar">
            <div>
                <strong>📅 Periode Laporan Aktif:</strong> <span style="background:#111827; color:#facc15; padding:4px 10px; border-radius:5px; font-weight:800; margin-left:4px;"><?php echo $label_bulan_aktif; ?></span>
            </div>
            <div style="display:flex; gap:8px; align-items:center;">
                <select name="bulan">
                    <?php foreach ($nama_bulan_list as $kode_bln => $nama_bln) : ?>
                        <option value="<?php echo $kode_bln; ?>" <?php echo ($bulan_pilih == $kode_bln) ? 'selected' : ''; ?>><?php echo $nama_bln; ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="tahun">
                    <?php for ($th = date('Y') - 2; $th <= date('Y') + 1; $th++) : ?>
                        <option value="<?php echo $th; ?>" <?php echo ($tahun_pilih == $th) ? 'selected' : ''; ?>><?php echo $th; ?></option>
                    <?php endfor; ?>
                </select>
                <button type="submit">Tampilkan Data</button>
            </div>
        </form>

        <div class="stats-grid">
            <div class="stat-card card-kuning">
                <small>Keuntungan Bulan <?php echo $label_bulan_aktif; ?></small>
                <div class="angka">Rp <?php echo number_format($omzet_bulan_ini, 0, ',', '.'); ?></div>
            </div>
            <div class="stat-card card-hitam">
                <small style="color:#d1d5db;">Total Mobil Disewa (<?php echo $label_bulan_aktif; ?>)</small>
                <div class="angka"><?php echo $total_sewa_bulan_ini; ?> Unit / Transaksi</div>
            </div>
            <div class="stat-card card-putih">
                <small style="color:#4b5563;">Total Omzet Keseluruhan</small>
                <div class="angka" style="color:#16a34a;">Rp <?php echo number_format($total_keuntungan, 0, ',', '.'); ?></div>
            </div>
        </div>

        <div class="chart-box">
            <h3 style="margin-top:0; color:#111827; font-size:17px;">📈 Grafik Keuntungan Bulanan Tahun <?php echo $tahun_pilih; ?> (Termasuk Denda)</h3>
            <canvas id="grafikKeuntungan" height="90"></canvas>
        </div>

        <h3 class="section-title">📊 Rincian Keuntungan Per Mobil — <?php echo $label_bulan_aktif; ?></h3>
        <table>
            <thead>
                <tr>
                    <th>Foto</th>
                    <th>Armada Mobil</th>
                    <th>Plat Nomor</th>
                    <th style="text-align: center;">Total Disewa (Bulan Ini)</th>
                    <th style="text-align: right;">Keuntungan Mobil (Sewa + Denda)</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($mobil = mysqli_fetch_assoc($query_performa_mobil)) : ?>
                <tr>
                    <td><img src="../assets/<?php echo $mobil['foto_mobil']; ?>" class="img-mobil" alt="Mobil"></td>
                    <td><b><?php echo htmlspecialchars($mobil['merk_mobil']); ?></b></td>
                    <td><span style="background:#fef08a; color:#111827; padding:2px 7px; border-radius:4px; font-weight:800; font-size:12px;"><?php echo htmlspecialchars($mobil['plat_nomor']); ?></span></td>
                    <td style="text-align: center;"><b style="color:#111827;"><?php echo $mobil['total_disewa']; ?> x</b> disewa</td>
                    <td style="text-align: right;" class="txt-sukses">Rp <?php echo number_format($mobil['total_pendapatan_mobil'], 0, ',', '.'); ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <br>
        <?php echo $pesan; ?>

        <div class="flex" style="margin-top: 25px;">
            <div class="flex-child">
                <h3 class="section-title">👥 Daftar Staf Admin</h3>
                <table>
                    <thead>
                        <tr><th>Nama</th><th>Username</th><th>Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php while ($a = mysqli_fetch_assoc($daftar_admin)) : ?>
                        <tr>
                            <td><b><?php echo htmlspecialchars($a['nama']); ?></b></td>
                            <td><code><?php echo htmlspecialchars($a['username']); ?></code></td>
                            <td><a href="pemilik.php?hapus_admin=<?php echo $a['id_user']; ?>" style="color:#dc2626; font-weight:bold; text-decoration:none;" onclick="return confirm('Hapus admin ini dari database?')">🗑️ Hapus</a></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="flex-child" style="background:#f9fafb; padding:20px; border-radius:10px; border:2px solid #111827; border-top:5px solid #facc15;">
                <h3 style="margin-top:0; color:#111827; font-size:16px;">➕ Tambah Akun Admin</h3>
                <form method="POST" action="">
                    <input type="text" name="nama" placeholder="Nama Lengkap" required>
                    <input type="text" name="username" placeholder="Username Baru" required>
                    <input type="password" name="password" placeholder="Password" required>
                    <button type="submit" name="tambah_admin" class="btn-simpan-admin">SIMPAN KE DATABASE</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
const ctx = document.getElementById('grafikKeuntungan').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'],
        datasets: [{
            label: 'Total Keuntungan (Rp)',
            data: <?php echo $json_grafik_pendapatan; ?>,
            backgroundColor: '#facc15',
            borderColor: '#111827',
            borderWidth: 2,
            borderRadius: 6,
            hoverBackgroundColor: '#111827'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return 'Rp ' + context.parsed.y.toLocaleString('id-ID');
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return 'Rp ' + value.toLocaleString('id-ID');
                    }
                }
            }
        }
    }
});
</script>
</body>
</html>
