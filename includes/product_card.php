<article class="product-card">
  <div class="product-media">
    <?php if ($product['discount'] > 0): ?>
      <span class="badge">-<?= (int)$product['discount'] ?>%</span>
    <?php endif; ?>
    <form method="post" class="wishlist-float">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="wishlist_toggle">
      <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
      <input type="hidden" name="remove" value="<?= !empty($_SESSION['wishlist'][$product['id']]) ? '1' : '' ?>">
      <button title="Add to wishlist"><?= !empty($_SESSION['wishlist'][$product['id']]) ? '♥' : '♡' ?></button>
    </form>
    <a href="index.php?page=product&id=<?= (int)$product['id'] ?>"><img src="<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>"></a>
  </div>
  <div class="product-info">
    <div class="product-brand"><?= e($product['brand']) ?></div>
    <h3><a href="index.php?page=product&id=<?= (int)$product['id'] ?>"><?= e($product['name']) ?></a></h3>
    <div class="rating"><span>★</span> <?= number_format((float)$product['rating'],1) ?> <small>(<?php $rc=db()->prepare('SELECT COUNT(*) FROM reviews WHERE product_id=?'); $rc->execute([$product['id']]); echo (int)$rc->fetchColumn(); ?>)</small></div>
    <div class="price-row"><strong><?= money((float)$product['price']) ?></strong><del><?= money((float)$product['original_price']) ?></del></div>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="cart_add">
      <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
      <button class="add-cart" type="submit">Add to Cart</button>
    </form>
  </div>
</article>
