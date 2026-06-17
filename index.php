<?php
session_start();
include 'koneksi.php';

// Enable error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Inisialisasi keranjang jika belum ada
if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

// Proses tambah ke keranjang
if (isset($_POST['tambah_keranjang'])) {
    $id_product = $_POST['id_product'];
    $jumlah = $_POST['jumlah'];

    if (!empty($id_product) && $jumlah > 0) {
        // Ambil data produk menggunakan prepared statement
        $produk_stmt = $conn->prepare("SELECT * FROM product WHERE id_product = ?");
        $produk_stmt->bind_param("i", $id_product);
        $produk_stmt->execute();
        $produk_result = $produk_stmt->get_result();
        
        if ($produk_result->num_rows > 0) {
            $data_produk = $produk_result->fetch_assoc();

            // Cek stok
            if ($jumlah <= $data_produk['stok']) {
                // Tambah ke keranjang
                $item = [
                    'id_product' => $id_product,
                    'nama_product' => $data_produk['nama_product'],
                    'harga' => $data_produk['harga'],
                    'jumlah' => $jumlah,
                    'subtotal' => $data_produk['harga'] * $jumlah
                ];

                $_SESSION['keranjang'][] = $item;
                $pesan_sukses = "Produk berhasil ditambahkan ke keranjang!";
            } else {
                $pesan_error = "Stok tidak mencukupi!";
            }
        }
    }
}

// Proses hapus dari keranjang
if (isset($_GET['hapus_keranjang'])) {
    $index = $_GET['hapus_keranjang'];
    if (isset($_SESSION['keranjang'][$index])) {
        unset($_SESSION['keranjang'][$index]);
        $_SESSION['keranjang'] = array_values($_SESSION['keranjang']); // Reindex array
        $pesan_sukses = "Produk berhasil dihapus dari keranjang!";
    }
}

// Hitung total harga
$total_harga = 0;
foreach ($_SESSION['keranjang'] as $item) {
    $total_harga += $item['subtotal'];
}

// Proses checkout
if (isset($_POST['checkout'])) {
    $nama_pelanggan = $_POST['nama_pelanggan'];
    $no_telp = $_POST['no_telp'] ?? '';
    $metode_pembayaran = $_POST['metode_pembayaran'];

    if (empty($nama_pelanggan) || empty($no_telp) || empty($metode_pembayaran) || empty($_SESSION['keranjang'])) {
        $pesan_error = "❌ Semua kolom wajib diisi dan keranjang tidak boleh kosong!";
    } else {
        try {
            // Cek pelanggan menggunakan prepared statement
            $cek_stmt = $conn->prepare("SELECT id_pelanggan FROM pelanggan WHERE no_telp = ?");
            if (!$cek_stmt) throw new Exception("Prepare Error: " . $conn->error);
            
            $cek_stmt->bind_param("s", $no_telp);
            $cek_stmt->execute();
            $cek_result = $cek_stmt->get_result();
            
            if ($cek_result->num_rows > 0) {
                $id_pelanggan = $cek_result->fetch_assoc()['id_pelanggan'];
            } else {
                // Insert pelanggan baru menggunakan prepared statement
                $ins_pel_stmt = $conn->prepare("INSERT INTO pelanggan (nama_pelanggan, no_telp) VALUES (?, ?)");
                if (!$ins_pel_stmt) throw new Exception("Prepare Pelanggan Error: " . $conn->error);
                
                $ins_pel_stmt->bind_param("ss", $nama_pelanggan, $no_telp);
                if (!$ins_pel_stmt->execute()) {
                    throw new Exception("Insert Pelanggan Error: " . $ins_pel_stmt->error);
                }
                $id_pelanggan = $conn->insert_id;
                if (!$id_pelanggan) throw new Exception("Gagal mendapatkan ID pelanggan baru");
            }

            // Insert penjualan menggunakan prepared statement
            $tanggal = date('Y-m-d H:i:s');
            $ins_penjualan_stmt = $conn->prepare("INSERT INTO penjualan (tgl_transaksi, id_pelanggan, total_bayar, metode_pembayaran) VALUES (?, ?, ?, ?)");
            if (!$ins_penjualan_stmt) throw new Exception("Prepare Penjualan Error: " . $conn->error);
            
            $ins_penjualan_stmt->bind_param("siis", $tanggal, $id_pelanggan, $total_harga, $metode_pembayaran);
            
            if (!$ins_penjualan_stmt->execute()) {
                throw new Exception("Insert Penjualan Error: " . $ins_penjualan_stmt->error);
            }
            
            $id_penjualan = $conn->insert_id;
            if (!$id_penjualan) throw new Exception("Gagal mendapatkan ID penjualan baru");

            // Insert detail penjualan dan update stok
            foreach ($_SESSION['keranjang'] as $item) {
                // Insert detail
                $ins_detail_stmt = $conn->prepare("INSERT INTO detail_penjualan (id_jual, id_product, jumlah, harga_satuan) VALUES (?, ?, ?, ?)");
                if (!$ins_detail_stmt) throw new Exception("Prepare Detail Error: " . $conn->error);
                
                $id_product = (int)$item['id_product'];
                $jumlah = (int)$item['jumlah'];
                $harga = (int)$item['harga'];
                $ins_detail_stmt->bind_param("iiii", $id_penjualan, $id_product, $jumlah, $harga);
                
                if (!$ins_detail_stmt->execute()) {
                    throw new Exception("Insert Detail Error: " . $ins_detail_stmt->error);
                }
                
                // Update stok
                $upd_stok_stmt = $conn->prepare("UPDATE product SET stok = stok - ? WHERE id_product = ?");
                if (!$upd_stok_stmt) throw new Exception("Prepare Stok Error: " . $conn->error);
                
                $upd_stok_stmt->bind_param("ii", $jumlah, $id_product);
                if (!$upd_stok_stmt->execute()) {
                    throw new Exception("Update Stok Error: " . $upd_stok_stmt->error);
                }
            }

            // Simpan data untuk struk - dengan verifikasi dari database
            $verify_stmt = $conn->prepare("SELECT p.*, pl.nama_pelanggan, pl.no_telp FROM penjualan p JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan WHERE p.id_jual = ?");
            if (!$verify_stmt) throw new Exception("Prepare Verify Error: " . $conn->error);
            
            $verify_stmt->bind_param("i", $id_penjualan);
            $verify_stmt->execute();
            $verify_result = $verify_stmt->get_result();
            
            if ($verify_result->num_rows === 0) {
                throw new Exception("Data penjualan tidak tersimpan di database!");
            }
            
            // Simpan data untuk struk
            $_SESSION['struk'] = [
                'id_penjualan' => $id_penjualan,
                'nama_pelanggan' => $nama_pelanggan,
                'no_telp' => $no_telp,
                'tanggal' => $tanggal,
                'metode_pembayaran' => $metode_pembayaran,
                'keranjang' => $_SESSION['keranjang'],
                'total_harga' => $total_harga
            ];

            // Kosongkan keranjang
            $_SESSION['keranjang'] = [];

            // Redirect ke struk
            header("Location: struk.php");
            exit();
        } catch (Exception $e) {
            $pesan_error = "❌ Error Checkout: " . $e->getMessage();
            // Log error untuk debugging
            error_log("Checkout Error: " . $e->getMessage());
        }
    }
}

// Ambil menu dari database
$menu_query = $conn->query("SELECT * FROM product ORDER BY nama_product ASC");
if (!$menu_query) {
    die("Error mengambil data menu: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pondok Sagu Metro - Pesan Makanan Tradisional</title>
    <style>
        /* CSS sama persis seperti sebelumnya, tidak perlu diubah */
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', sans-serif; }
        body { background: #fbf7f0; min-height: 100vh; display: flex; justify-content: center; align-items: center; padding: 20px; }
        .main-container { width: 100%; max-width: 650px; background: white; border-radius: 20px; box-shadow: 0 15px 40px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background: linear-gradient(135deg, #6b4226, #8b5a2b); color: white; padding: 25px 20px; text-align: center; position: relative; }
        .header::before { content: ""; position: absolute; bottom: -15px; left: 50%; transform: translateX(-50%); width: 50px; height: 50px; background: white; border-radius: 50%; box-shadow: inset 0 5px 10px rgba(0,0,0,0.05); }
        .header h1 { font-size: 2.2em; margin-bottom: 5px; text-shadow: 2px 2px 4px rgba(0,0,0,0.3); }
        .header p { font-size: 1em; opacity: 0.9; font-style: italic; }
        .content { padding: 40px 30px 30px; }
        .section-title { font-size: 1.3em; color: #5c3a21; margin: 20px 0 15px; padding-bottom: 8px; border-bottom: 2px dashed #d4a373; }
        .form-group { margin-bottom: 20px; }
        label { display: block; font-weight: 600; color: #4a2c17; margin-bottom: 8px; }
        input[type="text"], input[type="number"], input[type="tel"], select { width: 100%; padding: 12px 15px; border: 2px solid #e6ccb2; border-radius: 10px; font-size: 1em; transition: 0.3s; background: #fefefe; }
        input:focus, select:focus { border-color: #8b5a2b; outline: none; box-shadow: 0 0 0 3px rgba(107, 66, 38, 0.1); }
        .btn-order { background: #6b4226; color: white; border: none; padding: 15px 30px; font-size: 1.1em; font-weight: bold; border-radius: 30px; width: 100%; cursor: pointer; transition: 0.3s; margin-top: 25px; text-transform: uppercase; letter-spacing: 1px; }
        .btn-order:hover { background: #8b5a2b; box-shadow: 0 5px 20px rgba(107, 66, 38, 0.3); transform: translateY(-2px); }
        .alert { padding: 15px; border-radius: 10px; margin-bottom: 20px; font-weight: 500; }
        .alert-error { background: #ffe0e0; color: #a33; border-left: 5px solid #d33; }
        .alert-success { background: #e0ffe0; color: #2a6230; border-left: 5px solid #2a6230; }
    </style>
</head>
<body>

<div class="main-container">
    <div class="header">
        <h1>🍃 Pondok Sagu Metro</h1>
        <p>Sistem Pemesanan Makanan Tradisional</p>
    </div>

    <div class="content">
        <div style="text-align: center; margin-bottom: 20px;">
            <a href="tampil.php" style="background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; font-weight: bold; margin-right: 10px;">📋 Kelola Menu</a>
            <a href="laporan_penjualan.php" style="background: #0d6efd; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; font-weight: bold;">📊 Laporan Penjualan</a>
        </div>
        <h2 style="color:#4a2c17; text-align:center;">Buat Pesanan Baru</h2>
        <p style="text-align:center; color:#777; margin-bottom:20px;">Nikmati cita rasa sagu khas Nusantara</p>

        <?php if (isset($pesan_error)): ?>
            <div class="alert alert-error">⚠️ <?= $pesan_error ?></div>
        <?php elseif (isset($pesan_sukses)): ?>
            <div class="alert alert-success">✅ <?= $pesan_sukses ?></div>
        <?php endif; ?>

        <form method="post" style="margin-bottom: 30px;">
            <div class="section-title">🍽️ Tambah Menu ke Keranjang</div>
            <div class="form-group">
                <label>Pilih Menu Sagu</label>
                <select name="id_product" required>
                    <option value="">-- Pilih Menu Sagu --</option>
                    <?php 
                    mysqli_data_seek($menu_query, 0); // Reset pointer
                    while ($menu = mysqli_fetch_assoc($menu_query)): 
                    ?>
                        <option value="<?= $menu['id_product'] ?>">
                            <?= $menu['nama_product'] ?> - Rp <?= number_format($menu['harga'], 0, ',', '.') ?> (Stok: <?= $menu['stok'] ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Jumlah Pesanan</label>
                <input type="number" name="jumlah" min="1" value="1" required>
            </div>
            <button type="submit" name="tambah_keranjang" style="background: #28a745; color: white; border: none; padding: 12px 25px; border-radius: 8px; cursor: pointer; font-weight: bold;">➕ Tambah ke Keranjang</button>
        </form>

        <?php if (!empty($_SESSION['keranjang'])): ?>
        <div class="section-title">🛒 Keranjang Belanja</div>
        <div style="background: #f9f5f0; padding: 20px; border-radius: 10px; margin-bottom: 20px; overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr style="background: #e6ccb2;">
                    <th style="padding: 10px; text-align: left;">Menu</th>
                    <th style="padding: 10px; text-align: center;">Harga</th>
                    <th style="padding: 10px; text-align: center;">Jumlah</th>
                    <th style="padding: 10px; text-align: center;">Subtotal</th>
                    <th style="padding: 10px; text-align: center;">Aksi</th>
                </tr>
                <?php foreach ($_SESSION['keranjang'] as $index => $item): ?>
                <tr style="border-bottom: 1px solid #ddd;">
                    <td style="padding: 10px;"><?= htmlspecialchars($item['nama_product']) ?></td>
                    <td style="padding: 10px; text-align: center;">Rp <?= number_format($item['harga'], 0, ',', '.') ?></td>
                    <td style="padding: 10px; text-align: center;"><?= $item['jumlah'] ?></td>
                    <td style="padding: 10px; text-align: center;">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></td>
                    <td style="padding: 10px; text-align: center;">
                        <a href="?hapus_keranjang=<?= $index ?>" style="color: #dc3545; text-decoration: none; font-weight: bold;" onclick="return confirm('Hapus item ini dari keranjang?')">🗑️ Hapus</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <tr style="background: #e6ccb2; font-weight: bold;">
                    <td colspan="3" style="padding: 10px; text-align: right;">Total Harga:</td>
                    <td style="padding: 10px; text-align: center; font-size: 1.2em;">Rp <?= number_format($total_harga, 0, ',', '.') ?></td>
                    <td></td>
                </tr>
            </table>
        </div>

        <form method="post">
            <div class="section-title">👤 Data Pelanggan & Pembayaran</div>
            <div class="form-group">
                <label>Nama Pelanggan</label>
                <input type="text" name="nama_pelanggan" placeholder="Masukkan nama lengkap..." required>
            </div>
            <div class="form-group">
                <label>Nomor Telepon</label>
                <input type="tel" name="no_telp" placeholder="Contoh: 08123456789" required>
            </div>
            <div class="form-group">
                <label>Metode Pembayaran</label>
                <select name="metode_pembayaran" required>
                    <option value="">-- Pilih Metode Pembayaran --</option>
                    <option value="Tunai">💵 Tunai</option>
                    <option value="Transfer Bank">🏦 Transfer Bank</option>
                    <option value="E-Wallet">📱 E-Wallet (GoPay, OVO, dll)</option>
                    <option value="Kartu Kredit">💳 Kartu Kredit</option>
                </select>
            </div>

            <button type="submit" name="checkout" class="btn-order">✅ Checkout & Cetak Struk</button>
        </form>
        <?php else: ?>
        <div style="background: #fff3cd; border: 2px solid #ffc107; border-radius: 10px; padding: 20px; text-align: center; color: #856404; margin-top: 30px;">
            <p style="font-size: 1.2em;">📭 Keranjang Anda kosong</p>
            <p>Tambahkan menu untuk memulai pemesanan</p>
        </div>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
