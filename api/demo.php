<?php
require_once '../config.php';

header('Content-Type: application/json');

// Get token from request
$token = null;
$headers = getallheaders();
if (isset($headers['Authorization']) && strpos($headers['Authorization'], 'Bearer ') === 0) {
    $token = substr($headers['Authorization'], 7);
} else {
    $token = $_GET['token'] ?? $_POST['token'] ?? null;
}

$endpoint = $_GET['endpoint'] ?? '';

$user = getCurrentUser($token);
if (!$user) {
    sendJSON([
        'status' => 401,
        'message' => 'Unauthorized',
        'error' => 'You must be logged in to access this resource'
    ], 401);
}
$endpoints = [
    'get_all_appointments' => ['role' => 'Admin', 'description' => 'Get all appointments'],
    'get_my_appointments' => ['role' => 'Clinician', 'description' => 'Get my appointments'],
    'create_appointment' => ['role' => 'Clinician', 'description' => 'Create appointment'],
    'update_appointment' => ['role' => 'Clinician', 'description' => 'Update appointment'],
    'delete_appointment' => ['role' => 'Admin', 'description' => 'Delete appointment'],
    'view_patients' => ['role' => 'Nurse', 'description' => 'View patients'],
    'generate_reports' => ['role' => 'Admin', 'description' => 'Generate reports']
];

if (!isset($endpoints[$endpoint])) {
    sendJSON(['status' => 404, 'message' => 'Endpoint not found'], 404);
}

$requiredRole = $endpoints[$endpoint]['role'];

if (!hasRole($user, $requiredRole)) {
    sendJSON([
        'status' => 403,
        'message' => 'Forbidden',
        'error' => "You don't have permission. Required role: {$requiredRole}"
    ], 403);
}

sendJSON([
    'status' => 200,
    'message' => 'Success',
    'data' => [
        'result' => 'Everything OK',
        'endpoint' => $endpoint,
        'user' => $user['name'],
        'role' => $requiredRole
    ]
], 200);




