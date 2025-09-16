<?php
require_once '../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$orderId = $_GET['id'] ?? null;
if (!$orderId) {
    echo json_encode(['success' => false, 'message' => 'Invalid order ID']);
    exit;
}

try {
    $pdo = getDBConnection();
    
    // Get order details (only for the logged-in user unless admin)
    $isAdmin = $_SESSION['user_role'] === 'admin';
    $orderSql = "
        SELECT o.*, u.name as user_name, u.email as user_email, 
               dp.name as delivery_person_name, dp.phone as delivery_phone
        FROM orders o
        JOIN users u ON o.user_id = u.id
        LEFT JOIN delivery_personnel dp ON o.delivery_personnel_id = dp.id
        WHERE o.id = ?
    ";
    
    if (!$isAdmin) {
        $orderSql .= " AND o.user_id = ?";
        $stmt = $pdo->prepare($orderSql);
        $stmt->execute([$orderId, $_SESSION['user_id']]);
    } else {
        $stmt = $pdo->prepare($orderSql);
        $stmt->execute([$orderId]);
    }
    
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Order not found']);
        exit;
    }
    
    // Get order items
    $itemsStmt = $pdo->prepare("
        SELECT oi.*, p.name as product_name, p.image_url
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        WHERE oi.order_id = ?
    ");
    $itemsStmt->execute([$orderId]);
    $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Generate HTML
    $html = '<div class="order-details-content">';
    $html .= '<div class="order-info">';
    $html .= '<h4>Order #' . $orderId . '</h4>';
    $html .= '<p><strong>Date:</strong> ' . date('F j, Y g:i A', strtotime($order['created_at'])) . '</p>';
    $html .= '<p><strong>Status:</strong> <span class="status-badge status-' . $order['status'] . '">' . ucfirst($order['status']) . '</span></p>';
    $html .= '<p><strong>Payment Method:</strong> ' . ucfirst($order['payment_method']) . '</p>';
    if ($order['delivery_person_name']) {
        $html .= '<p><strong>Delivery Person:</strong> ' . htmlspecialchars($order['delivery_person_name']);
        if ($order['delivery_phone']) {
            $html .= ' - ' . htmlspecialchars($order['delivery_phone']);
        }
        $html .= '</p>';
    }
    $html .= '<p><strong>Delivery Address:</strong> ' . htmlspecialchars($order['delivery_address']) . '</p>';
    $html .= '</div>';
    
    $html .= '<div class="order-items-list">';
    $html .= '<h4>Items Ordered</h4>';
    
    $subtotal = 0;
    foreach ($items as $item) {
        $itemTotal = $item['price'] * $item['quantity'];
        $subtotal += $itemTotal;
        
        $html .= '<div class="order-item-detail">';
        $html .= '<div class="item-info">';
        $html .= '<span class="item-name">' . htmlspecialchars($item['product_name']) . '</span>';
        $html .= '<span class="item-quantity">Qty: ' . $item['quantity'] . '</span>';
        $html .= '<span class="item-price">Rs. ' . number_format($item['price'], 2) . ' each</span>';
        $html .= '</div>';
        $html .= '<div class="item-total">Rs. ' . number_format($itemTotal, 2) . '</div>';
        $html .= '</div>';
    }
    
    $html .= '<div class="order-summary">';
    $html .= '<div class="summary-row">';
    $html .= '<span>Subtotal:</span>';
    $html .= '<span>Rs. ' . number_format($subtotal, 2) . '</span>';
    $html .= '</div>';
    $html .= '<div class="summary-row">';
    $html .= '<span>Delivery:</span>';
    $html .= '<span>Rs. 150.00</span>';
    $html .= '</div>';
    $html .= '<div class="summary-row total">';
    $html .= '<span>Total:</span>';
    $html .= '<span>Rs. ' . number_format($order['total'], 2) . '</span>';
    $html .= '</div>';
    $html .= '</div>';
    
    $html .= '</div>';
    $html .= '</div>';
    
    echo json_encode(['success' => true, 'html' => $html]);
    
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
?>