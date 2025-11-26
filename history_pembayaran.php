<?php
include "plugin/header.php";

// ==========================
// BATAS AKSES SISWA
// ==========================
if ($_SESSION['level'] == 'siswa') {
    // Siswa HARUS memakai NISN miliknya sendiri
    if (!isset($_SESSION['id_siswa'])) {
        echo "<script>alert('Session siswa tidak ditemukan!'); window.location.href='index.php';</script>";
        exit();
    }

    $nisn = $_SESSION['id_siswa']; // override NISN dari URL
} else {
    // Admin / Petugas boleh pilih lewat URL
    $nisn = isset($_GET['nisn']) ? $conn->real_escape_string($_GET['nisn']) : '';

    if (empty($nisn)) {
        echo '<script>alert("NISN tidak valid!"); window.location.href = "history.php";</script>';
        exit();
    }
}

// Query data siswa
$sql_siswa = "SELECT s.*, k.nama_kelas, k.kompetensi_keahlian, sp.tahun as tahun_spp, sp.nominal as nominal_spp
              FROM siswa s 
              LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
              LEFT JOIN spp sp ON s.id_spp = sp.id_spp 
              WHERE s.nisn = ?";
$stmt_siswa = $conn->prepare($sql_siswa);
$stmt_siswa->bind_param("s", $nisn);
$stmt_siswa->execute();
$result_siswa = $stmt_siswa->get_result();
$siswa = $result_siswa->fetch_assoc();
$stmt_siswa->close();

if (!$siswa) {
    echo '<script>alert("Data siswa tidak ditemukan!"); window.location.href = "history.php";</script>';
    exit();
}

// Query data pembayaran SPP
$sql_pembayaran = "SELECT p.*, pt.nama_petugas, sp.tahun as tahun_spp, sp.nominal as nominal_spp
                   FROM pembayaran p 
                   JOIN petugas pt ON p.id_petugas = pt.id_petugas 
                   JOIN spp sp ON p.id_spp = sp.id_spp 
                   WHERE p.nisn = ? 
                   ORDER BY p.tahun_dibayar DESC, 
                            FIELD(p.bulan_dibayar, 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                                  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember') DESC";
$stmt_pembayaran = $conn->prepare($sql_pembayaran);
$stmt_pembayaran->bind_param("s", $nisn);
$stmt_pembayaran->execute();
$result_pembayaran = $stmt_pembayaran->get_result();

// Hitung total pembayaran dan data lainnya
$total_pembayaran = 0;
$total_bulan_dibayar = 0;
$tahun_aktif = [];
$pembayaran_data = [];

while ($pembayaran = $result_pembayaran->fetch_assoc()) {
    $pembayaran_data[] = $pembayaran;
    $total_pembayaran += $pembayaran['jumlah_bayar'];
    $total_bulan_dibayar++;
    
    if (!in_array($pembayaran['tahun_dibayar'], $tahun_aktif)) {
        $tahun_aktif[] = $pembayaran['tahun_dibayar'];
    }
}
$stmt_pembayaran->close();

// Hitung sisa yang harus dibayar
$total_harus_bayar = count($tahun_aktif) * 12 * $siswa['nominal_spp']; // Asumsi 12 bulan per tahun
$sisa_bayar = $total_harus_bayar - $total_pembayaran;
$persentase_bayar = $total_harus_bayar > 0 ? ($total_pembayaran / $total_harus_bayar) * 100 : 0;
?>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <!-- PDF Header (Hidden on screen, shown in print) -->
            <div class="pdf-header">
                <div style="text-align: center; margin-bottom: 20px;">
                    <h1 style="color: #2e7d32; font-size: 28px; margin: 0; font-weight: bold;">DETAIL PEMBAYARAN SPP</h1>
                    <h3 style="color: #4caf50; font-size: 16px; margin: 10px 0;">Sistem Pembayaran SPP</h3>
                    <p style="color: #666; font-size: 14px; margin: 5px 0;">
                        NISN: <?php echo $siswa['nisn']; ?> | 
                        Siswa: <?php echo htmlspecialchars($siswa['nama']); ?>
                    </p>
                    <p style="color: #666; font-size: 14px; margin: 5px 0;">
                        Dicetak: <?= date('d/m/Y H:i:s') ?> oleh <?= htmlspecialchars($_SESSION['nama_petugas'] ?? $_SESSION['nama']) ?>
                    </p>
                </div>
            </div>

            <!-- Card Detail Pembayaran -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center" style="background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%);">
                    <h5 class="m-0 font-weight-bold text-white">
                        <i class="fas fa-file-invoice-dollar me-2"></i>Detail Pembayaran SPP
                    </h5>
                    <div class="d-flex gap-2">
                        <!-- Tombol Cetak -->
                        <?php if ($hak_akses == 'admin'): ?>
                        <a href="cetak_pembayaran_siswa.php?nisn=<?= $siswa['nisn'] ?>" 
                        class="btn btn-primary" target="_blank">
                            <i class="bi bi-printer"></i>
                        </a>
                        <?php endif; ?>

                        <!-- Tombol Kembali -->
                        <?php if ($_SESSION['level'] == 'admin' || $_SESSION['level'] == 'petugas'): ?>
                        <a href="history.php" class="btn btn-secondary btn-sm no-print">
                            <i class="fas fa-arrow-left me-2"></i>Kembali
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Informasi Siswa -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-primary border-bottom pb-2 mb-3" style="color: #2e7d32 !important;">
                                <i class="fas fa-user-graduate me-2"></i>Informasi Siswa
                            </h6>
                            <div class="form-view">
                                <div class="row mb-3">
                                    <label class="col-sm-4 col-form-label fw-bold">NISN</label>
                                    <div class="col-sm-8">
                                        <div class="form-control-plaintext bg-light p-2 rounded">
                                            <?php echo $siswa['nisn']; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label class="col-sm-4 col-form-label fw-bold">NIS</label>
                                    <div class="col-sm-8">
                                        <div class="form-control-plaintext bg-light p-2 rounded">
                                            <?php echo $siswa['nis']; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label class="col-sm-4 col-form-label fw-bold">Nama Lengkap</label>
                                    <div class="col-sm-8">
                                        <div class="form-control-plaintext bg-light p-2 rounded fw-bold">
                                            <?php echo htmlspecialchars($siswa['nama']); ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label class="col-sm-4 col-form-label fw-bold">Kelas</label>
                                    <div class="col-sm-8">
                                        <div class="form-control-plaintext bg-light p-2 rounded">
                                            <?php echo htmlspecialchars($siswa['nama_kelas']); ?> - <?php echo htmlspecialchars($siswa['kompetensi_keahlian']); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <h6 class="text-primary border-bottom pb-2 mb-3" style="color: #2e7d32 !important;">
                                <i class="fas fa-info-circle me-2"></i>Informasi SPP
                            </h6>
                            <div class="form-view">
                                <div class="row mb-3">
                                    <label class="col-sm-4 col-form-label fw-bold">Tahun SPP</label>
                                    <div class="col-sm-8">
                                        <div class="form-control-plaintext bg-light p-2 rounded">
                                            <?php echo $siswa['tahun_spp']; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label class="col-sm-4 col-form-label fw-bold">Nominal SPP</label>
                                    <div class="col-sm-8">
                                        <div class="form-control-plaintext bg-light p-2 rounded fw-bold text-primary">
                                            Rp <?php echo number_format($siswa['nominal_spp'], 0, ',', '.'); ?> / bulan
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label class="col-sm-4 col-form-label fw-bold">Alamat</label>
                                    <div class="col-sm-8">
                                        <div class="form-control-plaintext bg-light p-2 rounded">
                                            <?php echo htmlspecialchars($siswa['alamat'] ?: '-'); ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <label class="col-sm-4 col-form-label fw-bold">No. Telepon</label>
                                    <div class="col-sm-8">
                                        <div class="form-control-plaintext bg-light p-2 rounded">
                                            <?php echo htmlspecialchars($siswa['no_telp'] ?: '-'); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Ringkasan Pembayaran -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <h6 class="text-primary border-bottom pb-2 mb-3" style="color: #2e7d32 !important;">
                                <i class="fas fa-chart-pie me-2"></i>Ringkasan Pembayaran
                            </h6>
                            <div class="row text-center">
                                <div class="col-md-3 mb-3">
                                    <div class="card border-primary shadow-sm">
                                        <div class="card-body py-3">
                                            <i class="fas fa-calendar-check fa-2x text-primary mb-2"></i>
                                            <h6 class="card-title text-muted">Total Bulan Bayar</h6>
                                            <h4 class="text-primary fw-bold"><?php echo $total_bulan_dibayar; ?> Bulan</h4>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="card border-success shadow-sm">
                                        <div class="card-body py-3">
                                            <i class="fas fa-money-bill-wave fa-2x text-success mb-2"></i>
                                            <h6 class="card-title text-muted">Total Dibayar</h6>
                                            <h4 class="text-success fw-bold">Rp <?php echo number_format($total_pembayaran, 0, ',', '.'); ?></h4>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <div class="card border-warning shadow-sm">
                                        <div class="card-body py-3">
                                            <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                                            <h6 class="card-title text-muted">Sisa Harus Bayar</h6>
                                            <h4 class="text-warning fw-bold">Rp <?php echo number_format($sisa_bayar, 0, ',', '.'); ?></h4>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Riwayat Pembayaran -->
                    <div class="row">
                        <div class="col-12">
                            <h6 class="text-primary border-bottom pb-2 mb-3" style="color: #2e7d32 !important;">
                                <i class="fas fa-history me-2"></i>Riwayat Pembayaran SPP
                                <span class="badge bg-primary ms-2"><?php echo count($pembayaran_data); ?> Transaksi</span>
                            </h6>
                            
                            <?php if (count($pembayaran_data) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-hover table-striped">
                                    <thead class="table-primary" style="background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%); color: white;">
                                        <tr>
                                            <th width="5%">No</th>
                                            <th width="12%">Tanggal Bayar</th>
                                            <th width="15%">Bulan</th>
                                            <th width="10%">Tahun</th>
                                            <th width="15%">Jumlah Bayar</th>
                                            <th width="15%">Tahun SPP</th>
                                            <th width="18%">Petugas</th>
                                            <th width="10%">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $no = 1;
                                        foreach ($pembayaran_data as $pembayaran): 
                                            $is_lunas = $pembayaran['jumlah_bayar'] >= $siswa['nominal_spp'];
                                        ?>
                                        <tr>
                                            <td class="text-center"><?php echo $no++; ?></td>
                                            <td>
                                                <i class="fas fa-calendar me-2 text-muted"></i>
                                                <?php echo date('d/m/Y', strtotime($pembayaran['tgl_bayar'])); ?>
                                            </td>
                                            <td class="fw-bold"><?php echo $pembayaran['bulan_dibayar']; ?></td>
                                            <td><?php echo $pembayaran['tahun_dibayar']; ?></td>
                                            <td class="fw-bold text-success">
                                                Rp <?php echo number_format($pembayaran['jumlah_bayar'], 0, ',', '.'); ?>
                                            </td>
                                            <td><?php echo $pembayaran['tahun_spp']; ?></td>
                                            <td>
                                                <i class="fas fa-user-tie me-2 text-muted"></i>
                                                <?php echo htmlspecialchars($pembayaran['nama_petugas']); ?>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($is_lunas): ?>
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-check me-1"></i>
                                                        Lunas
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">
                                                        <i class="fas fa-clock me-1"></i>
                                                        Cicilan
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-success">
                                            <td colspan="4" class="text-end fw-bold">Total Pembayaran:</td>
                                            <td class="fw-bold text-success fs-6">
                                                Rp <?php echo number_format($total_pembayaran, 0, ',', '.'); ?>
                                            </td>
                                            <td colspan="3"></td>
                                        </tr>
                                        <tr class="table-info">
                                            <td colspan="4" class="text-end fw-bold">Total Transaksi:</td>
                                            <td class="fw-bold text-info fs-6">
                                                <?php echo count($pembayaran_data); ?> Transaksi
                                            </td>
                                            <td colspan="3"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>

                            <!-- Summary Cards -->
                            <div class="row mt-4">
                                <div class="col-md-4">
                                    <div class="card bg-success text-white">
                                        <div class="card-body py-3">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <h6 class="card-title">Pembayaran Lunas</h6>
                                                    <h4><?php echo count(array_filter($pembayaran_data, function($p) use ($siswa) { 
                                                        return $p['jumlah_bayar'] >= $siswa['nominal_spp']; 
                                                    })); ?></h4>
                                                </div>
                                                <div class="align-self-center">
                                                    <i class="fas fa-check-circle fa-2x"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-warning text-dark">
                                        <div class="card-body py-3">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <h6 class="card-title">Pembayaran Cicilan</h6>
                                                    <h4><?php echo count(array_filter($pembayaran_data, function($p) use ($siswa) { 
                                                        return $p['jumlah_bayar'] < $siswa['nominal_spp']; 
                                                    })); ?></h4>
                                                </div>
                                                <div class="align-self-center">
                                                    <i class="fas fa-clock fa-2x"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-info text-white">
                                        <div class="card-body py-3">
                                            <div class="d-flex justify-content-between">
                                                <div>
                                                    <h6 class="card-title">Tahun Aktif</h6>
                                                    <h4><?php echo count($tahun_aktif); ?></h4>
                                                </div>
                                                <div class="align-self-center">
                                                    <i class="fas fa-calendar-alt fa-2x"></i>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <?php else: ?>
                            <div class="text-center text-muted py-5">
                                <i class="fas fa-money-bill-wave fa-3x mb-3 d-block text-muted"></i>
                                <h5>Belum Ada Riwayat Pembayaran</h5>
                                <p class="mb-4">Siswa ini belum melakukan pembayaran SPP.</p>
                                <div class="d-flex justify-content-center gap-3 no-print">
                                    <?php if ($_SESSION['level'] != 'siswa'): ?>
                                    <a href="pembayaran.php?nisn=<?php echo $siswa['nisn']; ?>" class="btn btn-primary">
                                        <i class="fas fa-plus me-2"></i>Input Pembayaran
                                    </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- PDF Footer -->
            <div class="pdf-footer">
                <div style="margin-top: 30px; padding-top: 15px; border-top: 2px solid #4caf50; text-align: center;">
                    <p style="color: #666; font-size: 12px; margin: 5px 0;">
                        <strong style="color: #2e7d32;">Detail Pembayaran SPP - <?php echo htmlspecialchars($siswa['nama']); ?></strong>
                    </p>
                    <p style="color: #999; font-size: 11px; margin: 5px 0;">
                        Dokumen ini dicetak otomatis dari sistem E-SPP. © <?= date('Y') ?> - All Rights Reserved.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Fungsi untuk cetak laporan
function cetakLaporan() {
    // Show PDF elements
    document.querySelector('.pdf-header').style.display = 'block';
    document.querySelector('.pdf-footer').style.display = 'block';
    
    // Trigger print dialog
    window.print();
    
    // Hide PDF elements after print
    setTimeout(() => {
        document.querySelector('.pdf-header').style.display = 'none';
        document.querySelector('.pdf-footer').style.display = 'none';
    }, 100);
}

// Auto-print jika parameter print ada di URL
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('print') === '1') {
        cetakLaporan();
    }
    
    // Keyboard shortcut untuk print (Ctrl + P)
    document.addEventListener('keydown', function(e) {
        if (e.ctrlKey && e.key === 'p') {
            e.preventDefault();
            cetakLaporan();
        }
    });
});
</script>

<style>
.form-view .form-control-plaintext {
    border: 1px solid #dee2e6;
    min-height: 38px;
}

.card {
    border: none;
    border-radius: 10px;
}

.card-header {
    border-radius: 10px 10px 0 0 !important;
}

.progress {
    border-radius: 10px;
}

.progress-bar {
    border-radius: 10px;
    font-weight: bold;
}

.table th {
    font-weight: 600;
}

.btn {
    border-radius: 8px;
    font-weight: 500;
}

.badge {
    font-size: 0.8em;
}

/* Hide PDF elements on screen */
.pdf-header,
.pdf-footer {
    display: none;
}

/* PRINT STYLING */
@media print {
    .no-print { display: none !important; }
    .pdf-header, .pdf-footer { display: block !important; }
    
    @page { size: A4; margin: 15mm; }
    body { background: white !important; font-size: 11pt; color: #000 !important; }
    
    .card { border: 1px solid #ddd !important; box-shadow: none !important; }
    .card-header { background: #4caf50 !important; color: #fff !important; }
    
    .table { font-size: 10pt !important; border: 1px solid #000 !important; }
    .table thead { background-color: #e8f5e9 !important; }
    .table thead th { color: #2e7d32 !important; border: 1px solid #000 !important; }
    .table tbody td { border: 1px solid #000 !important; }
    .table tfoot { background-color: #c8e6c9 !important; }
}

.text-primary { color: #2e7d32 !important; }
.btn-primary { 
    background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%); 
    border: none; 
}
.table-primary { 
    background: linear-gradient(135deg, #2e7d32 0%, #1b5e20 100%) !important; 
    color: white; 
}
</style>

<?php
include "plugin/footer.php";
?>