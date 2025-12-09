<?php
session_start();

// Daftar kriteria
$kriteria = ['harga', 'prosesor', 'ram', 'penyimpanan', 'baterai', 'kamera'];
$n = count($kriteria);
$matrix = [];

// Periksa input dan isi matriks perbandingan
for ($i = 0; $i < $n; $i++) {
    for ($j = 0; $j < $n; $j++) {
        if ($i == $j) {
            $matrix[$i][$j] = 1;
        } elseif ($i < $j) {
            $key = $kriteria[$i] . "_vs_" . $kriteria[$j];
            if (!isset($_POST[$key])) {
                die("<h3>Error: Input untuk '$key' tidak ditemukan. Periksa formulir!</h3>");
            }
            $matrix[$i][$j] = (float)$_POST[$key];
        } else {
            $matrix[$i][$j] = 1 / $matrix[$j][$i];
        }
    }
}

// Hitung bobot prioritas (normalisasi matriks)
$sumCol = array_fill(0, $n, 0);
foreach ($matrix as $row) {
    for ($j = 0; $j < $n; $j++) {
        $sumCol[$j] += $row[$j];
    }
}

$bobot = [];
for ($i = 0; $i < $n; $i++) {
    $bobot[$i] = 0;
    for ($j = 0; $j < $n; $j++) {
        $bobot[$i] += $matrix[$i][$j] / $sumCol[$j];
    }
    $bobot[$i] /= $n;
}

// Simpan bobot kriteria ke session (bukan ke database)
$_SESSION['bobot'] = array_combine($kriteria, $bobot);

// Redirect ke halaman TOPSIS untuk perhitungan
header("Location: topsis.php");
exit;
?>
