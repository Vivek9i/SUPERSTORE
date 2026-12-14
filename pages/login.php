<?php $title='Login - SUPERSTORE'; if(is_logged_in()) redirect('index.php?page=account'); $error=flash('error'); $success=flash('success'); ?>
<div class="auth-wrap"><div class="auth-card">
  <a class="brand" href="index.php?page=home"><span class="brand-mark">S</span><span>SUPERSTORE</span></a>
  <h1>Welcome back</h1><p>Sign in to manage your orders and wishlist.</p>
  <?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;if($success):?><div class="alert success"><?=e($success)?></div><?php endif;?>
  <form method="post"><?=csrf_field()?> <input type="hidden" name="action" value="login">
    <label>Email Address<input type="email" name="email" required placeholder="you@example.com"></label>
    <label>Password<input type="password" name="password" required placeholder="Enter your password"></label>
    
    <button class="button primary full" type="submit">Login</button>
  </form><p class="auth-switch">New customer? <a href="index.php?page=register">Create an account</a></p>
</div></div>
