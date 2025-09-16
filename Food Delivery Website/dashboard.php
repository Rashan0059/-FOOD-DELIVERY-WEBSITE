<?php
$pageTitle = 'Dashboard - FoodDelight';
include 'includes/header.php';

// Redirect if not logged in
if (!$isLoggedIn) {
    header('Location: login.php');
    exit;
}

// Fetch user's orders
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("
        SELECT o.*, dp.name as delivery_person_name, dp.phone as delivery_phone
        FROM orders o 
        LEFT JOIN delivery_personnel dp ON o.delivery_personnel_id = dp.id 
        WHERE o.user_id = ? 
        ORDER BY o.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $orders = [];
}
?>

<main>
    <section class="page-header">
        <div class="container">
            <h1>My Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
        </div>
    </section>

    <section class="dashboard-section">
        <div class="container">
            <div class="dashboard-stats">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo count($orders); ?></h3>
                        <p>Total Orders</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo count(array_filter($orders, fn($o) => $o['status'] === 'processing')); ?></h3>
                        <p>Processing</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo count(array_filter($orders, fn($o) => $o['status'] === 'delivering')); ?></h3>
                        <p>Delivering</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo count(array_filter($orders, fn($o) => $o['status'] === 'done')); ?></h3>
                        <p>Completed</p>
                    </div>
                </div>
            </div>

            <div class="orders-section">
                <h2>My Orders</h2>
                
                <?php if (empty($orders)): ?>
                <div class="no-orders">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>No orders yet</h3>
                    <p>Start exploring our delicious menu and place your first order!</p>
                    <a href="menu.php" class="btn btn-primary">Browse Menu</a>
                </div>
                <?php else: ?>
                <div class="orders-list">
                    <?php foreach ($orders as $order): ?>
                    <div class="order-card">
                        <div class="order-header">
                            <div class="order-info">
                                <h3>Order #<?php echo $order['id']; ?></h3>
                                <p class="order-date"><?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></p>
                            </div>
                            <div class="order-status">
                                <span class="status-badge status-<?php echo $order['status']; ?>">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="order-details">
                            <div class="detail-row">
                                <span>Total Amount:</span>
                                <span class="amount">Rs. <?php echo number_format($order['total'], 2); ?></span>
                            </div>
                            <div class="detail-row">
                                <span>Payment:</span>
                                <span><?php echo ucfirst($order['payment_method']); ?></span>
                            </div>
                            <?php if ($order['delivery_person_name']): ?>
                            <div class="detail-row">
                                <span>Delivery Person:</span>
                                <span><?php echo htmlspecialchars($order['delivery_person_name']); ?></span>
                            </div>
                            <?php endif; ?>
                            <?php if ($order['delivery_phone'] && $order['status'] === 'delivering'): ?>
                            <div class="detail-row">
                                <span>Contact:</span>
                                <span><?php echo htmlspecialchars($order['delivery_phone']); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="order-actions">
                            <button class="btn btn-outline btn-sm" onclick="viewOrderDetails(<?php echo $order['id']; ?>)">
                                View Details
                            </button>
                            <?php if ($order['status'] === 'processing'): ?>
                            <button class="btn btn-danger btn-sm" onclick="cancelOrder(<?php echo $order['id']; ?>)">
                                Cancel Order
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<!-- Order Details Modal -->
<div class="modal" id="orderModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Order Details</h3>
            <span class="close">&times;</span>
        </div>
        <div class="modal-body" id="orderModalBody">
            <!-- Order details will be loaded here -->
        </div>
    </div>
</div>

<script>
function viewOrderDetails(orderId) {
    fetch(`ajax/get-order-details.php?id=${orderId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                document.getElementById('orderModalBody').innerHTML = data.html;
                document.getElementById('orderModal').style.display = 'block';
            } else {
                alert('Failed to load order details');
            }
        })
        .catch(error => {
            alert('Error loading order details');
        });
}

function cancelOrder(orderId) {
    if (confirm('Are you sure you want to cancel this order?')) {
        fetch('ajax/cancel-order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ order_id: orderId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Failed to cancel order: ' + data.message);
            }
        })
        .catch(error => {
            alert('Error cancelling order');
        });
    }
}

// Modal close functionality
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('orderModal');
    const closeBtn = modal.querySelector('.close');
    
    closeBtn.addEventListener('click', function() {
        modal.style.display = 'none';
    });
    
    window.addEventListener('click', function(event) {
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>