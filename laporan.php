<?php
include "plugin/header.php";

// Handle pencarian
$search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? $conn->real_escape_string($_GET['sort']) : 'id_kelas ASC';
$keahlian = isset($_GET['keahlian']) ? $conn->real_escape_string($_GET['keahlian']) : '';
?>

<div class="container-fluid">
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h5 class="m-0 font-weight-bold"><i class="fas fa-chalkboard-teacher me-2"></i>Data Kelas</h5>
        </div>
        <div class="card-body">
            <!-- Form Pencarian dan Filter -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <form method="GET" action="laporan.php" class="row g-3">
                        <div class="col-md-5">
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Cari nama kelas atau kompetensi..." value="<?= htmlspecialchars($search) ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-4">
                        <select class="form-select" name="keahlian">
                            <option value="">Semua Kompetensi</option>
                            <option value="Rekayasa Perangkat Lunak" <?= isset($_GET['keahlian']) && $_GET['keahlian'] == 'Rekayasa Perangkat Lunak' ? 'selected' : '' ?>>Rekayasa Perangkat Lunak (RPL)</option>
                            <option value="Teknik Komputer dan Jaringan" <?= isset($_GET['keahlian']) && $_GET['keahlian'] == 'Teknik Komputer dan Jaringan' ? 'selected' : '' ?>>Teknik Komputer dan Jaringan (TKJ)</option>
                            <option value="Teknik Pendingin Tata Udara" <?= isset($_GET['keahlian']) && $_GET['keahlian'] == 'Teknik Pendingin Tata Udara' ? 'selected' : '' ?>>Teknik Pendingin Tata Udara (TPTU)</option>
                            <option value="Elektronika Industri" <?= isset($_GET['keahlian']) && $_GET['keahlian'] == 'Elektronika Industri' ? 'selected' : '' ?>>Elektronika Industri (EIN)</option>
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
                <a href="kelas.php" class="btn btn-sm btn-outline-info">
                    <i class="fas fa-times me-1"></i>Reset
                </a>
            </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                    <thead class="table-light">
                        <tr>
                            <th width="5%">No</th>
                            <th width="10%">Kode</th>
                            <th width="20%">Nama Kelas</th>
                            <th width="40%">Kompetensi Keahlian</th>
                            <th width="15%">Jumlah Siswa</th>
                            <th width="10%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Build query dengan pencarian dan count siswa
                        $base_sql = "SELECT k.*, COUNT(s.id_kelas) as jumlah_siswa 
                                    FROM kelas k 
                                    LEFT JOIN siswa s ON k.id_kelas = s.id_kelas";
                        
                        // Tambahkan kondisi WHERE untuk pencarian
                        $where_conditions = [];
                        $params = [];
                        $types = "";

                        if (!empty($keahlian)) {
                        $where_conditions[] = "k.kompetensi_keahlian = ?";
                        $params[] = $keahlian;
                        $types .= "s";
                        }

                        if (!empty($search)) {
                            $where_conditions[] = "(k.nama_kelas LIKE ? OR k.kompetensi_keahlian LIKE ?)";
                            $params[] = "%$search%";
                            $params[] = "%$search%";
                            $types .= "ss";
                        }

                        // Gabungkan kondisi WHERE
                        if (!empty($where_conditions)) {
                            $base_sql .= " WHERE " . implode(" AND ", $where_conditions);
                        }

                        // Tambahkan GROUP BY dan ORDER BY
                        $base_sql .= " GROUP BY k.id_kelas ORDER BY $sort_by";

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
                                <span class="badge bg-primary">KLS-<?= str_pad($data['id_kelas'], 3, '0', STR_PAD_LEFT) ?></span>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($data['nama_kelas']) ?></strong>
                                <?php if (!empty($search)): ?>
                                <br>
                                <small class="text-success">
                                    <i class="fas fa-check-circle me-1"></i>
                                    Cocok dengan pencarian
                                </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="text-muted"><?= htmlspecialchars($data['kompetensi_keahlian']) ?></span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <span class="badge bg-<?= $data['jumlah_siswa'] > 0 ? 'success' : 'secondary' ?> me-2">
                                        <?= $data['jumlah_siswa'] ?>
                                    </span>
                                    <small class="text-muted">siswa</small>
                                </div>
                            </td>
                            <td>
                             <div class="btn-group btn-group-sm" role="group">
        <!-- Cetak semua bulan -->
        <a href="cetak_pembayaran_kelas.php?kelas=<?= $data['id_kelas'] ?>" 
           class="btn btn-primary" 
           title="Cetak Laporan 1 Tahun"
           target="_blank">
            <i class="bi bi-printer"></i>
        </a>

        <!-- Cetak per bulan -->
        <a href="laporan_bulanan.php?kelas=<?= $data['id_kelas'] ?>" 
           class="btn btn-success"
           title="Cetak Per Bulan">
            <i class="bi bi-calendar3"></i>
        </a>
    </div>
                            </td>
                        </tr>
                        <?php
                            }
                        } else {
                        ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <?php if (!empty($search)): ?>
                                    <i class="fas fa-search fa-2x mb-3 d-block"></i>
                                    <p class="mb-2">Tidak ada data kelas yang sesuai dengan pencarian</p>
                                    <small>"<?= htmlspecialchars($search) ?>"</small>
                                <?php else: ?>
                                    <i class="fas fa-chalkboard-teacher fa-2x mb-3 d-block"></i>
                                    Belum ada data kelas.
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
                    Menampilkan <?= $result->num_rows ?> data kelas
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