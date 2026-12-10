<?php
require_once 'koneksi.php';
check_login();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode($pdo->query('SELECT nama_bahan, stok, satuan FROM bahan WHERE stok <= 5 ORDER BY stok, nama_bahan')->fetchAll());
