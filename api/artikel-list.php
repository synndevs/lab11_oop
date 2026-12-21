<?php
session_start();
require_once __DIR__ . '/../class/Database.php';
require_once __DIR__ . '/../class/Auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!Auth::check()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu.']);
    exit;
}

try {
    $keyword = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
    $page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) ?: 1;
    $perPage = 10;

    $db = new Database();
    $hasil = $db->searchArtikel($keyword, $page, $perPage);
    $db->close();

    echo json_encode([
        'success' => true,
        'data' => $hasil['items'],
        'pagination' => [
            'current_page' => $page,
            'per_page' => $perPage,
            'total' => $hasil['total'],
            'total_pages' => (int)ceil($hasil['total'] / $perPage)
        ]
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan saat mengambil data.']);
}
