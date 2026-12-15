<?php
require 'config.php';
if(!$pdo->query("SELECT 1 FROM customer WHERE role='admin' LIMIT 1")->fetch())   // first run: default admin
  $pdo->prepare("INSERT INTO customer(name,phone,email,username,password,role) VALUES('Bank Owner','0000000000','admin@bfs.local','admin',?, 'admin')")->execute([password_hash('Admin@123',PASSWORD_DEFAULT)]);
if(user()) go(isAdmin()?'admin/index.php':'dashboard.php');
if($_SERVER['REQUEST_METHOD']==='POST'){
  chk(); $u=trim($_POST['username']);
  $s=$pdo->prepare("SELECT * FROM customer WHERE username=? OR phone=?"); $s->execute([$u,$u]); $c=$s->fetch();
  if($c && password_verify($_POST['password'],$c['password'])){
    if($c['status']!=='active') flash('This profile is suspended. Please contact the bank.',false);
    else { session_regenerate_id(true); $_SESSION['u']=['id'=>$c['id_customer'],'name'=>$c['name'],'role'=>$c['role']];
      $pdo->prepare("UPDATE customer SET last_login=NOW() WHERE id_customer=?")->execute([$c['id_customer']]); go($c['role']==='admin'?'admin/index.php':'dashboard.php'); }
  } else flash('Username/phone or password is incorrect.',false);
  go('index.php');
}
head('Log in'); ?>
<div class="hero"><span class="logo">B</span><h1>BFS Pay</h1><p>Bank, transfer and borrow in one place.</p></div>
<form method="post" class="glass pad"><input type="hidden" name="t" value="<?=csrf()?>">
<label>Username or phone<input name="username" required autofocus></label>
<label>Password<input type="password" name="password" required></label>
<button class="btn">Log in</button><p class="muted center">New here? <a href="register.php">Create an account</a></p></form>
<?php foot();
