<?php
session_start();
require_once __DIR__ . '/plugin/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        header("Location: login.php?error=invalid_input");
        exit();
    }

    // LOGIN PETUGAS / ADMIN
    $query_petugas = "SELECT * FROM petugas WHERE username = ?";
    $stmt = $conn->prepare($query_petugas);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result_petugas = $stmt->get_result();
    $petugas = $result_petugas->fetch_assoc();

    if ($petugas && $petugas['password'] === md5($password)) {

        $_SESSION['id_petugas']   = $petugas['id_petugas'];
        $_SESSION['nama_petugas'] = $petugas['nama_petugas'];
        $_SESSION['username']     = $petugas['username'];
        $_SESSION['level']        = $petugas['level'];  // admin / petugas

        header("Location: dashboard.php");
        exit();
    }

    // LOGIN SISWA
    $query_siswa = "SELECT * FROM siswa WHERE nisn = ?";
    $stmt = $conn->prepare($query_siswa);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result_siswa = $stmt->get_result();
    $siswa = $result_siswa->fetch_assoc();

    if ($siswa && $siswa['password'] === md5($password)) {

        $_SESSION['id_siswa']   = $siswa['nisn'];
        $_SESSION['nama_siswa'] = $siswa['nama'];
        $_SESSION['username']   = $siswa['nis'];
        $_SESSION['level']      = "siswa";

        header("Location: dashboard_siswa.php");
        exit();
    }

    // Jika dua-duanya salah
    header("Location: login.php?error=invalid_credentials");
    exit();
}

header("Location: login.php");
exit();
?>
