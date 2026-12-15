<?php
require 'config.php';
need('customer');
$uid = user()['id'];
$m = (($_GET['m'] ?? 'in') === 'out') ? 'out' : 'in';
$accs = array_values(array_filter(myAccounts($pdo), fn($a) => $a['status'] === 'active'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  try {
    $acc = null;
    foreach ($accs as $a)
      if ($a['id_account'] == (int) $_POST['acc'])
        $acc = $a;
    if (!$acc)
      throw new Exception('Choose one of your active accounts.');
    if ($m === 'out' && !verifyPin($pdo, $_POST['pin'] ?? ''))
      throw new Exception('Incorrect PIN.');
    $ref = moveMoney($pdo, $m === 'in' ? 'cash_in' : 'cash_out', $m === 'out' ? $acc['id_account'] : null, $m === 'in' ? $acc['id_account'] : null, (float) $_POST['amount'], trim($_POST['note'] ?? ''));
    go('receipt.php?ref=' . $ref);
  } catch (Exception $x) {
    flash($x->getMessage(), false);
    go('cash.php?m=' . $m);
  }
}
head($m === 'in' ? 'Cash In' : 'Cash Out'); ?>
<h1><?= $m === 'in' ? 'Cash In' : 'Cash Out' ?></h1>
<p class="muted">
  <?= $m === 'in' ? 'Add money to your account (agent / ATM deposit).' : 'Withdraw cash from your account. Confirm with your PIN.' ?>
</p>
<form method="post" class="glass pad"><input type="hidden" name="t" value="<?= csrf() ?>">
  <label><?= $m === 'in' ? 'To' : 'From' ?> account<select
      name="acc"><?php foreach ($accs as $a)
        echo '<option value="' . $a['id_account'] . '">' . e($a['account_no']) . ' — ' . ks($a['balance']) . '</option>'; ?></select></label>
  <label>Amount (Ks)<input type="number" name="amount" min="1" step="1" required></label>
  <label>Note (optional)<input name="note" maxlength="100"></label>
  <?php if ($m === 'out'): ?><label>PIN<input type="password" name="pin" inputmode="numeric" maxlength="6"
        required></label><?php endif; ?>
  <button class="btn">Confirm</button>
</form>
<?php foot();
