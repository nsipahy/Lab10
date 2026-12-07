<?php
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

if (!isset($_SESSION['users']) || !is_array($_SESSION['users'])) {
    $_SESSION['users'] = [
        'james.bond@aetheris.com' => 'password123'
    ];
}

// If already logged in, send straight to /dashboard/
if (isset($_SESSION['authenticated_user']) && ($_POST['action'] ?? '') !== 'logout') {
    header('Location: /dashboard/');
    exit;
}

$loginError = '';
$resetStatus = '';
$resetIsError = false;
$showResetForm = false;
$resetUsernamePrefill = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'open_reset') {
        $showResetForm = true;
        $resetUsernamePrefill = '';
    } elseif ($action === 'cancel_reset') {
        $showResetForm = false;
        $resetUsernamePrefill = '';
    } elseif ($action === 'reset_password') {
        $targetUser = strtolower(trim((string)($_POST['reset_username'] ?? '')));
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');
        $resetUsernamePrefill = $targetUser;

        if ($targetUser === '') {
            $resetStatus = 'Please enter the username (email) to reset.';
            $resetIsError = true;
            $showResetForm = true;
        } elseif ($newPassword === '') {
            $resetStatus = 'Please enter a new password.';
            $resetIsError = true;
            $showResetForm = true;
        } elseif ($newPassword !== $confirmPassword) {
            $resetStatus = 'Passwords do not match.';
            $resetIsError = true;
            $showResetForm = true;
        } else {
            $_SESSION['users'][$targetUser] = $newPassword;
            $resetStatus = "Password updated for {$targetUser}. You can now sign in with it.";
            $resetIsError = false;
            $showResetForm = false;
            $resetUsernamePrefill = '';
        }
    } elseif ($action === 'login') {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if (isset($_SESSION['users'][$email]) && $password === $_SESSION['users'][$email]) {
            session_regenerate_id(true);
            $_SESSION['authenticated_user'] = $email;
            header('Location: /dashboard/');
            exit;
        }

        $loginError = 'Invalid username or password.';
    } elseif ($action === 'logout') {
        $savedUsers = $_SESSION['users'];
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['users'] = $savedUsers;
        header('Location: /login/');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Employee Access | Aetheris Systems</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
  </style>
</head>
<body class="bg-slate-100 text-slate-900 antialiased min-h-screen flex flex-col">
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
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Username / Corporate Email</label>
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
          <span>Example: <code class="text-slate-700 font-mono">employee@aetheris.com</code></span>
          <form method="POST" action="/login/" class="inline">
            <input type="hidden" name="action" value="open_reset" />
            <button type="submit" class="font-semibold text-indigo-600 hover:text-indigo-700">
              Reset Password
            </button>
          </form>
        </div>
      <?php else: ?>
        <!-- RESET PASSWORD FORM WITH EMPTY USERNAME FIELD -->
        <form method="POST" action="/login/" class="space-y-4">
          <input type="hidden" name="action" value="reset_password" />
          <div>
            <label for="reset_username" class="block text-sm font-medium text-slate-700 mb-1">Username to Reset</label>
            <input id="reset_username" name="reset_username" type="email" required autocomplete="off"
              value="<?= htmlspecialchars($resetUsernamePrefill, ENT_QUOTES, 'UTF-8') ?>"
              placeholder="employee@aetheris.com"
              class="w-full px-3.5 py-2.5 rounded-lg border border-slate-300 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600" />
          </div>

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
</body>
</html>