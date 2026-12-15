<?php
require '../config.php';
need('admin');
$id = (int) ($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $id = (int) $_POST['id'];
  $a = $_POST['act'];
  $rem = trim($_POST['remarks'] ?? '');
  try {
    if ($a === 'approve') {
      $st = $pdo->prepare("UPDATE loan SET status='approved',interest_rate=?,remarks=?,decided_at=NOW(),decided_by=? WHERE id_loan=? AND status='pending'");
      $st->execute([(float) $_POST['rate'], $rem, user()['id'], $id]);
      if (!$st->rowCount())
        throw new Exception('Only pending loans can be approved.');
      audit($pdo, 'loan_approve', "loan #$id");
      flash('Loan approved. You can now disburse it.');
    }
    if ($a === 'reject') {
      if ($rem === '')
        throw new Exception('Add a remark explaining the rejection.');
      $st = $pdo->prepare("UPDATE loan SET status='rejected',remarks=?,decided_at=NOW(),decided_by=? WHERE id_loan=? AND status='pending'");
      $st->execute([$rem, user()['id'], $id]);
      if (!$st->rowCount())
        throw new Exception('Only pending loans can be rejected.');
      audit($pdo, 'loan_reject', "loan #$id");
      flash('Loan rejected.');
    }
    if ($a === 'disburse') {
      $pdo->beginTransaction();
      $q = $pdo->prepare("SELECT * FROM loan WHERE id_loan=? AND status='approved' FOR UPDATE");
      $q->execute([$id]);
      $l = $q->fetch();
      if (!$l)
        throw new Exception('Only approved loans can be disbursed.');
      moveMoney($pdo, 'loan_disbursement', null, $l['id_account'], $l['amount'], "Loan #$id disbursement");
      buildSchedule($pdo, $id, $l['amount'], $l['interest_rate'], $l['term']);
      $pdo->prepare("UPDATE loan SET status='active',disbursed_at=NOW() WHERE id_loan=?")->execute([$id]);
      $pdo->commit();
      audit($pdo, 'loan_disburse', "loan #$id");
      flash('Loan disbursed and repayment schedule created.');
    }
  } catch (Exception $x) {
    if ($pdo->inTransaction())
      $pdo->rollBack();
    flash($x->getMessage(), false);
  }
  go('admin/loans.php?id=' . $id);
}
if ($id) {
  $s = $pdo->prepare("SELECT l.*,c.name,c.phone,p.name pname,a.account_no,a.status astatus FROM loan l JOIN customer c ON c.id_customer=l.id_customer JOIN loan_product p ON p.id_product=l.id_product JOIN account a ON a.id_account=l.id_account WHERE l.id_loan=?");
  $s->execute([$id]);
  $l = $s->fetch();
  if (!$l)
    go('admin/loans.php');
  $m = emi($l['amount'], $l['interest_rate'], $l['term']);
  $ratio = round($m / $l['monthly_income'] * 100);
  $o = $pdo->prepare("SELECT (SELECT COUNT(*) FROM loan WHERE id_customer=? AND status IN ('active','pending','approved')) open_loans,(SELECT COUNT(*) FROM loan_schedule s JOIN loan x ON x.id_loan=s.id_loan WHERE x.id_customer=? AND s.status='pending' AND s.due_date<CURDATE()) overdue");
  $o->execute([$l['id_customer'], $l['id_customer']]);
  $o = $o->fetch();
  ahead('Loan #' . $id . ' · ' . $l['name'], 'loans'); ?>
  <div class="two">
    <div class="box">
      <h2>Application <?= chip($l['status']) ?></h2>
      <dl class="kv">
        <dt>Customer</dt>
        <dd><a href="customers.php?id=<?= $l['id_customer'] ?>"><?= e($l['name']) ?></a> · <?= e($l['phone']) ?></dd>
        <dt>Product</dt>
        <dd><?= e($l['pname']) ?></dd>
        <dt>Amount</dt>
        <dd><b><?= ks($l['amount']) ?></b></dd>
        <dt>Rate / term</dt>
        <dd><?= $l['interest_rate'] ?>% · <?= $l['term'] ?> months</dd>
        <dt>Installment</dt>
        <dd><b><?= ks($m) ?></b></dd>
        <dt>Income</dt>
        <dd><?= ks($l['monthly_income']) ?></dd>
        <dt>Purpose</dt>
        <dd><?= e($l['purpose']) ?></dd>
        <dt>Disburse to</dt>
        <dd><?= e($l['account_no']) ?>   <?= chip($l['astatus']) ?></dd>
        <dt>Applied</dt>
        <dd><?= dt($l['applied_at']) ?></dd>
        <dt>Remarks</dt>
        <dd><?= e($l['remarks'] ?: '—') ?></dd>
      </dl>
    </div>
    <div class="box">
      <h2>Risk check</h2>
      <dl class="kv">
        <dt>Installment / income</dt>
        <dd class="<?= $ratio > 50 ? 'bad' : 'okk' ?>"><b><?= $ratio ?>%</b>
          <?= $ratio > 50 ? '(above 50% guideline)' : '(within guideline)' ?></dd>
        <dt>Open loans</dt>
        <dd><?= $o['open_loans'] ?></dd>
        <dt>Overdue installments</dt>
        <dd class="<?= $o['overdue'] ? 'bad' : '' ?>"><?= $o['overdue'] ?></dd>
      </dl>
      <?php if ($l['status'] === 'pending'): ?>
        <form method="post"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id"
            value="<?= $id ?>">
          <h2>Decision</h2>
          <label>Final interest rate (% per year)<input type="number" step="0.01" name="rate"
              value="<?= $l['interest_rate'] ?>"></label><label>Remarks<input name="remarks"
              placeholder="Required when rejecting"></label>
          <button name="act" value="approve" class="btn sm">Approve</button> <button name="act" value="reject"
            class="btn sm danger">Reject</button>
        </form>
      <?php elseif ($l['status'] === 'approved'): ?>
        <form method="post"
          onsubmit="return confirm('Credit <?= number_format($l['amount']) ?> Ks to the customer account?')"><input
            type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden"
            name="act" value="disburse">
          <h2>Disbursement</h2>
          <p class="muted">Credits the account and starts the monthly schedule today.</p><button class="btn sm">Disburse
            <?= ks($l['amount']) ?></button>
        </form><?php endif; ?>
    </div>
  </div>
  <?php $sc = $pdo->prepare("SELECT * FROM loan_schedule WHERE id_loan=? ORDER BY no");
  $sc->execute([$id]);
  $rows = $sc->fetchAll();
  if ($rows) {
    echo '<h2>Repayment schedule</h2>';
    schedTable($rows);
  }
  afoot();
  exit;
}
$f = $_GET['status'] ?? 'pending';
$sts = ['pending', 'approved', 'active', 'paid', 'rejected', 'all'];
$s = $pdo->prepare("SELECT l.*,c.name,p.name pname FROM loan l JOIN customer c ON c.id_customer=l.id_customer JOIN loan_product p ON p.id_product=l.id_product WHERE (:f='all' OR l.status=:f2) ORDER BY l.id_loan DESC");
$s->execute(['f' => $f, 'f2' => $f]);
ahead('Loans', 'loans');
echo '<div class="tabsrow">';
foreach ($sts as $x)
  echo '<a class="' . ($f == $x ? 'on' : '') . '" href="?status=' . $x . '">' . ucfirst($x) . '</a>';
echo '</div>'; ?>
<table class="tbl">
  <tr>
    <th>#</th>
    <th>Customer</th>
    <th>Product</th>
    <th>Amount</th>
    <th>Term</th>
    <th>Rate</th>
    <th>Applied</th>
    <th>Status</th>
    <th></th>
  </tr>
  <?php foreach ($s as $x)
    echo '<tr><td>#' . $x['id_loan'] . '</td><td>' . e($x['name']) . '</td><td>' . e($x['pname']) . '</td><td>' . ks($x['amount']) . '</td><td>' . $x['term'] . ' mo</td><td>' . $x['interest_rate'] . '%</td><td>' . date('d M Y', strtotime($x['applied_at'])) . '</td><td>' . chip($x['status']) . '</td><td><a href="?id=' . $x['id_loan'] . '">Review</a></td></tr>'; ?>
</table>
<?php afoot();
