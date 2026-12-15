<?php
require 'config.php'; need('customer'); $uid=user()['id'];
$s=$pdo->prepare("SELECT * FROM customer WHERE id_customer=?"); $s->execute([$uid]); $c=$s->fetch();
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    $a=$_POST['act'];
    if($a==='info'){ $d=array_map('trim',$_POST); if(!filter_var($d['email'],FILTER_VALIDATE_EMAIL)) throw new Exception('Enter a valid email address.');
      $pdo->prepare("UPDATE customer SET name=?,email=?,phone=?,address=? WHERE id_customer=?")->execute([$d['name'],$d['email'],$d['phone'],$d['address'],$uid]); $_SESSION['u']['name']=$d['name']; flash('Profile updated.'); }
    if($a==='password'){ if(!password_verify($_POST['old'],$c['password'])) throw new Exception('Current password is incorrect.'); if(strlen($_POST['new'])<6) throw new Exception('New password must be at least 6 characters.');
      $pdo->prepare("UPDATE customer SET password=? WHERE id_customer=?")->execute([password_hash($_POST['new'],PASSWORD_DEFAULT),$uid]); flash('Password changed.'); }
    if($a==='pin'){ if(!verifyPin($pdo,$_POST['old'])) throw new Exception('Current PIN is incorrect.'); if(!preg_match('/^\d{6}$/',$_POST['new'])) throw new Exception('PIN must be exactly 6 digits.');
      $pdo->prepare("UPDATE customer SET pin_hash=? WHERE id_customer=?")->execute([password_hash($_POST['new'],PASSWORD_DEFAULT),$uid]); flash('PIN changed.'); }
  }catch(Exception $x){ flash($x->getMessage(),false); }catch(PDOException $x){ flash('That phone or email is already used.',false); }
  go('profile.php');
}
$n=fn($q)=>$pdo->query(str_replace('?',$uid,$q))->fetchColumn(); ?>
<?php head('My'); ?><h1>My</h1>
<div class="glass pad prof"><span class="av big"><?=e(strtoupper(substr($c['name'],0,1)))?></span><div><b><?=e($c['name'])?></b><small>@<?=e($c['username'])?> · since <?=date('M Y',strtotime($c['created_at']))?></small></div></div>
<div class="sum3"><div class="glass"><b><?=$n("SELECT COUNT(*) FROM account WHERE id_customer=?")?></b><small>Accounts</small></div><div class="glass"><b><?=$n("SELECT COUNT(*) FROM loan WHERE id_customer=?")?></b><small>Loans</small></div>
<div class="glass"><b><?=$n("SELECT COUNT(*) FROM txn t LEFT JOIN account f ON f.id_account=t.from_account LEFT JOIN account r ON r.id_account=t.to_account WHERE f.id_customer=? OR r.id_customer=?")?></b><small>Transactions</small></div></div>
<details class="glass pad"><summary>Personal information</summary><form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="info">
<label>Name<input name="name" value="<?=e($c['name'])?>" required></label><label>Phone<input name="phone" value="<?=e($c['phone'])?>" required></label><label>Email<input name="email" value="<?=e($c['email'])?>" required></label><label>Address<input name="address" value="<?=e($c['address'])?>"></label><button class="btn">Save changes</button></form></details>
<details class="glass pad" id="security"><summary>Privacy &amp; Security</summary>
<form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="password"><h3>Change password</h3><label>Current password<input type="password" name="old" required></label><label>New password<input type="password" name="new" required></label><button class="btn">Change password</button></form>
<form method="post"><input type="hidden" name="t" value="<?=csrf()?>"><input type="hidden" name="act" value="pin"><h3>Change PIN</h3><label>Current PIN<input type="password" name="old" inputmode="numeric" maxlength="6" required></label><label>New PIN (6 digits)<input type="password" name="new" inputmode="numeric" maxlength="6" required></label><button class="btn">Change PIN</button></form></details>
<a class="btn ghost" href="logout.php">Log out</a><?php foot('my');
