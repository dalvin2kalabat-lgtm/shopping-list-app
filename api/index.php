<?php
header("Content-Type: application/json");

// Connect to the database
$db = new PDO("sqlite:" . __DIR__ . "/shopping.db");
$db->exec("PRAGMA foreign_keys = ON");

$method = $_SERVER["REQUEST_METHOD"];
$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
$body = json_decode(file_get_contents("php://input"), true);

if ($method === "GET" && $path === "/api/stores") {
    $rows = $db->query("SELECT * FROM stores")->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($rows);

} elseif ($method === "POST" && $path === "/api/stores") {
    // The ? keeps user input from being run as SQL
    $stmt = $db->prepare("INSERT OR IGNORE INTO stores (name) VALUES (?)");
    $stmt->execute([$body["name"]]);
    echo json_encode(["ok" => true]);

} elseif ($method === "GET" && preg_match("#^/api/stores/(\d+)/items$#", $path, $m)) {
    // $m[1] is the store id from the URL
    $stmt = $db->prepare("SELECT * FROM items WHERE store_id = ?");
    $stmt->execute([$m[1]]);
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));

} elseif ($method === "POST" && preg_match("#^/api/stores/(\d+)/items$#", $path, $m)) {
    $stmt = $db->prepare("INSERT INTO items (store_id, name, quantity) VALUES (?, ?, ?)");
    $stmt->execute([$m[1], $body["name"], $body["quantity"] ?? 1]);
    echo json_encode(["ok" => true]);

} elseif ($method === "DELETE" && preg_match("#^/api/stores/(\d+)$#", $path, $m)) {
    // Delete the store's items first, then the store
    $db->prepare("DELETE FROM items WHERE store_id = ?")->execute([$m[1]]);
    $db->prepare("DELETE FROM stores WHERE id = ?")->execute([$m[1]]);
    echo json_encode(["ok" => true]);

} elseif ($method === "DELETE" && preg_match("#^/api/items/(\d+)$#", $path, $m)) {
    $db->prepare("DELETE FROM items WHERE id = ?")->execute([$m[1]]);
    echo json_encode(["ok" => true]);

} elseif ($method === "PUT" && preg_match("#^/api/items/(\d+)$#", $path, $m)) {
    // COALESCE keeps the old value if a new one isn't sent
    $stmt = $db->prepare("UPDATE items SET checked = COALESCE(?, checked),
        name = COALESCE(?, name), quantity = COALESCE(?, quantity) WHERE id = ?");
    $checked = isset($body["checked"]) ? (int)$body["checked"] : null;
    $stmt->execute([$checked, $body["name"] ?? null, $body["quantity"] ?? null, $m[1]]);
    echo json_encode(["ok" => true]);

} else {
    http_response_code(404);
    echo json_encode(["error" => "Not found"]);
}