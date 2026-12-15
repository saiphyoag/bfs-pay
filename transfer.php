<?php
require 'config.php';
need('customer');
$uid = user()['id'];
$all = myAccounts($pdo);
$accs = array_values(array_filter($all, fn($a) => $a['status'] === 'active'));
$step = 'form';
$rcv = null;
$d = ['from' => (int) ($_GET['from'] ?? 0), 'to' => preg_replace('/\D/', '', $_GET['to'] ?? ''), 'amount' => ((int) ($_GET['amount'] ?? 0)) ?: '', 'note' => trim($_GET['note'] ?? '')];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $d = ['from' => (int) $_POST['from'], 'to' => preg_replace('/\D/', '', $_POST['to']), 'amount' => round((float) $_POST['amount']), 'note' => trim($_POST['note'] ?? '')];
  try {
    $mine = null;
    foreach ($accs as $a)
      if ($a['id_account'] == $d['from'])
        $mine = $a;
    if (!$mine)
      throw new Exception('Choose one of your active accounts.');
    $s = $pdo->prepare("SELECT a.*,c.name FROM account a JOIN customer c ON c.id_customer=a.id_customer WHERE a.account_no=? AND a.status='active'");
    $s->execute([$d['to']]);
    $rcv = $s->fetch();
    if (!$rcv)
      throw new Exception('Receiver account not found or not active.');
    if ($rcv['id_account'] == $mine['id_account'])
      throw new Exception('You cannot transfer to the same account.');
    if ($d['amount'] <= 0)
      throw new Exception('Enter an amount greater than zero.');
    if ($mine['balance'] < $d['amount'])
      throw new Exception('Insufficient balance.');
    if ($_POST['step'] === 'review')
      $step = 'review';
    else {
      if (!verifyPin($pdo, $_POST['pin'] ?? ''))
        throw new Exception('Incorrect PIN.');
      go('receipt.php?ref=' . moveMoney($pdo, 'transfer', $mine['id_account'], $rcv['id_account'], $d['amount'], $d['note']));
    }
  } catch (Exception $x) {
    flash($x->getMessage(), false);
    $step = 'form';
  }
}
$recent = [];
if ($all) {
  $ids = implode(',', array_map('intval', array_column($all, 'id_account')));
  $recent = $pdo->query("SELECT ta.account_no,tc.name,MAX(t.id_txn) m FROM txn t JOIN account ta ON ta.id_account=t.to_account JOIN customer tc ON tc.id_customer=ta.id_customer
   WHERE t.type='transfer' AND t.from_account IN ($ids) AND ta.id_customer<>$uid GROUP BY ta.account_no,tc.name ORDER BY m DESC LIMIT 6")->fetchAll();
}
head('Transfer');
if ($step === 'review'):
  $back = 'transfer.php?' . http_build_query(['from' => $d['from'], 'to' => $d['to'], 'amount' => $d['amount'], 'note' => $d['note']]); ?>
  <h1>Confirm transfer</h1>
  <form method="post" class="glass pad"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="step"
      value="confirm">
    <input type="hidden" name="from" value="<?= $d['from'] ?>"><input type="hidden" name="to"
      value="<?= e($d['to']) ?>"><input type="hidden" name="amount" value="<?= $d['amount'] ?>"><input type="hidden"
      name="note" value="<?= e($d['note']) ?>">
    <div class="center"><span class="av big"><?= e(strtoupper(substr($rcv['name'], 0, 1))) ?></span>
      <h2 style="margin:.5rem 0 0"><?= e($rcv['name']) ?></h2><small><?= e($rcv['account_no']) ?></small>
      <div class="big out" style="color:var(--ink)"><?= number_format($d['amount']) ?> Ks</div>
    </div>
    <dl class="kv">
      <dt>From</dt>
      <dd><?= e($mine['account_no']) ?></dd>
      <dt>Fee</dt>
      <dd>0 Ks</dd>
      <dt>Note</dt>
      <dd><?= e($d['note'] ?: '—') ?></dd>
    </dl>
    <label class="center">Enter your 6-digit PIN<input class="pin" type="password" name="pin" inputmode="numeric"
        maxlength="6" autocomplete="off" required autofocus></label>
    <button class="btn">Transfer <?= number_format($d['amount']) ?> Ks</button><a class="btn ghost"
      href="<?= e($back) ?>">Edit</a>
  </form>
<?php else: ?>
  <h1>Transfer</h1>
  <form method="post" id="xf"><input type="hidden" name="t" value="<?= csrf() ?>"><input type="hidden" name="step"
      value="review">
    <div class="glass pad"><small>From</small><select
        name="from"><?php foreach ($accs as $a)
          echo '<option value="' . $a['id_account'] . '"' . ($a['id_account'] == $d['from'] ? ' selected' : '') . '>' . e($a['account_no']) . ' — ' . ks($a['balance']) . '</option>'; ?></select>
    </div>
    <div class="glass pad"><small>To</small>
      <div class="toRow"><input name="to" id="to" inputmode="numeric" placeholder="Receiver account number"
          value="<?= e($d['to']) ?>" autocomplete="off" required><button type="button" class="btn sm ghost"
          onclick="scan()">Scan QR</button></div>
      <div id="who" class="who"></div>
      <?php if ($recent): ?><small>Recent</small>
        <div class="recent">
          <?php foreach ($recent as $r)
            echo '<button type="button" data-pick="' . e($r['account_no']) . '"><span class="av">' . e(strtoupper(substr($r['name'], 0, 1))) . '</span>' . e(explode(' ', $r['name'])[0]) . '</button>'; ?>
        </div><?php endif; ?>
    </div>
    <div class="glass pad"><small>Amount (Ks)</small><input class="bigin" name="amount" id="am" type="number" min="1"
        step="1" inputmode="numeric" placeholder="0" value="<?= e($d['amount']) ?>" required>
      <div class="chips">
        <?php foreach ([10000, 50000, 100000, 500000] as $v)
          echo '<button type="button" data-amt="' . $v . '">' . number_format($v) . '</button>'; ?>
      </div>
      <input name="note" id="nt" maxlength="100" placeholder="Add a note (optional)" value="<?= e($d['note']) ?>">
      <div class="chips">
        <?php foreach (['Rent', 'Food', 'Gift', 'Shopping'] as $v)
          echo '<button type="button" data-note="' . $v . '">' . $v . '</button>'; ?>
      </div>
    </div>
    <button class="btn">Continue</button>
    <p class="muted center">Daily limit: <?= ks(setting($pdo, 'daily_limit', 5000000)) ?></p>
  </form>
  <div id="scanbox" class="scanbox" hidden><video id="cam" playsinline muted></video>
    <p>Point the camera at a BFS Pay QR code</p><button type="button" class="btn ghost"
      onclick="stopScan()">Close</button>
  </div>
  <script>
    var to = document.getElementById('to'), who = document.getElementById('who'), tm = null, stream = null, live = false;
    function look() {
      clearTimeout(tm); who.className = 'who'; var v = to.value.replace(/\D/g, ''); if (v.length < 8) { who.textContent = ''; return }
      tm = setTimeout(function () { fetch('lookup.php?no=' + v).then(function (r) { return r.json() }).then(function (j) { who.className = 'who ' + (j.ok ? 'good' : 'badn'); who.textContent = j.ok ? '✓ ' + j.name : 'Account not found' }).catch(function () { who.textContent = '' }) }, 250)
    }
    to.addEventListener('input', look); look();
    function pick(v) { to.value = v; look(); document.getElementById('am').focus() }
    function setAmt(v) { document.getElementById('am').value = v }
    function setNote(v) { document.getElementById('nt').value = v }
    function fill(raw) {
      var m = raw.match(/^bfspay:\/\/(\d{8,16})(?:\?(.*))?$/i);
      if (m) { to.value = m[1]; var p = new URLSearchParams(m[2] || ''); if (p.get('amount')) setAmt(p.get('amount')); if (p.get('note')) setNote(p.get('note')) }
      else if (/^\d{8,16}$/.test(raw.trim())) to.value = raw.trim(); else { alert('This QR code is not a BFS Pay code.'); return }
      look()
    }
    async function scan() {
      if (!('BarcodeDetector' in window) || !navigator.mediaDevices) { alert('QR scanning is not supported in this browser. Please type the account number.'); return }
      try { stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }) } catch (e) { alert('Camera not available. Camera access needs HTTPS or localhost.'); return }
      var v = document.getElementById('cam'); v.srcObject = stream; await v.play(); document.getElementById('scanbox').hidden = false; live = true;
      var det = new BarcodeDetector({ formats: ['qr_code'] });
      (function loop() { if (!live) return; det.detect(v).then(function (r) { if (r.length) { fill(r[0].rawValue); stopScan() } else requestAnimationFrame(loop) }).catch(function () { requestAnimationFrame(loop) }) })()
    }
    function stopScan() { live = false; if (stream) stream.getTracks().forEach(function (t) { t.stop() }); document.getElementById('scanbox').hidden = true }
    document.addEventListener('click', function (e) {
      var b = e.target.closest && e.target.closest('button[data-amt],button[data-note],button[data-pick]'); if (!b) return;
      if (b.dataset.amt) setAmt(b.dataset.amt); else if (b.dataset.note) setNote(b.dataset.note); else if (b.dataset.pick) pick(b.dataset.pick)
    });
  </script>
<?php endif;
foot('home');