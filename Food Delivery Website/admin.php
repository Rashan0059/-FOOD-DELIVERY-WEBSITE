<?php
$pageTitle = 'Admin Panel - FoodDelight';
include 'includes/header.php';

// Redirect if not admin
if (!$isLoggedIn || $_SESSION['user_role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_order_status'])) {
        $orderId = $_POST['order_id'];
        $newStatus = $_POST['new_status'];
        
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$newStatus, $orderId]);
            
            // If order is done, make delivery person available again
            if ($newStatus === 'done') {
                $deliveryStmt = $pdo->prepare("
                    UPDATE delivery_personnel 
                    SET available_status = 1 
                    WHERE id = (SELECT delivery_personnel_id FROM orders WHERE id = ?)
                ");
                $deliveryStmt->execute([$orderId]);
            }
            
            $success = 'Order status updated successfully.';
        } catch(PDOException $e) {
            $error = 'Failed to update order status.';
        }
    }
}

// Fetch orders and statistics
try {
    $pdo = getDBConnection();
    
    // Get all orders with user and delivery person info
    $ordersStmt = $pdo->prepare("
        SELECT o.*, u.name as user_name, u.email as user_email, 
               dp.name as delivery_person_name, dp.phone as delivery_phone
        FROM orders o
        JOIN users u ON o.user_id = u.id
        LEFT JOIN delivery_personnel dp ON o.delivery_personnel_id = dp.id
        ORDER BY o.created_at DESC
        LIMIT 50
    ");
    $ordersStmt->execute();
    $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get statistics
    $statsStmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_orders,
            SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
            SUM(CASE WHEN status = 'delivering' THEN 1 ELSE 0 END) as delivering_orders,
            SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) as completed_orders,
            SUM(total) as total_revenue
        FROM orders
        WHERE DATE(created_at) = CURDATE()
    ");
    $statsStmt->execute();
    $todayStats = $statsStmt->fetch(PDO::FETCH_ASSOC);
    
    // Get delivery personnel
    $deliveryStmt = $pdo->prepare("SELECT * FROM delivery_personnel ORDER BY name");
    $deliveryStmt->execute();
    $deliveryPersonnel = $deliveryStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $orders = [];
    $todayStats = ['total_orders' => 0, 'processing_orders' => 0, 'delivering_orders' => 0, 'completed_orders' => 0, 'total_revenue' => 0];
    $deliveryPersonnel = [];
}
?>

<main>
    <section class="page-header">
        <div class="container">
            <h1>Admin Panel</h1>
            <p>Manage orders and restaurant operations</p>
        </div>
    </section>

    <section class="admin-section">
        <div class="container">
            <!-- Today's Statistics -->
            <div class="admin-stats">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $todayStats['total_orders']; ?></h3>
                        <p>Today's Orders</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $todayStats['processing_orders']; ?></h3>
                        <p>Processing</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div class="stat-info">
                        <h3><?php echo $todayStats['delivering_orders']; ?></h3>
                        <p>Delivering</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Rs. <?php echo number_format($todayStats['total_revenue'], 0); ?></h3>
                        <p>Today's Revenue</p>
                    </div>
                </div>
            </div>

            <!-- Admin Navigation -->
            <div class="admin-nav">
                <button class="tab-btn active" data-tab="orders">Orders Management</button>
                <button class="tab-btn" data-tab="delivery">Delivery Personnel</button>
                <button class="tab-btn" data-tab="specials">Manage Specials</button>
            </div>

            <!-- Orders Management Tab -->
            <div class="tab-content active" id="orders">
                <h2>Recent Orders</h2>
                
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <div class="orders-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Delivery Person</th>
                                <th>Order Time</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                            <tr>
                                <td>#<?php echo $order['id']; ?></td>
                                <td>
                                    <div class="customer-info">
                                        <strong><?php echo htmlspecialchars($order['user_name']); ?></strong>
                                        <small><?php echo htmlspecialchars($order['user_email']); ?></small>
                                    </div>
                                </td>
                                <td>Rs. <?php echo number_format($order['total'], 2); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $order['status']; ?>">
                                        <?php echo ucfirst($order['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($order['delivery_person_name']): ?>
                                        <div class="delivery-info">
                                            <strong><?php echo htmlspecialchars($order['delivery_person_name']); ?></strong>
                                            <small><?php echo htmlspecialchars($order['delivery_phone']); ?></small>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted">Not assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('M j, g:i A', strtotime($order['created_at'])); ?></td>
                                <td>
                                    <form method="POST" class="inline-form">
                                        <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                        <select name="new_status" onchange="this.form.submit()">
                                            <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                            <option value="delivering" <?php echo $order['status'] === 'delivering' ? 'selected' : ''; ?>>Delivering</option>
                                            <option value="done" <?php echo $order['status'] === 'done' ? 'selected' : ''; ?>>Done</option>
                                            <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                        <input type="hidden" name="update_order_status" value="1">
                                    </form>
                                    <button class="btn btn-sm btn-outline" onclick="viewOrderDetails(<?php echo $order['id']; ?>)">Details</button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Delivery Personnel Tab -->
            <div class="tab-content" id="delivery">
                <h2>Delivery Personnel</h2>
                
                <div class="delivery-grid">
                    <?php foreach ($deliveryPersonnel as $person): ?>
                    <div class="delivery-card">
                        <div class="delivery-info">
                            <h3><?php echo htmlspecialchars($person['name']); ?></h3>
                            <p><?php echo htmlspecialchars($person['phone']); ?></p>
                        </div>
                        <div class="delivery-status">
                            <span class="status-badge <?php echo $person['available_status'] ? 'status-available' : 'status-busy'; ?>">
                                <?php echo $person['available_status'] ? 'Available' : 'Busy'; ?>
                            </span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Specials Management Tab -->
            <div class="tab-content" id="specials">
                <h2>Manage Daily Specials</h2>
                <p>Feature coming soon - ability to add/edit daily specials and featured items.</p>
            </div>
        </div>
    </section>
</main>

<script>
// Tab functionality
document.addEventListener('DOMContentLoaded', function() {
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const tabId = this.dataset.tab;
            
            // Remove active class from all tabs
            tabBtns.forEach(b => b.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            document.getElementById(tabId).classList.add('active');
        });
    });
});

function viewOrderDetails(orderId) {
    // This would typically open a modal with detailed order information
    window.open(`order-details.php?id=${orderId}`, '_blank', 'width=800,height=600');
}
</script>

<?php include 'includes/footer.php'; ?>