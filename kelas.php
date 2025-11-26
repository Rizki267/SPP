<?php
include "plugin/header.php";
?>

<div class="container-fluid">
    <?php 
    // Handle form tambah data kelas
    if (isset($_POST['tambah'])) {
        $id_user = $_SESSION['id_petugas'];
        $nama_kelas = $conn->real_escape_string($_POST['nama_kelas'] ?? '');
        $kompetensi_keahlian = $conn->real_escape_string($_POST['kompetensi_keahlian'] ?? '');

        if (!empty($nama_kelas) && !empty($kompetensi_keahlian)) {
            // Cek apakah nama kelas sudah ada
            $check_sql = "SELECT COUNT(*) as total FROM kelas WHERE nama_kelas = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("s", $nama_kelas);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $row = $check_result->fetch_assoc();
            $check_stmt->close();

            if ($row['total'] > 0) {
                echo '<div class="alert alert-warning alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i>Nama kelas sudah terdaftar
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
            } else {
                $sql = "INSERT INTO kelas (nama_kelas, kompetensi_keahlian) VALUES (?, ?)";
                $stmt = $conn->prepare($sql);

                if ($stmt) {
                    $stmt->bind_param("ss", $nama_kelas, $kompetensi_keahlian);

                    if ($stmt->execute()) {
                        echo '<div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i>Data kelas berhasil ditambahkan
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
            echo '<div class="alert alert-danger">Semua field wajib harus diisi</div>';
        }
    }

    // Handle form update data kelas
    if (isset($_POST['update'])) {
        $id_kelas = intval($_POST['id_kelas'] ?? 0);
        $nama_kelas = $conn->real_escape_string($_POST['nama_kelas'] ?? '');
        $kompetensi_keahlian = $conn->real_escape_string($_POST['kompetensi_keahlian'] ?? '');

        if ($id_kelas > 0 && !empty($nama_kelas) && !empty($kompetensi_keahlian)) {
            // Cek apakah nama kelas sudah ada (kecuali untuk kelas ini)
            $check_sql = "SELECT COUNT(*) as total FROM kelas WHERE nama_kelas = ? AND id_kelas != ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("si", $nama_kelas, $id_kelas);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $row = $check_result->fetch_assoc();
            $check_stmt->close();

            if ($row['total'] > 0) {
                echo '<div class="alert alert-warning alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i>Nama kelas sudah digunakan oleh kelas lain
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
            } else {
                $sql = "UPDATE kelas SET nama_kelas = ?, kompetensi_keahlian = ? WHERE id_kelas = ?";
                $stmt = $conn->prepare($sql);
                
                if ($stmt) {
                    $stmt->bind_param("ssi", $nama_kelas, $kompetensi_keahlian, $id_kelas);
                    
                    if ($stmt->execute()) {
                        echo '<div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i>Data kelas berhasil diupdate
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
                    <i class="fas fa-exclamation-circle me-2"></i>Semua field wajib harus diisi
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                  </div>';
        }
    }

    // Handle delete data kelas
    if (isset($_POST['delet'])) {
        $id_kelas = intval($_POST['id_kelas'] ?? 0);
        
        if ($id_kelas > 0) {
            // Cek apakah kelas memiliki siswa
            $check_sql = "SELECT COUNT(*) as total FROM siswa WHERE id_kelas = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("i", $id_kelas);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $row = $check_result->fetch_assoc();
            $check_stmt->close();

            if ($row['total'] > 0) {
                echo '<div class="alert alert-warning alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i>Kelas tidak dapat dihapus karena masih memiliki data siswa
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
            } else {
                // Ambil nama kelas sebelum dihapus untuk log
                $get_name = $conn->prepare("SELECT nama_kelas, kompetensi_keahlian FROM kelas WHERE id_kelas = ?");
                $get_name->bind_param("i", $id_kelas);
                $get_name->execute();
                $name_result = $get_name->get_result();
                $kelas_data = $name_result->fetch_assoc();
                $nama_kelas = $kelas_data['nama_kelas'] ?? 'Unknown';
                $kompetensi = $kelas_data['kompetensi_keahlian'] ?? '';
                $get_name->close();

                $sql = "DELETE FROM kelas WHERE id_kelas = ?";
                $stmt = $conn->prepare($sql);
                
                if ($stmt) {
                    $stmt->bind_param("i", $id_kelas);
                    
                    if ($stmt->execute()) {
                        echo '<div class="alert alert-success alert-dismissible fade show">
                                <i class="fas fa-check-circle me-2"></i>Data kelas berhasil dihapus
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

    // Handle pencarian
    $search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
    $sort_by = isset($_GET['sort']) ? $conn->real_escape_string($_GET['sort']) : 'id_kelas ASC';
    $keahlian = isset($_GET['keahlian']) ? $conn->real_escape_string($_GET['keahlian']) : '';
    ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h5 class="m-0 font-weight-bold"><i class="fas fa-chalkboard-teacher me-2"></i>Data Kelas</h5>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#tambahKelasModal">
                <i class="fas fa-plus me-2"></i>Tambah Data Kelas
            </button>
        </div>
        <div class="card-body">
            <!-- Form Pencarian dan Filter -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <form method="GET" action="kelas.php" class="row g-3">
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
                                    <button type="button" class="btn btn-warning" onclick="showEditModal(<?= $data['id_kelas'] ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button type="button" class="btn btn-danger" onclick="showDeleteModal(<?= $data['id_kelas'] ?>)">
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

<!-- Modal Tambah Kelas -->
<div class="modal fade" id="tambahKelasModal" tabindex="-1" aria-labelledby="tambahKelasModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tambahKelasModalLabel">Tambah Data Kelas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" ></button>
            </div>
            <div class="modal-body">
                <form action="kelas.php" method="post">
                    <div class="mb-3">
                        <label for="nama_kelas" class="form-label">Nama Kelas <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nama_kelas" name="nama_kelas" placeholder="Contoh: X RPL 1, XI MM 2" required>
                        <small class="text-muted">Format: Tingkat Jurusan Nomor (contoh: X RPL 1)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="kompetensi_keahlian" class="form-label">Kompetensi Keahlian <span class="text-danger">*</span></label>
                        <select class="form-select" id="kompetensi_keahlian" name="kompetensi_keahlian" required>
                            <option value="">Pilih Kompetensi Keahlian</option>
                            <option value="Rekayasa Perangkat Lunak">Rekayasa Perangkat Lunak (RPL)</option>
                            <option value="Teknik Komputer dan Jaringan">Teknik Komputer dan Jaringan (TKJ)</option>
                            <option value="Teknik Pendingin Tata Udara">Teknik Pendingin Tata Udara (TPTU)</option>
                            <option value="Elektronika Industri">Elektronika Industri (EIN)</option>
                        </select>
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
$sql_modal = "SELECT k.*, COUNT(s.id_kelas) as jumlah_siswa 
              FROM kelas k 
              LEFT JOIN siswa s ON k.id_kelas = s.id_kelas 
              GROUP BY k.id_kelas 
              ORDER BY k.nama_kelas ASC";
$result_modal = $conn->query($sql_modal);

if ($result_modal && $result_modal->num_rows > 0) {
    while($data = $result_modal->fetch_assoc()) {
?>
<!-- Modal Edit -->
<div class="modal fade" id="editModal<?= $data['id_kelas'] ?>" tabindex="-1" aria-labelledby="editModalLabel<?= $data['id_kelas'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel<?= $data['id_kelas'] ?>">Edit Data Kelas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="kelas.php" method="post">
                    <input type="hidden" name="id_kelas" value="<?= $data['id_kelas'] ?>">
                    
                    <div class="mb-3">
                        <label for="editNamaKelas<?= $data['id_kelas'] ?>" class="form-label">Nama Kelas <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="editNamaKelas<?= $data['id_kelas'] ?>" name="nama_kelas" value="<?= htmlspecialchars($data['nama_kelas']) ?>" required>
                        <small class="text-muted">Format: Tingkat Jurusan Nomor (contoh: X RPL 1)</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="editKompetensi<?= $data['id_kelas'] ?>" class="form-label">Kompetensi Keahlian <span class="text-danger">*</span></label>
                        <select class="form-select" id="editKompetensi<?= $data['id_kelas'] ?>" name="kompetensi_keahlian" required>
                            <option value="Rekayasa Perangkat Lunak" <?= $data['kompetensi_keahlian'] == 'Rekayasa Perangkat Lunak' ? 'selected' : '' ?>>Rekayasa Perangkat Lunak (RPL)</option>
                            <option value="Teknik Komputer dan Jaringan" <?= $data['kompetensi_keahlian'] == 'Teknik Komputer dan Jaringan' ? 'selected' : '' ?>>Teknik Komputer dan Jaringan (TKJ)</option>
                            <option value="Teknik Pendingin Tata Udara" <?= $data['kompetensi_keahlian'] == 'Teknik Pendingin Tata Udara' ? 'selected' : '' ?>>Teknik Pendingin Tata Udara (TPTU)</option>
                            <option value="Elektronika Industri" <?= $data['kompetensi_keahlian'] == 'Elektronika Industri' ? 'selected' : '' ?>>Elektronika Industri (EIN)</option>
                        </select>
                    </div>

                    <!-- Info Siswa -->
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Kelas ini memiliki <strong><?= $data['jumlah_siswa'] ?> siswa</strong>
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
<div class="modal fade" id="deleteModal<?= $data['id_kelas'] ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?= $data['id_kelas'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel<?= $data['id_kelas'] ?>">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div class="text-warning mb-3">
                    <i class="fas fa-exclamation-triangle fa-3x"></i>
                </div>
                <h5>Apakah Anda Yakin?</h5>
                <p>Data kelas <strong>"<?= htmlspecialchars($data['nama_kelas']) ?>"</strong> (<?= htmlspecialchars($data['kompetensi_keahlian']) ?>) akan dihapus permanen.</p>
                
                <?php if ($data['jumlah_siswa'] > 0): ?>
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Peringatan!</strong> Kelas ini masih memiliki <?= $data['jumlah_siswa'] ?> siswa. 
                    Hapus atau pindahkan siswa terlebih dahulu sebelum menghapus kelas.
                </div>
                <?php else: ?>
                <p class="text-danger"><small>Tindakan ini tidak dapat dibatalkan!</small></p>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <form action="kelas.php" method="post">
                    <input type="hidden" name="id_kelas" value="<?= $data['id_kelas'] ?>">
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

document.addEventListener('DOMContentLoaded', function() {
    // Auto focus ke input pencarian jika ada parameter search
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('search')) {
        document.querySelector('input[name="search"]').focus();
    }

    // Auto capitalize untuk nama kelas
    const namaKelasInput = document.getElementById('nama_kelas');
    if (namaKelasInput) {
        namaKelasInput.addEventListener('input', function(e) {
            this.value = this.value.toUpperCase();
        });
    }
});
</script>

<?php
include "plugin/footer.php";
?>