<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'rbac_dashboard');
define('DB_USER', 'root');
define('DB_PASS', '');

// Session configuration
define('SESSION_LIFETIME', 3600); // 1 hour

// Database connection
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
                ]
            );
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    return $pdo;
}

// Helper function to send JSON response
function sendJSON($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

// Helper function to get current user from token
function getCurrentUser($token = null) {
    if ($token === null) {
        $headers = getallheaders();
        $token = $headers['Authorization'] ?? ($_GET['token'] ?? $_POST['token'] ?? null);
        if ($token && strpos($token, 'Bearer ') === 0) {
            $token = substr($token, 7);
        }
    }
    
    if (!$token) {
        return null;
    }
    
    $db = getDB();
    $stmt = $db->prepare("
        SELECT u.*, s.expires_at 
        FROM users u 
        INNER JOIN sessions s ON u.id = s.user_id 
        WHERE s.token = ? AND s.expires_at > NOW()
    ");
    $stmt->execute([$token]);
    $user = $stmt->fetch();
    
    if ($user) {
        // Get user roles
        $stmt = $db->prepare("SELECT r.* FROM roles r INNER JOIN user_roles ur ON r.id = ur.role_id WHERE ur.user_id = ?");
        $stmt->execute([$user['id']]);
        $user['roles'] = $stmt->fetchAll();
        
        // Get user permissions
        $stmt = $db->prepare("
            SELECT DISTINCT p.* FROM permissions p 
            INNER JOIN user_permissions up ON p.id = up.permission_id 
            WHERE up.user_id = ?
            UNION
            SELECT DISTINCT p.* FROM permissions p 
            INNER JOIN group_permissions gp ON p.id = gp.permission_id 
            INNER JOIN user_groups ug ON gp.group_id = ug.group_id 
            WHERE ug.user_id = ?
        ");
        $stmt->execute([$user['id'], $user['id']]);
        $user['permissions'] = $stmt->fetchAll();
    }
    
    return $user;
}

// Helper function to check if user has role
function hasRole($user, $roleName) {
    if (!$user || !isset($user['roles'])) {
        return false;
    }
    foreach ($user['roles'] as $role) {
        if ($role['name'] === $roleName) {
            return true;
        }
    }
    return false;
}

// Helper function to check if user has permission
function hasPermission($user, $permissionName) {
    if (!$user || !isset($user['permissions'])) {
        return false;
    }
    foreach ($user['permissions'] as $permission) {
        if ($permission['name'] === $permissionName) {
            return true;
        }
    }
    return false;
}

// Helper function to require authentication
function requireAuth() {
    $user = getCurrentUser();
    if (!$user) {
        sendJSON([
            'status' => 401,
            'message' => 'Unauthorized',
            'error' => 'You must be logged in to access this resource'
        ], 401);
    }
    return $user;
}

// Helper function to require specific role
function requireRole($roleName) {
    $user = requireAuth();
    if (!hasRole($user, $roleName)) {
        sendJSON([
            'status' => 403,
            'message' => 'Forbidden',
            'error' => "You don't have permission. Required role: {$roleName}"
        ], 403);
    }
    return $user;
}