<?php
require 'config.php';
need('customer');
$uid = user()['id'];
$accs = myAccounts($pdo);
$total = array_sum(array_column(array_filter($accs, fn($a) => $a['status'] === 'active'), 'balance'));
$h = (int) date('G');
$greet = $h < 12 ? 'Good Morning' : ($h < 17 ? 'Good Afternoon' : 'Good Evening');
$s = $pdo->prepare("SELECT ls.*,l.id_loan FROM loan_schedule ls JOIN loan l ON l.id_loan=ls.id_loan WHERE l.id_customer=? AND l.status='active' AND ls.status='pending' ORDER BY ls.due_date LIMIT 1");
$s->execute([$uid]);
$due = $s->fetch();
$s = $pdo->prepare(TXN_SQL . " WHERE fa.id_customer=? OR ta.id_customer=? ORDER BY t.id_txn DESC LIMIT 5");
$s->execute([$uid, $uid]);
$recent = $s->fetchAll();
head('Home'); ?>
<div class="greet"><span class="av"><?= e(strtoupper(substr(user()['name'], 0, 1))) ?></span>
    <div><small><?= $greet ?></small><b><?= e(user()['name']) ?></b></div>
</div>
<section class="bal"><small>Total Balance (Ks)</small>
    <div class="amt"><span id="bal"><?= number_format($total) ?></span><button class="eye"
            onclick="var b=document.getElementById('bal');if(b.dataset.h){b.textContent=b.dataset.h;delete b.dataset.h}else{b.dataset.h=b.textContent;b.textContent='******'}"
            aria-label="Show or hide balance"><?= ico('eye', 22) ?></button></div>
    <small><?= count($accs) ?> account(s) · Main: <?= e($accs[0]['account_no'] ?? '-') ?></small>
</section>
<div class="glass quick"><a href="cash.php?m=in"><i><?= ico('in') ?></i>Cash In</a><a
        href="cash.php?m=out"><i><?= ico('out') ?></i>Cash Out</a>
    <a href="transfer.php"><i><?= ico('transfer') ?></i>Transfer</a><a
        href="receive.php"><i><?= ico('recv') ?></i>Receive</a>
</div>
<div class="glass pad">
    <h2 class="tab">Popular</h2>
    <div class="grid4">
        <a href="accounts.php"><i><?= ico('bank') ?></i>Bank A/C</a><a
            href="history.php"><i><?= ico('history') ?></i>History</a><a href="loans.php"><i><?= ico('loan') ?></i>My
            Loans</a><a href="loans.php?apply=1"><i><?= ico('doc') ?></i>Apply Loan</a>
        <a href="loans.php?apply=1"><i><?= ico('calc') ?></i>Calculator</a><a
            href="profile.php"><i><?= ico('user') ?></i>Profile</a><a
            href="profile.php#security"><i><?= ico('lock') ?></i>Security</a><a
            href="history.php?type=transfer"><i><?= ico('transfer') ?></i>Transfers</a>
    </div>
</div>
<?php if ($due):
    $od = $due['due_date'] < date('Y-m-d'); ?><a class="due glass <?= $od ? 'late' : '' ?>"
        href="loan.php?id=<?= $due['id_loan'] ?>">
        <div><b><?= $od ? 'Loan installment overdue' : 'Loan installment due' ?></b><small>Loan #<?= $due['id_loan'] ?> ·
                <?= date('d M Y', strtotime($due['due_date'])) ?></small></div><span><?= ks($due['total']) ?></span>
    </a><?php endif; ?>
<div class="between">
    <h2>Recent activity</h2><a href="history.php">View all</a>
</div>
<?php txnRows($recent, $uid);
foot('home');