<?php
// Returns the (masked) account holder name for a receiver account number. Used by the Transfer screen.
require 'config.php'; need('customer'); header('Content-Type: application/json');
$no=preg_replace('/\D/','',$_GET['no'] ?? '');
$s=$pdo->prepare("SELECT c.name FROM account a JOIN customer c ON c.id_customer=a.id_customer WHERE a.account_no=? AND a.status='active'"); $s->execute([$no]); $r=$s->fetch();
if(!$r){ echo json_encode(['ok'=>false]); exit; }
$p=preg_split('/\s+/',trim($r['name'])); $first=array_shift($p);
echo json_encode(['ok'=>true,'name'=>trim($first.' '.implode(' ',array_map(fn($x)=>mb_substr($x,0,1).'***',$p)))]);