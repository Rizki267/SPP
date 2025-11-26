<?php
include "plugin/header.php";

// Pastikan yang login adalah siswa
if ($_SESSION['level'] != 'siswa') {
    header("Location: unauthorized.php");
    exit();
}

// AMBIL NISN DARI SESSION YANG ADA
if (isset($_SESSION['nisn'])) {
    $nisn = $_SESSION['nisn'];
} elseif (isset($_SESSION['id_siswa'])) {
    $nisn = $_SESSION['id_siswa'];
} elseif (isset($_SESSION['username'])) {
    $nisn = $_SESSION['username'];
} else {
    echo '<div class="container mt-4">
            <div class="alert alert-danger">
                Data session tidak valid. Silakan login kembali.
            </div>
          </div>';
    include "plugin/footer.php";
    exit();
}

// Ambil data siswa
$siswa_query = $conn->prepare("
    SELECT s.*, k.nama_kelas, sp.nominal as nominal_spp 
    FROM siswa s 
    JOIN kelas k ON s.id_kelas = k.id_kelas 
    JOIN spp sp ON s.id_spp = sp.id_spp 
    WHERE s.nisn = ?
");
$siswa_query->bind_param("s", $nisn);
$siswa_query->execute();
$siswa_result = $siswa_query->get_result();
$siswa_data = $siswa_result->fetch_assoc();
$siswa_query->close();

if (!$siswa_data) {
    echo '<div class="container mt-4">
            <div class="alert alert-danger">
                Data siswa tidak ditemukan.
            </div>
          </div>';
    include "plugin/footer.php";
    exit();
}

// Ambil total pembayaran semua tahun
$pembayaran_query = $conn->prepare("
    SELECT SUM(jumlah_bayar) as total_bayar 
    FROM pembayaran 
    WHERE nisn = ?
");
$pembayaran_query->bind_param("s", $nisn);
$pembayaran_query->execute();
$pembayaran_result = $pembayaran_query->get_result();
$pembayaran_data = $pembayaran_result->fetch_assoc();
$pembayaran_query->close();

$total_bayar = $pembayaran_data['total_bayar'] ?? 0;

// Cek status bulan ini
$bulan_ini = date('F');
$tahun_ini = date('Y');
$status_bulan_ini = "Belum Bayar";
$tanggal_bayar = "-";

$status_query = $conn->prepare("
    SELECT tgl_bayar 
    FROM pembayaran 
    WHERE nisn = ? AND bulan_dibayar = ? AND tahun_dibayar = ?
");
$status_query->bind_param("sss", $nisn, $bulan_ini, $tahun_ini);
$status_query->execute();
$status_result = $status_query->get_result();

if ($status_data = $status_result->fetch_assoc()) {
    $status_bulan_ini = "Lunas";
    $tanggal_bayar = date('d/m/Y', strtotime($status_data['tgl_bayar']));
}
$status_query->close();

// Hitung tunggakan tahun ini
$bulan_sekarang = date('n'); // 1-12
$total_seharusnya_tahun_ini = $bulan_sekarang * $siswa_data['nominal_spp'];

$pembayaran_tahun_ini_query = $conn->prepare("
    SELECT SUM(jumlah_bayar) as total_bayar_tahun_ini 
    FROM pembayaran 
    WHERE nisn = ? AND tahun_dibayar = ?
");
$pembayaran_tahun_ini_query->bind_param("ss", $nisn, $tahun_ini);
$pembayaran_tahun_ini_query->execute();
$pembayaran_tahun_ini_result = $pembayaran_tahun_ini_query->get_result();
$pembayaran_tahun_ini_data = $pembayaran_tahun_ini_result->fetch_assoc();
$pembayaran_tahun_ini_query->close();

$total_bayar_tahun_ini = $pembayaran_tahun_ini_data['total_bayar_tahun_ini'] ?? 0;
$tunggakan = max(0, $total_seharusnya_tahun_ini - $total_bayar_tahun_ini);

// Ambil riwayat pembayaran untuk tabel
$riwayat_query = $conn->prepare("
    SELECT bulan_dibayar, tahun_dibayar, jumlah_bayar, tgl_bayar 
    FROM pembayaran 
    WHERE nisn = ? 
    ORDER BY tahun_dibayar DESC, FIELD(bulan_dibayar,
        'Januari','Februari','Maret','April','Mei','Juni',
        'Juli','Agustus','September','Oktober','November','Desember'
    ) DESC
");
$riwayat_query->bind_param("s", $nisn);
$riwayat_query->execute();
$riwayat_result = $riwayat_query->get_result();

$tabel_riwayat = "";
if ($riwayat_result->num_rows > 0) {
    while($riwayat = $riwayat_result->fetch_assoc()) {
        $status = "Lunas";
        $tabel_riwayat .= "
            <tr>
                <td>{$riwayat['bulan_dibayar']} {$riwayat['tahun_dibayar']}</td>
                <td>Rp " . number_format($riwayat['jumlah_bayar'],0,',','.') . "</td>
                <td>" . date('d/m/Y', strtotime($riwayat['tgl_bayar'])) . "</td>
                <td><span class='badge bg-success'>$status</span></td>
            </tr>
        ";
    }
} else {
    $tabel_riwayat = "
        <tr>
            <td colspan='4' class='text-center'>Belum ada riwayat pembayaran</td>
        </tr>
    ";
}
$riwayat_query->close();
?>

<div class="container mt-4">

    <!-- Header Profil -->
    <div class="card shadow-sm mb-4">
        <div class="card-body d-flex align-items-center">
            <div>
                <h4 class="mb-1"><?= htmlspecialchars($siswa_data['nama']); ?></h4>
                <p class="mb-0">Kelas: <?= htmlspecialchars($siswa_data['nama_kelas']); ?></p>
                <p class="mb-0">NISN: <?= htmlspecialchars($siswa_data['nisn']); ?></p>
            </div>
        </div>
    </div>

    <!-- Kartu Status -->
    <div class="row">
        <div class="col-md-4">
            <div class="card shadow-sm text-white bg-success mb-3">
                <div class="card-body">
                    <h5 class="card-title">Status Bulan Ini</h5>
                    <p class="card-text"><?= $status_bulan_ini; ?></p>
                    <small><?= $tanggal_bayar; ?></small>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm bg-primary text-white mb-3">
                <div class="card-body">
                    <h5 class="card-title">Total Sudah Dibayar</h5>
                    <p class="card-text">Rp <?= number_format($total_bayar,0,',','.'); ?></p>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm bg-danger text-white mb-3">
                <div class="card-body">
                    <h5 class="card-title">Tunggakan</h5>
                    <p class="card-text">Rp <?= number_format($tunggakan,0,',','.'); ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Riwayat -->
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">
            Riwayat Pembayaran
        </div>
        <div class="card-body">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Bulan</th>
                        <th>Jumlah</th>
                        <th>Tanggal Bayar</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?= $tabel_riwayat; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php
include "plugin/footer.php";