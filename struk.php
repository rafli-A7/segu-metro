<?php
session_start();
include 'koneksi.php';

// Cek apakah ada parameter id_jual dari laporan_penjualan
$id_jual = isset($_GET['id_jual']) ? (int)$_GET['id_jual'] : null;

if ($id_jual) {
    // Query data struk dari database menggunakan prepared statement
    $sql_stmt = $conn->prepare("
        SELECT 
            p.id_jual,
            p.tgl_transaksi,
            pl.nama_pelanggan,
            pl.no_telp,
            p.metode_pembayaran,
            p.total_bayar,
            dp.id_product,
            pr.nama_product,
            dp.jumlah,
            dp.harga_satuan,
            (dp.jumlah * dp.harga_satuan) AS subtotal
        FROM penjualan p
        JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
        LEFT JOIN detail_penjualan dp ON p.id_jual = dp.id_jual
        LEFT JOIN product pr ON dp.id_product = pr.id_product
        WHERE p.id_jual = ?
        ORDER BY dp.id_product
    ");
    
    $sql_stmt->bind_param("i", $id_jual);
    $sql_stmt->execute();
    $result = $sql_stmt->get_result();
    
    if (!$result || $result->num_rows == 0) {
        die("Data penjualan tidak ditemukan!");
    }
    
    // Bangun array struk dari hasil query
    $struk = array();
    $keranjang = array();
    $total_harga = 0;
    
    while ($row = $result->fetch_assoc()) {
        if (empty($struk)) {
            $struk['id_penjualan'] = $row['id_jual'];
            $struk['tanggal'] = $row['tgl_transaksi'];
            $struk['nama_pelanggan'] = $row['nama_pelanggan'];
            $struk['no_telp'] = $row['no_telp'];
            $struk['metode_pembayaran'] = $row['metode_pembayaran'];
        }
        
        if (!empty($row['id_product'])) {
            $keranjang[] = array(
                'nama_product' => $row['nama_product'],
                'jumlah' => $row['jumlah'],
                'subtotal' => $row['subtotal']
            );
            $total_harga += $row['subtotal'];
        }
    }
    
    $struk['keranjang'] = $keranjang;
    $struk['total_harga'] = $total_harga;
    
} elseif (isset($_SESSION['struk'])) {
    // Gunakan data dari session (untuk backward compatibility)
    $struk = $_SESSION['struk'];
    unset($_SESSION['struk']);
} else {
    // Tidak ada data struk
    header("Location: index.php");
    exit();
}

// Validasi data penting
if (!isset($struk['keranjang']) || !is_array($struk['keranjang']) || count($struk['keranjang']) == 0) {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Pembayaran - Pondok Sagu Metro</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Courier New', monospace; }
        body { background: #f5f5f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; flex-direction: column; }
        .struk { width: 100%; max-width: 400px; background: white; border: 2px dashed #333; padding: 20px; font-size: 14px; line-height: 1.4; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 1px dashed #333; padding-bottom: 10px; }
        .header h1 { font-size: 18px; margin-bottom: 5px; }
        .header p { font-size: 12px; color: #666; }
        .info { margin-bottom: 15px; }
        .info div { margin-bottom: 5px; }
        .items { margin-bottom: 15px; border-top: 1px dashed #333; border-bottom: 1px dashed #333; padding: 10px 0; }
        .item { display: flex; justify-content: space-between; margin-bottom: 5px; }
        .item span:first-child { flex: 1; }
        .item span:nth-child(2) { text-align: center; width: 60px; }
        .item span:nth-child(3) { text-align: right; width: 80px; }
        .total { font-weight: bold; font-size: 16px; border-top: 1px solid #333; padding-top: 10px; margin-top: 10px; }
        .footer { text-align: center; margin-top: 20px; font-size: 12px; color: #666; }
        .btn-print { background: #28a745; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-weight: bold; margin-top: 20px; }
        .btn-print:hover { background: #218838; }
        .btn-home { background: #6b4226; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-weight: bold; margin-top: 10px; text-decoration: none; display: inline-block; }
        .btn-home:hover { background: #8b5a2b; }
        @media print {
            body { background: white; }
            .struk { border: none; max-width: none; }
            .btn-print, .btn-home, .button-container { display: none; }
        }
    </style>
</head>
<body>

<div class="struk">
    <div class="header">
        <h1>🍃 PONDOK SAGU METRO</h1>
        <p>Jl. Sagu No. 123, Kota Nusantara<br>
        Telp: (021) 12345678</p>
    </div>

    <div class="info">
        <div><strong>ID Pesanan:</strong> #<?= htmlspecialchars($struk['id_penjualan']) ?></div>
        <div><strong>Tanggal:</strong> <?= date('d/m/Y H:i', strtotime($struk['tanggal'])) ?></div>
        <div><strong>Pelanggan:</strong> <?= htmlspecialchars($struk['nama_pelanggan']) ?></div>
        <div><strong>Telp:</strong> <?= htmlspecialchars($struk['no_telp']) ?></div>
        <div><strong>Pembayaran:</strong> <?= htmlspecialchars($struk['metode_pembayaran']) ?></div>
    </div>

    <div class="items">
        <div class="item" style="font-weight: bold; border-bottom: 1px dashed #333; padding-bottom: 5px; margin-bottom: 10px;">
            <span>Menu</span>
            <span>Qty</span>
            <span>Harga</span>
        </div>
        <?php foreach ($struk['keranjang'] as $item): ?>
        <div class="item">
            <span><?= htmlspecialchars($item['nama_product']) ?></span>
            <span><?= (int)$item['jumlah'] ?></span>
            <span>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></span>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="total">
        <div class="item">
            <span><strong>TOTAL</strong></span>
            <span></span>
            <span><strong>Rp <?= number_format($struk['total_harga'], 0, ',', '.') ?></strong></span>
        </div>
    </div>

    <div class="footer">
        <p>Terima Kasih Atas Kunjungan Anda!</p>
        <p>Barang yang sudah dibeli tidak dapat dikembalikan</p>
        <p>================================</p>
        <p>Struk ini dicetak otomatis pada <?= date('d/m/Y H:i:s') ?></p>
    </div>
</div>

<div style="text-align: center; margin-top: 20px; background: white; padding: 20px; border-radius: 10px;">
    <button onclick="window.print()" class="btn-print">🖨️ Cetak Struk</button>
    <br>
    <a href="index.php" class="btn-home">🏠 Kembali ke Halaman Utama</a>
    <br>
    <a href="laporan_penjualan.php" class="btn-home" style="background: #0d6efd; margin-top: 10px;">📊 Lihat Laporan Penjualan</a>
</div>

<script>
// Optional: auto print setelah 1 detik (bisa diaktifkan jika mau)
// setTimeout(function() { window.print(); }, 1000);
window.focus();
</script>

</body>
</html>