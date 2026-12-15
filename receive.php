<?php
require 'config.php'; need('customer');
$accs=array_values(array_filter(myAccounts($pdo),fn($a)=>$a['status']==='active'));
$sel=$accs[0] ?? null; foreach($accs as $a) if($a['id_account']==(int)($_GET['acc'] ?? 0)) $sel=$a;
head('Receive'); ?><h1>Receive money</h1>
<?php if(!$sel): echo '<p class="muted center">You have no active account to receive money.</p>'; else: ?>
<div class="glass pad center qrcard">
<?php if(count($accs)>1): ?><select onchange="location='receive.php?acc='+this.value"><?php foreach($accs as $a) echo '<option value="'.$a['id_account'].'"'.($a['id_account']==$sel['id_account']?' selected':'').'>'.e($a['account_type']).' · '.e($a['account_no']).'</option>'; ?></select><?php endif; ?>
<b><?=e(user()['name'])?></b><div class="no" id="acc"><?=e($sel['account_no'])?></div>
<div class="qrbox" id="qr"></div><small>Scan with BFS Pay to send money to this account</small>
<div class="toRow" style="margin-top:12px"><input id="ra" type="number" min="1" placeholder="Amount (optional)" oninput="draw()"><input id="rn" maxlength="60" placeholder="Note (optional)" oninput="draw()"></div>
<button class="btn ghost" id="cp" onclick="navigator.clipboard&&navigator.clipboard.writeText('<?=e($sel['account_no'])?>');this.textContent='Copied'">Copy account number</button>
<a class="btn" id="dl" download="bfs-pay-qr.gif" href="#">Save QR image</a>
<button class="btn ghost" id="sh" onclick="share()" hidden>Share</button></div>
<script src="<?=BASE?>/assets/qrcode.js"></script>
<script>
var ACC='<?=e($sel['account_no'])?>',NAME=<?=json_encode(user()['name'])?>;
function code(){var a=Math.round(+document.getElementById('ra').value)||0,n=document.getElementById('rn').value.trim(),p=[];
 if(a)p.push('amount='+a);if(n)p.push('note='+encodeURIComponent(n));return 'bfspay://'+ACC+(p.length?'?'+p.join('&'):'')}
function draw(){var q=qrcode(0,'M');q.addData(code());q.make();document.getElementById('qr').innerHTML=q.createSvgTag({cellSize:4,margin:2,scalable:true});
 document.getElementById('dl').href=q.createDataURL(8,16)}
function share(){navigator.share({title:'BFS Pay',text:NAME+' — account '+ACC})}
if(navigator.share)document.getElementById('sh').hidden=false;draw();
</script><?php endif; foot('home');