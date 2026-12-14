<?php
session_name('SUPERSTORE_ADMIN');
require_once __DIR__.'/../includes/helpers.php';
$section=$_GET['section']??'overview';
if(!in_array($section,['overview','products','categories','orders','customers','coupons','messages'],true)) $section='overview';
if(is_admin()){ $q=db()->prepare('SELECT id FROM users WHERE id=? AND role="admin" AND status="active"'); $q->execute([$_SESSION['user']['id']]); if(!$q->fetch()) unset($_SESSION['user']); }
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!verify_csrf()){flash('error','Invalid form. Try again.');redirect('index.php?section='.$section);}
 $action=$_POST['action']??'';
 if($action==='logout'){unset($_SESSION['user']);session_regenerate_id(true);redirect('index.php');}
 if($action==='login'){
 $email=strtolower(trim($_POST['email']??''));
 if(login_allowed($email)){ $q=db()->prepare('SELECT * FROM users WHERE email=? AND role="admin" AND status="active"');$q->execute([$email]);$u=$q->fetch();if($u && password_verify($_POST['password']??'',$u['password'])){clear_login_attempts($email);session_regenerate_id(true);$_SESSION['user']=['id'=>$u['id'],'name'=>$u['full_name'],'role'=>'admin'];redirect('index.php');}record_login_attempt($email); }
 flash('error','Invalid admin credentials or too many attempts.');redirect('index.php');
 }
 if(!is_admin()){http_response_code(403);exit('Admin login required.');}
 require __DIR__.'/actions.php';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>SUPERSTORE | Administration</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="admin.css"></head><body class="admin-body">
<?php if(is_admin()): require __DIR__.'/panel.php'; else: ?><div class="auth-wrap"><div class="auth-card"><span class="brand"><span class="brand-mark">S</span> SUPERSTORE ADMIN</span><h1>Administrator login</h1><p>Restricted to authorized administrators.</p><?php if($error=flash('error')): ?><div class="alert error"><?=e($error)?></div><?php endif;?><form method="post"><?=csrf_field()?><input type="hidden" name="action" value="login"><label>Email<input type="email" name="email" required></label><label>Password<input type="password" name="password" required></label><button class="button primary full">Sign in</button></form><p><a href="../index.php">Back to store</a></p></div></div><?php endif; ?>
<script>function previewImage(input){if(input.files[0])document.getElementById('image-preview').src=URL.createObjectURL(input.files[0]);} document.querySelectorAll('.admin-sidebar nav a').forEach(a=>{if(a.href===location.href || (!location.search && a.href.endsWith('section=overview')))a.classList.add('active')});</script></body></html>
