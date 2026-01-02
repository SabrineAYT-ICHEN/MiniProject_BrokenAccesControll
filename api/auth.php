<?php
require_once '../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'POST' && $action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    $email = $data['email'] ?? '';
    $password = $data['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        sendJSON(['status' => 400, 'message' => 'Email and password required'], 400);
    }
    
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        // Create session token
        $token = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);
        
        $stmt = $db->prepare("INSERT INTO sessions (user_id, token, expires_at) VALUES (?, ?, ?)");
        $stmt->execute([$user['id'], $token, $expiresAt]);
        
        // Get user roles and permissions
        $user = getCurrentUser($token);
        
        sendJSON([
            'status' => 200,
            'message' => 'Login successful',
            'token' => $token,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'roles' => array_column($user['roles'], 'name'),
                'permissions' => array_column($user['permissions'], 'name')
            ]
        ]);
    } else {
        sendJSON(['status' => 401, 'message' => 'Invalid credentials'], 401);
    }
} else if ($method === 'POST' && $action === 'logout') {
    $token = $_GET['token'] ?? '';
    if ($token) {
        $db = getDB();
        $stmt = $db->prepare("DELETE FROM sessions WHERE token = ?");
        $stmt->execute([$token]);
    }
    sendJSON(['status' => 200, 'message' => 'Logged out']);
} else if ($method === 'GET' && $action === 'me') {
    $user = getCurrentUser();
    if ($user) {
        sendJSON([
            'status' => 200,
            'user' => [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'roles' => array_column($user['roles'], 'name'),
                'permissions' => array_column($user['permissions'], 'name')
            ]
        ]);
    } else {
        sendJSON(['status' => 401, 'message' => 'Not authenticated'], 401);
    }
} else {
    sendJSON(['status' => 404, 'message' => 'Not found'], 404);
}




