<?php
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$orderId = $input['order_id'] ?? null;

if (!$orderId) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

try {
    $pdo = getDBConnection();
    
    // Check if order belongs to user and can be cancelled
    $stmt = $pdo->prepare("SELECT status, delivery_personnel_id FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$orderId, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }
    
    if ($order['status'] !== 'processing') {
        echo json_encode(['success' => false, 'message' => 'Order cannot be cancelled']);
        exit;
    }
    
    // Cancel the order
    $pdo->beginTransaction();
    
    $updateStmt = $pdo->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
    $updateStmt->execute([$orderId]);
    
    // Make delivery person available again if assigned
    if ($order['delivery_personnel_id']) {
        $deliveryStmt = $pdo->prepare("UPDATE delivery_personnel SET available_status = 1 WHERE id = ?");
        $deliveryStmt->execute([$order['delivery_personnel_id']]);
    }
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Order cancelled successfully']);
    
} catch(PDOException $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Failed to cancel order']);
}
?>