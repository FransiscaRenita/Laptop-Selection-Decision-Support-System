<?php
$kriteria = ['harga', 'prosesor', 'ram', 'penyimpanan', 'baterai', 'kamera'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pembobotan AHP</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #fef1f2; margin: 20px; }
        h2 { text-align: center; }
        .grid-container { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; max-width: 600px; margin: 0 auto; }
        label { font-weight: bold; margin-bottom: 5px; display: block; }
        select { width: 100%; padding: 5px; margin-bottom: 10px; }
        button { background-color: #f48fb1; color: white; padding: 10px; border: none; cursor: pointer; width: 100%; }
        button:hover { background-color: #e57373; }
    </style>
</head>
<body>
    <h2>Pembobotan AHP</h2>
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
                                <option value='1'>1 - Sangat tidak penting</option>
                                <option value='2'>2 - Tidak penting</option>
                                <option value='3'>3 - Penting</option>
                                <option value='4'>4 - Cukup penting</option>
                                <option value='5'>5 - Sangat penting</option>
                            </select>
                          </div>";
                }
            }
            ?>
        </div>
        <button type="submit">Submit</button>
    </form>
</body>
</html>
