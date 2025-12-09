<?php
session_start(); // Memulai sesi
include 'db.php';

// Ambil data laptop dari database
$query = "SELECT * FROM laptops";
$result = mysqli_query($conn, $query);
$laptops = [];
while ($row = mysqli_fetch_assoc($result)) {
    $laptops[$row['id']] = $row; // Simpan data dengan ID sebagai kunci
}

// Proses jika form sudah disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Pastikan ada laptop yang dipilih dan minimal dua laptop
    if (count($_POST['nama_laptop']) < 2) {
        echo "<script>alert('Pilih minimal 2 laptop!');</script>";
    } else {
        $_SESSION['selected_laptop_ids'] = $_POST['nama_laptop']; // Menyimpan ID laptop yang dipilih ke sesi
        header('Location: ahp.php'); // Redirect ke halaman AHP
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Laptop untuk TOPSIS</title>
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
            margin-top: 10px; 
            background-color: #2196F3; 
            color: white; 
            padding: 10px; 
            border: none; 
            cursor: pointer; 
            transition: background-color 0.3s ease;
        }
        button:hover { 
            background-color: #1976D2; 
        }
        select { 
            width: 100%; 
            padding: 5px;
        }
    </style>
    <script>
        let count = 5;
        const maxRows = 10;
        const laptops = <?php echo json_encode($laptops); ?>;

        // Menambahkan baris laptop
        function addLaptopRow() {
            if (count < maxRows) {
                const table = document.getElementById("laptopTable");
                const row = table.insertRow(-1);
                row.innerHTML = `
                    <td>
                        <select name="nama_laptop[]" id="laptopSelect${count}" onchange="updateRow(${count})" required>
                            <option value="">Pilih Laptop</option>
                            <?php foreach ($laptops as $id => $laptop) { ?>
                                <option value="<?php echo $id; ?>"><?php echo $laptop['nama_laptop']; ?></option>
                            <?php } ?>
                        </select>
                    </td>
                    <td id="harga${count}"></td>
                    <td id="prosesor${count}"></td>
                    <td id="ram${count}"></td>
                    <td id="penyimpanan${count}"></td>
                    <td id="baterai${count}"></td>
                    <td id="kamera${count}"></td>
                `;
                count++;
            } else {
                alert("Maksimal 10 laptop!");
            }
        }

        // Memperbarui baris saat memilih laptop
        function updateRow(rowIndex) {
            const dropdown = document.getElementById(`laptopSelect${rowIndex}`);
            const selectedId = dropdown.value;
            const laptop = laptops[selectedId] || {};

            document.getElementById(`harga${rowIndex}`).innerText = laptop.harga || '';
            document.getElementById(`prosesor${rowIndex}`).innerText = laptop.prosesor || '';
            document.getElementById(`ram${rowIndex}`).innerText = laptop.ram || '';
            document.getElementById(`penyimpanan${rowIndex}`).innerText = laptop.penyimpanan || '';
            document.getElementById(`baterai${rowIndex}`).innerText = laptop.baterai || '';
            document.getElementById(`kamera${rowIndex}`).innerText = laptop.kamera || '';
        }

        // Memperbarui input tersembunyi sebelum submit
        function updateHiddenInput() {
            const ids = [];
            const selectedLaptops = [];
            let isValid = true;

            for (let i = 1; i <= count; i++) {
                const dropdown = document.getElementById(`laptopSelect${i}`);
                if (dropdown && dropdown.value) {
                    ids.push(dropdown.value);
                    selectedLaptops.push(laptops[dropdown.value]);
                }
            }

            // Validasi minimal 2 laptop
            if (ids.length < 2) {
                alert("Pilih minimal 2 laptop!");
                isValid = false;
            }

            // Validasi tidak ada laptop duplikat
            const uniqueIds = new Set(ids);
            if (uniqueIds.size !== ids.length) {
                alert("Tidak boleh memilih laptop yang sama!");
                isValid = false;
            }

            if (isValid) {
                document.getElementById('laptop_ids').value = ids.join(',');
                return true;
            }
            return false;
        }
    </script>
</head>
<body>
    <h1>Laptop For You</h1>
    <form method="POST" action="" onsubmit="return updateHiddenInput()">
        <table id="laptopTable">
            <tr>
                <th>Nama Laptop</th>
                <th>Harga</th>
                <th>Prosesor</th>
                <th>RAM</th>
                <th>Penyimpanan</th>
                <th>Baterai</th>
                <th>Kamera</th>
            </tr>
            <?php for ($i = 1; $i <= 5; $i++) { ?>
            <tr>
                <td>
                    <select name="nama_laptop[]" id="laptopSelect<?php echo $i; ?>" onchange="updateRow(<?php echo $i; ?>)" required>
                        <option value="">Pilih Laptop</option>
                        <?php foreach ($laptops as $id => $laptop) { ?>
                            <option value="<?php echo $id; ?>"><?php echo $laptop['nama_laptop']; ?></option>
                        <?php } ?>
                    </select>
                </td>
                <td id="harga<?php echo $i; ?>"></td>
                <td id="prosesor<?php echo $i; ?>"></td>
                <td id="ram<?php echo $i; ?>"></td>
                <td id="penyimpanan<?php echo $i; ?>"></td>
                <td id="baterai<?php echo $i; ?>"></td>
                <td id="kamera<?php echo $i; ?>"></td>
            </tr>
            <?php } ?>
        </table>
        <button type="button" onclick="addLaptopRow()">Tambah Laptop</button>
        <input type="hidden" name="laptop_ids" id="laptop_ids">
        <br><br>
        <button type="submit">Next</button>
    </form>
</body>
</html>
