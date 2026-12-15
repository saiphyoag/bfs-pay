<?php
require '../config.php';
need('admin');
$n = fn($q) => $pdo->query($q)->fetchColumn();
$st = [
    ['Customers', $n("SELECT COUNT(*) FROM customer WHERE role='customer'")],
    ['Deposits held', ks($n("SELECT COALESCE(SUM(balance),0) FROM account WHERE status<>'closed'"))],
    ['Transactions today', $n("SELECT COUNT(*) FROM txn WHERE DATE(created_at)=CURDATE()")],
    ['Volume today', ks($n("SELECT COALESCE(SUM(amount),0) FROM txn WHERE DATE(created_at)=CURDATE()"))],
    ['Loans awaiting review', $n("SELECT COUNT(*) FROM loan WHERE status='pending'")],
    ['Loans to disburse', $n("SELECT COUNT(*) FROM loan WHERE status='approved'")],
    ['Outstanding principal', ks($n("SELECT COALESCE(SUM(s.principal),0) FROM loan_schedule s JOIN loan l ON l.id_loan=s.id_loan WHERE l.status='active' AND s.status='pending'"))],
    ['Overdue installments', $n("SELECT COUNT(*) FROM loan_schedule WHERE status='pending' AND due_date<CURDATE()")]
];
ahead('Dashboard', 'index'); ?>
<div class="cards"><?php foreach ($st as $x)
    echo '<div class="stat"><small>' . $x[0] . '</small><b>' . $x[1] . '</b></div>'; ?>
</div>
<h2>Loan applications waiting</h2>
<?php $r = $pdo->query("SELECT l.*,c.name FROM loan l JOIN customer c ON c.id_customer=l.id_customer WHERE l.status IN ('pending','approved') ORDER BY l.id_loan LIMIT 10")->fetchAll();
if (!$r)
    echo '<p class="muted">Nothing waiting.</p>';
else {
    echo '<table class="tbl"><tr><th>Loan</th><th>Customer</th><th>Amount</th><th>Term</th><th>Status</th><th></th></tr>';
    foreach ($r as $x)
        echo '<tr><td>#' . $x['id_loan'] . '</td><td>' . e($x['name']) . '</td><td>' . ks($x['amount']) . '</td><td>' . $x['term'] . ' mo</td><td>' . chip($x['status']) . '</td><td><a href="loans.php?id=' . $x['id_loan'] . '">Open</a></td></tr>';
    echo '</table>';
} ?>
<h2>Recent transactions</h2>
<?php $rows = $pdo->query(TXN_SQL . " ORDER BY t.id_txn DESC LIMIT 8")->fetchAll();
require 'txtable.php';
txTable($rows);
afoot();
