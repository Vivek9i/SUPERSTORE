<?php
if (!isset($section) || !function_exists("is_admin") || !is_admin()) { http_response_code(403); exit; }
    if (str_starts_with($action, 'admin_') && is_admin()) {
        try {
        if (in_array($action,['admin_product_add','admin_product_edit'],true)) {
            $name = trim($_POST['name'] ?? '');
            $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i','-', $name), '-'));
            $categoryId = (int)($_POST['category_id'] ?? 0);
            $category = db()->prepare('SELECT id FROM categories WHERE id=? AND status="active"');
            $category->execute([$categoryId]);
            $price = is_numeric($_POST['price'] ?? null) ? (float)$_POST['price'] : 0;
            $originalInput = trim((string)($_POST['original_price'] ?? ''));
            $original = $originalInput !== '' && is_numeric($originalInput) ? (float)$originalInput : $price;
            $discount = $original > 0 ? round(100*($original-$price)/$original,2) : 0;
            $stock = is_numeric($_POST['stock'] ?? null) ? (int)$_POST['stock'] : -1;

            if ($action === 'admin_product_edit') {
                $existing = db()->prepare('SELECT image,price,original_price FROM products WHERE id=?');
                $existing->execute([(int)($_POST['product_id'] ?? 0)]);
                $existingProduct = $existing->fetch();
                if (!$existingProduct) throw new RuntimeException('Product not found.');

                // Keep an existing blank/old MRP valid when the sale price is increased.
                if ($originalInput === '') {
                    $original = (float)($existingProduct['original_price'] ?: $existingProduct['price']);
                }
                if ($price > $original) {
                    $original = $price;
                    $discount = 0;
                }
            }

            if (mb_strlen($name) < 2 || mb_strlen($name) > 180 || !$category->fetch() || $price <= 0 || $original <= 0 || $original < $price || $discount < 0 || $discount > 100 || $stock < 0) {
                flash('error', 'Invalid product details. Check category, prices, discount and stock.');
                redirect('index.php?section='.$section);
            }
            $image='';
            if ($action === 'admin_product_edit') { $q=db()->prepare('SELECT image FROM products WHERE id=?'); $q->execute([(int)$_POST['product_id']]); $image=$q->fetchColumn(); if($image===false) throw new RuntimeException('Product not found.'); }
            $upload=$_FILES['product_image']??null;
            if ($upload && $upload['error']!==UPLOAD_ERR_NO_FILE) {
                if($upload['error']!==UPLOAD_ERR_OK || $upload['size']>5*1024*1024) throw new RuntimeException('Upload a valid image up to 5 MB.');
                $info=@getimagesize($upload['tmp_name']); $types=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'];
                if(!$info || !isset($types[$info[2]]) || $info[0]*$info[1]>25000000) throw new RuntimeException('Choose a JPG, PNG or WebP image.');
                $image='uploads/'.bin2hex(random_bytes(16)).'.'.$types[$info[2]];
                if(!move_uploaded_file($upload['tmp_name'],__DIR__.'/../'.$image)) throw new RuntimeException('Image could not be saved.');
            }
            if (!$image) throw new RuntimeException('Please upload a product image.');
            if ($action === 'admin_product_edit') {
                db()->prepare('UPDATE products SET category_id=?,name=?,brand=?,description=?,price=?,original_price=?,discount=?,stock=?,featured=?,image=?,specifications=? WHERE id=?')->execute([$categoryId,$name,$_POST['brand']??'',$_POST['description']??'',$price,$original,$discount,$stock,isset($_POST['featured'])?1:0,$image,$_POST['specifications']??'',(int)$_POST['product_id']]);
                flash('success','Product updated.'); redirect('index.php?section=products');
            }
            $stmt = db()->prepare('INSERT INTO products(category_id,name,slug,brand,description,price,original_price,discount,stock,status,featured,image,specifications) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$categoryId,$name,$slug,$_POST['brand'] ?? '',$_POST['description'] ?? '',$price,$original,$discount,$stock,'active',isset($_POST['featured'])?1:0,$image,$_POST['specifications']??'']);
            audit_admin('product_created', 'Product: ' . $name);
            flash('success', 'Product added successfully.');
        } elseif ($action === 'admin_product_delete') {
            $productId = (int)$_POST['product_id'];
            $product = db()->prepare('SELECT name FROM products WHERE id=?');
            $product->execute([$productId]);
            $row = $product->fetch();
            if (!$row) { flash('error', 'Product not found.'); redirect('index.php?section='.$section); }
            db()->prepare('UPDATE products SET status=IF(status="active","inactive","active") WHERE id=?')->execute([$productId]);
            audit_admin('product_deleted', 'Product: ' . $row['name']);
            flash('success', 'Product availability updated.');
        } elseif ($action === 'admin_category_add') {
            $name = trim($_POST['name'] ?? '');
            $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i','-', $name), '-'));
            if (mb_strlen($name) < 2 || mb_strlen($name) > 100) { flash('error', 'Invalid category name.'); redirect('index.php?section='.$section); }
            db()->prepare('INSERT INTO categories(name,slug,description,status) VALUES(?,?,?,?)')->execute([$name,$slug,$_POST['description'] ?? '','active']);
            audit_admin('category_created', 'Category: ' . $name);
            flash('success', 'Category added.');
        } elseif ($action === 'admin_order_status') {
            $allowedStatuses = ['pending','confirmed','processing','shipped','out_for_delivery','delivered','cancelled','returned'];
            $status = $_POST['order_status'] ?? '';
            $orderId = (int)$_POST['order_id'];
            if (!in_array($status, $allowedStatuses, true) || $orderId < 1) { flash('error', 'Invalid order status.'); redirect('index.php?section='.$section); }
            $pdo=db(); $pdo->beginTransaction();
            $s=$pdo->prepare('SELECT order_status,payment_status FROM orders WHERE id=? FOR UPDATE'); $s->execute([$orderId]); $old=$s->fetch();
            if (!$old) throw new RuntimeException('Order not found.');
            if (in_array($old['order_status'],['cancelled','returned']) && $status!==$old['order_status']) throw new RuntimeException('Closed orders cannot be reopened.');
            if ($old['order_status']==='delivered' && !in_array($status,['delivered','returned'])) throw new RuntimeException('Delivered orders can only be returned.');
            if ($status==='returned' && !in_array($old['order_status'],['delivered','returned'])) throw new RuntimeException('Only delivered orders can be returned.');
            if (in_array($status,['cancelled','returned']) && !in_array($old['order_status'],['cancelled','returned'])) {
                $pdo->prepare('UPDATE products p JOIN order_items i ON i.product_id=p.id SET p.stock=p.stock+i.quantity WHERE i.order_id=?')->execute([$orderId]);
            }
            $pay=$status==='delivered'?'paid':($status==='returned'?'refunded':'pending');
            $pdo->prepare('UPDATE orders SET order_status=?,payment_status=? WHERE id=?')->execute([$status,$pay,$orderId]);
            $pdo->prepare('UPDATE payments SET status=? WHERE order_id=?')->execute([$pay==='paid'?'success':$pay,$orderId]);
            $pdo->commit();
            audit_admin('order_status_updated', 'Order ID: ' . $orderId . ', Status: ' . $status);
            flash('success', 'Order status updated.');
        } elseif ($action === 'admin_customer_status') {
            $status=$_POST['status']??''; if(!in_array($status,['active','blocked','inactive'],true)) throw new RuntimeException('Invalid status.');
            db()->prepare('UPDATE users SET status=? WHERE id=? AND role="customer"')->execute([$status,(int)$_POST['user_id']]); flash('success','Customer updated.');
        } elseif ($action === 'admin_coupon_toggle') {
            db()->prepare('UPDATE coupons SET status=IF(status="active","inactive","active") WHERE id=?')->execute([(int)$_POST['coupon_id']]); flash('success','Coupon updated.');
        } elseif ($action === 'admin_category_edit') {
            $name=trim($_POST['name']??''); if(strlen($name)<2 || strlen($name)>100) throw new RuntimeException('Invalid category name.');
            db()->prepare('UPDATE categories SET name=?,description=? WHERE id=?')->execute([$name,$_POST['description']??'',(int)$_POST['category_id']]); flash('success','Category updated.');
        } elseif ($action === 'admin_coupon_add') {
            $code = strtoupper(trim($_POST['code'] ?? ''));
            $percent = (float)$_POST['discount_percent'];
            $minimum = (float)$_POST['minimum_amount'];
            $maximum = ($_POST['maximum_discount'] ?? '') === '' ? null : (float)$_POST['maximum_discount'];
            $expiry = $_POST['expiry_date'] ?? '';
            if (!preg_match('/^[A-Z0-9]{4,50}$/', $code) || $percent <= 0 || $percent > 100 || $minimum < 0 || ($maximum !== null && $maximum <= 0) || strtotime($expiry) === false || strtotime($expiry) < strtotime('today')) {
                flash('error', 'Invalid coupon details.');
                redirect('index.php?section='.$section);
            }
            db()->prepare('INSERT INTO coupons(code,discount_percent,minimum_amount,maximum_discount,expiry_date,status) VALUES(?,?,?,?,?,?)')->execute([$code,$percent,$minimum,$maximum,$expiry,'active']);
            audit_admin('coupon_created', 'Code: ' . $code);
            flash('success', 'Coupon added.');
        }
        } catch (Throwable $e) { if(db()->inTransaction()) db()->rollBack(); error_log($e->getMessage()); flash('error', $e instanceof PDOException ? 'Unable to save. Check for duplicate names or codes and valid values.' : $e->getMessage()); }
        redirect('index.php?section='.$section);
    }
