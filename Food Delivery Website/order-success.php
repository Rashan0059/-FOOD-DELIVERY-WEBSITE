<?php
$pageTitle = 'Order Success - FoodDelight';
include 'includes/header.php';

// Redirect if not logged in
if (!$isLoggedIn) {
    header('Location: login.php');
    exit;
}

$orderId = $_GET['order_id'] ?? null;
if (!$orderId) {
    header('Location: index.php');
    exit;
}

// Fetch order details
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT o.*, dp.name as delivery_person_name 
        FROM orders o 
        LEFT JOIN delivery_personnel dp ON o.delivery_personnel_id = dp.id 
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$orderId, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        header('Location: index.php');
        exit;
    }
} catch(PDOException $e) {
    header('Location: index.php');
    exit;
}
?>

<main>
    <section class="success-section">
        <div class="container">
            <div class="success-container">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                
                <h1>Order Placed Successfully!</h1>
                <p>Thank you for your order. Your delicious food is being prepared.</p>
                
                <div class="order-details">
                    <h3>Order Details</h3>
                    <div class="detail-row">
                        <span>Order ID:</span>
                        <span>#<?php echo $orderId; ?></span>
                    </div>
                    <div class="detail-row">
                        <span>Total Amount:</span>
                        <span>Rs. <?php echo number_format($order['total'], 2); ?></span>
                    </div>
                    <div class="detail-row">
                        <span>Payment Method:</span>
                        <span><?php echo ucfirst($order['payment_method']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span>Status:</span>
                        <span class="status-badge status-<?php echo $order['status']; ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </div>
                    <?php if ($order['delivery_person_name']): ?>
                    <div class="detail-row">
                        <span>Delivery Person:</span>
                        <span><?php echo htmlspecialchars($order['delivery_person_name']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="detail-row">
                        <span>Estimated Delivery:</span>
                        <span>30-45 minutes</span>
                    </div>
                </div>
                
                <div class="success-actions">
                    <a href="dashboard.php" class="btn btn-primary">Track Order</a>
                    <a href="menu.php" class="btn btn-outline">Order More</a>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
// Clear cart after successful order
localStorage.removeItem('cart');
updateCartCount();

// Show success animation
document.addEventListener('DOMContentLoaded', function() {
    const successIcon = document.querySelector('.success-icon');
    successIcon.style.animation = 'successPulse 1s ease-in-out';
});
</script>

<?php include 'includes/footer.php'; ?>