<?php
// delete_employee.php — AJAX DELETE endpoint
require_once 'config.php';
requireAdmin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

$id = (int)($_GET['id'] ?? 0);
if (!$id) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'Invalid ID.']); exit; }

if (isset($_POST['confirm'])) {
    try {
        $pdo  = getDB();
        $stmt = $pdo->prepare("SELECT Name FROM employee WHERE Emp_ID=?");
        $stmt->execute([$id]);
        $emp  = $stmt->fetch();
        if (!$emp) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'Employee not found.']); exit; }

        $pdo->prepare("DELETE FROM employee WHERE Emp_ID=?")->execute([$id]);
        echo json_encode(['success'=>true,'message'=>'Deleted.']);
    } catch (PDOException $e) {
        error_log('delete_employee failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success'=>false,'message'=>'Could not delete employee record.']);
    }
} else {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'No confirmation.']);
}

