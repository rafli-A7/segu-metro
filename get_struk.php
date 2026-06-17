<?php
include 'koneksi.php';

$id_jual = isset($_GET['id_jual']) ? (int)$_GET['id_jual'] : 0;
if (!$id_jual) {
    http_response_code(400);
    echo "<p>Permintaan tidak valid.</p>";
    exit;
}

$sql = "SELECT 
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
        ORDER BY dp.id_product";

$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $id_jual);
$stmt->execute();
$result = $stmt->get_result();

if (!$result || $result->num_rows === 0) {
    echo "<p>Data penjualan tidak ditemukan.</p>";
    exit;
}

$struk = [];
$keranjang = [];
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
        $keranjang[] = [
            'nama_product' => $row['nama_product'],
            'jumlah' => $row['jumlah'],
            'subtotal' => $row['subtotal'],
            'harga_satuan' => $row['harga_satuan'],
        ];
        $total_harga += $row['subtotal'];
    }
}

$struk['keranjang'] = $keranjang;
$struk['total_harga'] = $total_harga;
?>

<div class="info-row"><strong>Pelanggan:</strong> <?= htmlspecialchars($struk['nama_pelanggan']) ?></div>
    <div class="info-row"><strong>Telp:</strong> <?= htmlspecialchars($struk['no_telp']) ?></div>
    <div class="info-row"><strong>Tanggal:</strong> <?= date('d/m/Y H:i', strtotime($struk['tanggal'])) ?></div>
    <div class="info-row"><strong>Metode:</strong> <?= htmlspecialchars($struk['metode_pembayaran']) ?></div>
    <div class="table-wrapper">
        <div class="table-header">
            <span>Menu</span><span>Qty</span><span>Harga</span>
        </div>
        <?php foreach ($struk['keranjang'] as $item): ?>
            <div class="table-row">
                <span><?= htmlspecialchars($item['nama_product']) ?></span>
                <span><?= (int)$item['jumlah'] ?></span>
                <span>Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="total-row">TOTAL: Rp <?= number_format($struk['total_harga'], 0, ',', '.') ?></div>
</div>
