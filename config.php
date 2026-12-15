<?php
date_default_timezone_set('Asia/Yangon');
session_start();
require __DIR__ . '/db.php';   // database connection ($pdo)
define('BASE', preg_replace('#/admin$#', '', rtrim(dirname($_SERVER['SCRIPT_NAME']), '/')));
define('TXN_SQL', "SELECT t.*, fa.account_no fno, ta.account_no tno, fc.name fname, tc.name tname, fa.id_customer fcus, ta.id_customer tcus
 FROM txn t LEFT JOIN account fa ON fa.id_account=t.from_account LEFT JOIN customer fc ON fc.id_customer=fa.id_customer
 LEFT JOIN account ta ON ta.id_account=t.to_account LEFT JOIN customer tc ON tc.id_customer=ta.id_customer");

function e($s)
{
  return htmlspecialchars((string) $s, ENT_QUOTES);
}
function user()
{
  return $_SESSION['u'] ?? null;
}
function isAdmin()
{
  return (user()['role'] ?? '') === 'admin';
}
function csrf()
{
  return $_SESSION['t'] ??= bin2hex(random_bytes(16));
}
function chk()
{
  if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf(), $_POST['t'] ?? ''))
    die('Invalid session token');
}
function flash($m = null, $ok = true)
{
  if ($m !== null) {
    $_SESSION['f'] = [$m, $ok];
    return;
  }
  $f = $_SESSION['f'] ?? null;
  unset($_SESSION['f']);
  return $f;
}
function go($p)
{
  header('Location: ' . BASE . '/' . ltrim($p, '/'));
  exit;
}
function ks($n)
{
  return number_format((float) $n, 0) . ' Ks';
}
function dt($s)
{
  return date('d M Y, h:i A', strtotime($s));
}
function chip($s)
{
  return '<span class="chip ' . e($s) . '">' . e(ucfirst($s)) . '</span>';
}
function need($role = '')
{
  global $pdo;
  if (!user())
    go('index.php');
  $s = $pdo->prepare("SELECT status,role FROM customer WHERE id_customer=?");
  $s->execute([user()['id']]);
  $c = $s->fetch();
  if (!$c || $c['status'] !== 'active') {
    session_destroy();
    session_start();
    flash('This profile is suspended. Please contact the bank.', false);
    go('index.php');
  }
  if ($role === 'admin' && $c['role'] !== 'admin')
    go('dashboard.php');
  if ($role === 'customer' && $c['role'] === 'admin')
    go('admin/index.php');
  chk();
}
function setting($pdo, $k, $d = null)
{
  $s = $pdo->prepare("SELECT v FROM setting WHERE k=?");
  $s->execute([$k]);
  $v = $s->fetchColumn();
  return $v === false ? $d : $v;
}
function audit($pdo, $a, $d = '')
{
  $pdo->prepare("INSERT INTO audit_log(actor,action,detail) VALUES(?,?,?)")->execute([user()['id'] ?? null, $a, $d]);
}
function myAccounts($pdo)
{
  $s = $pdo->prepare("SELECT * FROM account WHERE id_customer=? ORDER BY id_account");
  $s->execute([user()['id']]);
  return $s->fetchAll();
}
function newAccountNo($pdo)
{
  do {
    $n = '10' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
    $s = $pdo->prepare("SELECT 1 FROM account WHERE account_no=?");
    $s->execute([$n]);
  } while ($s->fetch());
  return $n;
}
function verifyPin($pdo, $pin)
{
  $s = $pdo->prepare("SELECT pin_hash FROM customer WHERE id_customer=?");
  $s->execute([user()['id']]);
  $h = $s->fetchColumn();
  return $h && password_verify((string) $pin, $h);
}
function emi($p, $rate, $n)
{
  $r = $rate / 1200;
  if ($r == 0)
    return round($p / $n);
  return round($p * $r * pow(1 + $r, $n) / (pow(1 + $r, $n) - 1));
}
function buildSchedule($pdo, $id, $p, $rate, $n)
{
  $bal = $p;
  $r = $rate / 1200;
  $m = emi($p, $rate, $n);
  $ins = $pdo->prepare("INSERT INTO loan_schedule(id_loan,no,due_date,principal,interest,total) VALUES(?,?,?,?,?,?)");
  for ($i = 1; $i <= $n; $i++) {
    $int = round($bal * $r);
    $pr = ($i == $n) ? $bal : $m - $int;
    $ins->execute([$id, $i, date('Y-m-d', strtotime("+$i month")), $pr, $int, $pr + $int]);
    $bal -= $pr;
  }
}
function schedTable($rows)
{
  echo '<div class="scroll"><table class="tbl"><tr><th>#</th><th>Due date</th><th>Principal</th><th>Interest</th><th>Total</th><th>Status</th></tr>';
  foreach ($rows as $r) {
    $st = $r['status'] === 'paid' ? 'paid' : ($r['due_date'] < date('Y-m-d') ? 'overdue' : 'upcoming');
    echo '<tr><td>' . $r['no'] . '</td><td>' . date('d M Y', strtotime($r['due_date'])) . '</td><td>' . ks($r['principal']) . '</td><td>' . ks($r['interest']) . '</td><td><b>' . ks($r['total']) . '</b></td><td>' . chip($st) . '</td></tr>';
  }
  echo '</table></div>';
}
// Core money movement: validates, locks rows, updates balances and records the transaction.
function moveMoney($pdo, $type, $from, $to, $amt, $note = '')
{
  $amt = round($amt);
  if ($amt <= 0)
    throw new Exception('Enter an amount greater than zero.');
  $own = !$pdo->inTransaction();
  if ($own)
    $pdo->beginTransaction();
  try {
    $ids = array_map('intval', array_values(array_filter([$from, $to])));
    sort($ids);
    $rows = [];
    foreach ($pdo->query("SELECT * FROM account WHERE id_account IN (" . implode(',', $ids) . ") ORDER BY id_account FOR UPDATE") as $r)
      $rows[$r['id_account']] = $r;
    if ($from) {
      $a = $rows[$from] ?? null;
      if (!$a || $a['status'] !== 'active')
        throw new Exception('The paying account is not active.');
      if ($a['balance'] < $amt)
        throw new Exception('Insufficient balance.');
    }
    if ($to) {
      $b = $rows[$to] ?? null;
      if (!$b || $b['status'] !== 'active')
        throw new Exception('The receiving account is not active.');
    }
    if ($type === 'transfer') {
      if ($from == $to)
        throw new Exception('You cannot transfer to the same account.');
      $lim = (float) setting($pdo, 'daily_limit', 5000000);
      $s = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM txn WHERE from_account=? AND type='transfer' AND DATE(created_at)=CURDATE()");
      $s->execute([$from]);
      if ($s->fetchColumn() + $amt > $lim)
        throw new Exception('Daily transfer limit of ' . ks($lim) . ' would be exceeded.');
    }
    if ($from)
      $pdo->prepare("UPDATE account SET balance=balance-? WHERE id_account=?")->execute([$amt, $from]);
    if ($to)
      $pdo->prepare("UPDATE account SET balance=balance+? WHERE id_account=?")->execute([$amt, $to]);
    $ref = 'TX' . date('ymdHis') . strtoupper(bin2hex(random_bytes(2)));
    $pdo->prepare("INSERT INTO txn(txn_ref,type,from_account,to_account,amount,note) VALUES(?,?,?,?,?,?)")->execute([$ref, $type, $from ?: null, $to ?: null, $amt, $note]);
    if ($own)
      $pdo->commit();
    return $ref;
  } catch (Exception $x) {
    if ($own && $pdo->inTransaction())
      $pdo->rollBack();
    throw $x;
  }
}
function txnLine($t, $uid)
{
  $m = ['cash_in' => 'Cash In', 'cash_out' => 'Cash Out', 'loan_disbursement' => 'Loan Disbursement', 'loan_repayment' => 'Loan Repayment'];
  if ($t['type'] === 'transfer') {
    if (!$uid)
      return ['Transfer', true];
    $out = $t['fcus'] == $uid;
    return [$out ? 'Transfer to ' . $t['tname'] : 'Received from ' . $t['fname'], !$out];
  }
  return [$m[$t['type']], in_array($t['type'], ['cash_in', 'loan_disbursement'])];
}
function txnRows($rows, $uid)
{
  if (!$rows)
    echo '<p class="muted center">No transactions yet.</p>';
  foreach ($rows as $t) {
    [$title, $in] = txnLine($t, $uid);
    echo '<a class="row glass" href="' . BASE . '/receipt.php?ref=' . e($t['txn_ref']) . '"><div><b>' . e($title) . '</b><small>' . dt($t['created_at']) . ' · ' . e($t['txn_ref']) . '</small></div><span class="' . ($in ? 'in' : 'out') . '">' . ($in ? '+' : '−') . number_format($t['amount']) . ' Ks</span></a>';
  }
}
function ico($n, $s = 24)
{
  static $p = [
  'home' => 'M3 11l9-8 9 8M5 10v10h14V10M10 20v-6h4v6',
  'history' => 'M12 7v5l3 2M3 12a9 9 0 1 0 3-6.7M3 4v4h4',
  'user' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8M4 21c0-4 4-6 8-6s8 2 8 6',
  'loan' => 'M12 3v18M16 7h-6a3 3 0 0 0 0 6h4a3 3 0 0 1 0 6H8',
  'in' => 'M12 3v12M7 10l5 5 5-5M4 20h16',
  'out' => 'M12 15V3M7 8l5-5 5 5M4 20h16',
  'transfer' => 'M4 8h14M14 4l4 4-4 4M20 16H6M10 12l-4 4 4 4',
  'recv' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM14 18h2v2',
  'bank' => 'M3 10l9-6 9 6M5 10v8M9 10v8M15 10v8M19 10v8M3 21h18',
  'grid' => 'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
  'lock' => 'M5 11h14v10H5zM8 11V8a4 4 0 0 1 8 0v3',
  'calc' => 'M5 3h14v18H5zM8 7h8M8 12h2M14 12h2M8 16h2M14 16h2',
  'doc' => 'M6 3h9l4 4v14H6zM9 12h7M9 16h7',
  'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6',
  'x' => 'M6 6l12 12M18 6L6 18'
  ];
  return '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="' . $p[$n] . '"/></svg>';
}
// ---- customer (mobile app style) layout ----
function head($title)
{
  $f = flash(); ?>
  <!doctype html>
  <html lang="en">

  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($title) ?> · BFS Pay</title>
    <link rel="stylesheet" href="<?= BASE ?>/assets/style.css">
  </head>

  <body class="app">
    <div class="phone">
      <main class="screen">
        <?php if ($f)
          echo '<div class="flash ' . ($f[1] ? 'ok' : 'err') . '">' . e($f[0]) . '</div>';
}
function foot($tab = '')
{
  if (user()) {
    $b = BASE;
    $t = ['home' => ['dashboard.php', 'Home'], 'history' => ['history.php', 'History'], 'loans' => ['loans.php', 'Loans'], 'my' => ['profile.php', 'My']];
    $tl = function ($k) use ($t, $b, $tab) {
      return '<a href="' . $b . '/' . $t[$k][0] . '" class="' . ($tab == $k ? 'on' : '') . '">' . ico($k == 'my' ? 'user' : ($k == 'loans' ? 'loan' : $k), 24) . '<span>' . $t[$k][1] . '</span></a>';
    }; ?>
        </main>
        <div class="dim" onclick="dial()"></div>
        <div class="dialrow"><a href="<?= $b ?>/cash.php?m=in"><i><?= ico('in') ?></i>Cash In</a><a
            href="<?= $b ?>/cash.php?m=out"><i><?= ico('out') ?></i>Cash Out</a>
          <a href="<?= $b ?>/transfer.php"><i><?= ico('transfer') ?></i>Transfer</a><a
            href="<?= $b ?>/loans.php?apply=1"><i><?= ico('loan') ?></i>Get Loan</a>
        </div>
        <nav class="tabs"><?= $tl('home') ?><?= $tl('history') ?><button class="mid" onclick="dial()"
            aria-label="Quick actions"><?= ico('grid', 28) ?></button><?= $tl('loans') ?><?= $tl('my') ?></nav>
        <script>function dial() { document.body.classList.toggle('open') }</script>
      <?php } else
    echo '</main>';
  echo '</div></body></html>';
}
// ---- admin layout ----
function ahead($title, $cur = '')
{
  $f = flash();
  $n = ['index' => 'Dashboard', 'customers' => 'Customers', 'transactions' => 'Transactions', 'loans' => 'Loans', 'settings' => 'Settings']; ?>
      <!doctype html>
      <html lang="en">

      <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title><?= e($title) ?> · BFS Admin</title>
        <link rel="stylesheet" href="<?= BASE ?>/assets/style.css">
      </head>

      <body class="adm">
        <aside class="side">
          <div class="brand">FBS SYSTEM<small>Admin console</small></div>
          <?php foreach ($n as $k => $l)
            echo '<a href="' . BASE . '/admin/' . $k . '.php" class="' . ($cur == $k ? 'on' : '') . '">' . $l . '</a>'; ?>
          <a href="<?= BASE ?>/logout.php" class="lo">Log out</a>
        </aside>
        <main class="main">
          <h1><?= e($title) ?></h1>
          <?php if ($f)
            echo '<div class="flash ' . ($f[1] ? 'ok' : 'err') . '">' . e($f[0]) . '</div>';
}
function afoot()
{
  echo '</main></body></html>';
}