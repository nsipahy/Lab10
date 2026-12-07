<?php
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

$validEmail = 'james.bond@aetheris.com';

if (!isset($_SESSION['stored_password'])) {
    $_SESSION['stored_password'] = 'password123';
}
if (!isset($_SESSION['pto_balance'])) {
    $_SESSION['pto_balance'] = 18;
}
if (!isset($_SESSION['pto_log'])) {
    $_SESSION['pto_log'] = [];
}

$loginError = '';
$resetStatus = '';
$resetIsError = false;
$showResetForm = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'open_reset') {
        $showResetForm = true;
    } elseif ($action === 'cancel_reset') {
        $showResetForm = false;
    } elseif ($action === 'reset_password') {
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($newPassword === '') {
            $resetStatus = 'Please enter a new password.';
            $resetIsError = true;
            $showResetForm = true;
        } elseif ($newPassword !== $confirmPassword) {
            $resetStatus = 'Passwords do not match.';
            $resetIsError = true;
            $showResetForm = true;
        } else {
            $_SESSION['stored_password'] = $newPassword;
            $resetStatus = 'Password has been reset. You can now sign in with your new password.';
            $resetIsError = false;
            $showResetForm = false;
        }
    } elseif ($action === 'login') {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        // Direct plain-text comparison
        if ($email === $validEmail && $password === $_SESSION['stored_password']) {
            session_regenerate_id(true);
            $_SESSION['authenticated_user'] = $validEmail;
            header('Location: /login/');
            exit;
        }

        $loginError = 'Invalid email or password.';
    } elseif ($action === 'logout') {
        $savedPassword = $_SESSION['stored_password'];
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['stored_password'] = $savedPassword;
        $_SESSION['pto_balance'] = 18;
        $_SESSION['pto_log'] = [];
        header('Location: /login/');
        exit;
    } elseif ($action === 'request_pto' && isset($_SESSION['authenticated_user'])) {
        $days = filter_input(INPUT_POST, 'days', FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 30],
        ]);
        $note = trim((string)($_POST['note'] ?? ''));

        if ($days === false || $days === null || $note === '') {
            $resetStatus = 'Enter valid days (1-30) and a coverage note.';
            $resetIsError = true;
        } elseif ($days > $_SESSION['pto_balance']) {
            $resetStatus = 'Requested days exceed your remaining PTO balance.';
            $resetIsError = true;
        } else {
            $_SESSION['pto_balance'] -= $days;
            array_unshift($_SESSION['pto_log'], [
                'days' => $days,
                'note' => $note,
                'date' => date('Y-m-d'),
            ]);
            header('Location: /login/');
            exit;
        }
    }
}

$isAuthenticated = isset($_SESSION['authenticated_user']);
$currentUser = (string)($_SESSION['authenticated_user'] ?? '');
$ptoBalance = (int)$_SESSION['pto_balance'];
$ptoLog = is_array($_SESSION['pto_log']) ? $_SESSION['pto_log'] : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $isAuthenticated ? 'Employee Intranet | Aetheris Systems' : 'Employee Access | Aetheris Systems' ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
  </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased min-h-screen flex flex-col">

<?php if (!$isAuthenticated): ?>
  <main class="flex-1 flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg border border-slate-200/90 p-8">
      <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-2.5">
          <div class="w-9 h-9 rounded-lg bg-indigo-600 flex items-center justify-center text-white font-bold">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
            </svg>
          </div>
          <div>
            <h1 class="text-lg font-bold text-slate-900 leading-tight">Employee Portal</h1>
            <p class="text-xs text-slate-500">Aetheris Internal Network</p>
          </div>
        </div>
        <a href="/" class="text-xs font-medium text-slate-500 hover:text-indigo-600 transition">&larr; Public Site</a>
      </div>

      <?php if ($loginError !== ''): ?>
        <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs font-medium text-rose-700">
          <?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <?php if ($resetStatus !== ''): ?>
        <div class="mb-4 p-3 rounded-lg <?= $resetIsError ? 'bg-rose-50 border border-rose-200 text-rose-700' : 'bg-emerald-50 border border-emerald-200 text-emerald-700' ?> text-xs font-medium">
          <?= htmlspecialchars($resetStatus, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <?php if (!$showResetForm): ?>
        <!-- LOGIN FORM -->
        <form method="POST" action="/login/" class="space-y-4">
          <input type="hidden" name="action" value="login" />
          <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Corporate Email</label>
            <input id="email" name="email" type="email" required autocomplete="username" placeholder="employee@aetheris.com"
              class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600" />
          </div>

          <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" placeholder="Enter password"
              class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600" />
          </div>

          <button type="submit" class="w-full py-2.5 px-4 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm rounded-lg shadow-sm transition">
            Sign In
          </button>
        </form>

        <div class="mt-5 pt-4 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500">
          <span>User: <code class="text-slate-700 font-mono">employee@aetheris.com</code></span>
          <form method="POST" action="/login/" class="inline">
            <input type="hidden" name="action" value="open_reset" />
            <button type="submit" class="font-semibold text-indigo-600 hover:text-indigo-700">
              Reset Password
            </button>
          </form>
        </div>
      <?php else: ?>
        <!-- DIRECT RESET PASSWORD FORM (NO CURRENT PASSWORD REQUIRED) -->
        <form method="POST" action="/login/" class="space-y-4">
          <input type="hidden" name="action" value="reset_password" />
          <div>
            <label for="new_password" class="block text-sm font-medium text-slate-700 mb-1">New Password</label>
            <input id="new_password" name="new_password" type="text" required placeholder="Enter new password"
              class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600" />
          </div>

          <div>
            <label for="confirm_password" class="block text-sm font-medium text-slate-700 mb-1">Confirm New Password</label>
            <input id="confirm_password" name="confirm_password" type="text" required placeholder="Re-enter new password"
              class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600" />
          </div>

          <button type="submit" class="w-full py-2.5 px-4 bg-amber-600 hover:bg-amber-700 text-white font-semibold text-sm rounded-lg shadow-sm transition">
            Save New Password
          </button>
        </form>

        <form method="POST" action="/login/" class="mt-4 text-center">
          <input type="hidden" name="action" value="cancel_reset" />
          <button type="submit" class="text-xs font-medium text-slate-500 hover:text-slate-800">
            &larr; Back to Sign In
          </button>
        </form>
      <?php endif; ?>
    </div>
  </main>

<?php else: ?>
  <!-- PROTECTED EMPLOYEE DASHBOARD -->
  <div class="flex-1 flex flex-col">
    <header class="bg-slate-900 text-white border-b border-slate-800">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <span class="font-bold text-lg tracking-tight">Aetheris <span class="text-indigo-400 font-medium">Intranet</span></span>
          <span class="px-2 py-0.5 text-[11px] font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 rounded-full">PHP Session Active</span>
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

    <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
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

          <?php if ($resetStatus !== ''): ?>
            <div class="mb-3 p-2.5 rounded-lg <?= $resetIsError ? 'bg-rose-50 border border-rose-200 text-rose-700' : 'bg-emerald-50 border border-emerald-200 text-emerald-700' ?> text-xs font-medium">
              <?= htmlspecialchars($resetStatus, ENT_QUOTES, 'UTF-8') ?>
            </div>
          <?php endif; ?>

          <form method="POST" action="/login/" class="space-y-4">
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
    </div>
  </div>
<?php endif; ?>

</body>
</html>