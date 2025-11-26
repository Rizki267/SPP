<?php
include "plugin/header.php";

// Pastikan yang login adalah admin atau petugas
if ($_SESSION['level'] != 'admin' && $_SESSION['level'] != 'petugas') {
    header("Location: unauthorized.php");
    exit();
}

// Ambil statistik sederhana
// Total Siswa
$siswa_query = $conn->query("SELECT COUNT(*) as total FROM siswa");
$siswa_data = $siswa_query->fetch_assoc();
$total_siswa = $siswa_data['total'];

// Total Pembayaran Semua Waktu
$total_semua_query = $conn->query("SELECT SUM(jumlah_bayar) as total FROM pembayaran");
$total_semua_data = $total_semua_query->fetch_assoc();
$total_semua = $total_semua_data['total'] ?? 0;

// PERBAIKAN: Hitung siswa yang BELUM LUNAS (masih ada tunggakan)
$tunggakan_query = $conn->query("
    SELECT COUNT(*) as total 
    FROM (
        SELECT s.nisn, s.nama, 
               (SELECT COUNT(*) FROM pembayaran p WHERE p.nisn = s.nisn) as total_bulan_bayar,
               (SELECT sp.nominal FROM spp sp WHERE sp.id_spp = s.id_spp) as nominal_spp,
               s.id_spp,
               (SELECT sp.tahun FROM spp sp WHERE sp.id_spp = s.id_spp) as tahun_spp
        FROM siswa s
    ) as data_siswa
    WHERE total_bulan_bayar < (YEAR(CURDATE()) - tahun_spp + 1) * 12
");
$tunggakan_data = $tunggakan_query->fetch_assoc();
$total_tunggakan = $tunggakan_data['total'] ?? 0;

// Hitung siswa yang SUDAH LUNAS
$lunas_query = $conn->query("
    SELECT COUNT(*) as total 
    FROM (
        SELECT s.nisn, 
               (SELECT COUNT(*) FROM pembayaran p WHERE p.nisn = s.nisn) as total_bulan_bayar,
               s.id_spp,
               (SELECT sp.tahun FROM spp sp WHERE sp.id_spp = s.id_spp) as tahun_spp
        FROM siswa s
    ) as data_siswa
    WHERE total_bulan_bayar >= (YEAR(CURDATE()) - tahun_spp + 1) * 12
");
$lunas_data = $lunas_query->fetch_assoc();
$total_lunas = $lunas_data['total'] ?? 0;

// Alternatif lebih sederhana: Hitung berdasarkan bulan berjalan
$bulan_ini = date('n'); // 1-12
$tahun_ini = date('Y');

$belum_lunas_simple = $conn->query("
    SELECT COUNT(*) as total 
    FROM siswa s 
    WHERE (SELECT COUNT(*) FROM pembayaran p WHERE p.nisn = s.nisn AND p.tahun_dibayar = '$tahun_ini') < $bulan_ini
");
$belum_lunas_data = $belum_lunas_simple->fetch_assoc();
$total_belum_lunas_simple = $belum_lunas_data['total'] ?? 0;

// Gunakan yang sederhana untuk tampilan
$total_tunggakan = $total_belum_lunas_simple;
$total_lunas = $total_siswa - $total_tunggakan;

// Data untuk Chart Penghasilan 6 Bulan Terakhir
$chart_data = [];
$bulan_labels = [];
$bulan_values = [];

for ($i = 5; $i >= 0; $i--) {
    $bulan = date('Y-m', strtotime("-$i months"));
    $bulan_label = date('M Y', strtotime($bulan));
    
    $query = $conn->query("
        SELECT COALESCE(SUM(jumlah_bayar), 0) as total 
        FROM pembayaran 
        WHERE YEAR(tgl_bayar) = YEAR('$bulan-01') 
        AND MONTH(tgl_bayar) = MONTH('$bulan-01')
    ");
    $data = $query->fetch_assoc();
    $total_bulan = $data['total'] ?? 0;
    
    $bulan_labels[] = $bulan_label;
    $bulan_values[] = $total_bulan;
}

// Data untuk Chart Penghasilan per Tahun
$tahun_labels = [];
$tahun_values = [];

for ($i = 2; $i >= 0; $i--) {
    $tahun = date('Y') - $i;
    
    $query = $conn->query("
        SELECT COALESCE(SUM(jumlah_bayar), 0) as total 
        FROM pembayaran 
        WHERE YEAR(tgl_bayar) = $tahun
    ");
    $data = $query->fetch_assoc();
    $total_tahun = $data['total'] ?? 0;
    
    $tahun_labels[] = $tahun;
    $tahun_values[] = $total_tahun;
}

// Data untuk Chart Pembayaran per Kelas
$kelas_query = $conn->query("
    SELECT k.nama_kelas, COUNT(p.id_pembayaran) as total_pembayaran
    FROM kelas k
    LEFT JOIN siswa s ON k.id_kelas = s.id_kelas
    LEFT JOIN pembayaran p ON s.nisn = p.nisn AND YEAR(p.tgl_bayar) = YEAR(CURDATE())
    GROUP BY k.id_kelas, k.nama_kelas
    ORDER BY total_pembayaran DESC
    LIMIT 5
");

$kelas_labels = [];
$kelas_values = [];

while ($row = $kelas_query->fetch_assoc()) {
    $kelas_labels[] = $row['nama_kelas'];
    $kelas_values[] = $row['total_pembayaran'];
}

// Data Statistik Hari Ini
$hari_ini = date('Y-m-d');
$pembayaran_hari_ini_query = $conn->query("
    SELECT COUNT(*) as jumlah, COALESCE(SUM(jumlah_bayar), 0) as total 
    FROM pembayaran 
    WHERE DATE(tgl_bayar) = '$hari_ini'
");
$pembayaran_hari_ini = $pembayaran_hari_ini_query->fetch_assoc();

// Data Statistik Bulan Ini
$bulan_ini = date('Y-m');
$pembayaran_bulan_ini_query = $conn->query("
    SELECT COUNT(*) as jumlah, COALESCE(SUM(jumlah_bayar), 0) as total 
    FROM pembayaran 
    WHERE YEAR(tgl_bayar) = YEAR('$bulan_ini-01') 
    AND MONTH(tgl_bayar) = MONTH('$bulan_ini-01')
");
$pembayaran_bulan_ini = $pembayaran_bulan_ini_query->fetch_assoc();
?>

<div class="container mt-4">

    <!-- Header -->
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <h4 class="mb-1">Dashboard <?= ucfirst($_SESSION['level']); ?></h4>
            <p class="mb-0">Selamat datang, <?= $_SESSION['nama_petugas'] ?? $_SESSION['username']; ?>!</p>
            <small class="text-muted"><?= date('d F Y'); ?></small>
        </div>
    </div>

    <!-- Statistik Utama -->
    <div class="row">
        <div class="col-md-3">
            <div class="card shadow-sm bg-primary text-white mb-3">
                <div class="card-body text-center">
                    <h5>Total Siswa</h5>
                    <h3><?= $total_siswa ?></h3>
                    <small>Siswa Terdaftar</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm bg-success text-white mb-3">
                <div class="card-body text-center">
                    <h5>Sudah Lunas</h5>
                    <h3><?= $total_lunas ?></h3>
                    <small>Siswa</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm bg-danger text-white mb-3">
                <div class="card-body text-center">
                    <h5>Belum Lunas</h5>
                    <h3><?= $total_tunggakan ?></h3>
                    <small>Ada Tunggakan</small>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card shadow-sm bg-info text-white mb-3">
                <div class="card-body text-center">
                    <h5>Total Pembayaran</h5>
                    <h3>Rp <?= number_format($total_semua,0,',','.') ?></h3>
                    <small>Semua Waktu</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistik Harian dan Bulanan -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-warning text-white">
                    <h6 class="mb-0"><i class="fas fa-calendar-day me-2"></i>Statistik Hari Ini</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6">
                            <h4><?= $pembayaran_hari_ini['jumlah'] ?? 0 ?></h4>
                            <small class="text-muted">Transaksi</small>
                        </div>
                        <div class="col-6">
                            <h4>Rp <?= number_format($pembayaran_hari_ini['total'] ?? 0,0,',','.') ?></h4>
                            <small class="text-muted">Pendapatan</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Statistik Bulan Ini</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6">
                            <h4><?= $pembayaran_bulan_ini['jumlah'] ?? 0 ?></h4>
                            <small class="text-muted">Transaksi</small>
                        </div>
                        <div class="col-6">
                            <h4>Rp <?= number_format($pembayaran_bulan_ini['total'] ?? 0,0,',','.') ?></h4>
                            <small class="text-muted">Pendapatan</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="row">
        <!-- Chart Penghasilan 6 Bulan Terakhir -->
        <div class="col-md-8">
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-chart-line me-2"></i>Penghasilan 6 Bulan Terakhir</h6>
                </div>
                <div class="card-body">
                    <canvas id="incomeChart" height="120"></canvas>
                </div>
            </div>
        </div>

        <!-- Chart Pembayaran per Kelas -->
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Pembayaran per Kelas (Tahun <?= date('Y') ?>)</h6>
                </div>
                <div class="card-body">
                    <canvas id="classChart" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Include Chart.js -->
<script src="assets/js/chart.js"></script>

<script>
// Chart Penghasilan 6 Bulan Terakhir
const incomeCtx = document.getElementById('incomeChart').getContext('2d');
const incomeChart = new Chart(incomeCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode($bulan_labels) ?>,
        datasets: [{
            label: 'Penghasilan (Rp)',
            data: <?= json_encode($bulan_values) ?>,
            borderColor: '#007bff',
            backgroundColor: 'rgba(0, 123, 255, 0.1)',
            borderWidth: 2,
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: {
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

// Chart Pembayaran per Kelas
const classCtx = document.getElementById('classChart').getContext('2d');
const classChart = new Chart(classCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($kelas_labels) ?>,
        datasets: [{
            label: 'Jumlah Pembayaran',
            data: <?= json_encode($kelas_values) ?>,
            backgroundColor: [
                '#FF6384',
                '#36A2EB',
                '#FFCE56',
                '#4BC0C0',
                '#9966FF'
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});

// Chart Penghasilan per Tahun
const yearlyCtx = document.getElementById('yearlyChart').getContext('2d');
const yearlyChart = new Chart(yearlyCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($tahun_labels) ?>,
        datasets: [{
            label: 'Penghasilan (Rp)',
            data: <?= json_encode($tahun_values) ?>,
            backgroundColor: 'rgba(40, 167, 69, 0.8)',
            borderColor: '#28a745',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        plugins: {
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

<style>
.card {
    transition: transform 0.2s;
}
.card:hover {
    transform: translateY(-2px);
}
.card-header {
    font-weight: 600;
}
</style>

<?php
include "plugin/footer.php";
?>