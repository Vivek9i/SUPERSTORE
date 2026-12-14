<?php
require_once __DIR__ . '/includes/helpers.php';

if (!empty($_SESSION['user'])) {
    $s=db()->prepare('SELECT status,role FROM users WHERE id=?'); $s->execute([$_SESSION['user']['id']]); $u=$s->fetch();
    if (!$u || $u['status'] !== 'active' || $u['role'] !== 'customer') unset($_SESSION['user']); else $_SESSION['user']['role']=$u['role'];
}
$page = $_GET['page'] ?? 'home';
if ($page === 'admin') redirect('admin/');
$allowed = ['home','shop','product','cart','wishlist','login','register','account','checkout','contact','about','offers'];
if (!in_array($page, $allowed, true)) $page = 'home';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!verify_csrf()) {
        flash('error', 'Invalid or expired form. Please try again.');
        redirect('index.php?page=' . $page . ($page==='product' ? '&id='.(int)($_GET['id']??0) : ''));
    }

    if ($action === 'cart_add') {
        $id = (int)$_POST['product_id'];
        if (isset($_POST['buy_now']) && !is_logged_in()) { $_SESSION['pending_buy']=['id'=>$id,'quantity'=>max(1,min(99,(int)($_POST['quantity']??1)))]; redirect('index.php?page=product&id='.$id.'&auth=1'); }
        $stmt = db()->prepare('SELECT id,name,price,image,stock FROM products WHERE id=? AND status="active"');
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        if ($product) {
            $quantity = max(1, (int)($_POST['quantity'] ?? 1));
            $existing = (int)($_SESSION['cart'][$id]['quantity'] ?? 0);
            $newQuantity = min($existing + $quantity, (int)$product['stock'], 99);
            if ((int)$product['stock'] < 1) {
                flash('error', 'This product is currently out of stock.');
            } elseif ($existing + $quantity > (int)$product['stock']) {
                flash('error', 'Only ' . (int)$product['stock'] . ' units are available.');
            } else {
                $_SESSION['cart'][$id] = ['id'=>$product['id'],'name'=>$product['name'],'price'=>(float)$product['price'],'image'=>$product['image'],'quantity'=>$newQuantity];
                flash('success', 'Product added to your cart.');
            }
        }
        redirect('index.php?page=' . ((isset($_POST['buy_now']) && $product && (int)$product['stock'] >= $existing + $quantity) ? 'checkout' : (($page === 'product') ? 'cart' : $page)));
    }

    if ($action === 'cart_update') {
        foreach ($_POST['quantities'] ?? [] as $id => $quantity) {
            $id = (int)$id;
            $quantity = (int)$quantity;
            if (isset($_SESSION['cart'][$id])) {
                if ($quantity <= 0) unset($_SESSION['cart'][$id]);
                else $_SESSION['cart'][$id]['quantity'] = min(99, $quantity);
            }
        }
        refresh_cart(); flash('success', 'Cart updated to available stock.');
        redirect('index.php?page=cart');
    }

    if ($action === 'wishlist_toggle') {
        $id = (int)$_POST['product_id'];
        $stmt = db()->prepare('SELECT id FROM products WHERE id=? AND status="active"');
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            flash('error', 'Invalid product.');
            redirect('index.php?page=' . $page . ($page==='product' ? '&id='.(int)($_GET['id']??0) : ''));
        }
        if ($_POST['remove'] ?? '') unset($_SESSION['wishlist'][$id]);
        else $_SESSION['wishlist'][$id] = true;
        flash('success', !empty($_SESSION['wishlist'][$id]) ? 'Saved to wishlist.' : 'Removed from wishlist.');
        redirect('index.php?page=' . $page . ($page==='product' ? '&id='.(int)($_GET['id']??0) : ''));
    }

    if ($action === 'register') {
        $name = trim($_POST['full_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $mobile = preg_replace('/[^0-9]/', '', trim($_POST['mobile'] ?? ''));
        $pincode = preg_replace('/[^0-9]/', '', trim($_POST['pincode'] ?? ''));
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[0-9]{10,15}$/', $mobile) || !preg_match('/^[0-9]{5,10}$/', $pincode) || !strong_password($password)) {
            flash('error', 'Enter valid details. Password must have 10+ characters with upper/lowercase, number and symbol.');
        } else {
            try {
                $stmt = db()->prepare('INSERT INTO users(full_name,email,mobile,password,address,city,state,pincode) VALUES(?,?,?,?,?,?,?,?)');
                $stmt->execute([$name,$email,trim($_POST['mobile'] ?? ''),password_hash($password,PASSWORD_DEFAULT),trim($_POST['address'] ?? ''),trim($_POST['city'] ?? ''),trim($_POST['state'] ?? ''),trim($_POST['pincode'] ?? '')]);
                flash('success', 'Account created. Please login.');
                redirect('index.php?page=login');
            } catch (PDOException $e) {
                flash('error', 'That email is already registered.');
            }
        }
        redirect('index.php?page=register');
    }

    if ($action === 'login') {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (!login_allowed($email)) {
            flash('error', 'Too many login attempts. Please wait 15 minutes and try again.');
            redirect('index.php?page=login');
        }
        $stmt = db()->prepare('SELECT * FROM users WHERE email=?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && $user['role']==='customer' && password_verify($_POST['password'] ?? '', $user['password'])) {
            if ($user['status'] !== 'active') {
                flash('error', 'This account is inactive or blocked.');
                redirect('index.php?page=login');
            }
            clear_login_attempts($email);
            session_regenerate_id(true);
            $_SESSION['user'] = ['id'=>$user['id'],'name'=>$user['full_name'],'email'=>$user['email'],'role'=>$user['role']];
            if (isset($_SESSION['pending_buy'])) { $pending=$_SESSION['pending_buy']; unset($_SESSION['pending_buy']); $q=db()->prepare('SELECT id,name,price,image,stock FROM products WHERE id=? AND status="active"'); $q->execute([$pending['id']]); $item=$q->fetch(); if($item && $item['stock'] >= $pending['quantity']) { $item['quantity']=$pending['quantity']; $_SESSION['cart'][$item['id']]=$item; redirect('index.php?page=checkout'); } flash('error','Product is no longer available in the selected quantity.'); redirect('index.php?page=cart'); } redirect('index.php?page=account');
        }
        record_login_attempt($email);
        flash('error', 'Invalid email or password.');
        redirect('index.php?page=login');
    }

    if ($action === 'logout') {
        unset($_SESSION['user'], $_SESSION['pending_buy']);
        redirect('index.php?page=home');
    }

    if ($action === 'checkout') {
        if (!is_logged_in()) redirect('index.php?page=login');
        $cartData = refresh_cart();
        if (!$cartData['items']) redirect('index.php?page=cart');
        $name = trim($_POST['customer_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $mobile = trim($_POST['mobile'] ?? '');
        $address = trim($_POST['house'] ?? '') . ', ' . trim($_POST['street'] ?? '') . ', ' . trim($_POST['city'] ?? '') . ', ' . trim($_POST['state'] ?? '') . ' - ' . trim($_POST['pincode'] ?? '');
        $payment = 'COD';
        if (mb_strlen($name) < 2 || !preg_match('/^[0-9]{10,15}$/', preg_replace('/[^0-9]/', '', $mobile)) || !preg_match('/^[0-9]{5,10}$/', preg_replace('/[^0-9]/', '', trim($_POST['pincode'] ?? ''))) || !trim($_POST['house'] ?? '') || (!empty($email) && !filter_var($email,FILTER_VALIDATE_EMAIL)) || !trim($_POST['street'] ?? '') || !trim($_POST['city'] ?? '') || !trim($_POST['state'] ?? '')) {
            flash('error', 'Please provide valid delivery details and select a valid payment method.');
            redirect('index.php?page=checkout');
        }
        $subtotal = $cartData['total'];
        $coupon = strtoupper(trim($_POST['coupon'] ?? ''));
        $couponResult = validate_coupon($coupon, $subtotal);
        if (!$couponResult['valid']) {
            flash('error', $couponResult['message']);
            redirect('index.php?page=checkout');
        }
        $discount = $couponResult['discount'];
        $delivery = $subtotal >= 999 ? 0 : 99;
        $total = $subtotal - $discount + $delivery;
        $number = 'SS' . date('YmdHis') . random_int(100,999);
        $pdo = db();
        try {
            $pdo->beginTransaction();
            foreach ($cartData['items'] as $item) {
                $lockStmt = $pdo->prepare('SELECT stock,price,name,status FROM products WHERE id=? FOR UPDATE');
                $lockStmt->execute([$item['id']]);
                $product = $lockStmt->fetch();
                if (!$product || $product['status'] !== 'active' || (int)$product['stock'] < $item['quantity']) {
                    throw new RuntimeException('A product became unavailable. Please update your cart.');
                }
                if ((float)$product['price'] !== $item['price']) {
                    throw new RuntimeException('A product price changed. Please review your cart.');
                }
            }
            $stmt = $pdo->prepare('INSERT INTO orders(order_number,user_id,customer_name,email,mobile,shipping_address,subtotal,discount,delivery_charge,total_amount,payment_method,payment_status,order_status) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)');
            $stmt->execute([$number,$_SESSION['user']['id'] ?? null,$name,$email,$mobile,$address,$subtotal,$discount,$delivery,$total,$payment,'pending','pending']);
            $orderId = $pdo->lastInsertId();
            $itemStmt = $pdo->prepare('INSERT INTO order_items(order_id,product_id,product_name,price,quantity) VALUES(?,?,?,?,?)');
            $stockStmt = $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');
            foreach ($cartData['items'] as $item) {
                $itemStmt->execute([$orderId,$item['id'],$item['name'],$item['price'],$item['quantity']]);
                $stockStmt->execute([$item['quantity'],$item['id'],$item['quantity']]);
                if ($stockStmt->rowCount() !== 1) throw new RuntimeException('Stock changed while placing the order.');
            }
            $paymentStmt = $pdo->prepare('INSERT INTO payments(order_id,method,transaction_id,amount,status) VALUES(?,?,?,?,?)');
            $paymentStmt->execute([$orderId,$payment,null,$total,'pending']);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log($e->getMessage()); flash('error', $e instanceof RuntimeException && !($e instanceof PDOException) ? $e->getMessage() : 'Unable to place order. Please try again.');
            redirect('index.php?page=checkout');
        }
        $_SESSION['cart'] = [];
        $_SESSION['last_order'] = $number;
        flash('success', 'Order placed successfully! Your order ID is ' . $number);
        redirect('index.php?page=account');
    }

    if ($action === 'contact') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($subject) < 3 || mb_strlen($subject) > 180 || mb_strlen($message) < 10 || mb_strlen($message) > 5000) {
            flash('error', 'Please enter valid contact details and a message between 10 and 5000 characters.');
            redirect('index.php?page=contact');
        }
        $key = 'contact_rate_' . ($_SERVER['REMOTE_ADDR'] ?? 'local');
        $_SESSION[$key] = ($_SESSION[$key] ?? 0) + 1;
        if ($_SESSION[$key] > 5) {
            flash('error', 'Too many messages submitted. Please try again later.');
            redirect('index.php?page=contact');
        }
        $stmt = db()->prepare('INSERT INTO contact_messages(name,email,mobile,subject,message) VALUES(?,?,?,?,?)');
        $stmt->execute([$name,$email,trim($_POST['mobile'] ?? ''),$subject,$message]);
        flash('success', 'Thank you! Your message has been sent.');
        redirect('index.php?page=contact');
    }


}

if ($page==='login' && is_logged_in()) redirect('index.php?page=account');
if (in_array($page,['account','checkout']) && !is_logged_in()) redirect('index.php?page=login');
if (in_array($page,['cart','checkout'])) refresh_cart();
if ($page==='checkout' && !cart()['items']) redirect('index.php?page=cart');
$title = ucfirst($page).' - SUPERSTORE';
$file = __DIR__ . '/pages/' . $page . '.php';
if (!file_exists($file)) $file = __DIR__ . '/pages/home.php';
require __DIR__ . '/includes/header.php';
include $file;
require __DIR__ . '/includes/footer.php';
