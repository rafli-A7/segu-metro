<?php
include 'koneksi.php';

if (isset($_GET['id'])) {
    $id_penjualan = (int)$_GET['id'];
    
    // Ambil data penjualan menggunakan prepared statement
    $query_stmt = $conn->prepare("SELECT p.*, pl.nama_pelanggan, pl.no_telp
              FROM penjualan p
              LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
              WHERE p.id_jual = ?");
    $query_stmt->bind_param("i", $id_penjualan);
    $query_stmt->execute();
    $result = $query_stmt->get_result();
    
    if ($result && $result->num_rows > 0) {
        $penjualan = $result->fetch_assoc();
        
        // Ambil detail items
        $query_detail_stmt = $conn->prepare("SELECT dp.*, pr.nama_product
                         FROM detail_penjualan dp
                         LEFT JOIN product pr ON dp.id_product = pr.id_product
                         WHERE dp.id_jual = ?");
        $query_detail_stmt->bind_param("i", $id_penjualan);
        $query_detail_stmt->execute();
        $result_detail = $query_detail_stmt->get_result();
        
        echo "<div class='detail-item'>";
        echo "<strong>ID Penjualan:</strong>";
        echo "<span>#" . $penjualan['id_jual'] . "</span>";
        echo "</div>";
        
        echo "<div class='detail-item'>";
        echo "<strong>Tanggal:</strong>";
        echo "<span>" . date('d/m/Y H:i:s', strtotime($penjualan['tgl_transaksi'])) . "</span>";
        echo "</div>";
        
        echo "<div class='detail-item'>";
        echo "<strong>Nama Pelanggan:</strong>";
        echo "<span>" . htmlspecialchars($penjualan['nama_pelanggan']) . "</span>";
        echo "</div>";
        
        echo "<div class='detail-item'>";
        echo "<strong>No. Telp:</strong>";
        echo "<span>" . htmlspecialchars($penjualan['no_telp']) . "</span>";
        echo "</div>";
        
        echo "<div class='detail-item'>";
        echo "<strong>Metode Pembayaran:</strong>";
        echo "<span>" . $penjualan['metode_pembayaran'] . "</span>";
        echo "</div>";
        
        echo "<div style='margin-top: 20px; border-top: 2px solid #ddd; padding-top: 15px;'>";
        echo "<h4 style='margin-bottom: 10px; color: #4a2c17;'>📦 Item Pembelian:</h4>";
        
        $total = 0;
        while ($item = $result_detail->fetch_assoc()) {
            $subtotal = $item['jumlah'] * $item['harga_satuan'];
            $total += $subtotal;
            
            echo "<div class='detail-item' style='padding: 8px 0;'>";
            echo "<span>" . htmlspecialchars($item['nama_product']) . " x " . $item['jumlah'] . "</span>";
            echo "<span><strong>Rp " . number_format($subtotal, 0, ',', '.') . "</strong></span>";
            echo "</div>";
        }
        
        echo "<div class='detail-item' style='border-top: 2px solid #ddd; padding-top: 10px; margin-top: 10px; font-weight: bold;'>";
        echo "<span>TOTAL:</span>";
        echo "<span>Rp " . number_format($total, 0, ',', '.') . "</span>";
        echo "</div>";
        echo "</div>";
    }
}
?>