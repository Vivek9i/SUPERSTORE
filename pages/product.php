<?php
$id=(int)($_GET['id']??0);
$stmt=db()->prepare('SELECT p.*,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.status="active"');
$stmt->execute([$id]); $product=$stmt->fetch();
if(!$product){ echo '<div class="container section empty-state"><h2>Product not found</h2></div>'; return; }
$title=$product['name'].' - SUPERSTORE';
$relatedStmt=db()->prepare('SELECT * FROM products WHERE status="active" AND category_id=? AND id<>? LIMIT 4'); $relatedStmt->execute([$product['category_id'],$id]); $related=$relatedStmt->fetchAll();
$reviews=db()->prepare('SELECT * FROM reviews WHERE product_id=? ORDER BY created_at DESC'); $reviews->execute([$id]); $reviews=$reviews->fetchAll();
?>
<div class="container section detail-layout">
  <div class="detail-gallery"><div class="detail-main"><img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>"></div></div>
  <div class="detail-info">
    <span class="eyebrow"><?= e($product['brand'].' / '.$product['category_name']) ?></span>
    <h1><?= e($product['name']) ?></h1>
    <div class="rating"><span>★</span> <?= number_format((float)$product['rating'],1) ?> <small>Verified customer ratings</small></div>
    <div class="detail-price"><strong><?= money((float)$product['price']) ?></strong><del><?= money((float)$product['original_price']) ?></del><span><?= (int)$product['discount'] ?>% OFF</span></div>
    <p class="detail-description"><?= e($product['description']) ?></p>
    <div class="stock <?= $product['stock']>0?'':'out' ?>"><?= $product['stock']>0?'● In stock':'● Out of stock' ?> <small><?= (int)$product['stock'] ?> units available</small></div>
    <form method="post" class="buy-form">
      <?= csrf_field() ?><input type="hidden" name="action" value="cart_add"><input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
      <label>Quantity</label><div class="quantity-control"><button type="button" data-qty-minus>-</button><input name="quantity" value="1" min="1" max="99" type="number"><button type="button" data-qty-plus>+</button></div>
      <div class="detail-actions"><button class="button primary" type="submit">Add to Cart</button><button class="button dark" name="buy_now" value="1" type="submit">Buy Now</button></div>
    </form>
    <div class="spec-box"><h3>Specifications</h3><p><?= e($product['specifications']) ?></p></div>
  </div>
</div>
<section class="container section">
  <div class="section-heading"><div><span class="eyebrow">CUSTOMER FEEDBACK</span><h2>Reviews & Ratings</h2></div></div>
  <?php if($reviews): foreach($reviews as $review): ?><div class="review"><strong><?= e($review['customer_name']) ?></strong><span><?=str_repeat('★',max(0,min(5,(int)$review['rating'])))?></span><p><?= e($review['description']) ?></p></div><?php endforeach; else:?><p class="muted">Be the first to review this product.</p><?php endif;?>
</section>
<?php if($related): ?><section class="container section"><div class="section-heading"><div><span class="eyebrow">YOU MAY ALSO LIKE</span><h2>Related Products</h2></div></div><div class="product-grid"><?php foreach($related as $product) include __DIR__.'/../includes/product_card.php'; ?></div></section><?php endif;?>
<?php if(!is_logged_in() && isset($_GET['auth'])): ?>
<dialog id="purchase-auth" class="purchase-auth"><button type="button" class="modal-close" aria-label="Close" onclick="this.closest('dialog').close()">×</button><h2>Login to continue</h2><p>Sign in or create an account to buy this product.</p><form method="post" action="index.php?page=login"><?=csrf_field()?><input type="hidden" name="action" value="login"><label>Email<input type="email" name="email" required></label><label>Password<input type="password" name="password" required></label><button class="button primary full">Login &amp; continue</button></form><p>New customer? <button type="button" onclick="document.getElementById('signup-fields').hidden=false;this.parentElement.hidden=true">Sign up</button></p><form id="signup-fields" hidden method="post" action="index.php?page=register"><?=csrf_field()?><input type="hidden" name="action" value="register"><label>Full name<input name="full_name" required minlength="2" maxlength="100"></label><label>Email<input name="email" type="email" required></label><label>Mobile<input name="mobile" pattern="[0-9]{10,15}" required></label><label>Pincode<input name="pincode" pattern="[0-9]{5,10}" required></label><label>Password<input name="password" type="password" minlength="10" required></label><small>Use uppercase, lowercase, number and symbol.</small><button class="button primary full">Create account</button></form></dialog><script>document.getElementById('purchase-auth').showModal();</script>
<?php endif; ?>
