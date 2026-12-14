<?php $title='Create Account - SUPERSTORE'; $error=flash('error'); ?>
<div class="auth-wrap wide"><div class="auth-card">
  <a class="brand" href="index.php?page=home"><span class="brand-mark">S</span><span>SUPERSTORE</span></a>
  <h1>Create your account</h1><p>Join SUPERSTORE for a better shopping experience.</p>
  <?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
  <form method="post"><?=csrf_field()?> <input type="hidden" name="action" value="register">
    <div class="form-grid"><label>Full Name<input name="full_name" minlength="2" maxlength="100" required></label><label>Email Address<input type="email" name="email" maxlength="150" required></label><label>Mobile Number<input name="mobile" pattern="[0-9]{10,15}" required></label><label>Password<input type="password" name="password" minlength="10" required><small>10+ characters, uppercase, lowercase, number and symbol</small></label><label>Address<input name="address" maxlength="500"></label><label>City<input name="city" maxlength="100"></label><label>State<input name="state" maxlength="100"></label><label>Pincode<input name="pincode" pattern="[0-9]{5,10}" required></label></div>
    <button class="button primary full" type="submit">Create Account</button>
  </form><p class="auth-switch">Already have an account? <a href="index.php?page=login">Login</a></p>
</div></div>
