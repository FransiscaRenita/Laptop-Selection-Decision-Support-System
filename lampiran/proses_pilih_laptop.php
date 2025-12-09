<?php
session_start();

// Cek apakah laptop dipilih
if (!isset($_POST['laptop_ids']) || count($_POST['laptop_ids']) < 2) {
    die("Pilih minimal 2 laptop untuk dibandingkan");
}

// Simpan ID laptop yang dipilih ke session
$_SESSION['selected_laptop_ids'] = $_POST['laptop_ids'];

// Redirect ke halaman AHP
header("Location: ahp.php");
exit();