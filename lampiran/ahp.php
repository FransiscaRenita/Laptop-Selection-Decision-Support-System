<?php
session_start(); // Memulai sesi

// Pastikan ID laptop sudah dipilih sebelumnya
if (!isset($_SESSION['selected_laptop_ids']) || count($_SESSION['selected_laptop_ids']) < 2) {
    die("Anda harus memilih minimal 2 laptop untuk dibandingkan.");
}

$selected_laptop_ids = $_SESSION['selected_laptop_ids']; // Ambil ID laptop yang dipilih
$kriteria = ['harga', 'prosesor', 'ram', 'penyimpanan', 'baterai', 'kamera'];

include 'db.php';
$query = "SELECT * FROM laptops WHERE id IN (" . implode(',', $selected_laptop_ids) . ")";
$result = mysqli_query($conn, $query);
$laptops = [];
while ($row = mysqli_fetch_assoc($result)) {
    $laptops[$row['id']] = $row; // Simpan data laptop yang dipilih
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pembobotan AHP</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background-color: #f0f4f8; 
            margin: 20px; 
        }
        h2 { 
            text-align: center; 
            color: #333; 
        }
        .grid-container { 
            display: grid; 
            grid-template-columns: repeat(2, 1fr); 
            gap: 20px; 
            max-width: 800px; 
            margin: 0 auto; 
            background-color: white; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        label { 
            font-weight: bold; 
            margin-bottom: 10px; 
            display: block; 
            color: #2c3e50;
        }
        select { 
            width: 100%; 
            padding: 10px; 
            margin-bottom: 15px; 
            border: 1px solid #ddd; 
            border-radius: 5px;
        }
        button { 
            background-color: #4CAF50; 
            color: white; 
            padding: 12px; 
            border: none; 
            cursor: pointer; 
            width: 100%; 
            border-radius: 5px;
            font-size: 16px;
            transition: background-color 0.3s;
        }
        button:hover { 
            background-color: #45a049; 
        }
    </style>
</head>
<body>
    <h2>Tentukan Bobot Kepentingan Kriteria</h2>
    <form method="POST" action="proses_ahp.php">
        <div class="grid-container">
            <?php
            // Generate input perbandingan antar kriteria
            for ($i = 0; $i < count($kriteria); $i++) {
                for ($j = $i + 1; $j < count($kriteria); $j++) {
                    $input_name = $kriteria[$i] . "_vs_" . $kriteria[$j];
                    echo "<div>
                            <label>" . ucfirst($kriteria[$i]) . " vs " . ucfirst($kriteria[$j]) . "</label>
                            <select name='{$input_name}' required>
                                <option value='1'>1 - Sama Penting</option>
                                <option value='2'>2 - Mendekati Sedikit Lebih Penting</option>
                                <option value='3'>3 - Sedikit Lebih Penting</option>
                                <option value='4'>4 - Mendekati Lebih Penting</option>
                                <option value='5'>5 - Lebih Penting</option>
                                <option value='6'>6 - Mendekati Sangat Penting</option>
                                <option value='7'>7 - Sangat Penting</option>
                                <option value='8'>8 - Mendekati Mutlak Lebih Penting</option>
                                <option value='9'>9 - Mutlak Lebih Penting</option>
                            </select>
                          </div>";
                }
            }
            ?>
        </div>
        <div class="grid-container" style="margin-top: 20px;">
            <button type="submit">Hitung Bobot Kriteria</button>
        </div>
    </form>
</body>
</html>
