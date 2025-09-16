<?php
$pageTitle = 'Checkout - FoodDelight';
include 'includes/header.php';

// Redirect if not logged in
if (!$isLoggedIn) {
    header('Location: login.php?redirect=checkout.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cartData = json_decode($_POST['cart_data'], true);
    $paymentMethod = $_POST['payment_method'];
    $deliveryAddress = trim($_POST['delivery_address']);
    $phone = trim($_POST['phone']);
    
    if (empty($cartData) || empty($paymentMethod) || empty($deliveryAddress) || empty($phone)) {
        $error = 'Please fill in all required fields.';
    } else {
        try {
            $pdo = getDBConnection();
            $pdo->beginTransaction();
            
            // Calculate total
            $subtotal = 0;
            foreach ($cartData as $item) {
                $subtotal += $item['price'] * $item['quantity'];
            }
            $deliveryFee = 150.00;
            $total = $subtotal + $deliveryFee;
            
            // Get available delivery personnel
            $deliveryStmt = $pdo->prepare("SELECT id FROM delivery_personnel WHERE available_status = 1 ORDER BY RAND() LIMIT 1");
            $deliveryStmt->execute();
            $deliveryPerson = $deliveryStmt->fetch(PDO::FETCH_ASSOC);
            $deliveryPersonnelId = $deliveryPerson ? $deliveryPerson['id'] : null;
            
            // Create order
            $orderStmt = $pdo->prepare("INSERT INTO orders (user_id, total, status, payment_method, delivery_personnel_id, delivery_address, phone) VALUES (?, ?, 'processing', ?, ?, ?, ?)");
            $orderStmt->execute([$_SESSION['user_id'], $total, $paymentMethod, $deliveryPersonnelId, $deliveryAddress, $phone]);
            $orderId = $pdo->lastInsertId();
            
            // Add order items
            $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            foreach ($cartData as $item) {
                $itemStmt->execute([$orderId, $item['id'], $item['quantity'], $item['price']]);
            }
            
            // Mark delivery personnel as busy if assigned
            if ($deliveryPersonnelId) {
                $updateDeliveryStmt = $pdo->prepare("UPDATE delivery_personnel SET available_status = 0 WHERE id = ?");
                $updateDeliveryStmt->execute([$deliveryPersonnelId]);
            }
            
            $pdo->commit();
            
            // Redirect to success page
            header("Location: order-success.php?order_id=$orderId");
            exit;
            
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error = 'Order processing failed. Please try again.';
        }
    }
}
?>

<main>
    <section class="page-header">
        <div class="container">
            <h1>Checkout</h1>
            <p>Complete your order</p>
        </div>
    </section>

    <section class="checkout-section">
        <div class="container">
            <div class="checkout-container">
                <div class="checkout-form">
                    <?php if ($error): ?>
                        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" id="checkout-form">
                        <input type="hidden" name="cart_data" id="cart_data">
                        
                        <div class="form-section">
                            <h3>Delivery Information</h3>
                            
                            <div class="form-group">
                                <label for="delivery_address">Delivery Address *</label>
                                <textarea id="delivery_address" name="delivery_address" required placeholder="Enter your complete delivery address"></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="phone">Phone Number *</label>
                                <input type="tel" id="phone" name="phone" required placeholder="+94 77 123 4567">
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3>Payment Method</h3>
                            
                            <div class="payment-options">
                                <label class="payment-option">
                                    <input type="radio" name="payment_method" value="cash" checked>
                                    <div class="payment-card">
                                        <i class="fas fa-money-bill-wave"></i>
                                        <span>Cash on Delivery</span>
                                    </div>
                                </label>
                                
                                <label class="payment-option">
                                    <input type="radio" name="payment_method" value="card">
                                    <div class="payment-card">
                                        <i class="fas fa-credit-card"></i>
                                        <span>Credit/Debit Card</span>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-section" id="card-details" style="display: none;">
                            <h4>Card Details (Demo)</h4>
                            <div class="form-group">
                                <label for="card_number">Card Number</label>
                                <input type="text" id="card_number" placeholder="1234 5678 9012 3456" maxlength="19">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="expiry">MM/YY</label>
                                    <input type="text" id="expiry" placeholder="12/25" maxlength="5">
                                </div>
                                <div class="form-group">
                                    <label for="cvv">CVV</label>
                                    <input type="text" id="cvv" placeholder="123" maxlength="3">
                                </div>
                            </div>
                            <p class="payment-note"><i class="fas fa-info-circle"></i> This is a demo payment system. No real transactions will be processed.</p>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-full">Place Order</button>
                    </form>
                </div>
                
                <div class="order-summary">
                    <h3>Order Summary</h3>
                    <div id="checkout-items">
                        <!-- Items will be populated by JavaScript -->
                    </div>
                    <div class="summary-totals">
                        <div class="summary-row">
                            <span>Subtotal:</span>
                            <span id="checkout-subtotal">Rs. 0.00</span>
                        </div>
                        <div class="summary-row">
                            <span>Delivery:</span>
                            <span>Rs. 150.00</span>
                        </div>
                        <div class="summary-row total">
                            <span>Total:</span>
                            <span id="checkout-total">Rs. 150.00</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    displayCheckoutItems();
    
    // Payment method toggle
    document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
        radio.addEventListener('change', function() {
            const cardDetails = document.getElementById('card-details');
            if (this.value === 'card') {
                cardDetails.style.display = 'block';
            } else {
                cardDetails.style.display = 'none';
            }
        });
    });
    
    // Card number formatting
    document.getElementById('card_number')?.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
        let formattedValue = value.match(/.{1,4}/g)?.join(' ') || value;
        this.value = formattedValue;
    });
    
    // Expiry formatting
    document.getElementById('expiry')?.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        if (value.length >= 2) {
            value = value.substring(0,2) + '/' + value.substring(2,4);
        }
        this.value = value;
    });
});

function displayCheckoutItems() {
    const cart = JSON.parse(localStorage.getItem('cart') || '[]');
    
    if (cart.length === 0) {
        window.location.href = 'cart.php';
        return;
    }
    
    const checkoutItems = document.getElementById('checkout-items');
    const checkoutSubtotal = document.getElementById('checkout-subtotal');
    const checkoutTotal = document.getElementById('checkout-total');
    const cartData = document.getElementById('cart_data');
    
    let subtotal = 0;
    checkoutItems.innerHTML = '';
    
    cart.forEach(item => {
        const itemTotal = item.price * item.quantity;
        subtotal += itemTotal;
        
        const itemElement = document.createElement('div');
        itemElement.className = 'checkout-item';
        itemElement.innerHTML = `
            <div class="item-details">
                <span class="item-name">${item.name}</span>
                <span class="item-quantity">x${item.quantity}</span>
            </div>
            <span class="item-price">Rs. ${itemTotal.toFixed(2)}</span>
        `;
        checkoutItems.appendChild(itemElement);
    });
    
    const deliveryFee = 150.00;
    const total = subtotal + deliveryFee;
    
    checkoutSubtotal.textContent = `Rs. ${subtotal.toFixed(2)}`;
    checkoutTotal.textContent = `Rs. ${total.toFixed(2)}`;
    
    // Set cart data for form submission
    cartData.value = JSON.stringify(cart);
}
</script>

<?php include 'includes/footer.php'; ?>