<?php
function txTable($rows)
{
  $p = fn($n, $no) => $n ? e($n) . ' <small>' . e($no) . '</small>' : '<small>Bank / Cash</small>';
  echo '<div class="scroll"><table class="tbl"><tr><th>ID</th><th>Type</th><th>From</th><th>To</th><th>Amount</th><th>Note</th><th>Date &amp; time</th></tr>';
  foreach ($rows as $t)
    echo '<tr><td><a href="' . BASE . '/receipt.php?ref=' . e($t['txn_ref']) . '">' . e($t['txn_ref']) . '</a></td><td>' . e(str_replace('_', ' ', $t['type'])) . '</td><td>' . $p($t['fname'], $t['fno']) . '</td><td>' . $p($t['tname'], $t['tno']) . '</td><td><b>' . ks($t['amount']) . '</b></td><td>' . e($t['note']) . '</td><td>' . dt($t['created_at']) . '</td></tr>';
  if (!$rows)
    echo '<tr><td colspan="7" class="muted">No transactions.</td></tr>';
  echo '</table></div>';
}
