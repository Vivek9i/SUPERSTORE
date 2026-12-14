<?php
$title='Shopping Cart - SUPERSTORE'; $data=cart(); $error=flash('error');
if($error):?><div class="container"><div class="alert error"><?=e($error)?></div></div><?php endif;?>
<div class="container section">
  <div class="section-heading"><div><span class="eyebrow">YOUR BAG</span><h1>Shopping Cart</h1></div></div>
  <?php if(!$data['items']): ?><div class="empty-state"><div class="empty-icon">▢</div><h2>Your cart is empty</h2><p>Add your favorite products and they’ll appear here.</p><a class="button primary" href="index.php?page=shop">Continue Shopping</a></div>
  <?php else: ?>
  <div class="cart-layout">
    <form method="post" class="cart-table">
      <?=csrf_field()?> <input type="hidden" name="action" value="cart_update">
      <?php foreach($data['items'] as $item): ?>
      <div class="cart-row">
        <img src="<?=e($item['image'])?>" alt="<?=e($item['name'])?>">
        <div class="cart-name"><strong><?=e($item['name'])?></strong><small>In stock</small></div>
        <strong><?=money((float)$item['price'])?></strong>
        <div class="quantity-control"><input name="quantities[<?= (int)$item['id'] ?>]" value="<?= (int)$item['quantity'] ?>" type="number" min="0" max="99"></div>
        <strong><?=money((float)$item['price']*(int)$item['quantity'])?></strong>
      </div>
      <?php endforeach;?>
      <button class="text-button" type="submit">Update Cart</button>
    </form>
    <aside class="summary"><h3>Order Summary</h3><div><span>Subtotal</span><strong><?=money((float)$data['total'])?></strong></div><div><span>Delivery</span><strong><?=$data['total']>=999?'FREE':money(99)?></strong></div><hr><div class="summary-total"><span>Total</span><strong><?=money((float)$data['total']+($data['total']>=999?0:99))?></strong></div><a class="button primary full" href="index.php?page=checkout">Proceed to Checkout</a><a class="text-button center" href="index.php?page=shop">Continue Shopping</a></aside>
  </div>
  <?php endif;?>
</div>
