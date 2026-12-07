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

$baseDir = realpath(__DIR__ . '/library');
if ($baseDir === false) {
    $baseDir = __DIR__ . '/library';
    if (!is_dir($baseDir)) {
        @mkdir($baseDir, 0750, true);
    }
    $baseDir = realpath($baseDir) ?: $baseDir;
}

// Seed sample folders and files if library is empty
$existingEntries = @scandir($baseDir);
if ($existingEntries !== false && count(array_diff($existingEntries, ['.', '..'])) === 0) {
    @mkdir($baseDir . '/Runbooks', 0750, true);
    @mkdir($baseDir . '/Policies', 0750, true);
    @file_put_contents(
        $baseDir . '/Runbooks/Incident_Escalation.txt',
        "Aetheris Systems - Incident Escalation Runbook\n1. Verify node health\n2. Collect system logs\n3. Escalate to on-call engineer\n"
    );
    @file_put_contents(
        $baseDir . '/Runbooks/Proxmox_Failover.txt',
        "Proxmox Cluster Failover Notes\n- Check quorum status\n- Migrate affected VMs cleanly\n"
    );
    @file_put_contents(
        $baseDir . '/Policies/Access_Control_Policy.txt',
        "Aetheris Internal Access Control Policy\nAuthorized account: james.bond@aetheris.com\n"
    );
}

function sanitizeRelativePath(string $relPath): string
{
    $relPath = str_replace('\\', '/', $relPath);
    $parts = explode('/', $relPath);
    $safe = [];
    foreach ($parts as $part) {
        if ($part === '' || $part === '.' || $part === '..') {
            continue;
        }
        $safe[] = $part;
    }
    return implode('/', $safe);
}

function resolveSafePath(string $baseDir, string $relPath): ?string
{
    $cleanRel = sanitizeRelativePath($relPath);
    $candidate = $cleanRel === '' ? $baseDir : $baseDir . '/' . $cleanRel;
    $resolved = realpath($candidate);
    if ($resolved === false) {
        return null;
    }
    if ($resolved !== $baseDir && strpos($resolved, $baseDir . DIRECTORY_SEPARATOR) !== 0) {
        return null;
    }
    return $resolved;
}

function formatBytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    $units = ['KB', 'MB', 'GB', 'TB'];
    $value = $bytes / 1024;
    foreach ($units as $unit) {
        if ($value < 1024) {
            return number_format($value, 1) . ' ' . $unit;
        }
        $value /= 1024;
    }
    return number_format($value, 1) . ' PB';
}

$currentRel = sanitizeRelativePath((string)($_GET['dir'] ?? ''));
$currentDir = resolveSafePath($baseDir, $currentRel);
if ($currentDir === null || !is_dir($currentDir)) {
    $currentRel = '';
    $currentDir = $baseDir;
}

$searchQuery = trim((string)($_GET['q'] ?? ''));
$notice = '';

// Handle file download
if (isset($_GET['download'])) {
    $dlRel = sanitizeRelativePath((string)$_GET['download']);
    $dlPath = resolveSafePath($baseDir, $dlRel);
    if ($dlPath !== null && is_file($dlPath)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($dlPath) . '"');
        header('Content-Length: ' . (string)filesize($dlPath));
        readfile($dlPath);
        exit;
    }
    $notice = 'Requested file was not found.';
}

$rawItems = @scandir($currentDir);
$folders = [];
$files = [];

if ($rawItems !== false) {
    foreach ($rawItems as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        if ($searchQuery !== '' && stripos($item, $searchQuery) === false) {
            continue;
        }
        $fullPath = $currentDir . DIRECTORY_SEPARATOR . $item;
        $relItemPath = $currentRel === '' ? $item : $currentRel . '/' . $item;
        $entry = [
            'name' => $item,
            'rel' => $relItemPath,
            'modified' => date('M d, Y H:i', (int)@filemtime($fullPath)),
            'size' => is_dir($fullPath) ? '—' : formatBytes((int)@filesize($fullPath)),
            'ext' => is_dir($fullPath) ? 'Folder' : strtoupper(pathinfo($item, PATHINFO_EXTENSION) ?: 'FILE'),
        ];
        if (is_dir($fullPath)) {
            $folders[] = $entry;
        } else {
            $files[] = $entry;
        }
    }
}

usort($folders, fn($a, $b) => strcasecmp($a['name'], $b['name']));
usort($files, fn($a, $b) => strcasecmp($a['name'], $b['name']));
$entries = array_merge($folders, $files);

$breadcrumbs = [['label' => 'Documents', 'rel' => '']];
if ($currentRel !== '') {
    $acc = '';
    foreach (explode('/', $currentRel) as $seg) {
        $acc = $acc === '' ? $seg : $acc . '/' . $seg;
        $breadcrumbs[] = ['label' => $seg, 'rel' => $acc];
    }
}

$currentUser = (string)$_SESSION['authenticated_user'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Documents | Aetheris SharePoint Hub</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif; }
  </style>
</head>
<body class="bg-[#f3f2f1] text-slate-900 antialiased min-h-screen flex flex-col">

  <!-- SharePoint-style Top App Bar -->
  <header class="bg-[#0f6cbd] text-white h-12 px-4 flex items-center justify-between shadow-sm">
    <div class="flex items-center gap-3">
      <div class="grid grid-cols-3 gap-0.5 w-4 h-4" aria-hidden="true">
        <span class="bg-white rounded-[1px]"></span><span class="bg-white rounded-[1px]"></span><span class="bg-white rounded-[1px]"></span>
        <span class="bg-white rounded-[1px]"></span><span class="bg-white rounded-[1px]"></span><span class="bg-white rounded-[1px]"></span>
        <span class="bg-white rounded-[1px]"></span><span class="bg-white rounded-[1px]"></span><span class="bg-white rounded-[1px]"></span>
      </div>
      <span class="font-semibold text-sm tracking-tight">Aetheris SharePoint</span>
      <span class="text-white/60 text-xs">/</span>
      <span class="text-xs font-medium text-white/95">Document Library</span>
    </div>

    <div class="flex items-center gap-3">
      <span class="hidden sm:inline text-xs bg-white/15 px-2.5 py-1 rounded-full">
        <?= htmlspecialchars($currentUser, ENT_QUOTES, 'UTF-8') ?>
      </span>
      <form method="POST" action="/login/" class="inline">
        <input type="hidden" name="action" value="logout" />
        <button type="submit" class="text-xs font-semibold bg-white/10 hover:bg-rose-600 px-3 py-1 rounded transition">
          Sign out
        </button>
      </form>
    </div>
  </header>

  <!-- Site Banner -->
  <div class="bg-white border-b border-slate-200 px-4 sm:px-6 py-4">
    <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-lg bg-[#0f6cbd]/10 text-[#0f6cbd] flex items-center justify-center font-bold text-sm border border-[#0f6cbd]/20">
          SP
        </div>
        <div>
          <h1 class="text-lg font-bold text-slate-900 leading-tight">Documents</h1>
          <p class="text-xs text-slate-500">Browse folders and download shared files</p>
        </div>
      </div>

      <form method="GET" action="/dashboard/" class="flex items-center gap-2 w-full sm:w-auto">
        <?php if ($currentRel !== ''): ?>
          <input type="hidden" name="dir" value="<?= htmlspecialchars($currentRel, ENT_QUOTES, 'UTF-8') ?>" />
        <?php endif; ?>
        <input type="text" name="q" value="<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"
          placeholder="Filter files or folders..."
          class="w-full sm:w-64 px-3 py-1.5 text-xs bg-slate-50 border border-slate-300 rounded focus:outline-none focus:ring-2 focus:ring-[#0f6cbd]" />
        <button type="submit" class="px-3 py-1.5 text-xs font-semibold bg-slate-800 hover:bg-slate-900 text-white rounded transition">
          Search
        </button>
        <?php if ($searchQuery !== ''): ?>
          <a href="/dashboard/<?= $currentRel !== '' ? '?dir=' . urlencode($currentRel) : '' ?>"
            class="px-2.5 py-1.5 text-xs font-medium text-slate-600 hover:text-slate-900">
            Clear
          </a>
        <?php endif; ?>
      </form>
    </div>
  </div>

  <!-- Main Workspace -->
  <div class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 grid lg:grid-cols-12 gap-6">

    <!-- Left Folder Navigation Sidebar -->
    <aside class="lg:col-span-3 space-y-4">
      <div class="bg-white rounded-lg border border-slate-200 p-3 shadow-2xs">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400 px-2.5 py-1.5">Folders</div>
        <nav class="space-y-1 text-sm">
          <a href="/dashboard/"
            class="flex items-center justify-between px-2.5 py-2 rounded <?= $currentRel === '' ? 'bg-[#0f6cbd]/10 text-[#0f6cbd] font-semibold' : 'text-slate-700 hover:bg-slate-100' ?> transition">
            <span>All Documents</span>
          </a>
          <?php foreach ($folders as $folder): ?>
            <a href="/dashboard/?dir=<?= urlencode($folder['rel']) ?>"
              class="flex items-center justify-between px-2.5 py-2 rounded <?= $currentRel === $folder['rel'] ? 'bg-[#0f6cbd]/10 text-[#0f6cbd] font-semibold' : 'text-slate-700 hover:bg-slate-100' ?> transition">
              <span class="truncate"><?= htmlspecialchars($folder['name'], ENT_QUOTES, 'UTF-8') ?></span>
              <span class="text-xs text-slate-400">&rsaquo;</span>
            </a>
          <?php endforeach; ?>
          <a href="/" class="flex items-center justify-between px-2.5 py-2 rounded text-slate-700 hover:bg-slate-100 transition border-t border-slate-100 mt-2 pt-2">
            <span>Public Site</span>
            <span class="text-xs text-slate-400">&nearr;</span>
          </a>
        </nav>
      </div>
    </aside>

    <!-- Document Library Pane -->
    <main class="lg:col-span-9 space-y-4">

      <!-- Breadcrumb Bar -->
      <div class="bg-white rounded-lg border border-slate-200 px-4 py-3 shadow-2xs flex flex-wrap items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-1.5 text-xs font-medium">
          <?php foreach ($breadcrumbs as $idx => $crumb): ?>
            <?php if ($idx > 0): ?>
              <span class="text-slate-400">/</span>
            <?php endif; ?>
            <a href="/dashboard/<?= $crumb['rel'] !== '' ? '?dir=' . urlencode($crumb['rel']) : '' ?>"
              class="<?= $idx === count($breadcrumbs) - 1 ? 'text-slate-900 font-semibold' : 'text-[#0f6cbd] hover:underline' ?>">
              <?= htmlspecialchars($crumb['label'], ENT_QUOTES, 'UTF-8') ?>
            </a>
          <?php endforeach; ?>
        </div>

        <span class="text-xs text-slate-500">
          <?= count($folders) ?> folder(s) &bull; <?= count($files) ?> file(s)
        </span>
      </div>

      <?php if ($notice !== ''): ?>
        <div class="p-3 rounded-lg border bg-rose-50 border-rose-200 text-rose-700 text-xs font-medium">
          <?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?>
        </div>
      <?php endif; ?>

      <!-- SharePoint-Style File & Folder Table -->
      <div class="bg-white rounded-lg border border-slate-200 shadow-2xs overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/80 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                <th class="py-2.5 px-4">Name</th>
                <th class="py-2.5 px-4">Type</th>
                <th class="py-2.5 px-4">Modified</th>
                <th class="py-2.5 px-4">File Size</th>
                <th class="py-2.5 px-4 text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs">
              <?php if ($currentRel !== ''): ?>
                <?php
                  $parentRel = dirname($currentRel);
                  if ($parentRel === '.' || $parentRel === '/') {
                      $parentRel = '';
                  }
                ?>
                <tr class="hover:bg-slate-50">
                  <td colspan="5" class="py-2.5 px-4">
                    <a href="/dashboard/<?= $parentRel !== '' ? '?dir=' . urlencode($parentRel) : '' ?>"
                      class="text-[#0f6cbd] font-semibold hover:underline">
                      &larr; Up one folder
                    </a>
                  </td>
                </tr>
              <?php endif; ?>

              <?php if (empty($entries)): ?>
                <tr>
                  <td colspan="5" class="py-10 px-4 text-center text-slate-400">
                    No folders or files found in this location.
                  </td>
                </tr>
              <?php else: ?>
                <?php foreach ($entries as $entry): ?>
                  <?php $isFolder = ($entry['ext'] === 'Folder'); ?>
                  <tr class="hover:bg-[#f3f2f1]/70 transition">
                    <td class="py-3 px-4 font-medium text-slate-900">
                      <?php if ($isFolder): ?>
                        <a href="/dashboard/?dir=<?= urlencode($entry['rel']) ?>"
                          class="inline-flex items-center gap-2 text-[#0f6cbd] font-semibold hover:underline">
                          <span class="inline-block w-4 h-4 rounded bg-amber-100 text-amber-700 text-[10px] font-bold leading-4 text-center">F</span>
                          <?= htmlspecialchars($entry['name'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                      <?php else: ?>
                        <a href="/dashboard/?<?= $currentRel !== '' ? 'dir=' . urlencode($currentRel) . '&' : '' ?>download=<?= urlencode($entry['rel']) ?>"
                          class="inline-flex items-center gap-2 text-slate-800 hover:text-[#0f6cbd] hover:underline">
                          <span class="inline-block w-4 h-4 rounded bg-blue-100 text-[#0f6cbd] text-[10px] font-bold leading-4 text-center">D</span>
                          <?= htmlspecialchars($entry['name'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                      <?php endif; ?>
                    </td>
                    <td class="py-3 px-4 text-slate-500">
                      <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold text-[10px]">
                        <?= htmlspecialchars($entry['ext'], ENT_QUOTES, 'UTF-8') ?>
                      </span>
                    </td>
                    <td class="py-3 px-4 text-slate-500 whitespace-nowrap"><?= htmlspecialchars($entry['modified'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="py-3 px-4 text-slate-500 whitespace-nowrap"><?= htmlspecialchars($entry['size'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="py-3 px-4 text-right whitespace-nowrap">
                      <?php if ($isFolder): ?>
                        <a href="/dashboard/?dir=<?= urlencode($entry['rel']) ?>"
                          class="inline-block px-2.5 py-1 rounded bg-slate-100 hover:bg-slate-200 text-slate-700 font-medium">
                          Open Folder
                        </a>
                      <?php else: ?>
                        <a href="/dashboard/?<?= $currentRel !== '' ? 'dir=' . urlencode($currentRel) . '&' : '' ?>download=<?= urlencode($entry['rel']) ?>"
                          class="inline-block px-2.5 py-1 rounded bg-[#0f6cbd] hover:bg-[#0c599d] text-white font-medium">
                          Download
                        </a>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

    </main>
  </div>
</body>
</html>