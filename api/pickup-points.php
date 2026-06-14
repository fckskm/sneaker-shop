<?php
// GET /api/pickup-points.php
// Возвращает список активных пунктов выдачи в JSON.
// Поддерживает ?metro=Сокол и ?bbox=lat1,lng1,lat2,lng2 для фильтра.

require __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *'); // публичный справочник

$where = ['is_active = 1'];
$params = [];
$types = '';

if (!empty($_GET['metro'])) {
    $where[] = 'metro LIKE ?';
    $params[] = '%' . $_GET['metro'] . '%';
    $types .= 's';
}

if (!empty($_GET['bbox'])) {
    $b = explode(',', $_GET['bbox']);
    if (count($b) === 4) {
        $where[] = 'lat BETWEEN ? AND ? AND lng BETWEEN ? AND ?';
        $params[] = (float)$b[0]; $params[] = (float)$b[2];
        $params[] = (float)$b[1]; $params[] = (float)$b[3];
        $types .= 'dddd';
    }
}

$sql = "SELECT id, title, address, metro, lat, lng, working_hours
        FROM pickup_points
        WHERE " . implode(' AND ', $where) . "
        ORDER BY title";

if ($params) {
    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $rows = $mysqli->query($sql)->fetch_all(MYSQLI_ASSOC);
}

// приводим типы к числам
foreach ($rows as &$r) {
    $r['id']  = (int)$r['id'];
    $r['lat'] = (float)$r['lat'];
    $r['lng'] = (float)$r['lng'];
}

echo json_encode([
    'count' => count($rows),
    'items' => $rows,
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
