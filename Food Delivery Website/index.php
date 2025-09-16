<?php
$pageTitle = 'FoodDelight - Order Online';
include 'includes/header.php';

// Fetch specials and featured products
try {
    $pdo = getDBConnection();
    
    // Get active specials
    $specialsStmt = $pdo->prepare("SELECT * FROM specials WHERE active = 1 ORDER BY created_at DESC LIMIT 2");
    $specialsStmt->execute();
    $specials = $specialsStmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get featured products
    $productsStmt = $pdo->prepare("SELECT * FROM products WHERE featured = 1 AND available = 1 LIMIT 6");
    $productsStmt->execute();
    $featuredProducts = $productsStmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    $specials = [];
    $featuredProducts = [];
}
?>

<main>
    <!-- Hero Section -->
    <!-- <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h2>Delicious Food Delivered to Your Door</h2>
                <p>Fresh ingredients, amazing flavors, and quick delivery. Order now and taste the difference!</p>
                <a href="menu.php" class="btn btn-primary">Order Now</a>
            </div>
        </div>
    </section> -->

    <section class="hero" style="
    background: url('https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=1500&q=80') no-repeat center center/cover;
    position: relative;
    color: #fff;
    height: 500px;   /* 👈 Fixed height */
    text-align: center;
    display: flex;
    justify-content: center;
    align-items: center;
">
    <div style="position: relative; z-index: 1;">
        <h2>Delicious Food Delivered to Your Door</h2>
        <p>Fresh ingredients, amazing flavors, and quick delivery. Order now and taste the difference!</p>
        <a href="menu.php" class="btn btn-primary">Order Now</a>
    </div>
    <!-- Dark overlay for readability -->
    <div style="
        content:'';
        position:absolute;
        top:0; left:0;
        width:100%; height:100%;
        background:rgba(0,0,0,0.4);
        z-index:0;
    "></div>
</section>


    <!-- Daily Specials -->
    <?php if (!empty($specials)): ?>
    <section class="specials">
        <div class="container">
            <h2 class="section-title">Today's Specials</h2>
            <div class="specials-grid">
                <?php foreach ($specials as $special): ?>
                <div class="special-card">
                    <div class="special-image">
                        <img src="<?php echo htmlspecialchars($special['image_url']); ?>" alt="<?php echo htmlspecialchars($special['title']); ?>">
                    </div>
                    <div class="special-content">
                        <h3><?php echo htmlspecialchars($special['title']); ?></h3>
                        <p><?php echo htmlspecialchars($special['description']); ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Featured Products -->
    <?php if (!empty($featuredProducts)): ?>
    <section class="featured-products">
        <div class="container">
            <h2 class="section-title">Featured Items</h2>
            <div class="products-grid">
                <?php foreach ($featuredProducts as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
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
                            <a href="login.php" class="btn btn-secondary">Login to Order</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="text-center">
                <a href="menu.php" class="btn btn-primary">View Full Menu</a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Why Choose Us -->
    <section class="why-choose-us">
        <div class="container">
            <h2 class="section-title">Why Choose FoodDelight?</h2>
            <div class="features-grid">
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>Fast Delivery</h3>
                    <p>Quick and reliable delivery within 30-45 minutes to your doorstep.</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-leaf"></i>
                    </div>
                    <h3>Fresh Ingredients</h3>
                    <p>We use only the freshest ingredients sourced from local suppliers.</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-star"></i>
                    </div>
                    <h3>Quality Food</h3>
                    <p>Every dish is prepared with care by our experienced chefs.</p>
                </div>
                <div class="feature">
                    <div class="feature-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h3>Safe & Secure</h3>
                    <p>Contactless delivery and secure payment options available.</p>
                </div>
            </div>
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
            this.textContent = 'Added!';
            this.style.backgroundColor = '#4CAF50';
            setTimeout(() => {
                this.textContent = 'Add to Cart';
                this.style.backgroundColor = '';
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
}
</script>

<?php include 'includes/footer.php'; ?>