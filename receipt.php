<?php
require 'config.php'; need(); $uid=isAdmin()?0:user()['id'];
$s=$pdo->prepare(TXN_SQL." WHERE t.txn_ref=?"); $s->execute([$_GET['ref'] ?? '']); $t=$s->fetch();
if(!$t || (!isAdmin() && $t['fcus']!=$uid && $t['tcus']!=$uid)) { flash('Receipt not found.',false); go('dashboard.php'); }
[$title,$in]=txnLine($t,$uid);
$mask=fn($n)=>substr($n,0,2).'*****'.substr($n,-3);
$party=function($name,$no,$cus,$fb)use($uid,$mask){ return $name?'<b>'.e($name).'</b><br>'.e(($uid&&$cus!=$uid)?$mask($no):$no):$fb; };
isAdmin()?ahead('Receipt','transactions'):head('Receipt'); ?>
<div class="glass pad receipt"><div class="ok-mark">✓</div><p class="center"><b>Transaction successful</b></p>
<div class="big <?=$in?'in':'out'?>"><?=$in?'+':'−'?><?=number_format($t['amount'])?> Ks</div>
<dl class="kv"><dt>Transaction ID</dt><dd><b><?=e($t['txn_ref'])?></b></dd><dt>Type</dt><dd><?=e($title)?></dd>
<dt>From</dt><dd><?=$party($t['fname'],$t['fno'],$t['fcus'],'Bank / Cash')?></dd><dt>To</dt><dd><?=$party($t['tname'],$t['tno'],$t['tcus'],'Bank / Cash')?></dd>
<dt>Date &amp; time</dt><dd><?=dt($t['created_at'])?></dd><dt>Note</dt><dd><?=e($t['note'] ?: '—')?></dd><dt>Status</dt><dd><?=chip($t['status'])?></dd></dl>
<button class="btn ghost" onclick="window.print()">Print / Save as PDF</button><a class="btn" href="<?=BASE?>/<?=isAdmin()?'admin/transactions.php':'dashboard.php'?>">Done</a></div>
<?php isAdmin()?afoot():foot();
