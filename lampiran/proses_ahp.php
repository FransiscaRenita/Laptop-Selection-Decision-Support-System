<?php
session_start();

// Pastikan ID laptop sudah dipilih sebelumnya
if (!isset($_SESSION['selected_laptop_ids'])) {
    die("Anda belum memilih laptop untuk dibandingkan.");
}

$kriteria = ['harga', 'prosesor', 'ram', 'penyimpanan', 'baterai', 'kamera'];

// Fungsi untuk menghitung bobot kriteria dan CR
function hitungBobotKriteria($kriteria, $input) {
    // Buat matriks perbandingan
    $matriks = array_fill(0, count($kriteria), array_fill(0, count($kriteria), 1));

    // Isi matriks dengan input user (segitiga atas)
    for ($i = 0; $i < count($kriteria); $i++) {
        for ($j = $i + 1; $j < count($kriteria); $j++) {
            $key = $kriteria[$i] . "_vs_" . $kriteria[$j];
            $nilai = isset($input[$key]) ? floatval($input[$key]) : 1;

            $matriks[$i][$j] = $nilai;
            $matriks[$j][$i] = 1 / $nilai; // Segitiga bawah adalah invers dari segitiga atas
        }
    }

    // Normalisasi matriks perbandingan (jumlahkan kolom)
    $jumlah_kolom = array_fill(0, count($kriteria), 0);
    foreach ($matriks as $row) {
        foreach ($row as $key => $value) {
            $jumlah_kolom[$key] += $value;
        }
    }

    $normalisasi = [];
    foreach ($matriks as $row) {
        $normalisasi_row = [];
        foreach ($row as $key => $value) {
            $normalisasi_row[$key] = $value / $jumlah_kolom[$key]; // normalisasi kolom
        }
        $normalisasi[] = $normalisasi_row;
    }

    // Hitung bobot kriteria
    $bobot = [];
    foreach ($normalisasi as $row) {
        $bobot[] = array_sum($row) / count($row);  // Prioritas dihitung dengan menjumlahkan baris
    }

    // Normalisasi bobot
    $total_bobot = array_sum($bobot);
    foreach ($bobot as &$value) {
        $value /= $total_bobot;
    }

    // Menghitung Eigen Maksimum (λmax) dari matriks perbandingan
    $lambda_max = 0;
    foreach ($normalisasi as $i => $row) {
        $sum = 0;
        for ($j = 0; $j < count($row); $j++) {
            $sum += $row[$j] * $bobot[$j];  // Perkalian antara normalisasi dan bobot
        }
        $lambda_max += $sum / $bobot[$i];
    }

    // Menghitung Consistency Index (CI)
    $n = count($kriteria);  // Jumlah kriteria
    $CI = ($lambda_max - $n) / ($n - 1);

    // Menghitung Consistency Ratio (CR)
    $RI = 1.24;  // Random Index untuk n=6 (jumlah kriteria)
    $CR = $CI / $RI;

    // Kembalikan bobot dan CR
    return ['bobot' => array_combine($kriteria, $bobot), 'CR' => $CR];
}

// Hitung bobot kriteria dan CR
$hasil = hitungBobotKriteria($kriteria, $_POST);

// Cek apakah CR > 0.1
if ($hasil['CR'] > 0.1) {
    $_SESSION['bobot'] = $hasil['bobot']; // Simpan bobot ke sesi
    $_SESSION['CR'] = $hasil['CR']; // Simpan CR ke sesi
    header('Location: ahp.php'); // Arahkan kembali ke halaman AHP untuk konsistensi
    exit;
}

// Simpan bobot ke dalam session jika konsisten
$_SESSION['bobot'] = $hasil['bobot'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hasil Bobot Kriteria AHP</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background-color: #f0f4f8; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            margin: 0; 
            padding: 20px;
        }
        .container { 
            background-color: white; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.1); 
            text-align: center; 
            width: 80%;
            max-width: 600px;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 20px; 
        }
        th, td { 
            border: 1px solid #ddd; 
            padding: 8px; 
            text-align: center; 
        }
        th { 
            background-color: #f2f2f2; 
        }
        .button {
            display: inline-block;
            background-color: #4CAF50;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Bobot Kriteria AHP</h1>
        <table>
            <tr>
                <th>Kriteria</th>
                <th>Bobot</th>
            </tr>
            <?php foreach ($hasil['bobot'] as $kriteria => $bobotNilai): ?>
                <tr>
                    <td><?php echo ucfirst($kriteria); ?></td>
                    <td><?php echo number_format($bobotNilai * 100, 2); ?>%</td>
                </tr>
            <?php endforeach; ?>
        </table>

        <h3>Consistency Ratio (CR): <?php echo number_format($hasil['CR'], 4); ?></h3>

        <?php if ($hasil['CR'] > 0.1): ?>
            <p style="color: red;">CR > 0.1. Silakan kembali ke AHP untuk memperbaiki konsistensi.</p>
        <?php else: ?>
            <form action="topsis.php" method="POST">
                <input type="hidden" name="laptop_ids" value="<?php echo implode(',', $_SESSION['selected_laptop_ids']); ?>">
                <button type="submit" class="button">Lanjutkan ke Perangkingan TOPSIS</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
