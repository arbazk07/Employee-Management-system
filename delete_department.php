<?php
// delete_department.php — AJAX DELETE endpoint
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
        $stmt = $pdo->prepare("SELECT Name FROM department WHERE Dept_ID=?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'Not found.']); exit; }
        $pdo->prepare("DELETE FROM department WHERE Dept_ID=?")->execute([$id]);
        echo json_encode(['success'=>true]);
    } catch (PDOException $e) {
        error_log('delete_department failed: ' . $e->getMessage());
        http_response_code(409);
        echo json_encode(['success'=>false,'message'=>'Cannot delete: employees still assigned to this department.']);
    }
} else {
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>'No confirmation.']);
}

