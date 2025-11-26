<?php
include "plugin/header.php";
?>

<div class="container-fluid">
    <?php 
    // Handle form tambah data SPP
    if (isset($_POST['tambah'])) {
        $id_user = $_SESSION['id_petugas'];
        $tahun = intval($_POST['tahun'] ?? 0);
        $nominal = intval(str_replace(['.', ','], '', $_POST['nominal'] ?? 0));

        if ($tahun > 0 && $nominal > 0) {
            // Cek apakah tahun SPP sudah ada
            $check_sql = "SELECT COUNT(*) as total FROM spp WHERE tahun = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $tahun);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $row = $check_result->fetch_assoc();
            $check_stmt->close();

            if ($row['total'] > 0) {
                echo '<div class="alert alert-warning alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i>Tahun SPP sudah terdaftar
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
            } else {
                $sql = "INSERT INTO spp (tahun, nominal) VALUES (?, ?)";
                $stmt = $conn->prepare($sql);

                if ($stmt) {
                    $stmt->bind_param("ii", $tahun, $nominal);

                    if ($stmt->execute()) {
                        echo '<div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i>Data SPP berhasil ditambahkan
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                              </div>';

                    } else {
                        echo '<div class="alert alert-danger">Gagal menambah data: ' . $stmt->error . '</div>';
                    }
                    $stmt->close();
                } else {
                    echo '<div class="alert alert-danger">Error preparing statement</div>';
                }
            }
        } else {
            echo '<div class="alert alert-danger">Tahun dan nominal harus diisi dengan benar</div>';
        }
    }

    // Handle form update data SPP
    if (isset($_POST['update'])) {
        $id_spp = intval($_POST['id_spp'] ?? 0);
        $tahun = intval($_POST['tahun'] ?? 0);
        $nominal = intval(str_replace(['.', ','], '', $_POST['nominal'] ?? 0));

        if ($id_spp > 0 && $tahun > 0 && $nominal > 0) {
            // Cek apakah tahun SPP sudah ada (kecuali untuk SPP ini)
            $check_sql = "SELECT COUNT(*) as total FROM spp WHERE tahun = ? AND id_spp != ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("ii", $tahun, $id_spp);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $row = $check_result->fetch_assoc();
            $check_stmt->close();

            if ($row['total'] > 0) {
                echo '<div class="alert alert-warning alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i>Tahun SPP sudah digunakan oleh data SPP lain
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
            } else {
                $sql = "UPDATE spp SET tahun = ?, nominal = ? WHERE id_spp = ?";
                $stmt = $conn->prepare($sql);
                
                if ($stmt) {
                    $stmt->bind_param("iii", $tahun, $nominal, $id_spp);
                    
                    if ($stmt->execute()) {
                        echo '<div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i>Data SPP berhasil diupdate
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                              </div>';

                    } else {
                        echo '<div class="alert alert-danger alert-dismissible fade show">
                                <i class="fas fa-exclamation-circle me-2"></i>Gagal mengupdate data: ' . $stmt->error . '
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                              </div>';
                    }
                    $stmt->close();
                }
            }
        } else {
            echo '<div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle me-2"></i>Tahun dan nominal harus diisi dengan benar
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                  </div>';
        }
    }

    // Handle delete data SPP
    if (isset($_POST['delet'])) {
        $id_spp = intval($_POST['id_spp'] ?? 0);
        
        if ($id_spp > 0) {
            // Cek apakah SPP memiliki siswa
            $check_sql = "SELECT COUNT(*) as total FROM siswa WHERE id_spp = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $id_spp);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $row = $check_result->fetch_assoc();
            $check_stmt->close();

            if ($row['total'] > 0) {
                echo '<div class="alert alert-warning alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i>SPP tidak dapat dihapus karena masih digunakan oleh siswa
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
            } else {
                // Cek apakah SPP memiliki pembayaran
                $check_sql2 = "SELECT COUNT(*) as total FROM pembayaran WHERE id_spp = ?";
                $check_stmt2 = $conn->prepare($check_sql2);
                $check_stmt2->bind_param("i", $id_spp);
                $check_stmt2->execute();
                $check_result2 = $check_stmt2->get_result();
                $row2 = $check_result2->fetch_assoc();
                $check_stmt2->close();

                if ($row2['total'] > 0) {
                    echo '<div class="alert alert-warning alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle me-2"></i>SPP tidak dapat dihapus karena masih memiliki data pembayaran
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                          </div>';
                } else {
                    // Ambil data SPP sebelum dihapus untuk log
                    $get_data = $conn->prepare("SELECT tahun, nominal FROM spp WHERE id_spp = ?");
                    $get_data->bind_param("i", $id_spp);
                    $get_data->execute();
                    $data_result = $get_data->get_result();
                    $spp_data = $data_result->fetch_assoc();
                    $tahun = $spp_data['tahun'] ?? 'Unknown';
                    $nominal = $spp_data['nominal'] ?? 0;
                    $get_data->close();

                    $sql = "DELETE FROM spp WHERE id_spp = ?";
                    $stmt = $conn->prepare($sql);
                    
                    if ($stmt) {
                        $stmt->bind_param("i", $id_spp);
                        
                        if ($stmt->execute()) {
                            echo '<div class="alert alert-success alert-dismissible fade show">
                                    <i class="fas fa-check-circle me-2"></i>Data SPP berhasil dihapus
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                  </div>';
                        } else {
                            echo '<div class="alert alert-danger alert-dismissible fade show">
                                    <i class="fas fa-exclamation-circle me-2"></i>Gagal menghapus data: ' . $stmt->error . '
                                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                  </div>';
                        }
                        $stmt->close();
                    }
                }
            }
        }
    }

    // Handle pencarian
    $search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
    $sort_by = isset($_GET['sort']) ? $conn->real_escape_string($_GET['sort']) : 'tahun DESC';
    ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h5 class="m-0 font-weight-bold"><i class="fas fa-money-bill-wave me-2"></i>Data SPP</h5>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#tambahSppModal">
                <i class="fas fa-plus me-2"></i>Tambah Data SPP
            </button>
        </div>
        <div class="card-body">
            <!-- Form Pencarian dan Filter -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <form method="GET" action="spp.php" class="row g-3">
                        <div class="col-md-5">
                            <div class="input-group">
                                <input type="text" class="form-control" name="search" placeholder="Cari tahun atau nominal SPP..." value="<?= htmlspecialchars($search) ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i class="fas fa-search"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select class="form-select" name="sort">
                                <option value="tahun DESC" <?= $sort_by == 'tahun DESC' ? 'selected' : '' ?>>Tahun Terbaru</option>
                                <option value="tahun ASC" <?= $sort_by == 'tahun ASC' ? 'selected' : '' ?>>Tahun Terlama</option>
                                <option value="nominal DESC" <?= $sort_by == 'nominal DESC' ? 'selected' : '' ?>>Nominal Tertinggi</option>
                                <option value="nominal ASC" <?= $sort_by == 'nominal ASC' ? 'selected' : '' ?>>Nominal Terendah</option>
                                <option value="id_spp DESC" <?= $sort_by == 'id_spp DESC' ? 'selected' : '' ?>>ID Terbaru</option>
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
                <a href="spp.php" class="btn btn-sm btn-outline-info">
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
                            <th width="20%">Tahun</th>
                            <th width="25%">Nominal</th>
                            <th width="20%">Jumlah Siswa</th>
                            <th width="20%">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Build query dengan pencarian dan count siswa
                        $base_sql = "SELECT s.*, COUNT(st.id_spp) as jumlah_siswa 
                                    FROM spp s 
                                    LEFT JOIN siswa st ON s.id_spp = st.id_spp";
                        
                        // Tambahkan kondisi WHERE untuk pencarian
                        $where_conditions = [];
                        $params = [];
                        $types = "";

                        if (!empty($search)) {
                            $where_conditions[] = "(s.tahun LIKE ? OR s.nominal LIKE ?)";
                            $params[] = "%$search%";
                            $params[] = "%$search%";
                            $types .= "ss";
                        }

                        // Gabungkan kondisi WHERE
                        if (!empty($where_conditions)) {
                            $base_sql .= " WHERE " . implode(" AND ", $where_conditions);
                        }

                        // Tambahkan GROUP BY dan ORDER BY
                        $base_sql .= " GROUP BY s.id_spp ORDER BY $sort_by";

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
                                <span class="badge bg-primary">SPP-<?= str_pad($data['id_spp'], 3, '0', STR_PAD_LEFT) ?></span>
                            </td>
                            <td>
                                <strong><?= htmlspecialchars($data['tahun']) ?></strong>
                                <?php if (!empty($search)): ?>
                                <br>
                                <small class="text-success">
                                    <i class="fas fa-check-circle me-1"></i>
                                    Cocok dengan pencarian
                                </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="fw-bold text-success">Rp <?= number_format($data['nominal'], 0, ',', '.') ?></span>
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
                                    <button type="button" class="btn btn-warning" onclick="showEditModal(<?= $data['id_spp'] ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button type="button" class="btn btn-danger" onclick="showDeleteModal(<?= $data['id_spp'] ?>)">
                                        <i class="fas fa-trash"></i> Hapus
                                    </button>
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
                                    <p class="mb-2">Tidak ada data SPP yang sesuai dengan pencarian</p>
                                    <small>"<?= htmlspecialchars($search) ?>"</small>
                                <?php else: ?>
                                    <i class="fas fa-money-bill-wave fa-2x mb-3 d-block"></i>
                                    Belum ada data SPP.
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
                    Menampilkan <?= $result->num_rows ?> data SPP
                    <?php if (!empty($search)): ?>
                        untuk pencarian "<?= htmlspecialchars($search) ?>"
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah SPP -->
<div class="modal fade" id="tambahSppModal" tabindex="-1" aria-labelledby="tambahSppModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tambahSppModalLabel">Tambah Data SPP</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="spp.php" method="post">
                    <div class="mb-3">
                        <label for="tahun" class="form-label">Tahun <span class="text-danger">*</span></label>
                        <select class="form-select" id="tahun" name="tahun" required>
                            <option value="">Pilih Tahun</option>
                            <?php
                            $current_year = date('Y');
                            for ($i = $current_year - 5; $i <= $current_year + 5; $i++) {
                                echo "<option value='$i'>$i</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="nominal" class="form-label">Nominal <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" class="form-control" id="nominal" name="nominal" placeholder="Masukkan nominal SPP" required oninput="formatCurrency(this)">
                        </div>
                        <small class="text-muted">Contoh: 1.500.000</small>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="tambah" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Simpan Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Edit dan Delete akan ditampilkan di sini -->
<?php
// Query ulang untuk modal dengan count siswa
$sql_modal = "SELECT s.*, COUNT(st.id_spp) as jumlah_siswa 
              FROM spp s 
              LEFT JOIN siswa st ON s.id_spp = st.id_spp 
              GROUP BY s.id_spp 
              ORDER BY s.tahun DESC";
$result_modal = $conn->query($sql_modal);

if ($result_modal && $result_modal->num_rows > 0) {
    while($data = $result_modal->fetch_assoc()) {
?>
<!-- Modal Edit -->
<div class="modal fade" id="editModal<?= $data['id_spp'] ?>" tabindex="-1" aria-labelledby="editModalLabel<?= $data['id_spp'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel<?= $data['id_spp'] ?>">Edit Data SPP</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="spp.php" method="post">
                    <input type="hidden" name="id_spp" value="<?= $data['id_spp'] ?>">
                    
                    <div class="mb-3">
                        <label for="editTahun<?= $data['id_spp'] ?>" class="form-label">Tahun <span class="text-danger">*</span></label>
                        <select class="form-select" id="editTahun<?= $data['id_spp'] ?>" name="tahun" required>
                            <?php
                            $current_year = date('Y');
                            for ($i = $current_year - 5; $i <= $current_year + 5; $i++) {
                                $selected = ($i == $data['tahun']) ? 'selected' : '';
                                echo "<option value='$i' $selected>$i</option>";
                            }
                            ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editNominal<?= $data['id_spp'] ?>" class="form-label">Nominal <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text">Rp</span>
                            <input type="text" class="form-control" id="editNominal<?= $data['id_spp'] ?>" name="nominal" value="<?= number_format($data['nominal'], 0, ',', '.') ?>" required oninput="formatCurrency(this)">
                        </div>
                    </div>

                    <!-- Info Siswa -->
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        SPP ini digunakan oleh <strong><?= $data['jumlah_siswa'] ?> siswa</strong>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" name="update" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal Hapus -->
<div class="modal fade" id="deleteModal<?= $data['id_spp'] ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?= $data['id_spp'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel<?= $data['id_spp'] ?>">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div class="text-warning mb-3">
                    <i class="fas fa-exclamation-triangle fa-3x"></i>
                </div>
                <h5>Apakah Anda Yakin?</h5>
                <p>Data SPP <strong>Tahun <?= $data['tahun'] ?></strong> (Rp <?= number_format($data['nominal'], 0, ',', '.') ?>) akan dihapus permanen.</p>
                
                <?php if ($data['jumlah_siswa'] > 0): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Peringatan!</strong> SPP ini masih digunakan oleh <?= $data['jumlah_siswa'] ?> siswa. 
                    Ubah SPP siswa terlebih dahulu sebelum menghapus.
                </div>
                <?php else: ?>
                <p class="text-danger"><small>Tindakan ini tidak dapat dibatalkan!</small></p>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <form action="spp.php" method="post">
                    <input type="hidden" name="id_spp" value="<?= $data['id_spp'] ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <?php if ($data['jumlah_siswa'] == 0): ?>
                    <button type="submit" name="delet" class="btn btn-danger">
                        <i class="fas fa-trash me-2"></i>Ya, Hapus
                    </button>
                    <?php else: ?>
                    <button type="button" class="btn btn-danger" disabled>
                        <i class="fas fa-times me-2"></i>Tidak Dapat Dihapus
                    </button>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>
<?php
    }
}
?>

<style>
.modal {
    background-color: rgba(0, 0, 0, 0.5);
}

.modal-content {
    animation: modalShow 0.2s ease-out;
}

@keyframes modalShow {
    from {
        opacity: 0;
        transform: scale(0.9) translateY(-20px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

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

.text-success {
    color: #28a745 !important;
    font-weight: 600;
}
</style>

<script>
function showEditModal(id) {
    const modalElement = document.getElementById('editModal' + id);
    if (modalElement) {
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    }
}

function showDeleteModal(id) {
    const modalElement = document.getElementById('deleteModal' + id);
    if (modalElement) {
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    }
}

// Format currency input
function formatCurrency(input) {
    // Remove non-digit characters
    let value = input.value.replace(/\D/g, '');
    
    // Format with thousand separators
    if (value.length > 0) {
        value = parseInt(value).toLocaleString('id-ID');
    }
    
    input.value = value;
}

// Remove formatting before form submission
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function() {
            const nominalInputs = this.querySelectorAll('input[name="nominal"]');
            nominalInputs.forEach(input => {
                input.value = input.value.replace(/\D/g, '');
            });
        });
    });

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