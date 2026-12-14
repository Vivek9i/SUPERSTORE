<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function money(float $amount): string {
    return '₹' . number_format($amount, 2, '.', ',');
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e($_SESSION['csrf_token']) . '">';
}

function verify_csrf(): bool {
    return isset($_POST['csrf_token']) && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

function flash(string $key, ?string $value = null): ?string {
    if ($value !== null) {
        $_SESSION['flash'][$key] = $value;
        return null;
    }
    $message = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $message;
}

function cart(): array {
    $items = $_SESSION['cart'] ?? [];
    $total = 0;
    foreach ($items as $item) {
        $total += $item['price'] * $item['quantity'];
    }
    return ['items' => $items, 'count' => array_sum(array_column($items, 'quantity')), 'total' => $total];
}

function is_logged_in(): bool {
    return !empty($_SESSION['user']);
}

function is_admin(): bool {
    return is_logged_in() && ($_SESSION['user']['role'] ?? '') === 'admin';
}

function strong_password(string $password): bool {
    return strlen($password) >= 10
        && preg_match('/[a-z]/', $password)
        && preg_match('/[A-Z]/', $password)
        && preg_match('/\d/', $password)
        && preg_match('/[^A-Za-z0-9]/', $password);
}

function login_allowed(string $email): bool {
    $key = 'login_attempt_' . hash('sha256', strtolower($email));
    $now = time();
    $_SESSION[$key] = array_values(array_filter($_SESSION[$key] ?? [], fn($time) => $time > $now - 900));
    return count($_SESSION[$key]) < 5;
}

function record_login_attempt(string $email): void {
    $key = 'login_attempt_' . hash('sha256', strtolower($email));
    $_SESSION[$key][] = time();
}

function clear_login_attempts(string $email): void {
    unset($_SESSION['login_attempt_' . hash('sha256', strtolower($email))]);
}

function refresh_cart(): array {
    $verified = [];
    $subtotal = 0;
    foreach ($_SESSION['cart'] ?? [] as $id => $item) {
        $stmt = db()->prepare('SELECT id,name,price,image,stock,status FROM products WHERE id=?');
        $stmt->execute([(int)$id]);
        $product = $stmt->fetch();
        if (!$product || $product['status'] !== 'active' || (int)$product['stock'] <= 0) continue;
        $quantity = min((int)$item['quantity'], (int)$product['stock'], 99);
        if ($quantity < 1) continue;
        $verifiedItem = [
            'id' => (int)$product['id'],
            'name' => $product['name'],
            'price' => (float)$product['price'],
            'image' => $product['image'],
            'quantity' => $quantity,
        ];
        $verified[$id] = $verifiedItem;
        $subtotal += $verifiedItem['price'] * $quantity;
    }
    $_SESSION['cart'] = $verified;
    return ['items' => $verified, 'count' => array_sum(array_column($verified, 'quantity')), 'total' => $subtotal];
}

function validate_coupon(string $code, float $subtotal): array {
    if ($code === '') return ['valid' => true, 'discount' => 0];
    $stmt = db()->prepare('SELECT * FROM coupons WHERE code=? AND status="active"');
    $stmt->execute([strtoupper($code)]);
    $coupon = $stmt->fetch();
    if (!$coupon) return ['valid' => false, 'discount' => 0, 'message' => 'Coupon code is invalid.'];
    if (!empty($coupon['expiry_date']) && strtotime($coupon['expiry_date'] . ' 23:59:59') < time()) {
        return ['valid' => false, 'discount' => 0, 'message' => 'This coupon has expired.'];
    }
    $percent = (float)$coupon['discount_percent'];
    $minimum = (float)$coupon['minimum_amount'];
    if ($percent <= 0 || $percent > 100) return ['valid' => false, 'discount' => 0, 'message' => 'This coupon is unavailable.'];
    if ($subtotal < $minimum) return ['valid' => false, 'discount' => 0, 'message' => 'Minimum order amount is ' . money($minimum) . '.'];
    $discount = $subtotal * $percent / 100;
    if (!is_null($coupon['maximum_discount'])) $discount = min($discount, (float)$coupon['maximum_discount']);
    return ['valid' => true, 'discount' => round($discount, 2)];
}

function audit_admin(string $action, string $details = ''): void {
    if (!is_admin()) return;
    db()->prepare('INSERT INTO admin_audit_logs(user_id,action,details,ip_address,created_at) VALUES(?,?,?,?,NOW())')
        ->execute([$_SESSION['user']['id'], $action, $details, $_SERVER['REMOTE_ADDR'] ?? '']);
}
