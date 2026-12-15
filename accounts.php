<?php
require 'config.php';
need('customer');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($_POST['act'] === 'open') {
    $ty = in_array($_POST['type'], ['Savings', 'Current', 'Fixed']) ? $_POST['type'] : 'Savings';
    $pdo->prepare("INSERT INTO account(account_no,id_customer,account_type) VALUES(?,?,?)")->execute([newAccountNo($pdo), user()['id'], $ty]);
    flash('New account opened.');
  }
  if ($_POST['act'] === 'close') {
    $st = $pdo->prepare("UPDATE account SET status='closed' WHERE id_account=? AND id_customer=? AND balance=0 AND status='active'");
    $st->execute([$_POST['id'], user()['id']]);
    $st->rowCount() ? flash('Account closed.') : flash('Only active accounts with a zero balance can be closed.', false);
  }
  go('accounts.php');
}
$accs = myAccounts($pdo);
head('Bank A/C'); ?>
<h1>Bank A/C</h1>
<?php foreach ($accs as $a): ?>
  <form method="post" class="glass pad acct <?= $a['status'] ?>"><input type="hidden" name="t" value="<?= csrf() ?>"><input
      type="hidden" name="id" value="<?= $a['id_account'] ?>"><input type="hidden" name="act" value="close">
    <div class="between"><b><?= e($a['account_type']) ?> account</b><?= chip($a['status']) ?></div>
    <div class="no"><?= e($a['account_no']) ?></div>
    <div class="between"><span class="amt2"><?= ks($a['balance']) ?></span>
      <?php if ($a['status'] === 'active'): ?><button class="btn sm ghost"
          onclick="return confirm('Close this account?')">Close</button><?php endif; ?></div>
  </form><?php endforeach; ?>
<form method="post" class="glass pad"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="act"
    value="open">
  <h2>Open a new account</h2>
  <select name="type">
    <option>Savings</option>
    <option>Current</option>
    <option>Fixed</option>
  </select><button class="btn">Open account</button>
</form>
<div class="glass pad" id="receive">
  <h2>Receive money</h2>
  <p class="muted">Share your account number so others can transfer to you.</p>
  <div class="no" id="rn"><?= e($accs[0]['account_no'] ?? '') ?></div><button class="btn ghost"
    onclick="navigator.clipboard&&navigator.clipboard.writeText(document.getElementById('rn').textContent);this.textContent='Copied'">Copy
    account number</button>
</div>
<?php foot('home');
