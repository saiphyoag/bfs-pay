<?php
require '../config.php';
need('admin');
require 'txtable.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // teller desk: cash in / cash out over the counter
  try {
    $s = $pdo->prepare("SELECT id_account FROM account WHERE account_no=?");
    $s->execute([trim($_POST['acc'])]);
    $a = $s->fetchColumn();
    if (!$a)
      throw new Exception('Account number not found.');
    $in = $_POST['kind'] === 'in';
    $ref = moveMoney($pdo, $in ? 'cash_in' : 'cash_out', $in ? null : $a, $in ? $a : null, (float) $_POST['amount'], 'Teller: ' . trim($_POST['note']));
    audit($pdo, 'teller_' . ($in ? 'in' : 'out'), $ref);
    flash("Done. Transaction $ref recorded.");
  } catch (Exception $x) {
    flash($x->getMessage(), false);
  }
  go('admin/transactions.php');
}
$w = ['1=1'];
$p = [];
if (!empty($_GET['type'])) {
  $w[] = 't.type=:ty';
  $p['ty'] = $_GET['type'];
}
if (!empty($_GET['from'])) {
  $w[] = 'DATE(t.created_at)>=:f';
  $p['f'] = $_GET['from'];
}
if (!empty($_GET['to'])) {
  $w[] = 'DATE(t.created_at)<=:to';
  $p['to'] = $_GET['to'];
}
if (!empty($_GET['q'])) {
  $w[] = '(t.txn_ref LIKE :q1 OR fc.name LIKE :q2 OR tc.name LIKE :q3 OR fa.account_no LIKE :q4 OR ta.account_no LIKE :q5)';
  foreach ([1, 2, 3, 4, 5] as $i)
    $p["q$i"] = '%' . trim($_GET['q']) . '%';
}
$s = $pdo->prepare(TXN_SQL . ' WHERE ' . implode(' AND ', $w) . ' ORDER BY t.id_txn DESC LIMIT 200');
$s->execute($p);
ahead('Transactions', 'transactions'); ?>
<form method="post" class="box inl"><input type="hidden" name="t" value="<?= csrf() ?>"><b>Teller desk</b><select
    name="kind">
    <option value="in">Cash in</option>
    <option value="out">Cash out</option>
  </select><input name="acc" placeholder="Account number" required><input type="number" name="amount" min="1"
    placeholder="Amount (Ks)" required><input name="note" placeholder="Note"><button class="btn sm">Post</button></form>
<form method="get" class="inl"><input name="q" placeholder="ID, name or account"
    value="<?= e($_GET['q'] ?? '') ?>"><select name="type">
    <option value="">All types</option>
    <?php foreach (['cash_in', 'cash_out', 'transfer', 'loan_disbursement', 'loan_repayment'] as $k)
      echo '<option value="' . $k . '"' . (($_GET['type'] ?? '') == $k ? ' selected' : '') . '>' . str_replace('_', ' ', $k) . '</option>'; ?>
  </select>
  <input type="date" name="from" value="<?= e($_GET['from'] ?? '') ?>"><input type="date" name="to"
    value="<?= e($_GET['to'] ?? '') ?>"><button class="btn sm">Filter</button>
</form>
<?php txTable($s->fetchAll());
afoot();
