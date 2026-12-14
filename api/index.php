
<?php
require_once __DIR__ . '/db.php';

header('Content-Type: application/json');

$db = getDb();

$method = $_SERVER['REQUEST_METHOD'];
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = rtrim($path, '/');

if ($path === '/api/stores' && $method === 'GET') {
    $stmt = $db->query('SELECT * FROM stores ORDER BY id DESC');
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

if ($path === '/api/stores' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['name'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Store name is required']);
        exit;
    }

    try {
        $stmt = $db->prepare('INSERT INTO stores (name) VALUES (:name)');
        $stmt->execute(['name' => trim($data['name'])]);

        http_response_code(201);
        echo json_encode(['id' => $db->lastInsertId(), 'name' => trim($data['name'])]);
    } catch (PDOException $e) {
        http_response_code(400);
        echo json_encode(['error' => 'Could not create store. It may already exist.']);
    }
    exit;
}

if (preg_match('#^/api/stores/(\d+)$#', $path, $matches) && $method === 'DELETE') {
    $stmt = $db->prepare('DELETE FROM stores WHERE id = ?');
    $stmt->execute([$matches[1]]);

    echo json_encode(['deleted' => $stmt->rowCount() > 0]);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Endpoint not found']);
