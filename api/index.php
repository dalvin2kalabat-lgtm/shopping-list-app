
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


// GET items belonging to a specific store
if (preg_match('#^/api/stores/(\d+)/items$#', $path, $matches) && $method === 'GET') {
    $stmt = $db->prepare('SELECT * FROM items WHERE store_id = ? ORDER BY id DESC');
    $stmt->execute([$matches[1]]);

    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
    exit;
}

// POST a new item to a store
if (preg_match('#^/api/stores/(\d+)/items$#', $path, $matches) && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['name'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Item name is required']);
        exit;
    }

    $quantity = $data['quantity'] ?? 1;

    if (!is_numeric($quantity) || (int)$quantity < 1 || (int)$quantity != $quantity) {
        http_response_code(400);
        echo json_encode(['error' => 'Quantity must be a positive whole number']);
        exit;
    }

    $stmt = $db->prepare('INSERT INTO items (store_id, name, quantity) VALUES (?, ?, ?)');
    $stmt->execute([$matches[1], trim($data['name']), (int)$quantity]);

    http_response_code(201);
    echo json_encode([
        'id' => $db->lastInsertId(),
        'store_id' => (int)$matches[1],
        'name' => trim($data['name']),
        'quantity' => (int)$quantity,
        'checked' => 0
    ]);
    exit;
}

// PUT to update an item
if (preg_match('#^/api/items/(\d+)$#', $path, $matches) && $method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);

    $stmt = $db->prepare('SELECT * FROM items WHERE id = ?');
    $stmt->execute([$matches[1]]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$item) {
        http_response_code(404);
        echo json_encode(['error' => 'Item not found']);
        exit;
    }

    $name = trim($data['name'] ?? $item['name']);
    $quantity = $data['quantity'] ?? $item['quantity'];
    $checked = $data['checked'] ?? $item['checked'];

    if ($name === '' || !is_numeric($quantity) || (int)$quantity < 1 || (int)$quantity != $quantity) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid item name or quantity']);
        exit;
    }

    $checked = filter_var($checked, FILTER_VALIDATE_BOOLEAN) ? 1 : 0;

    $stmt = $db->prepare('UPDATE items SET name = ?, quantity = ?, checked = ? WHERE id = ?');
    $stmt->execute([$name, (int)$quantity, $checked, $matches[1]]);

    echo json_encode(['updated' => true]);
    exit;
}

// DELETE an item
if (preg_match('#^/api/items/(\d+)$#', $path, $matches) && $method === 'DELETE') {
    $stmt = $db->prepare('DELETE FROM items WHERE id = ?');
    $stmt->execute([$matches[1]]);

    echo json_encode(['deleted' => $stmt->rowCount() > 0]);
    exit;
}


http_response_code(404);
echo json_encode(['error' => 'Endpoint not found']);
