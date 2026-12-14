<?php
$title = 'Shop - SUPERSTORE';
$where = ['p.status="active"'];
$params = [];
if (!empty($_GET['category'])) {
  $where[] = 'c.slug=?'; $params[] = $_GET['category'];
}
if (!empty($_GET['q'])) {
  $where[] = '(p.name LIKE ? OR p.brand LIKE ? OR c.name LIKE ?)';
  $term = '%' . $_GET['q'] . '%'; $params[]=$term; $params[]=$term; $params[]=$term;
}
if (!empty($_GET['featured'])) $where[] = 'p.featured=1';
$order = 'p.created_at DESC';
if (($_GET['sort'] ?? '') === 'popular') $order = 'p.trending DESC,p.rating DESC';
if (($_GET['sort'] ?? '') === 'low') $order = 'p.price ASC';
if (($_GET['sort'] ?? '') === 'high') $order = 'p.price DESC';
if (($_GET['sort'] ?? '') === 'rating') $order = 'p.rating DESC';
$sql = 'SELECT p.*,c.slug category_slug,c.name category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $order;
$stmt=db()->prepare($sql); $stmt->execute($params); $products=$stmt->fetchAll();
$categories=db()->query('SELECT * FROM categories WHERE status="active"')->fetchAll();
?>
<div class="container section shop-layout">
  <aside class="filters">
    <h3>Categories</h3>
    <a class="<?= empty($_GET['category'])?'selected':'' ?>" href="index.php?page=shop">All Categories</a>
    <?php foreach($categories as $category): ?>
      <a class="<?= ($_GET['category']??'')==$category['slug']?'selected':'' ?>" href="index.php?page=shop&category=<?= e($category['slug']) ?>"><?= e($category['name']) ?></a>
    <?php endforeach; ?>
  </aside>
  <div>
    <div class="shop-toolbar"><div><span class="eyebrow">COLLECTION</span><h1><?= e(!empty($_GET['q']) ? 'Search: '.$_GET['q'] : 'All Products') ?></h1></div>
      <form><input type="hidden" name="page" value="shop"><?php foreach(["q","category","featured"] as $k): if(isset($_GET[$k])): ?><input type="hidden" name="<?=e($k)?>" value="<?=e($_GET[$k])?>"><?php endif; endforeach; ?><select name="sort" onchange="this.form.submit()"><option value="">Sort: Newest</option><option value="low" <?= ($_GET['sort']??'')==='low'?'selected':'' ?>>Price: Low to High</option><option value="high" <?= ($_GET['sort']??'')==='high'?'selected':'' ?>>Price: High to Low</option><option value="rating" <?= ($_GET['sort']??'')==='rating'?'selected':'' ?>>Highest Rated</option></select></form>
    </div>
    <?php if(!$products): ?><div class="empty-state"><h2>No products found</h2><p>Try a different search or category.</p><a class="button primary" href="index.php?page=shop">Browse all products</a></div>
    <?php else: ?><div class="product-grid shop-grid"><?php foreach($products as $product) include __DIR__.'/../includes/product_card.php'; ?></div><?php endif; ?>
  </div>
</div>
