<?php
$pageTitle = 'Menu - FoodDelight';
include 'includes/header.php';

// Fetch all available products
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT * FROM products WHERE available = 1 ORDER BY name");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    $products = [];
}
?>

<main>
    <section class="page-header">
        <div class="container">
            <h1>Our Menu</h1>
            <p>Discover our delicious range of freshly prepared meals</p>
        </div>
    </section>

    <section class="menu-section">
        <div class="container">
            <?php if (!empty($products)): ?>
            <div class="products-grid">
                <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <?php if ($product['featured']): ?>
                        <span class="featured-badge">Featured</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-info">
                        <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p class="product-description"><?php echo htmlspecialchars($product['description']); ?></p>
                        <div class="product-footer">
                            <span class="price">Rs. <?php echo number_format($product['price'], 2); ?></span>
                            <?php if ($isLoggedIn): ?>
                            <button class="btn btn-secondary add-to-cart" data-id="<?php echo $product['id']; ?>" data-name="<?php echo htmlspecialchars($product['name']); ?>" data-price="<?php echo $product['price']; ?>">
                                Add to Cart
                            </button>
                            <?php else: ?>
                            <a href="login.php?redirect=menu.php" class="btn btn-secondary">Login to Order</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-products">
                <h3>No products available at the moment</h3>
                <p>Please check back later for our delicious offerings.</p>
            </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add to cart functionality
    document.querySelectorAll('.add-to-cart').forEach(button => {
        button.addEventListener('click', function() {
            const id = this.dataset.id;
            const name = this.dataset.name;
            const price = parseFloat(this.dataset.price);
            
            addToCart(id, name, price, 1);
            
            // Visual feedback
            const originalText = this.textContent;
            this.textContent = 'Added!';
            this.style.backgroundColor = '#4CAF50';
            this.disabled = true;
            
            setTimeout(() => {
                this.textContent = originalText;
                this.style.backgroundColor = '';
                this.disabled = false;
            }, 1500);
        });
    });
});

function addToCart(id, name, price, quantity) {
    let cart = JSON.parse(localStorage.getItem('cart') || '[]');
    
    const existingItem = cart.find(item => item.id == id);
    if (existingItem) {
        existingItem.quantity += quantity;
    } else {
        cart.push({ id, name, price, quantity });
    }
    
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartCount();
    
    // Show notification
    showNotification(`${name} added to cart!`);
}

function showNotification(message) {
    const notification = document.createElement('div');
    notification.className = 'notification';
    notification.textContent = message;
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);
    
    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => {
            document.body.removeChild(notification);
        }, 300);
    }, 3000);
}
</script>

<?php include 'includes/footer.php'; ?>