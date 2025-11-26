<?php
include "plugin/header.php";
?>

<div class="container-fluid">
    <?php 
    // Handle form tambah data siswa
    if (isset($_POST['tambah'])) {
        $id_user = $_SESSION['id_petugas'] ?? null;
        $nisn = $conn->real_escape_string($_POST['nisn'] ?? '');
        $nis = $conn->real_escape_string($_POST['nis'] ?? '');
        $nama = $conn->real_escape_string($_POST['nama'] ?? '');
        $id_kelas = intval($_POST['id_kelas'] ?? 0);
        $alamat = $conn->real_escape_string($_POST['alamat'] ?? '');
        $no_telp = $conn->real_escape_string($_POST['no_telp'] ?? '');
        $id_spp = intval($_POST['id_spp'] ?? 0);

        if (!empty($nisn) && !empty($nis) && !empty($nama) && $id_kelas > 0 && $id_spp > 0) {
            // Cek apakah NISN sudah ada
            $check_sql = "SELECT COUNT(*) as total FROM siswa WHERE nisn = ?";
            $check_stmt = $conn->prepare($check_sql);
            $check_stmt->bind_param("s", $nisn);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $row = $check_result->fetch_assoc();
            $check_stmt->close();

            if ($row['total'] > 0) {
                echo '<div class="alert alert-warning alert-dismissible fade show">
                        <i class="fas fa-exclamation-triangle me-2"></i>NISN sudah terdaftar
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
            }else {

    // Cek NIS  
    $check_nis_sql = "SELECT COUNT(*) as total FROM siswa WHERE nis = ?";
    $check_nis_stmt = $conn->prepare($check_nis_sql);
    $check_nis_stmt->bind_param("s", $nis);
    $check_nis_stmt->execute();
    $check_nis_result = $check_nis_stmt->get_result();
    $row_nis = $check_nis_result->fetch_assoc();
    $check_nis_stmt->close();

    if ($row_nis['total'] > 0) {
        echo '<div class="alert alert-warning alert-dismissible fade show">
                <i class="fas fa-exclamation-triangle me-2"></i>NIS sudah terdaftar!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
              </div>';
    }else {
               $password_default = md5("12345");

$sql = "INSERT INTO siswa (nisn, nis, nama, id_kelas, alamat, no_telp, id_spp, password) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param(
        "sssissss",
        $nisn,
        $nis,
        $nama,
        $id_kelas,
        $alamat,
        $no_telp,
        $id_spp,
        $password_default
    );

    if ($stmt->execute()) {
        echo '<div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>Data siswa berhasil ditambahkan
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
        }
        } else {
            echo '<div class="alert alert-danger">Semua field wajib harus diisi</div>';
        }
    }

    // Handle form update data siswa
    if (isset($_POST['update'])) {
        $nisn = $conn->real_escape_string($_POST['nisn'] ?? '');
        $nis = $conn->real_escape_string($_POST['nis'] ?? '');
        $nama = $conn->real_escape_string($_POST['nama'] ?? '');
        $id_kelas = intval($_POST['id_kelas'] ?? 0);
        $alamat = $conn->real_escape_string($_POST['alamat'] ?? '');
        $no_telp = $conn->real_escape_string($_POST['no_telp'] ?? '');
        $id_spp = intval($_POST['id_spp'] ?? 0);

        if (!empty($nisn) && !empty($nis) && !empty($nama) && $id_kelas > 0 && $id_spp > 0) {
            $sql = "UPDATE siswa SET nis = ?, nama = ?, id_kelas = ?, alamat = ?, no_telp = ?, id_spp = ? WHERE nisn = ?";
            $stmt = $conn->prepare($sql);
            
            if ($stmt) {
                $stmt->bind_param("ssissss", $nis, $nama, $id_kelas, $alamat, $no_telp, $id_spp, $nisn);
                
                if ($stmt->execute()) {
                    echo '<div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i>Data siswa berhasil diupdate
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
        } else {
            echo '<div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle me-2"></i>Semua field wajib harus diisi
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>';
        }
    }

// Handle delete data siswa
if (isset($_POST['delet'])) {
    $nisn = $conn->real_escape_string($_POST['nisn'] ?? '');
    
    if (!empty($nisn)) {
        // Cek apakah siswa memiliki pembayaran
        $check_sql = "SELECT COUNT(*) as total FROM pembayaran WHERE nisn = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $nisn);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $row = $check_result->fetch_assoc();
        $check_stmt->close();

        if ($row['total'] > 0) {
            // JIKA ADA PEMBAYARAN - TAMPILKAN INFO
            echo '<div class="alert alert-warning alert-dismissible fade show">
                    <i class="fas fa-exclamation-triangle me-2"></i>
                    <strong>Data siswa tidak dapat dihapus!</strong><br>
                    Siswa masih memiliki <strong>' . $row['total'] . ' data pembayaran</strong>.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                  </div>';
        } else {
            // JIKA TIDAK ADA PEMBAYARAN - HAPUS DENGAN FOREIGN KEY CHECKS OFF
            try {
                // MATIKAN foreign key checks SEMENTARA
                $conn->query("SET FOREIGN_KEY_CHECKS = 0");
                
                // Hapus data siswa
                $sql = "DELETE FROM siswa WHERE nisn = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $nisn);
                
                if ($stmt->execute()) {
                    echo '<div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i>Data siswa berhasil dihapus
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                          </div>';
                } else {
                    echo '<div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-circle me-2"></i>Gagal menghapus data: ' . $stmt->error . '
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                          </div>';
                }
                $stmt->close();
                
                // HIDUPKAN KEMBALI foreign key checks
                $conn->query("SET FOREIGN_KEY_CHECKS = 1");
                
            } catch (Exception $e) {
                echo '<div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle me-2"></i>Error: ' . $e->getMessage() . '
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                      </div>';
                
                // Pastikan foreign key checks dihidupkan kembali jika error
                $conn->query("SET FOREIGN_KEY_CHECKS = 1");
            }
        }
    }
}

    // Handle pencarian
    $search = isset($_GET['search']) ? $conn->real_escape_string($_GET['search']) : '';
    $sort_by = isset($_GET['sort']) ? $conn->real_escape_string($_GET['sort']) : 'nama ASC';
    ?>

    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h5 class="m-0 font-weight-bold"><i class="fas fa-user-graduate me-2"></i>Data Siswa</h5>
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#tambahSiswaModal">
                <i class="fas fa-plus me-2"></i>Tambah Data Siswa
            </button>
        </div>
        <div class="card-body">
            <!-- Form Pencarian dan Filter -->
            <div class="row mb-4">
                <div class="col-md-8">
                    <form method="GET" action="siswa.php" class="row g-3">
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
                <a href="siswa.php" class="btn btn-sm btn-outline-info">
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
                        // Build query dengan pencarian dan join
                        $base_sql = "SELECT s.*, k.nama_kelas, sp.tahun, sp.nominal 
                                    FROM siswa s 
                                    LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
                                    LEFT JOIN spp sp ON s.id_spp = sp.id_spp";
                        
                        // Tambahkan kondisi WHERE untuk pencarian
                        $where_conditions = [];
                        $params = [];
                        $types = "";

                        if (!empty($search)) {
                            $where_conditions[] = "(s.nama LIKE ? OR s.nisn LIKE ? OR s.nis LIKE ? OR s.alamat LIKE ? OR k.nama_kelas LIKE ?)";
                            $params[] = "%$search%";
                            $params[] = "%$search%";
                            $params[] = "%$search%";
                            $params[] = "%$search%";
                            $params[] = "%$search%";
                            $types .= "sssss";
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
                                    <button type="button" class="btn btn-warning" onclick="showEditModal('<?= $data['nisn'] ?>')">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button type="button" class="btn btn-danger" onclick="showDeleteModal('<?= $data['nisn'] ?>')">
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
                            <td colspan="8" class="text-center text-muted py-4">
                                <?php if (!empty($search)): ?>
                                    <i class="fas fa-search fa-2x mb-3 d-block"></i>
                                    <p class="mb-2">Tidak ada data siswa yang sesuai dengan pencarian</p>
                                    <small>"<?= htmlspecialchars($search) ?>"</small>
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
                    <?php if (!empty($search)): ?>
                        untuk pencarian "<?= htmlspecialchars($search) ?>"
                    <?php endif; ?>
                </small>
            </div>
        </div>
    </div>
</div>

<!-- Modal Tambah Siswa -->
<div class="modal fade" id="tambahSiswaModal" tabindex="-1" aria-labelledby="tambahSiswaModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tambahSiswaModalLabel">Tambah Data Siswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="siswa.php" method="post">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="nisn" class="form-label">NISN <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nisn" name="nisn" placeholder="Masukkan NISN" required maxlength="10">
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="nis" class="form-label">NIS <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nis" name="nis" placeholder="Masukkan NIS" required maxlength="8">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="nama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama" name="nama" placeholder="Masukkan nama lengkap siswa" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="id_kelas" class="form-label">Kelas <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_kelas" name="id_kelas" required>
                                <option value="">Pilih Kelas</option>
                                <?php
                                $kelas_result = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas");
                                while($kelas = $kelas_result->fetch_assoc()) {
                                    echo '<option value="' . $kelas['id_kelas'] . '">' . htmlspecialchars($kelas['nama_kelas']) . ' - ' . htmlspecialchars($kelas['kompetensi_keahlian']) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="id_spp" class="form-label">SPP <span class="text-danger">*</span></label>
                            <select class="form-select" id="id_spp" name="id_spp" required>
                                <option value="">Pilih Tahun SPP</option>
                                <?php
                                $spp_result = $conn->query("SELECT * FROM spp ORDER BY tahun DESC");
                                while($spp = $spp_result->fetch_assoc()) {
                                    echo '<option value="' . $spp['id_spp'] . '">Tahun ' . $spp['tahun'] . ' - Rp ' . number_format($spp['nominal'], 0, ',', '.') . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="alamat" class="form-label">Alamat</label>
                            <textarea class="form-control" id="alamat" name="alamat" rows="3" placeholder="Masukkan alamat lengkap"></textarea>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="no_telp" class="form-label">No. Telepon</label>
                            <input type="text" class="form-control" id="no_telp" name="no_telp" placeholder="Contoh: 08123456789">
                        </div>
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
// Query ulang untuk modal dengan join
$sql_modal = "SELECT s.*, k.nama_kelas, sp.tahun, sp.nominal 
              FROM siswa s 
              LEFT JOIN kelas k ON s.id_kelas = k.id_kelas 
              LEFT JOIN spp sp ON s.id_spp = sp.id_spp 
              ORDER BY s.nama ASC";
$result_modal = $conn->query($sql_modal);

if ($result_modal && $result_modal->num_rows > 0) {
    while($data = $result_modal->fetch_assoc()) {
?>
<!-- Modal Edit -->
<div class="modal fade" id="editModal<?= $data['nisn'] ?>" tabindex="-1" aria-labelledby="editModalLabel<?= $data['nisn'] ?>" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editModalLabel<?= $data['nisn'] ?>">Edit Data Siswa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="siswa.php" method="post">
                    <input type="hidden" name="nisn" value="<?= $data['nisn'] ?>">
                    <input type="hidden" name="id_spp" value="<?= $data['id_spp'] ?>">
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="editNisn<?= $data['nisn'] ?>" class="form-label">NISN</label>
                            <input type="text" class="form-control" id="editNisn<?= $data['nisn'] ?>" value="<?= htmlspecialchars($data['nisn']) ?>" readonly>
                            <small class="text-muted">NISN tidak dapat diubah</small>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="editNis<?= $data['nisn'] ?>" class="form-label">NIS <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="editNis<?= $data['nisn'] ?>" name="nis" value="<?= htmlspecialchars($data['nis']) ?>" required maxlength="8">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="editNama<?= $data['nisn'] ?>" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="editNama<?= $data['nisn'] ?>" name="nama" value="<?= htmlspecialchars($data['nama']) ?>" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="editKelas<?= $data['nisn'] ?>" class="form-label">Kelas <span class="text-danger">*</span></label>
                            <select class="form-select" id="editKelas<?= $data['nisn'] ?>" name="id_kelas" required>
                                <option value="">Pilih Kelas</option>
                                <?php
                                $kelas_result = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas");
                                while($kelas = $kelas_result->fetch_assoc()) {
                                    $selected = ($kelas['id_kelas'] == $data['id_kelas']) ? 'selected' : '';
                                    echo '<option value="' . $kelas['id_kelas'] . '" ' . $selected . '>' . htmlspecialchars($kelas['nama_kelas']) . ' - ' . htmlspecialchars($kelas['kompetensi_keahlian']) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6 mb-3">
                            <label for="editSpp<?= $data['nisn'] ?>" class="form-label">Tahun SPP</label>
                            <input type="text" class="form-control" id="editSpp<?= $data['nisn'] ?>" 
                                   value="Tahun <?= $data['tahun'] ?> - Rp <?= number_format($data['nominal'], 0, ',', '.') ?>" 
                                   readonly>
                            <small class="text-muted">Tahun SPP tidak dapat diubah</small>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="editAlamat<?= $data['nisn'] ?>" class="form-label">Alamat</label>
                            <textarea class="form-control" id="editAlamat<?= $data['nisn'] ?>" name="alamat" rows="3"><?= htmlspecialchars($data['alamat']) ?></textarea>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="editNoTelp<?= $data['nisn'] ?>" class="form-label">No. Telepon</label>
                            <input type="text" class="form-control" id="editNoTelp<?= $data['nisn'] ?>" name="no_telp" value="<?= htmlspecialchars($data['no_telp']) ?>">
                        </div>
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
<div class="modal fade" id="deleteModal<?= $data['nisn'] ?>" tabindex="-1" aria-labelledby="deleteModalLabel<?= $data['nisn'] ?>" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteModalLabel<?= $data['nisn'] ?>">Konfirmasi Hapus</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div class="text-warning mb-3">
                    <i class="fas fa-exclamation-triangle fa-3x"></i>
                </div>
                <h5>Apakah Anda Yakin?</h5>
                <p>Data siswa <strong>"<?= htmlspecialchars($data['nama']) ?>"</strong> (NISN: <?= $data['nisn'] ?>) akan dihapus permanen.</p>
                <p class="text-danger"><small>Tindakan ini tidak dapat dibatalkan!</small></p>
            </div>
            <div class="modal-footer">
                <form action="siswa.php" method="post">
                    <input type="hidden" name="nisn" value="<?= $data['nisn'] ?>">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" name="delet" class="btn btn-danger">
                        <i class="fas fa-trash me-2"></i>Ya, Hapus
                    </button>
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
</style>

<script>
function showEditModal(nisn) {
    const modalElement = document.getElementById('editModal' + nisn);
    if (modalElement) {
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    }
}

function showDeleteModal(nisn) {
    const modalElement = document.getElementById('deleteModal' + nisn);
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
});
</script>

<?php
include "plugin/footer.php";
?>