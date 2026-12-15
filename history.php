<?php
require 'config.php'; need('customer'); $uid=user()['id'];
$w=['(fa.id_customer=:u1 OR ta.id_customer=:u2)']; $p=['u1'=>$uid,'u2'=>$uid];
if(!empty($_GET['type'])){ $w[]='t.type=:ty'; $p['ty']=$_GET['type']; }
if(!empty($_GET['from'])){ $w[]='DATE(t.created_at)>=:f'; $p['f']=$_GET['from']; }
if(!empty($_GET['to'])){ $w[]='DATE(t.created_at)<=:to'; $p['to']=$_GET['to']; }
if(!empty($_GET['q'])){ $w[]='t.txn_ref LIKE :q'; $p['q']='%'.trim($_GET['q']).'%'; }
$s=$pdo->prepare(TXN_SQL.' WHERE '.implode(' AND ',$w).' ORDER BY t.id_txn DESC LIMIT 100'); $s->execute($p); $rows=$s->fetchAll();
$in=$out=0; foreach($rows as $r){ if(txnLine($r,$uid)[1]) $in+=$r['amount']; else $out+=$r['amount']; }
head('History'); ?><h1>History</h1>
<form class="glass pad filters" method="get"><select name="type"><option value="">All types</option><?php foreach(['cash_in'=>'Cash In','cash_out'=>'Cash Out','transfer'=>'Transfer','loan_disbursement'=>'Loan Disbursement','loan_repayment'=>'Loan Repayment'] as $k=>$v) echo '<option value="'.$k.'"'.(($_GET['type'] ?? '')==$k?' selected':'').'>'.$v.'</option>'; ?></select>
<input type="date" name="from" value="<?=e($_GET['from'] ?? '')?>"><input type="date" name="to" value="<?=e($_GET['to'] ?? '')?>"><input name="q" placeholder="Transaction ID" value="<?=e($_GET['q'] ?? '')?>"><button class="btn sm">Filter</button></form>
<div class="sum"><div class="glass"><small>Money in</small><b class="in">+<?=number_format($in)?></b></div><div class="glass"><small>Money out</small><b class="out">−<?=number_format($out)?></b></div></div>
<?php txnRows($rows,$uid); foot('history');
