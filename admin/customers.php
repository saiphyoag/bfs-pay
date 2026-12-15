<?php
require '../config.php';
need('admin');
$id = (int) ($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = (int) $_POST['id'];
  $a = $_POST['act'];
  try {
    if ($a === 'edit') {
      $pdo->prepare("UPDATE customer SET name=?,phone=?,email=?,address=?,status=? WHERE id_customer=? AND role='customer'")->execute([$_POST['name'], $_POST['phone'], $_POST['email'], $_POST['address'], $_POST['status'], $id]);
      audit($pdo, 'customer_edit', "customer #$id");
      flash('Customer updated.');
    }
    if ($a === 'reset') {
      if (strlen($_POST['pw']) < 6)
        throw new Exception('Password must be at least 6 characters.');
      $pdo->prepare("UPDATE customer SET password=? WHERE id_customer=? AND role='customer'")->execute([password_hash($_POST['pw'], PASSWORD_DEFAULT), $id]);
      audit($pdo, 'password_reset', "customer #$id");
      flash('Password reset.');
    }
    if ($a === 'acct') {
      $pdo->prepare("UPDATE account SET status=? WHERE id_account=? AND id_customer=?")->execute([$_POST['status'], $_POST['aid'], $id]);
      audit($pdo, 'account_status', "account #{$_POST['aid']} → {$_POST['status']}");
      flash('Account updated.');
    }
    if ($a === 'delete') {
      $pdo->prepare("DELETE FROM customer WHERE id_customer=? AND role='customer'")->execute([$id]);
      audit($pdo, 'customer_delete', "customer #$id");
      flash('Customer deleted.');
      go('admin/customers.php');
    }
  } catch (PDOException $x) {
    flash('Cannot delete: this customer has transaction or loan history. Suspend the profile instead.', false);
  } catch (Exception $x) {
    flash($x->getMessage(), false);
  }
  go('admin/customers.php?id=' . $id);
}
if ($id) {
  $s = $pdo->prepare("SELECT * FROM customer WHERE id_customer=? AND role='customer'");
  $s->execute([$id]);
  $c = $s->fetch();
  if (!$c)
    go('admin/customers.php');
  ahead($c['name'], 'customers'); ?>
  <div class="two">
    <form method="post" class="box"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id"
        value="<?= $id ?>"><input type="hidden" name="act" value="edit">
      <h2>Profile</h2>
      <label>Name<input name="name" value="<?= e($c['name']) ?>"></label><label>Phone<input name="phone"
          value="<?= e($c['phone']) ?>"></label><label>Email<input name="email"
          value="<?= e($c['email']) ?>"></label><label>Address<input name="address" value="<?= e($c['address']) ?>"></label>
      <label>Status<select name="status">
          <option<?= $c['status'] == 'active' ? ' selected' : '' ?>>active</option>
            <option<?= $c['status'] == 'suspended' ? ' selected' : '' ?>>suspended</option>
        </select></label>
      <small>Username: <?= e($c['username']) ?> · Last login:
        <?= $c['last_login'] ? dt($c['last_login']) : 'never' ?></small><br><br><button class="btn sm">Save</button>
    </form>
    <div>
      <form method="post" class="box"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id"
          value="<?= $id ?>"><input type="hidden" name="act" value="reset">
        <h2>Reset password</h2><label>New password<input name="pw" required></label><button class="btn sm">Reset</button>
      </form>
      <form method="post" class="box" onsubmit="return confirm('Delete this customer?')"><input type="hidden" name="t"
          value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act"
          value="delete">
        <h2>Delete</h2><small>Only possible when the customer has no history.</small><br><br><button
          class="btn sm danger">Delete customer</button>
      </form>
    </div>
  </div>
  <h2>Accounts</h2>
  <table class="tbl">
    <tr>
      <th>Account no.</th>
      <th>Type</th>
      <th>Balance</th>
      <th>Status</th>
    </tr><?php $a = $pdo->prepare("SELECT * FROM account WHERE id_customer=?");
    $a->execute([$id]);
    foreach ($a as $x): ?>
      <tr>
        <td><?= e($x['account_no']) ?></td>
        <td><?= $x['account_type'] ?></td>
        <td><?= ks($x['balance']) ?></td>
        <td>
          <form method="post" class="inl"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id"
              value="<?= $id ?>"><input type="hidden" name="act" value="acct"><input type="hidden" name="aid"
              value="<?= $x['id_account'] ?>">
            <select
              name="status"><?php foreach (['active', 'frozen', 'closed'] as $z)
                echo '<option' . ($z == $x['status'] ? ' selected' : '') . '>' . $z . '</option>'; ?></select><button
              class="btn sm">Set</button>
          </form>
        </td>
      </tr><?php endforeach; ?>
  </table>
  <h2>Loans</h2>
  <table class="tbl">
    <tr>
      <th>#</th>
      <th>Amount</th>
      <th>Term</th>
      <th>Status</th>
    </tr>
    <?php $l = $pdo->prepare("SELECT * FROM loan WHERE id_customer=? ORDER BY id_loan DESC");
    $l->execute([$id]);
    foreach ($l as $x)
      echo '<tr><td><a href="loans.php?id=' . $x['id_loan'] . '">#' . $x['id_loan'] . '</a></td><td>' . ks($x['amount']) . '</td><td>' . $x['term'] . ' mo</td><td>' . chip($x['status']) . '</td></tr>'; ?>
  </table>
  <h2>Recent transactions</h2><?php $t = $pdo->prepare(TXN_SQL . " WHERE fa.id_customer=? OR ta.id_customer=? ORDER BY t.id_txn DESC LIMIT 10");
  $t->execute([$id, $id]);
  require 'txtable.php';
  txTable($t->fetchAll());
  afoot();
  exit;
}
$q = trim($_GET['q'] ?? '');
$s = $pdo->prepare("SELECT c.*,(SELECT COUNT(*) FROM account a WHERE a.id_customer=c.id_customer) na,(SELECT COALESCE(SUM(balance),0) FROM account a WHERE a.id_customer=c.id_customer) bal
 FROM customer c WHERE role='customer' AND (name LIKE :a OR phone LIKE :b OR username LIKE :c OR email LIKE :d) ORDER BY id_customer DESC");
$s->execute(['a' => "%$q%", 'b' => "%$q%", 'c' => "%$q%", 'd' => "%$q%"]);
ahead('Customers', 'customers'); ?>
<form class="inl" method="get"><input name="q" placeholder="Search name, phone, username, email"
    value="<?= e($q) ?>"><button class="btn sm">Search</button></form>
<table class="tbl">
  <tr>
    <th>ID</th>
    <th>Name</th>
    <th>Phone</th>
    <th>Accounts</th>
    <th>Balance</th>
    <th>Status</th>
    <th></th>
  </tr>
  <?php foreach ($s as $c)
    echo '<tr><td>' . $c['id_customer'] . '</td><td>' . e($c['name']) . '</td><td>' . e($c['phone']) . '</td><td>' . $c['na'] . '</td><td>' . ks($c['bal']) . '</td><td>' . chip($c['status']) . '</td><td><a href="?id=' . $c['id_customer'] . '">Manage</a></td></tr>'; ?>
</table>
<?php afoot();
