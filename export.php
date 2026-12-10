<?php
require_once 'koneksi.php';
check_login();

$reportMode = sanitize($_GET['mode'] ?? 'harian');
$selectedDate = sanitize($_GET['tanggal'] ?? date('Y-m-d'));
$selectedMonth = sanitize($_GET['bulan'] ?? date('m'));
$selectedYear = sanitize($_GET['tahun'] ?? date('Y'));

if ($reportMode === 'harian') {
    $whereSQL = "WHERE DATE(t.tanggal) = :dt AND t.status = 'Selesai'";
    $queryParams = [':dt' => $selectedDate];
    $filenameLabel = "Harian_" . $selectedDate;
    $periodLabel = "Tanggal " . date('d F Y', strtotime($selectedDate));
} else {
    $whereSQL = "WHERE MONTH(t.tanggal) = :m AND YEAR(t.tanggal) = :y AND t.status = 'Selesai'";
    $queryParams = [':m' => $selectedMonth, ':y' => $selectedYear];
    $filenameLabel = "Bulanan_" . $selectedMonth . "_" . $selectedYear;
    $periodLabel = "Bulan " . $selectedMonth . " Tahun " . $selectedYear;
}

$sql = "
    SELECT t.*, u.nama_lengkap 
    FROM transaksi t
    JOIN users u ON t.id_user = u.id_user
    $whereSQL
    ORDER BY t.tanggal DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($queryParams);
$transactions = $stmt->fetchAll();

// Set HTTP Headers for Excel download
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=Laporan_Penjualan_Warkop_Palugada_" . $filenameLabel . ".xls");
header("Pragma: no-cache");
header("Expires: 0");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan Warkop Palugada</title>
    <style>
        body { font-family: Arial, sans-serif; }
        .title { font-size: 16pt; font-weight: bold; text-align: center; margin-bottom: 5px; }
        .subtitle { font-size: 11pt; text-align: center; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background-color: #ff6b00; color: #ffffff; font-weight: bold; border: 1px solid #000000; padding: 8px; text-align: center; }
        td { border: 1px solid #000000; padding: 6px; vertical-align: top; }
        .number { text-align: right; }
        .center { text-align: center; }
        .total-row { background-color: #e6e6e6; font-weight: bold; }
    </style>
</head>
<body>

<div class="title">WARKOP PALUGADA EST 2026</div>
<div class="subtitle">LAPORAN PENJUALAN PENUH (<?= strtoupper($periodLabel) ?>)</div>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Kode Transaksi</th>
            <th>Waktu / Tanggal</th>
            <th>Kasir</th>
            <th>Detail Menu Pesanan</th>
            <th>Metode Pembayaran</th>
            <th>Total Nominal (Rp)</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $grandTotal = 0;
        if (empty($transactions)): 
        ?>
            <tr>
                <td colspan="7" class="center">Tidak ada data transaksi pada periode ini.</td>
            </tr>
        <?php 
        else: 
            foreach ($transactions as $idx => $t):
                $grandTotal += $t['total'];

                // Fetch detail items
                $stmtDet = $pdo->prepare("SELECT td.*, m.nama_menu FROM transaksi_detail td JOIN menu m ON td.id_menu = m.id_menu WHERE td.id_transaksi = :id");
                $stmtDet->execute([':id' => $t['id_transaksi']]);
                $items = $stmtDet->fetchAll();

                $itemSummaryList = [];
                foreach ($items as $it) {
                    $itemSummaryList[] = $it['nama_menu'] . ' (' . $it['jumlah'] . 'x @ ' . number_format($it['harga'], 0, ',', '.') . ')';
                }
                $itemStr = implode('<br>', $itemSummaryList);
        ?>
            <tr>
                <td class="center"><?= $idx + 1 ?></td>
                <td class="center"><b><?= sanitize($t['kode_transaksi']) ?></b></td>
                <td class="center"><?= date('d/m/Y H:i:s', strtotime($t['tanggal'])) ?></td>
                <td><?= sanitize($t['nama_lengkap']) ?></td>
                <td><?= $itemStr ?></td>
                <td class="center"><?= $t['metode_pembayaran'] ?></td>
                <td class="number"><?= number_format($t['total'], 0, ',', '.') ?></td>
            </tr>
        <?php 
            endforeach; 
        endif; 
        ?>
    </tbody>
    <tfoot>
        <tr class="total-row">
            <td colspan="6" class="number">TOTAL PENDAPATAN PERIODE INI:</td>
            <td class="number"><b>Rp <?= number_format($grandTotal, 0, ',', '.') ?></b></td>
        </tr>
    </tfoot>
</table>

</body>
</html>
