<?php
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

if (!isset($_SESSION['authenticated_user'])) {
    header('Location: /login/');
    exit;
}

if (!isset($_SESSION['pto_balance'])) {
    $_SESSION['pto_balance'] = 18;
}
if (!isset($_SESSION['pto_log'])) {
    $_SESSION['pto_log'] = [];
}

$ptoNotice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'request_pto') {
    $days = filter_input(INPUT_POST, 'days', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 30],
    ]);
    $note = trim((string)($_POST['note'] ?? ''));

    if ($days === false || $days === null || $note === '') {
        $ptoNotice = 'Enter valid days (1-30) and a coverage note.';
    } elseif ($days > $_SESSION['pto_balance']) {
        $ptoNotice = 'Requested days exceed your remaining PTO balance.';
    } else {
        $_SESSION['pto_balance'] -= $days;
        array_unshift($_SESSION['pto_log'], [
            'days' => $days,
            'note' => $note,
            'date' => date('Y-m-d'),
        ]);
        header('Location: /dashboard/');
        exit;
    }
}

$currentUser = (string)$_SESSION['authenticated_user'];
$ptoBalance = (int)$_SESSION['pto_balance'];
$ptoLog = is_array($_SESSION['pto_log']) ? $_SESSION['pto_log'] : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Employee Dashboard | Aetheris Systems</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
  </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased min-h-screen flex flex-col">
  <header class="bg-slate-900 text-white border-b border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <span class="font-bold text-lg tracking-tight">Aetheris <span class="text-indigo-400 font-medium">Dashboard</span></span>
        <span class="px-2 py-0.5 text-[11px] font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 rounded-full">Authenticated</span>
      </div>
      <div class="flex items-center gap-4">
        <span class="hidden sm:inline text-xs text-slate-300"><?= htmlspecialchars($currentUser, ENT_QUOTES, 'UTF-8') ?></span>
        <form method="POST" action="/login/" class="inline">
          <input type="hidden" name="action" value="logout" />
          <button type="submit" class="px-3.5 py-1.5 text-xs font-semibold bg-slate-800 hover:bg-rose-600 text-white rounded-lg border border-slate-700 transition">
            Logout
          </button>
        </form>
      </div>
    </div>
  </header>

  <main class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <div class="grid sm:grid-cols-3 gap-6">
      <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
        <div class="text-xs font-semibold uppercase text-slate-500">Available PTO Balance</div>
        <div class="mt-2 text-3xl font-extrabold text-slate-900"><?= $ptoBalance ?> Days</div>
        <div class="mt-1 text-xs text-emerald-600 font-medium">Stored in PHP session</div>
      </div>
      <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
        <div class="text-xs font-semibold uppercase text-slate-500">Cluster Health</div>
        <div class="mt-2 text-3xl font-extrabold text-emerald-600">Operational</div>
        <div class="mt-1 text-xs text-slate-500">All 12 production nodes nominal</div>
      </div>
      <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
        <div class="text-xs font-semibold uppercase text-slate-500">Next Maintenance Window</div>
        <div class="mt-2 text-3xl font-extrabold text-slate-900">Sunday 02:00</div>
        <div class="mt-1 text-xs text-slate-500">EST &bull; Kernel security patching</div>
      </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-8">
      <div class="lg:col-span-2 space-y-6">
        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
          <h2 class="text-base font-bold text-slate-900 mb-4">Internal Engineering Bulletins</h2>
          <div class="space-y-4 divide-y divide-slate-100">
            <div class="pt-1">
              <div class="flex items-center justify-between">
                <span class="font-semibold text-sm text-slate-900">Q4 SSH Bastion Key Rotation</span>
                <span class="text-xs text-slate-400">Dec 2026</span>
              </div>
              <p class="text-sm text-slate-600 mt-1">All infrastructure engineers must rotate ed25519 keys on <code class="text-xs bg-slate-100 px-1.5 py-0.5 rounded">bastion-ott-01</code> before Friday at 17:00 EST.</p>
            </div>
            <div class="pt-4">
              <div class="flex items-center justify-between">
                <span class="font-semibold text-sm text-slate-900">Updated Incident Response Runbook (v4.2)</span>
                <span class="text-xs text-slate-400">Nov 2026</span>
              </div>
              <p class="text-sm text-slate-600 mt-1">Escalation contacts and automated failover procedures for customer Proxmox clusters have been updated.</p>
            </div>
          </div>
        </div>

        <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm">
          <h2 class="text-base font-bold text-slate-900 mb-4">Internal Documentation & Runbooks</h2>
          <div class="grid sm:grid-cols-2 gap-3 text-sm">
            <div class="p-3.5 rounded-lg border border-slate-200 flex items-center justify-between">
              <span class="font-medium text-slate-800">SOC2_Incident_Runbook.pdf</span>
              <span class="text-xs font-semibold text-indigo-600">Internal</span>
            </div>
            <div class="p-3.5 rounded-lg border border-slate-200 flex items-center justify-between">
              <span class="font-medium text-slate-800">VPN_WireGuard_Profiles.zip</span>
              <span class="text-xs font-semibold text-indigo-600">Internal</span>
            </div>
          </div>
        </div>
      </div>

      <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm h-fit">
        <h2 class="text-base font-bold text-slate-900 mb-4">Request Time Off</h2>

        <?php if ($ptoNotice !== ''): ?>
          <div class="mb-3 p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-800 font-medium">
            <?= htmlspecialchars($ptoNotice, ENT_QUOTES, 'UTF-8') ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="/dashboard/" class="space-y-4">
          <input type="hidden" name="action" value="request_pto" />
          <div>
            <label for="days" class="block text-xs font-semibold text-slate-700 mb-1">Days Requested</label>
            <input id="days" name="days" type="number" min="1" max="30" value="2" required class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
          </div>
          <div>
            <label for="note" class="block text-xs font-semibold text-slate-700 mb-1">Reason / Coverage Notes</label>
            <input id="note" name="note" type="text" required placeholder="e.g., On-call covered by Jordan" class="w-full px-3 py-2 rounded-lg border border-slate-300 text-sm" />
          </div>
          <button type="submit" class="w-full py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg transition">
            Submit Request
          </button>
        </form>

        <?php if (!empty($ptoLog)): ?>
          <div class="mt-4 space-y-2 text-xs">
            <?php foreach ($ptoLog as $entry): ?>
              <div class="p-2.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-800">
                Approved (<?= htmlspecialchars((string)$entry['date'], ENT_QUOTES, 'UTF-8') ?>): <?= (int)$entry['days'] ?> day(s) &mdash; <?= htmlspecialchars((string)$entry['note'], ENT_QUOTES, 'UTF-8') ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</body>
</html>