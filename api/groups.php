<?php
require_once '../config.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$db = getDB();

if ($method === 'GET') {
    $id = $_GET['id'] ?? null;
    
    if ($id) {
        // Get single group with its permissions
        $id = intval($id);
        $stmt = $db->prepare("SELECT * FROM groups WHERE id = ?");
        $stmt->execute([$id]);
        $group = $stmt->fetch();
        
        if (!$group) {
            sendJSON(['status' => 404, 'message' => 'Group not found'], 404);
        }
        
        // Get permissions for this group
        $stmt = $db->prepare("
            SELECT p.* FROM permissions p 
            INNER JOIN group_permissions gp ON p.id = gp.permission_id 
            WHERE gp.group_id = ?
        ");
        $stmt->execute([$id]);
        $group['permissions'] = $stmt->fetchAll();
        
        sendJSON(['status' => 200, 'data' => $group]);
    } else {
        // Get all groups with their permissions
        $stmt = $db->query("SELECT * FROM groups ORDER BY id");
        $groups = $stmt->fetchAll();
        
        // Get permissions for each group
        foreach ($groups as &$group) {
            $stmt = $db->prepare("
                SELECT p.* FROM permissions p 
                INNER JOIN group_permissions gp ON p.id = gp.permission_id 
                WHERE gp.group_id = ?
            ");
            $stmt->execute([$group['id']]);
            $group['permissions'] = $stmt->fetchAll();
        }
        
        sendJSON(['status' => 200, 'data' => $groups]);
    }
} else if ($method === 'PUT') {
    // Only Admin can modify groups
    requireRole('Admin');
    
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($data['id'] ?? 0);
    $permissions = $data['permissions'] ?? [];
    
    // Verify group exists
    $stmt = $db->prepare("SELECT id FROM groups WHERE id = ?");
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        sendJSON(['status' => 404, 'message' => 'Group not found'], 404);
    }
    
    $db->beginTransaction();
    try {
        // Delete existing permissions
        $stmt = $db->prepare("DELETE FROM group_permissions WHERE group_id = ?");
        $stmt->execute([$id]);
        
        // Insert new permissions
        if (!empty($permissions)) {
            $stmt = $db->prepare("INSERT INTO group_permissions (group_id, permission_id) VALUES (?, ?)");
            foreach ($permissions as $permId) {
                $stmt->execute([$id, intval($permId)]);
            }
        }
        
        $db->commit();
        sendJSON(['status' => 200, 'message' => 'Group permissions updated']);
    } catch (Exception $e) {
        $db->rollBack();
        sendJSON(['status' => 500, 'message' => 'Error updating group permissions'], 500);
    }
} else {
    sendJSON(['status' => 405, 'message' => 'Method not allowed'], 405);
}

