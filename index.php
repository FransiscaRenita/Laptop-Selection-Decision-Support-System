<?php
include 'db.php';

// Ambil data laptop dari database
$query = "SELECT * FROM laptops";
$result = mysqli_query($conn, $query);
$laptops = [];
while ($row = mysqli_fetch_assoc($result)) {
    $laptops[$row['id']] = $row; // Simpan data dengan ID sebagai kunci
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Laptop untuk TOPSIS</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #fef1f2; margin: 20px; }
        h1 { text-align: center; color: #333; }
        table { width: 100%; background-color: white; border-collapse: collapse; }
        th, td { padding: 10px; text-align: center; border: 1px solid #ddd; }
        button { margin-top: 10px; background-color: #f48fb1; color: white; padding: 10px; border: none; cursor: pointer; }
        button:hover { background-color: #e57373; }
        select { width: 100%; }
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
            for (let i = 1; i <= count; i++) {
                const dropdown = document.getElementById(`laptopSelect${i}`);
                if (dropdown && dropdown.value) {
                    ids.push(dropdown.value);
                }
            }
            document.getElementById('laptop_ids').value = ids.join(',');
        }
    </script>
</head>
<body>
    <h1>Laptop For You</h1>
    <form method="POST" action="topsis.php">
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
        <button type="submit" onclick="updateHiddenInput()">Next</button>
    </form>
</body>
</html>
