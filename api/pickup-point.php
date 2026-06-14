<?php
// GET /api/pickup-point.php?id=N
require __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    http_response_code(400);
    echo json_encode(['error' => 'id обязателен']);
    exit;
}

$stmt = $mysqli->prepare("SELECT id, title, address, metro, lat, lng, working_hours, is_active
                          FROM pickup_points WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();

if (!$row) {
    http_response_code(404);
    echo json_encode(['error' => 'не найден']);
    exit;
}

$row['id']        = (int)$row['id'];
$row['lat']       = (float)$row['lat'];
$row['lng']       = (float)$row['lng'];
$row['is_active'] = (int)$row['is_active'] === 1;

echo json_encode($row, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
