<?php
require_once '../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();

if ($method === 'GET') {
    // Anyone authenticated can view users list
    requireAuth();
    
    $id = $_GET['id'] ?? null;
    
    if ($id) {
        // Only Admin can view user details (for editing)
        requireRole('Admin');
        
        // Get single user with roles, permissions, and groups
        $id = intval($id);
        $stmt = $db->prepare("SELECT id, name, email FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        
        if (!$user) {
            sendJSON(['status' => 404, 'message' => 'User not found'], 404);
        }
        
        // Get roles
        $stmt = $db->prepare("
            SELECT r.* FROM roles r 
            INNER JOIN user_roles ur ON r.id = ur.role_id 
            WHERE ur.user_id = ?
        ");
        $stmt->execute([$id]);
        $user['roles'] = $stmt->fetchAll();
        
        // Get permissions
        $stmt = $db->prepare("
            SELECT DISTINCT p.* FROM permissions p 
            INNER JOIN user_permissions up ON p.id = up.permission_id 
            WHERE up.user_id = ?
        ");
        $stmt->execute([$id]);
        $user['permissions'] = $stmt->fetchAll();
        
        // Get groups
        $stmt = $db->prepare("
            SELECT g.* FROM groups g 
            INNER JOIN user_groups ug ON g.id = ug.group_id 
            WHERE ug.user_id = ?
        ");
        $stmt->execute([$id]);
        $user['groups'] = $stmt->fetchAll();
        
        sendJSON(['status' => 200, 'data' => $user]);
    } else {
        // Get all users with their primary role
        $stmt = $db->query("
            SELECT u.id, u.name, u.email, 
                   GROUP_CONCAT(r.name) as roles
            FROM users u
            LEFT JOIN user_roles ur ON u.id = ur.user_id
            LEFT JOIN roles r ON ur.role_id = r.id
            GROUP BY u.id, u.name, u.email
            ORDER BY u.id
        ");
        $users = $stmt->fetchAll();
        sendJSON(['status' => 200, 'data' => $users]);
    }
} else if ($method === 'PUT') {
    // Only Admin can modify users
    requireRole('Admin');
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);
    $roles = $data['roles'] ?? [];
    $permissions = $data['permissions'] ?? [];
    $groups = $data['groups'] ?? [];
    
    $db->beginTransaction();
    try {
        // Update roles
        $stmt = $db->prepare("DELETE FROM user_roles WHERE user_id = ?");
        $stmt->execute([$id]);
        if (!empty($roles)) {
            $stmt = $db->prepare("INSERT INTO user_roles (user_id, role_id) VALUES (?, ?)");
            foreach ($roles as $roleId) {
                $stmt->execute([$id, intval($roleId)]);
            }
        }
        
        // Update permissions
        $stmt = $db->prepare("DELETE FROM user_permissions WHERE user_id = ?");
        $stmt->execute([$id]);
        if (!empty($permissions)) {
            $stmt = $db->prepare("INSERT INTO user_permissions (user_id, permission_id) VALUES (?, ?)");
            foreach ($permissions as $permId) {
                $stmt->execute([$id, intval($permId)]);
            }
        }
        
        // Update groups
        $stmt = $db->prepare("DELETE FROM user_groups WHERE user_id = ?");
        $stmt->execute([$id]);
        if (!empty($groups)) {
            $stmt = $db->prepare("INSERT INTO user_groups (user_id, group_id) VALUES (?, ?)");
            foreach ($groups as $groupId) {
                $stmt->execute([$id, intval($groupId)]);
            }
        }
        
        $db->commit();
        sendJSON(['status' => 200, 'message' => 'User updated']);
    } catch (Exception $e) {
        $db->rollBack();
        sendJSON(['status' => 500, 'message' => 'Error updating user'], 500);
    }
} else {
    sendJSON(['status' => 405, 'message' => 'Method not allowed'], 405);
}

