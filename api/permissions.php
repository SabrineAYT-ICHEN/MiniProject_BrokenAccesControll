<?php
require_once '../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();

if ($method === 'GET') {
    $stmt = $db->query("SELECT * FROM permissions ORDER BY id");
    $permissions = $stmt->fetchAll();
    sendJSON(['status' => 200, 'data' => $permissions]);
} else {
    sendJSON(['status' => 405, 'message' => 'Method not allowed'], 405);
}

