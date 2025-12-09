<?php
session_start();
include 'db.php';

// Pastikan bobot AHP ada di session
if (!isset($_SESSION['bobot'])) {
    die("Bobot AHP tidak ditemukan. Ulangi proses pemilihan.");
}

// Pastikan laptop_ids diterima
if (!isset($_POST['laptop_ids'])) {
    die("Tidak ada laptop yang dipilih.");
}

$bobot = $_SESSION['bobot'];
$laptop_ids = explode(',', $_POST['laptop_ids']);

// Ambil data laptop yang dipilih
$ids_string = implode(',', $laptop_ids);
$query = "SELECT * FROM laptops WHERE id IN ($ids_string)";
$result = mysqli_query($conn, $query);
$laptops = [];

while ($row = mysqli_fetch_assoc($result)) {
    $laptops[$row['id']] = $row;
}

// Fungsi konversi kriteria
function konversi_kriteria($kriteria, $nilai) {
    if ($kriteria == 'harga') {
        if ($nilai < 5000000) return 5;
        if ($nilai >= 5000001 && $nilai <= 8000000) return 4;
        if ($nilai >= 8000001 && $nilai <= 12000000) return 3;
        if ($nilai >= 12000001 && $nilai <= 15000000) return 2;
        return 1; // > 15000000
    }

    if ($kriteria == 'prosesor') {
        $high_end_processors = ['Intel Core i7', 'Intel Core i9', 'AMD Ryzen 7', 'Apple M3'];
        $mid_end_processors = ['Intel Core i5', 'AMD Ryzen 5', 'Apple M2'];
        $low_end_processors = ['Intel Core i3', 'AMD Ryzen 3', 'Apple M1'];

        if (in_array($nilai, $high_end_processors)) return 9;
        if (in_array($nilai, $mid_end_processors)) return 7;
        if (in_array($nilai, $low_end_processors)) return 5;
        return 2; // Default: Intel Celeron/Pentium
    }

    if ($kriteria == 'ram') {
        if ($nilai >= 32) return 9;
        if ($nilai == 16) return 7;
        if ($nilai == 8) return 5;
        if ($nilai == 4) return 3;
        return 1; // < 4 GB
    }

    if ($kriteria == 'penyimpanan') {
        if ($nilai >= 1000) return 9;
        if ($nilai == 512) return 7;
        if ($nilai == 256) return 5;
        if ($nilai == 128) return 3;
        return 1; // < 128 GB
    }

    if ($kriteria == 'baterai') {
        if ($nilai > 10) return 9;
        if ($nilai >= 8 && $nilai <= 10) return 7;
        if ($nilai >= 5 && $nilai <= 7) return 5;
        if ($nilai >= 3 && $nilai <= 5) return 3;
        return 1; // < 3 jam
    }

    if ($kriteria == 'kamera') {
        if ($nilai == 'Full HD') return 9;
        if ($nilai == 'HD') return 7;
        if ($nilai == '480p') return 5;
        if ($nilai == 'VGA') return 3;
        return 1; // Tanpa kamera
    }

    return 0; // Default return jika tidak cocok
}

// Fungsi normalisasi matriks TOPSIS
function normalisasiMatriks($laptops, $bobot) {
    $kriteria = ['harga', 'prosesor', 'ram', 'penyimpanan', 'baterai', 'kamera'];
    $normalisasi = [];

    // Hitung pembagi (akar kuadrat dari jumlah kuadrat)
    $pembagi = array_fill_keys($kriteria, 0);
    foreach ($laptops as $laptop) {
        foreach ($kriteria as $k) {
            $nilai = konversi_kriteria($k, $laptop[$k]);
            $pembagi[$k] += pow($nilai, 2);
        }
    }

    // Tambahkan penanganan pembagi nol
    foreach ($pembagi as &$value) {
        $value = $value == 0 ? 1 : sqrt($value);
    }

    // Normalisasi matriks
    foreach ($laptops as $id => $laptop) {
        foreach ($kriteria as $k) {
            $nilai = konversi_kriteria($k, $laptop[$k]);
            $normalisasi[$id][$k] = $pembagi[$k] > 0 
                ? $nilai / $pembagi[$k] 
                : 0;
        }
    }

    return $normalisasi;
}

// Fungsi menghitung matriks terbobot
function hitungMatriksTerbobot($normalisasi, $bobot) {
    $kriteria = ['harga', 'prosesor', 'ram', 'penyimpanan', 'baterai', 'kamera'];
    $terbobot = [];

    foreach ($normalisasi as $id => $kriteria_nilai) {
        foreach ($kriteria as $k) {
            $terbobot[$id][$k] = $kriteria_nilai[$k] * $bobot[$k];
        }
    }

    return $terbobot;
}

// Fungsi mencari solusi ideal positif dan negatif
function cariSolusiIdeal($terbobot, $kriteria) {
    $positif = array_fill_keys($kriteria, 0);
    $negatif = array_fill_keys($kriteria, PHP_FLOAT_MAX);

    foreach ($terbobot as $laptop_data) {
        foreach ($kriteria as $k) {
            $positif[$k] = max($positif[$k], $laptop_data[$k]);
            $negatif[$k] = min($negatif[$k], $laptop_data[$k]);
        }
    }

    return ['positif' => $positif, 'negatif' => $negatif];
}

// Fungsi menghitung jarak
function hitungJarak($terbobot, $solusi_ideal, $kriteria) {
    $jarak = [];

    foreach ($terbobot as $id => $laptop_data) {
        $d_positif = 0;
        $d_negatif = 0;

        foreach ($kriteria as $k) {
            $d_positif += pow($laptop_data[$k] - $solusi_ideal['positif'][$k], 2);
            $d_negatif += pow($laptop_data[$k] - $solusi_ideal['negatif'][$k], 2);
        }

        $jarak[$id] = [
            'positif' => sqrt($d_positif),
            'negatif' => sqrt($d_negatif)
        ];
    }

    return $jarak;
}

// Proses TOPSIS
$kriteria = ['harga', 'prosesor', 'ram', 'penyimpanan', 'baterai', 'kamera'];
$normalisasi = normalisasiMatriks($laptops, $bobot);
$terbobot = hitungMatriksTerbobot($normalisasi, $bobot);
$solusi_ideal = cariSolusiIdeal($terbobot, $kriteria);
$jarak = hitungJarak($terbobot, $solusi_ideal, $kriteria);

// Hitung perangkingan
$ranking = [];
foreach ($jarak as $id => $jarak_laptop) {
    $v = $jarak_laptop['negatif'] / ($jarak_laptop['positif'] + $jarak_laptop['negatif']);
    $ranking[$id] = $v; 
}

// Urutkan berdasarkan nilai ranking
arsort($ranking);


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil TOPSIS</title>
    <style>
    body { 
        font-family: Arial, sans-serif; 
        background-color: #e6f2ff; 
        margin: 20px; 
    }
    h1 { 
        text-align: center; 
        color: #2196F3; 
    }
    table { 
        width: 100%; 
        background-color: white; 
        border-collapse: collapse; 
        margin-top: 20px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    th, td { 
        padding: 10px; 
        text-align: center; 
        border: 1px solid #ddd; 
    }
    th { 
        background-color: #2196F3; 
        color: white; 
    }
    button { 
        display: block;
        margin: 20px auto; 
        background-color: #2196F3; 
        color: white; 
        padding: 10px 20px; 
        border: none; 
        cursor: pointer; 
        transition: background-color 0.3s ease;
    }
    button:hover { 
        background-color: #1976D2; 
    }
</style>
</head>
<body>
    <h1>Hasil Perhitungan TOPSIS</h1>
    
    <table>
        <thead>
            <tr>
                <th>Peringkat</th>
                <th>Nama Laptop</th>
                <th>Skor</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $peringkat = 1;
            foreach ($ranking as $id => $nilai): 
            ?>
                <tr>
                    <td><?php echo $peringkat; ?></td>
                    <td><?php echo $laptops[$id]['nama_laptop']; ?></td>
                    <td><?php echo number_format($nilai, 4); ?></td>
                </tr>
            <?php 
                $peringkat++; 
            endforeach; 
            ?>
        </tbody>
    </table>

    <button onclick="window.location.href='index.php'">Kembali ke Pilihan Laptop</button>
</body>
</html>