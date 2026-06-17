<?php
include 'koneksi.php';

echo "<h2>🧪 Test Checkout Flow</h2>";
echo "<hr>";

// 1. Cek database struktur
echo "<h3>1. Cek Struktur Database</h3>";

$tables = ['pelanggan', 'product', 'penjualan', 'detail_penjualan'];
foreach ($tables as $table) {
    $check = $conn->query("SHOW TABLES LIKE '$table'");
    if ($check->num_rows > 0) {
        echo "✅ Table <strong>$table</strong> ada<br>";
    } else {
        echo "❌ Table <strong>$table</strong> TIDAK ADA!<br>";
    }
}

echo "<hr>";

// 2. Cek data
echo "<h3>2. Data yang Ada</h3>";
$pelanggan = $conn->query("SELECT COUNT(*) as cnt FROM pelanggan")->fetch_assoc();
echo "👤 Pelanggan: " . $pelanggan['cnt'] . "<br>";

$produk = $conn->query("SELECT COUNT(*) as cnt FROM product")->fetch_assoc();
echo "📦 Produk: " . $produk['cnt'] . "<br>";

$penjualan = $conn->query("SELECT COUNT(*) as cnt FROM penjualan")->fetch_assoc();
echo "🛒 Penjualan: " . $penjualan['cnt'] . "<br>";

$detail = $conn->query("SELECT COUNT(*) as cnt FROM detail_penjualan")->fetch_assoc();
echo "📋 Detail: " . $detail['cnt'] . "<br>";

if ($produk['cnt'] == 0) {
    echo "<br><strong>⚠️ Tidak ada produk! Tambah menu dulu di Kelola Menu.</strong>";
    echo "<a href='tampil.php' style='display:inline-block; margin-top:10px; padding:10px 20px; background:#28a745; color:white; text-decoration:none; border-radius:5px;'>📋 Kelola Menu</a>";
    exit;
}

echo "<hr>";

// 3. Simulasi checkout
echo "<h3>3. Simulasi Checkout</h3>";

try {
    // Ambil produk pertama
    $prod = $conn->query("SELECT * FROM product LIMIT 1")->fetch_assoc();
    $id_prod = $prod['id_product'];
    $nama_prod = $prod['nama_product'];
    $harga_prod = $prod['harga'];
    echo "Produk dipilih: <strong>$nama_prod</strong> (Rp " . number_format($harga_prod, 0, ',', '.') . ")<br>";

    // 3a. Insert pelanggan
    echo "<br><strong>Step 1: Insert Pelanggan</strong><br>";
    $nama_pel = "Test Customer " . date('His');
    $telp_pel = "08" . rand(100000000, 999999999);
    
    $stmt = $conn->prepare("INSERT INTO pelanggan (nama_pelanggan, no_telp) VALUES (?, ?)");
    $stmt->bind_param("ss", $nama_pel, $telp_pel);
    
    if ($stmt->execute()) {
        $id_pel = $conn->insert_id;
        echo "✅ Pelanggan tersimpan (ID: $id_pel)<br>";
    } else {
        throw new Exception("Insert pelanggan gagal: " . $stmt->error);
    }

    // 3b. Insert penjualan
    echo "<br><strong>Step 2: Insert Penjualan</strong><br>";
    $tanggal = date('Y-m-d H:i:s');
    $total = $harga_prod;
    $metode = "Tunai";
    
    $stmt = $conn->prepare("INSERT INTO penjualan (tgl_transaksi, id_pelanggan, total_bayar, metode_pembayaran) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("siis", $tanggal, $id_pel, $total, $metode);
    
    if ($stmt->execute()) {
        $id_jual = $conn->insert_id;
        echo "✅ Penjualan tersimpan (ID: $id_jual)<br>";
    } else {
        throw new Exception("Insert penjualan gagal: " . $stmt->error);
    }

    // 3c. Insert detail penjualan
    echo "<br><strong>Step 3: Insert Detail Penjualan</strong><br>";
    $jumlah = 1;
    
    $stmt = $conn->prepare("INSERT INTO detail_penjualan (id_jual, id_product, jumlah, harga_satuan) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiii", $id_jual, $id_prod, $jumlah, $harga_prod);
    
    if ($stmt->execute()) {
        echo "✅ Detail penjualan tersimpan<br>";
    } else {
        throw new Exception("Insert detail gagal: " . $stmt->error);
    }

    // 3d. Verifikasi data
    echo "<br><strong>Step 4: Verifikasi Data</strong><br>";
    
    $verify = $conn->query("SELECT p.*, pl.nama_pelanggan FROM penjualan p JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan WHERE p.id_jual = $id_jual");
    if ($verify->num_rows > 0) {
        $data = $verify->fetch_assoc();
        echo "✅ Data penjualan terverifikasi<br>";
        echo "   - ID: " . $data['id_jual'] . "<br>";
        echo "   - Pelanggan: " . $data['nama_pelanggan'] . "<br>";
        echo "   - Total: Rp " . number_format($data['total_bayar'], 0, ',', '.') . "<br>";
    } else {
        throw new Exception("Data penjualan tidak ditemukan di database!");
    }

    echo "<br><strong style='color:green;'>✅ SEMUA TEST BERHASIL!</strong><br>";
    echo "Data sudah bisa disimpan ke database.<br>";
    echo "<a href='laporan_penjualan.php' style='display:inline-block; margin-top:10px; padding:10px 20px; background:#0d6efd; color:white; text-decoration:none; border-radius:5px;'>📊 Cek Laporan</a>";

} catch (Exception $e) {
    echo "<br><strong style='color:red;'>❌ ERROR:</strong><br>";
    echo htmlspecialchars($e->getMessage());
    echo "<br><br>";
    echo "MySQL Error: " . htmlspecialchars($conn->error);
}

?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial; background: #fbf7f0; padding: 20px; max-width: 600px; margin: 0 auto; }
        h2, h3 { color: #6b4226; }
        a { text-decoration: none; }
    </style>
</head>
<body>
</body>
</html>
