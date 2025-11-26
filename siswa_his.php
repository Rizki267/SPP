<?php
include "plugin/header.php";

// Handle parameter kelas
$selected_kelas = isset($_GET['kelas']) ? intval($_GET['kelas']) : 0;
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? $conn->real_escape_string($_GET['sort']) : 'nama ASC';

// Ambil data kelas untuk info
$nama_kelas_terpilih = '';
if ($selected_kelas > 0) {
    $query_nama_kelas = "SELECT nama_kelas, kompetensi_keahlian FROM kelas WHERE id_kelas = ?";
    $stmt_nama = mysqli_prepare($conn, $query_nama_kelas);
    mysqli_stmt_bind_param($stmt_nama, "i", $selected_kelas);
    mysqli_stmt_execute($stmt_nama);
    $result_nama = mysqli_stmt_get_result($stmt_nama);
    $kelas_data = mysqli_fetch_assoc($result_nama);
    $nama_kelas_terpilih = $kelas_data['nama_kelas'] ?? '';
    $kompetensi_kelas = $kelas_data['kompetensi_keahlian'] ?? '';
}
?>

<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="m-0 font-weight-bold"><i class="fas fa-user-graduate me-2"></i>Data Siswa</h5>
                <?php if ($selected_kelas > 0): ?>
                    <small class="text-muted">Kelas: <?= htmlspecialchars($nama_kelas_terpilih) ?> - <?= htmlspecialchars($kompetensi_kelas) ?></small>
                <?php endif; ?>
            </div>
            <a href="history.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali ke Kelas
            </a>
        </div>
        <div class="card-body">
            <!-- Info Kelas Terpilih -->
            <?php if ($selected_kelas > 0): ?>
            <div class="alert alert-primary d-flex justify-content-between align-items-center mb-4">
                <div>
                    <i class="fas fa-filter me-2"></i>
                    Menampilkan siswa dari kelas: <strong>"<?= htmlspecialchars($nama_kelas_terpilih) ?>"</strong> 
                    - <?= htmlspecialchars($kompetensi_kelas) ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Form Pencarian dan Filter -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <form method="GET" action="siswa_his.php" class="row g-3">
                        <input type="hidden" name="kelas" value="<?= $selected_kelas ?>">
                        <div class="col-md-5">
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Cari nama siswa, NISN, atau NIS..." value="<?= htmlspecialchars($search) ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="sort">
                                <option value="nama ASC" <?= $sort_by == 'nama ASC' ? 'selected' : '' ?>>Nama A-Z</option>
                                <option value="nama DESC" <?= $sort_by == 'nama DESC' ? 'selected' : '' ?>>Nama Z-A</option>
                                <option value="nisn ASC" <?= $sort_by == 'nisn ASC' ? 'selected' : '' ?>>NISN Terkecil</option>
                                <option value="nisn DESC" <?= $sort_by == 'nisn DESC' ? 'selected' : '' ?>>NISN Terbesar</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-outline-primary w-100">
                                <i class="fas fa-filter me-1"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Info Pencarian -->
            <?php if (!empty($search)): ?>
            <div class="alert alert-info d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-info-circle me-2"></i>
                    Menampilkan hasil pencarian: <strong>"<?= htmlspecialchars($search) ?>"</strong>
                </div>
                <a href="siswa_his.php?kelas=<?= $selected_kelas ?>" class="btn btn-sm btn-outline-info">
                    <i class="fas fa-times me-1"></i>Reset
                </a>
            </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                    <thead class="table-light">
                        <tr>
                            <th width="5%">No</th>
                            <th width="10%">NISN</th>
                            <th width="10%">NIS</th>
                            <th width="20%">Nama Siswa</th>
                            <th width="15%">Kelas</th>
                            <th width="20%">Alamat</th>
                            <th width="10%">Telepon</th>
                            <th width="10%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Build query dengan filter kelas dan pencarian
                        $base_sql = "SELECT s.*, k.nama_kelas, sp.tahun, sp.nominal 
                                    FROM siswa s 
                                    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                                    LEFT JOIN spp sp ON s.id_spp = sp.id_spp";
                        
                        // Tambahkan kondisi WHERE untuk kelas dan pencarian
                        $where_conditions = [];
                        $params = [];
                        $types = "";

                        // Filter berdasarkan kelas
                        if ($selected_kelas > 0) {
                            $where_conditions[] = "s.id_kelas = ?";
                            $params[] = $selected_kelas;
                            $types .= "i";
                        }

                        // Filter berdasarkan pencarian
                        if (!empty($search)) {
                            $where_conditions[] = "(s.nama LIKE ? OR s.nisn LIKE ? OR s.nis LIKE ? OR s.alamat LIKE ?)";
                            $params[] = "%$search%";
                            $params[] = "%$search%";
                            $params[] = "%$search%";
                            $params[] = "%$search%";
                            $types .= "ssss";
                        }

                        // Gabungkan kondisi WHERE
                        if (!empty($where_conditions)) {
                            $base_sql .= " WHERE " . implode(" AND ", $where_conditions);
                        }

                        // Tambahkan ORDER BY
                        $base_sql .= " ORDER BY $sort_by";

                        // Prepare dan execute query
                        if (!empty($params)) {
                            $stmt = $conn->prepare($base_sql);
                            $stmt->bind_param($types, ...$params);
                            $stmt->execute();
                            $result = $stmt->get_result();
                        } else {
                            $result = $conn->query($base_sql);
                        }
                        
                        $no = 1;
                        if ($result && $result->num_rows > 0) {
                            while($data = $result->fetch_assoc()) {
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td>
                                <span class="badge bg-primary"><?= htmlspecialchars($data['nisn']) ?></span>
                            </td>
                            <td>
                                <span class="badge bg-secondary"><?= htmlspecialchars($data['nis']) ?></span>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($data['nama']) ?></strong>
                                <?php if (!empty($search)): ?>
                                <br>
                                <small class="text-success">
                                    <i class="fas fa-check-circle me-1"></i>
                                    Cocok dengan pencarian
                                </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-info"><?= htmlspecialchars($data['nama_kelas'] ?? '-') ?></span>
                            </td>
                            <td><?= htmlspecialchars($data['alamat']) ?></td>
                            <td>
                                <i class="fas fa-phone me-1 text-muted"></i>
                                <?= htmlspecialchars($data['no_telp']) ?>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <!-- Tombol Lihat History Pembayaran -->
                                    <a href="history_pembayaran.php?nisn=<?= $data['nisn'] ?>" class="btn btn-info" title="Lihat History Pembayaran">
                                        <i class="bi bi-clock-history"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php
                            }
                        } else {
                        ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                <?php if (!empty($search)): ?>
                                    <i class="fas fa-search fa-2x mb-3 d-block"></i>
                                    <p class="mb-2">Tidak ada data siswa yang sesuai dengan pencarian</p>
                                    <small>"<?= htmlspecialchars($search) ?>"</small>
                                <?php elseif ($selected_kelas > 0): ?>
                                    <i class="fas fa-user-graduate fa-2x mb-3 d-block"></i>
                                    <p class="mb-2">Tidak ada siswa di kelas ini</p>
                                    <small>Kelas: <?= htmlspecialchars($nama_kelas_terpilih) ?></small>
                                <?php else: ?>
                                    <i class="fas fa-user-graduate fa-2x mb-3 d-block"></i>
                                    Belum ada data siswa.
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php
                        }
                        ?>
                    </tbody>
                </table>
            </div>

            <!-- Info Jumlah Data -->
            <div class="mt-3 text-muted">
                <small>
                    <i class="fas fa-info-circle me-1"></i>
                    Menampilkan <?= $result->num_rows ?> data siswa
                    <?php if ($selected_kelas > 0): ?>
                        dari kelas "<?= htmlspecialchars($nama_kelas_terpilih) ?>"
                    <?php endif; ?>
                    <?php if (!empty($search)): ?>
                        untuk pencarian "<?= htmlspecialchars($search) ?>"
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
</div>

<style>
.btn-group .btn {
    margin: 0 2px;
}

.badge {
    font-size: 0.75em;
}

.card {
    transition: transform 0.2s ease;
}

.card:hover {
    transform: translateY(-2px);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto focus ke input pencarian jika ada parameter search
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('search')) {
        document.querySelector('input[name="search"]').focus();
    }
});
</script>

<?php
include "plugin/footer.php";
?>