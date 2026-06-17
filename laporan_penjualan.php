<?php
include 'koneksi.php';

// Query gabungan: ambil data penjualan per transaksi
$sql = "SELECT 
            p.id_jual,
            p.tgl_transaksi,
            pl.nama_pelanggan,
            pl.no_telp,
            p.total_bayar
        FROM penjualan p
        JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
        ORDER BY p.tgl_transaksi DESC";

$result = $conn->query($sql);

// Kalau query error, hentikan dan tampilkan pesan error
if (!$result) {
    die("Query Error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan - Pondok Sagu Metro</title>
    <style>
        body {
            background: #fbf7f0;
            font-family: 'Segoe UI', sans-serif;
            padding: 30px;
            display: flex;
            justify-content: center;
        }
        .report-container {
            width: 100%;
            max-width: 1000px;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        h1 {
            color: #4a2c17;
            text-align: center;
            margin-bottom: 5px;
        }
        .subtitle {
            text-align: center;
            color: #777;
            margin-bottom: 25px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th {
            background: #6b4226;
            color: white;
            padding: 12px;
            text-align: left;
        }
        td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }
        tr:hover {
            background: #fdf3e7;
        }
        .text-right {
            text-align: right;
        }
        .total-bill {
            text-align: right;
            font-size: 1.2em;
            font-weight: bold;
            color: #6b4226;
        }
        .empty {
            text-align: center;
            color: #999;
            font-style: italic;
            padding: 30px;
        }
        .modal-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            justify-content: center;
            align-items: center;
            padding: 20px;
            z-index: 1000;
        }
        .modal-backdrop.active {
            display: flex;
        }
        .modal-content {
            width: 100%;
            max-width: 520px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
            overflow: hidden;
            animation: modalFade 0.25s ease-out;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 20px;
            background: #6b4226;
            color: white;
        }
        .modal-header h2 {
            margin: 0;
            font-size: 1.1em;
        }
        .modal-header button {
            background: transparent;
            border: none;
            color: white;
            font-size: 1.5em;
            cursor: pointer;

            line-height: 1;
        }
        .modal-body {
            padding: 20px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 0.95em;
        }
        .table-wrapper {
            margin-top: 15px;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
        .table-header,
        .table-row {
            display: grid;
            grid-template-columns: 1.5fr 0.5fr 0.8fr;
            gap: 10px;
            padding: 8px 0;
            align-items: center;
        }
        .table-header {
            border-bottom: 1px solid #ddd;
            font-weight: bold;
            color: #4a2c17;
        }
        .total-row {
            margin-top: 15px;
            font-weight: bold;
            text-align: right;
            color: #6b4226;
        }
        @keyframes modalFade {
            from { transform: translateY(10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
    </style>
</head>
<body>

<div class="report-container">
    <h1>📊 Laporan Penjualan</h1>
    <p class="subtitle">Pondok Sagu Metro - Semua Pesanan</p>

    <?php if ($result->num_rows > 0): ?>
        <table>
            <thead>
                <tr>
                    <th style="width: 60px;">No</th>
                    <th>Nama Pelanggan</th>
                    <th>Nomor Telepon</th>
                    <th>Tanggal Transaksi</th>
                    <th>Total Bayar</th>
                    <th style="width: 100px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1; while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($row['nama_pelanggan']) ?></td>
                        <td><?= htmlspecialchars($row['no_telp']) ?></td>
                        <td><?= date("d/m/Y H:i", strtotime($row['tgl_transaksi'])) ?></td>
                        <td><strong>Rp <?= number_format($row['total_bayar'], 0, ',', '.') ?></strong></td>
                        <td style="text-align: center;">
                            <a href="struk.php?id_jual=<?= $row['id_jual'] ?>" class="open-struk" data-id="<?= $row['id_jual'] ?>" style="display: inline-block; padding: 8px 12px; background: #6b4226; color: white; text-decoration: none; border-radius: 5px; font-size: 12px; font-weight: bold;">📄 Struk</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty">Belum ada data penjualan.</div>
    <?php endif; ?>
</div>

<div class="modal-backdrop" id="struk-modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Struk Penjualan</h2>
            <button type="button" id="modal-close">×</button>
        </div>
        <div class="modal-body" id="modal-body">
            <p>Memuat struk...</p>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        var modal = document.getElementById('struk-modal');
        var modalBody = document.getElementById('modal-body');
        var closeBtn = document.getElementById('modal-close');

        function closeModal() {
            modal.classList.remove('active');
            modalBody.innerHTML = '<p>Memuat struk...</p>';
        }

        document.querySelectorAll('.open-struk').forEach(function(link) {
            link.addEventListener('click', function(event) {
                event.preventDefault();
                var id = this.dataset.id;
                modal.classList.add('active');
                fetch('get_struk.php?id_jual=' + encodeURIComponent(id))
                    .then(function(response) {
                        return response.text();
                    })
                    .then(function(html) {
                        modalBody.innerHTML = html;
                        var closeInline = document.getElementById('close-struk-modal');
                        if (closeInline) {
                            closeInline.addEventListener('click', closeModal);
                        }
                    })
                    .catch(function() {
                        modalBody.innerHTML = '<p>Gagal memuat struk. Coba lagi.</p>';
                    });
            });
        });

        closeBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', function(event) {
            if (event.target === modal) {
                closeModal();
            }
        });
    });
</script>

</body>
</html>

