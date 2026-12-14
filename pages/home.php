<?php
$featured = db()->query('SELECT * FROM products WHERE status="active" AND featured=1 LIMIT 4')->fetchAll();
$trending = db()->query('SELECT * FROM products WHERE status="active" AND trending=1 LIMIT 4')->fetchAll();
$new = db()->query('SELECT * FROM products WHERE status="active" AND is_new=1 LIMIT 4')->fetchAll();
$categories = db()->query('SELECT * FROM categories WHERE status="active" LIMIT 10')->fetchAll();
$message = flash('success');
if ($message): ?><div class="container"><div class="alert success"><?= e($message) ?></div></div><?php endif;
?>
<section class="hero">
  <div class="container hero-grid">
    <div class="hero-copy">
      <span class="eyebrow">THE SEASON EDIT 2026</span>
      <h1>Make Every Day<br><em>Extraordinary.</em></h1>
      <p>Discover carefully selected essentials, standout tech and everyday fashion — all in one place.</p>
      <div class="hero-actions"><a class="button primary" href="index.php?page=shop">Shop Collection</a><a class="button outline" href="index.php?page=offers">Explore Offers</a></div>
      <div class="hero-proof"><strong>COD</strong><span>Pay on delivery</span></div>
    </div>
    <div class="hero-art">
      <div class="hero-circle"></div>
      <img src="https://images.unsplash.com/photo-1523275335684-37898b6baf30?w=900" alt="Featured watch">
      <div class="floating-card"><span>Today’s pick</span><strong>Chrono S1</strong><small>From ₹3,999</small></div>
    </div>
  </div>
</section>
<section class="trust-strip"><div class="container"><span><b>◇</b> Free delivery</span><span><b>↺</b> Easy returns</span><span><b>♡</b> Secure checkout</span><span><b>24</b> Customer support</span></div></section>
<section class="container section">
  <div class="section-heading"><div><span class="eyebrow">EXPLORE</span><h2>Shop by Category</h2></div><a href="index.php?page=shop">View all →</a></div>
  <div class="category-grid">
    <?php foreach ($categories as $category): ?>
      <a class="category-card" href="index.php?page=shop&category=<?= e($category['slug']) ?>">
        <span><?= ['electronics'=>'⌁','mobiles'=>'▣','laptops'=>'▱','mens-clothing'=>'♙','womens-clothing'=>'♛','shoes'=>'◠','watches'=>'◷','home-appliances'=>'▦','beauty-products'=>'✦','sports-products'=>'◎'][substr($category['slug'],0,20)] ?? '◇' ?></span>
        <strong><?= e($category['name']) ?></strong><small>Shop now</small>
      </a>
    <?php endforeach; ?>
  </div>
</section>
<section class="container section">
  <div class="section-heading"><div><span class="eyebrow">HAND-PICKED</span><h2>Featured Products</h2></div><a href="index.php?page=shop&featured=1">View all →</a></div>
  <div class="product-grid"><?php foreach ($featured as $product) include __DIR__ . '/../includes/product_card.php'; ?></div>
</section>
<section class="promo container">
  <div><span class="eyebrow">LIMITED TIME</span><h2>Upgrade your everyday.</h2><p>Save up to 40% on selected electronics.</p><a class="button light" href="index.php?page=shop&category=laptops">Shop the sale</a></div>
  <img src="https://images.unsplash.com/photo-1496181133206-80ce9b88a853?w=900" alt="Laptop sale">
</section>
<section class="container section">
  <div class="section-heading"><div><span class="eyebrow">TRENDING NOW</span><h2>Popular This Week</h2></div><a href="index.php?page=shop&sort=popular">View all →</a></div>
  <div class="product-grid"><?php foreach ($trending as $product) include __DIR__ . '/../includes/product_card.php'; ?></div>
</section>
