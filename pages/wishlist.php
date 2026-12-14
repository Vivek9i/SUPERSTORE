<?php $title='My Wishlist - SUPERSTORE'; $ids=array_keys(array_filter($_SESSION['wishlist']??[])); ?>
<div class="container section">
  <div class="section-heading"><div><span class="eyebrow">SAVED ITEMS</span><h1>My Wishlist</h1></div></div>
  <?php if(!$ids): ?><div class="empty-state"><div class="empty-icon">♡</div><h2>No saved products</h2><p>Tap the heart on products you love.</p><a class="button primary" href="index.php?page=shop">Explore Products</a></div>
  <?php else: $placeholders=implode(',',array_fill(0,count($ids),'?')); $stmt=db()->prepare("SELECT * FROM products WHERE status='active' AND id IN ($placeholders)"); $stmt->execute($ids); $products=$stmt->fetchAll(); ?><div class="product-grid"><?php foreach($products as $product) include __DIR__.'/../includes/product_card.php'; ?></div><?php endif;?>
</div>
