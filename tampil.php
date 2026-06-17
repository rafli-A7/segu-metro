<?php include 'koneksi.php';

// Proses tambah produk
if (isset($_POST['tambah_produk'])) {
    $nama_product = $_POST['nama_product'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];

    if (!empty($nama_product) && !empty($harga) && !empty($stok)) {
        $stmt = $conn->prepare("INSERT INTO product (nama_product, harga, stok) VALUES (?, ?, ?)");
        $stmt->bind_param("sii", $nama_product, $harga, $stok);
        if ($stmt->execute()) {
            $pesan_sukses = "Produk berhasil ditambahkan!";
        } else {
            $pesan_error = "Gagal menambahkan produk: " . $stmt->error;
        }
    } else {
        $pesan_error = "Semua kolom wajib diisi!";
    }
}

// Proses edit produk
if (isset($_POST['edit_produk'])) {
    $id_product = $_POST['id_product'];
    $nama_product = $_POST['nama_product'];
    $harga = $_POST['harga'];
    $stok = $_POST['stok'];

    if (!empty($nama_product) && !empty($harga) && !empty($stok)) {
        $stmt = $conn->prepare("UPDATE product SET nama_product = ?, harga = ?, stok = ? WHERE id_product = ?");
        $stmt->bind_param("siii", $nama_product, $harga, $stok, $id_product);
        if ($stmt->execute()) {
            $pesan_sukses = "Produk berhasil diupdate!";
        } else {
            $pesan_error = "Gagal mengupdate produk: " . $stmt->error;
        }
    } else {
        $pesan_error = "Semua kolom wajib diisi!";
    }
}

// Proses hapus produk
if (isset($_GET['hapus'])) {
    $id_product = (int)$_GET['hapus'];
    $stmt = $conn->prepare("DELETE FROM product WHERE id_product = ?");
    $stmt->bind_param("i", $id_product);
    if ($stmt->execute()) {
        $pesan_sukses = "Produk berhasil dihapus!";
    } else {
        $pesan_error = "Gagal menghapus produk: " . $stmt->error;
    }
}

// Ambil data produk untuk edit jika ada
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM product WHERE id_product = ?");
    $stmt->bind_param("i", $id_edit);
    $stmt->execute();
    $query_edit = $stmt->get_result();
    if ($query_edit->num_rows > 0) {
        $edit_data = $query_edit->fetch_assoc();
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Menu - Pondok Sagu Metro</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: #fbf7f0; min-height: 100vh; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: white; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background: linear-gradient(135deg, #6b4226, #8b5a2b); color: white; padding: 25px 20px; text-align: center; }
        .header h1 { font-size: 2.2em; margin-bottom: 5px; text-shadow: 2px 2px 4px rgba(0,0,0,0.3); }
        .content { padding: 30px; }
        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; font-weight: 500; }
        .alert-error { background: #ffe0e0; color: #a33; border-left: 5px solid #d33; }
        .alert-success { background: #e0ffe0; color: #2a6230; border-left: 5px solid #2a6230; }
        .form-section { background: #f9f5f0; padding: 20px; border-radius: 15px; margin-bottom: 30px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; font-weight: 600; color: #4a2c17; margin-bottom: 5px; }
        input[type="text"], input[type="number"] { width: 100%; padding: 10px; border: 2px solid #e6ccb2; border-radius: 8px; font-size: 1em; }
        input:focus { border-color: #8b5a2b; outline: none; }
        .btn { padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; text-transform: uppercase; letter-spacing: 0.5px; }
        .btn-add { background: #28a745; color: white; }
        .btn-add:hover { background: #218838; }
        .btn-cancel { background: #dc3545; color: white; margin-left: 10px; }
        .btn-cancel:hover { background: #c82333; }
        .table-section h2 { color: #5c3a21; margin-bottom: 15px; border-bottom: 2px dashed #d4a373; padding-bottom: 8px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #f8f4f0; font-weight: 600; color: #4a2c17; }
        tr:hover { background: #f9f5f0; }
        .btn-delete { background: #dc3545; color: white; padding: 5px 10px; border-radius: 5px; text-decoration: none; font-size: 0.9em; }
        .btn-delete:hover { background: #c82333; }
        .btn-edit { background: #ffc107; color: #000; padding: 5px 10px; border-radius: 5px; text-decoration: none; font-size: 0.9em; margin-right: 5px; }
        .btn-edit:hover { background: #e0a800; }
        .back-link { display: inline-block; margin-top: 20px; color: #6b4226; text-decoration: none; font-weight: bold; }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>🍃 Manajemen Menu</h1>
        <p>Pondok Sagu Metro</p>
    </div>

    <div class="content">
        <?php if (isset($pesan_error)): ?>
            <div class="alert alert-error">⚠️ <?= $pesan_error ?></div>
        <?php elseif (isset($pesan_sukses)): ?>
            <div class="alert alert-success">✅ <?= $pesan_sukses ?></div>
        <?php endif; ?>

        <div style="text-align: center; margin-bottom: 20px; display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
            <a href="index.php" style="background: #6b4226; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; font-weight: bold;">🏠 Kembali</a>
            <a href="laporan_penjualan.php" style="background: #0d6efd; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; font-weight: bold;">📊 Laporan Penjualan</a>
        </div>

        <div class="form-section">
            <h2 style="color:#4a2c17; margin-bottom:15px;">➕ Tambah Menu Baru</h2>
            <form method="post">
                <div class="form-group">
                    <label>Nama Produk</label>
                    <input type="text" name="nama_product" placeholder="Masukkan nama produk..." required>
                </div>
                <div class="form-group">
                    <label>Harga (Rp)</label>
                    <input type="number" name="harga" min="0" placeholder="Masukkan harga..." required>
                </div>
                <div class="form-group">
                    <label>Stok</label>
                    <input type="number" name="stok" min="0" placeholder="Masukkan jumlah stok..." required>
                </div>
                <button type="submit" name="tambah_produk" class="btn btn-add">➕ Tambah Produk</button>
                <button type="reset" class="btn btn-cancel">❌ Batal</button>
            </form>
        </div>

        <?php if ($edit_data): ?>
        <div class="form-section" style="border: 2px solid #ffc107;">
            <h2 style="color:#4a2c17; margin-bottom:15px;">✏️ Edit Menu</h2>
            <form method="post">
                <input type="hidden" name="id_product" value="<?= $edit_data['id_product'] ?>">
                <div class="form-group">
                    <label>Nama Produk</label>
                    <input type="text" name="nama_product" value="<?= htmlspecialchars($edit_data['nama_product']) ?>" placeholder="Masukkan nama produk..." required>
                </div>
                <div class="form-group">
                    <label>Harga (Rp)</label>
                    <input type="number" name="harga" min="0" value="<?= $edit_data['harga'] ?>" placeholder="Masukkan harga..." required>
                </div>
                <div class="form-group">
                    <label>Stok</label>
                    <input type="number" name="stok" min="0" value="<?= $edit_data['stok'] ?>" placeholder="Masukkan jumlah stok..." required>
                </div>
                <button type="submit" name="edit_produk" class="btn" style="background: #ffc107; color: #000;">✏️ Update Produk</button>
                <a href="tampil.php" class="btn btn-cancel" style="text-decoration: none; display: inline-block; margin-left: 10px;">❌ Batal Edit</a>
            </form>
        </div>
        <?php endif; ?>

        <div class="table-section">
            <h2>📋 Daftar Menu</h2>
            <table>
                <tr>
                    <th>No</th>
                    <th>Nama Produk</th>
                    <th>Harga</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>

                <?php
                $no = 1;
                $data = $conn->query("SELECT * FROM product ORDER BY nama_product ASC");
                while ($row = $data->fetch_array()) {
                    echo "<tr>";
                    echo "<td>" . $no++ . "</td>";
                    echo "<td>" . htmlspecialchars($row['nama_product']) . "</td>";
                    echo "<td>Rp " . number_format($row['harga'], 0, ',', '.') . "</td>";
                    echo "<td>" . $row['stok'] . "</td>";
                    echo "<td>";
                    echo "<a href='?edit=" . $row['id_product'] . "' class='btn-edit'>✏️ Edit</a>";
                    echo "<a href='?hapus=" . $row['id_product'] . "' class='btn-delete' onclick='return confirm(\"Yakin ingin menghapus produk ini?\")'>🗑️ Hapus</a>";
                    echo "</td>";
                    echo "</tr>";
                }
                ?>
            </table>
        </div>
    </div>
</div>

</body>
</html>