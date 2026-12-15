<?php
require '../config.php';
need('admin');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $a = $_POST['act'];
  if ($a === 'limit') {
    $pdo->prepare("REPLACE INTO setting VALUES('daily_limit',?)")->execute([max(0, (int) $_POST['limit'])]);
    audit($pdo, 'setting', 'daily_limit=' . (int) $_POST['limit']);
    flash('Daily limit saved.');
  }
  if ($a === 'prod') {
    $pdo->prepare("UPDATE loan_product SET name=?,interest_rate=?,min_amount=?,max_amount=?,max_term=?,active=? WHERE id_product=?")->execute([$_POST['name'], $_POST['rate'], $_POST['min'], $_POST['max'], $_POST['term'], isset($_POST['active']) ? 1 : 0, $_POST['id']]);
    audit($pdo, 'product_edit', '#' . $_POST['id']);
    flash('Loan product saved.');
  }
  if ($a === 'newprod') {
    $pdo->prepare("INSERT INTO loan_product(name,interest_rate,min_amount,max_amount,max_term) VALUES(?,?,?,?,?)")->execute([$_POST['name'], $_POST['rate'], $_POST['min'], $_POST['max'], $_POST['term']]);
    audit($pdo, 'product_add', $_POST['name']);
    flash('Loan product added.');
  }
  go('admin/settings.php');
}
ahead('Settings', 'settings'); ?>
<form method="post" class="box inl"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="act"
    value="limit"><b>Daily transfer limit per account (Ks)</b><input type="number" name="limit"
    value="<?= e(setting($pdo, 'daily_limit', 5000000)) ?>"><button class="btn sm">Save</button></form>
<h2>Loan products</h2>
<div class="scroll">
  <table class="tbl">
    <tr>
      <th>Name</th>
      <th>Rate %</th>
      <th>Min</th>
      <th>Max</th>
      <th>Max term</th>
      <th>Active</th>
      <th></th>
    </tr>
    <?php foreach ($pdo->query("SELECT * FROM loan_product ORDER BY id_product") as $x): ?>
      <tr>
        <form method="post"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="act"
            value="prod"><input type="hidden" name="id" value="<?= $x['id_product'] ?>">
          <td><input name="name" value="<?= e($x['name']) ?>"></td>
          <td><input name="rate" type="number" step="0.01" value="<?= $x['interest_rate'] ?>"></td>
          <td><input name="min" type="number" value="<?= $x['min_amount'] ?>"></td>
          <td><input name="max" type="number" value="<?= $x['max_amount'] ?>"></td>
          <td><input name="term" type="number" value="<?= $x['max_term'] ?>"></td>
          <td><input type="checkbox" name="active" <?= $x['active'] ? 'checked' : '' ?>></td>
          <td><button class="btn sm">Save</button></td>
        </form>
      </tr><?php endforeach; ?>
    <tr>
      <form method="post"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="act"
          value="newprod">
        <td><input name="name" placeholder="New product" required></td>
        <td><input name="rate" type="number" step="0.01" required></td>
        <td><input name="min" type="number" required></td>
        <td><input name="max" type="number" required></td>
        <td><input name="term" type="number" required></td>
        <td></td>
        <td><button class="btn sm">Add</button></td>
      </form>
    </tr>
  </table>
</div>
<h2>Audit log</h2>
<table class="tbl">
  <tr>
    <th>When</th>
    <th>Action</th>
    <th>Detail</th>
  </tr>
  <?php foreach ($pdo->query("SELECT * FROM audit_log ORDER BY id DESC LIMIT 30") as $x)
    echo '<tr><td>' . dt($x['created_at']) . '</td><td>' . e($x['action']) . '</td><td>' . e($x['detail']) . '</td></tr>'; ?>
</table>
<?php afoot();
