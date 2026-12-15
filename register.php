<?php
require 'config.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
  chk(); $d=array_map('trim',$_POST); $err='';
  if(!preg_match('/^\d{6}$/',$d['pin'])) $err='PIN must be exactly 6 digits.';
  elseif(strlen($d['password'])<6) $err='Password must be at least 6 characters.';
  elseif(!filter_var($d['email'],FILTER_VALIDATE_EMAIL)) $err='Enter a valid email address.';
  if(!$err) try{
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO customer(name,phone,email,address,username,password,pin_hash) VALUES(?,?,?,?,?,?,?)")
      ->execute([$d['name'],$d['phone'],$d['email'],$d['address'],$d['username'],password_hash($d['password'],PASSWORD_DEFAULT),password_hash($d['pin'],PASSWORD_DEFAULT)]);
    $q=$pdo->prepare("SELECT id_customer FROM customer WHERE username=?"); $q->execute([$d['username']]); $cid=(int)$q->fetchColumn();   // look the new customer up by username
    if(!$cid) throw new PDOException('Could not find the new customer row.');
    $pdo->prepare("INSERT INTO account(account_no,id_customer) VALUES(?,?)")->execute([newAccountNo($pdo),$cid]);
    $pdo->commit(); flash('Registration complete. Log in to continue.'); go('index.php');
  }catch(PDOException $x){ if($pdo->inTransaction()) $pdo->rollBack(); $err=(($x->errorInfo[1] ?? 0)==1062)?'That username, phone or email is already registered.':'Registration failed: '.$x->getMessage(); }
  flash($err,false); go('register.php');
}
head('Register'); ?>
<div class="hero"><span class="logo">B</span><h1>Create account</h1></div>
<form method="post" class="glass pad"><input type="hidden" name="t" value="<?=csrf()?>">
<label>Full name<input name="name" required></label><label>Phone<input name="phone" inputmode="tel" required></label>
<label>Email<input type="email" name="email" required></label><label>Address<input name="address"></label>
<label>Username<input name="username" required></label><label>Password<input type="password" name="password" required></label>
<label>6-digit transaction PIN<input type="password" name="pin" inputmode="numeric" maxlength="6" pattern="\d{6}" required></label>
<button class="btn">Register</button><p class="muted center">Already registered? <a href="index.php">Log in</a></p></form>
<?php foot();