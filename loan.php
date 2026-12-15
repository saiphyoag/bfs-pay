<?php
require 'config.php'; need('customer'); $uid=user()['id']; $id=(int)($_GET['id'] ?? 0);
$s=$pdo->prepare("SELECT l.*,p.name pname,a.account_no FROM loan l JOIN loan_product p ON p.id_product=l.id_product JOIN account a ON a.id_account=l.id_account WHERE l.id_loan=? AND l.id_customer=?"); $s->execute([$id,$uid]); $l=$s->fetch();
if(!$l){ flash('Loan not found.',false); go('loans.php'); }
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    if(!verifyPin($pdo,$_POST['pin'] ?? '')) throw new Exception('Incorrect PIN.');
    $pdo->beginTransaction();
    $q=$pdo->prepare("SELECT * FROM loan WHERE id_loan=? AND status='active' FOR UPDATE"); $q->execute([$id]); if(!$q->fetch()) throw new Exception('This loan is not active.');
    $q=$pdo->prepare("SELECT * FROM loan_schedule WHERE id_loan=? AND status='pending' ORDER BY no LIMIT 1 FOR UPDATE"); $q->execute([$id]); $r=$q->fetch(); if(!$r) throw new Exception('Nothing left to pay.');
    $acc=null; foreach(myAccounts($pdo) as $a) if($a['id_account']==(int)$_POST['acc']) $acc=$a; if(!$acc) throw new Exception('Choose one of your accounts.');
    $ref=moveMoney($pdo,'loan_repayment',$acc['id_account'],null,$r['total'],"Loan #$id installment {$r['no']}");
    $pdo->prepare("UPDATE loan_schedule SET status='paid',paid_at=NOW() WHERE id_sched=?")->execute([$r['id_sched']]);
    $c=$pdo->prepare("SELECT COUNT(*) FROM loan_schedule WHERE id_loan=? AND status='pending'"); $c->execute([$id]);
    if(!$c->fetchColumn()) $pdo->prepare("UPDATE loan SET status='paid' WHERE id_loan=?")->execute([$id]);
    $pdo->commit(); go('receipt.php?ref='.$ref);
  }catch(Exception $x){ if($pdo->inTransaction()) $pdo->rollBack(); flash($x->getMessage(),false); go('loan.php?id='.$id); }
}
$sc=$pdo->prepare("SELECT * FROM loan_schedule WHERE id_loan=? ORDER BY no"); $sc->execute([$id]); $sched=$sc->fetchAll();
$next=null; foreach($sched as $r) if($r['status']==='pending'){ $next=$r; break; }
$m=emi($l['amount'],$l['interest_rate'],$l['term']);
$steps=[['Applied',true,dt($l['applied_at'])],['Reviewed',in_array($l['status'],['approved','rejected','active','paid']),$l['decided_at']?dt($l['decided_at']):'In review'],
 [$l['status']==='rejected'?'Rejected':'Approved',in_array($l['status'],['approved','active','paid']),$l['remarks'] ?: ''],
 ['Disbursed',in_array($l['status'],['active','paid']),$l['disbursed_at']?dt($l['disbursed_at']):'Waiting'],['Repaid',$l['status']==='paid','']];
head('Loan #'.$id); ?><div class="between"><h1><?=e($l['pname'])?> #<?=$id?></h1><?=chip($l['status'])?></div>
<div class="glass pad"><dl class="kv"><dt>Amount</dt><dd><b><?=ks($l['amount'])?></b></dd><dt>Interest</dt><dd><?=$l['interest_rate']?>% per year (reducing balance)</dd><dt>Term</dt><dd><?=$l['term']?> months</dd>
<dt>Installment</dt><dd><b><?=ks($m)?></b> / month</dd><dt>Disbursed to</dt><dd><?=e($l['account_no'])?></dd><dt>Purpose</dt><dd><?=e($l['purpose'])?></dd></dl></div>
<div class="glass pad"><h2>Progress</h2><ol class="steps"><?php foreach($steps as $st) if(!($l['status']==='rejected' && $st[0]==='Disbursed') && !($l['status']==='rejected' && $st[0]==='Repaid'))
  echo '<li class="'.($st[1]?'done':'').'"><b>'.$st[0].'</b><small>'.e($st[2]).'</small></li>'; ?></ol></div>
<?php if($next && $l['status']==='active'): $od=$next['due_date']<date('Y-m-d'); ?>
<form method="post" class="glass pad"><input type="hidden" name="t" value="<?=csrf()?>"><h2>Pay installment #<?=$next['no']?></h2>
<p><?=ks($next['total'])?> · due <?=date('d M Y',strtotime($next['due_date']))?> <?=$od?chip('overdue'):''?></p>
<label>Pay from<select name="acc"><?php foreach(myAccounts($pdo) as $a) if($a['status']==='active') echo '<option value="'.$a['id_account'].'">'.e($a['account_no']).' — '.ks($a['balance']).'</option>'; ?></select></label>
<label>PIN<input type="password" name="pin" inputmode="numeric" maxlength="6" required></label><button class="btn">Pay <?=ks($next['total'])?></button></form><?php endif;
if($sched){ echo '<h2>Repayment schedule</h2>'; schedTable($sched); } foot('loans');
