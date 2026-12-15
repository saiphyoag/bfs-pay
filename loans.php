<?php
require 'config.php'; need('customer'); $uid=user()['id'];
$prods=$pdo->query("SELECT * FROM loan_product WHERE active=1 ORDER BY id_product")->fetchAll();
$accs=array_values(array_filter(myAccounts($pdo),fn($a)=>$a['status']==='active'));
if($_SERVER['REQUEST_METHOD']==='POST'){
  try{
    $pr=null; foreach($prods as $x) if($x['id_product']==(int)$_POST['product']) $pr=$x; if(!$pr) throw new Exception('Choose a loan type.');
    $am=round((float)$_POST['amount']); $tm=(int)$_POST['term']; $inc=round((float)$_POST['income']);
    $acc=null; foreach($accs as $a) if($a['id_account']==(int)$_POST['acct']) $acc=$a; if(!$acc) throw new Exception('Choose an active account for disbursement.');
    if($am<$pr['min_amount']||$am>$pr['max_amount']) throw new Exception('Amount must be between '.ks($pr['min_amount']).' and '.ks($pr['max_amount']).'.');
    if($tm<1||$tm>$pr['max_term']) throw new Exception('Term must be 1 to '.$pr['max_term'].' months.');
    if($inc<=0) throw new Exception('Enter your monthly income.');
    $c=$pdo->prepare("SELECT COUNT(*) FROM loan WHERE id_customer=? AND status IN ('pending','approved','active')"); $c->execute([$uid]);
    if($c->fetchColumn()>=3) throw new Exception('You already have 3 open loans. Repay or wait for a decision first.');
    $pdo->prepare("INSERT INTO loan(id_customer,id_product,id_account,amount,interest_rate,term,purpose,monthly_income) VALUES(?,?,?,?,?,?,?,?)")
      ->execute([$uid,$pr['id_product'],$acc['id_account'],$am,$pr['interest_rate'],$tm,trim($_POST['purpose']),$inc]);
    flash('Application submitted. The bank will review it shortly.'); go('loan.php?id='.$pdo->lastInsertId());
  }catch(Exception $x){ flash($x->getMessage(),false); go('loans.php?apply=1'); }
}
head('Loans');
if(isset($_GET['apply'])): ?><h1>Apply for a loan</h1>
<form method="post" class="glass pad"><input type="hidden" name="t" value="<?=csrf()?>">
<label>Loan type<select name="product" id="pr" onchange="calc()"><?php foreach($prods as $x) echo '<option value="'.$x['id_product'].'" data-rate="'.$x['interest_rate'].'" data-min="'.$x['min_amount'].'" data-max="'.$x['max_amount'].'" data-term="'.$x['max_term'].'">'.e($x['name']).' — '.$x['interest_rate'].'% p.a.</option>'; ?></select></label>
<label>Amount (Ks)<input type="number" name="amount" id="am" min="1" step="1" required oninput="calc()"></label>
<label>Term (months)<input type="number" name="term" id="tm" min="1" required oninput="calc()"></label>
<label>Monthly income (Ks)<input type="number" name="income" id="inc" min="1" required oninput="calc()"></label>
<label>Disburse to<select name="acct"><?php foreach($accs as $a) echo '<option value="'.$a['id_account'].'">'.e($a['account_no']).'</option>'; ?></select></label>
<label>Purpose<input name="purpose" maxlength="200" required></label>
<div class="glass pad calc" id="out">Enter an amount and term to see your monthly installment.</div><button class="btn">Submit application</button></form>
<script>function calc(){var o=pr.selectedOptions[0],r=o.dataset.rate/1200,p=+am.value,n=+tm.value,i=+inc.value,x=document.getElementById('out');
if(!p||!n){x.textContent='Enter an amount and term to see your monthly installment.';return}
var m=Math.round(r?p*r*Math.pow(1+r,n)/(Math.pow(1+r,n)-1):p/n),t=m*n;
x.innerHTML='Monthly installment <b>'+m.toLocaleString()+' Ks</b><br>Total interest <b>'+(t-p).toLocaleString()+' Ks</b> · Total payable <b>'+t.toLocaleString()+' Ks</b>'+(i&&m>i*0.5?'<br><span class="bad">Installment is over 50% of your income; approval is unlikely.</span>':'')+'<br><small>Limits: '+(+o.dataset.min).toLocaleString()+' – '+(+o.dataset.max).toLocaleString()+' Ks, up to '+o.dataset.term+' months</small>'}</script>
<?php else:
$s=$pdo->prepare("SELECT l.*,p.name pname,(SELECT COUNT(*) FROM loan_schedule s WHERE s.id_loan=l.id_loan AND s.status='paid') paid FROM loan l JOIN loan_product p ON p.id_product=l.id_product WHERE l.id_customer=? ORDER BY l.id_loan DESC"); $s->execute([$uid]); $rows=$s->fetchAll(); ?>
<div class="between"><h1>My Loans</h1><a class="btn sm" href="loans.php?apply=1">Apply</a></div>
<?php if(!$rows) echo '<p class="muted center">No loans yet. Apply to see your monthly installment before you commit.</p>';
foreach($rows as $l): ?><a href="loan.php?id=<?=$l['id_loan']?>" class="glass pad loancard"><div class="between"><b><?=e($l['pname'])?> #<?=$l['id_loan']?></b><?=chip($l['status'])?></div>
<div class="amt2"><?=ks($l['amount'])?></div><small><?=$l['interest_rate']?>% · <?=$l['term']?> months · <?=ks(emi($l['amount'],$l['interest_rate'],$l['term']))?>/month</small>
<?php if(in_array($l['status'],['active','paid'])): ?><div class="bar"><i style="width:<?=round($l['paid']/$l['term']*100)?>%"></i></div><small><?=$l['paid']?> of <?=$l['term']?> installments paid</small><?php endif; ?></a><?php endforeach;
endif; foot('loans');
