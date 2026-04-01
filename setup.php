<?php
/**
 * NEXUS MESSENGER — XAMPP Setup Script
 * ─────────────────────────────────────────────────────────
 * HOW TO USE:
 *  1. Copy the "messenger" folder into  C:\xampp\htdocs\
 *  2. Start Apache + MySQL from the XAMPP Control Panel
 *  3. Open this page:  http://localhost/messenger/setup.php
 *  4. Fix any red errors shown below
 *  5. Click "Launch" — then DELETE this file!
 * ─────────────────────────────────────────────────────────
 */

$errors   = [];
$warnings = [];
$success  = [];
$isWin    = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');

// ── Detect XAMPP htdocs location ────────────────────────
$htdocsPath   = $isWin ? 'C:\\xampp\\htdocs' : '/opt/lampp/htdocs';
$expectedRoot = $htdocsPath . ($isWin ? '\\' : '/') . 'messenger';

// ── 1. PHP version ──────────────────────────────────────
if (version_compare(PHP_VERSION, '7.4', '<')) {
    $errors[] = 'PHP 7.4+ is required. You have <strong>' . PHP_VERSION . '</strong>. '
              . 'Download a newer XAMPP from <a href="https://www.apachefriends.org" '
              . 'target="_blank" style="color:#c4b5fd">apachefriends.org</a>.';
} else {
    $success[] = 'PHP version OK &nbsp;<strong>' . PHP_VERSION . '</strong>';
}

// ── 2. Required PHP extensions ──────────────────────────
$required = ['pdo', 'pdo_mysql', 'gd', 'fileinfo', 'mbstring'];
foreach ($required as $ext) {
    if (!extension_loaded($ext)) {
        $fix = $isWin
            ? "Open <code>C:\\xampp\\php\\php.ini</code>, find <code>;extension=$ext</code> "
            . "and remove the semicolon, then restart Apache in the XAMPP Control Panel."
            : "Enable it in <code>/opt/lampp/etc/php.ini</code> and restart XAMPP.";
        $errors[] = "Missing PHP extension: <strong>$ext</strong><br><small>$fix</small>";
    } else {
        $success[] = "PHP extension <strong>$ext</strong> ✓";
    }
}

// ── 3. Apache mod_rewrite check ─────────────────────────
if (function_exists('apache_get_modules')) {
    if (in_array('mod_rewrite', apache_get_modules())) {
        $success[] = 'Apache <strong>mod_rewrite</strong> is enabled ✓';
    } else {
        $fix = $isWin
            ? "Open <code>C:\\xampp\\apache\\conf\\httpd.conf</code>, find "
            . "<code>#LoadModule rewrite_module</code> and remove the <code>#</code>, "
            . "then restart Apache."
            : "Edit <code>/opt/lampp/etc/httpd.conf</code> — uncomment the rewrite_module line.";
        $warnings[] = "Apache <strong>mod_rewrite</strong> is not enabled. "
                    . "Some security rules won't apply.<br><small>$fix</small>";
    }
}

// ── 4. AllowOverride check (.htaccess support) ───────────
// XAMPP ships with AllowOverride None by default for htdocs
// We detect this by checking if our .htaccess Options directive is honoured
// (indirect check — we look at the httpd.conf hint)
if ($isWin) {
    $httpdConf = 'C:\\xampp\\apache\\conf\\httpd.conf';
} else {
    $httpdConf = '/opt/lampp/etc/httpd.conf';
}
if (file_exists($httpdConf)) {
    $conf = file_get_contents($httpdConf);
    // Check for AllowOverride None on htdocs (common XAMPP default)
    if (preg_match('/AllowOverride\s+None/i', $conf)) {
        $warnings[] = '<strong>AllowOverride None</strong> detected in <code>'
                    . ($isWin ? 'C:\\xampp\\apache\\conf\\httpd.conf'
                               : '/opt/lampp/etc/httpd.conf')
                    . '</code>. '
                    . 'The <code>.htaccess</code> file may be ignored. '
                    . 'Change it to <code>AllowOverride All</code> for the htdocs directory, '
                    . 'then restart Apache. <a href="#htaccess-fix" style="color:#c4b5fd">'
                    . 'See fix below ↓</a>';
    } else {
        $success[] = 'Apache <strong>AllowOverride</strong> appears to allow .htaccess ✓';
    }
}

// ── 5. Database connection & schema install ──────────────
try {
    require_once __DIR__ . '/config/config.php';
    $db = getDB();
    $success[] = 'Database connected — <strong>' . DB_HOST . '</strong> / <strong>' . DB_NAME . '</strong> ✓';

    $sql        = file_get_contents(__DIR__ . '/config/schema.sql');
    $sql        = preg_replace('/\/\*.*?\*\//s', '', $sql);   // strip block comments
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $stmt) {
        if (trim($stmt) === '') continue;
        try {
            $db->exec($stmt);
        } catch (PDOException $e) {
            // 42S01 = table exists, safe to ignore on re-runs
            if (!in_array($e->getCode(), ['42S01', '1050', '1061', '42000'])) {
                throw $e;
            }
        }
    }
    $success[] = 'Database schema installed (tables created / already existed) ✓';
    $success[] = 'Demo accounts seeded — password for all: <strong>password</strong> ✓';

} catch (Exception $e) {
    $errors[] = 'Database error: <code>' . htmlspecialchars($e->getMessage()) . '</code><br>'
              . '<small>Check <strong>DB_USER</strong> / <strong>DB_PASS</strong> in '
              . '<code>config/config.php</code>. XAMPP default is user=<em>root</em>, '
              . 'password=<em>blank</em>. You can verify at '
              . '<a href="http://localhost/phpmyadmin" target="_blank" style="color:#c4b5fd">'
              . 'http://localhost/phpmyadmin</a>.</small>';
}

// ── 6. Create upload directories ────────────────────────
$uploadDirs = ['uploads', 'uploads/avatars', 'uploads/images', 'uploads/files'];
foreach ($uploadDirs as $rel) {
    $absPath = __DIR__ . DIRECTORY_SEPARATOR
             . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (!is_dir($absPath)) {
        if (@mkdir($absPath, 0777, true)) {
            $success[] = "Created upload folder: <code>$rel/</code> ✓";
        } else {
            $errors[] = "Could not create <code>$rel/</code>. "
                      . "Create it manually inside your <code>messenger</code> folder.";
            continue;
        }
    } else {
        $success[] = "Upload folder exists: <code>$rel/</code> ✓";
    }
    if (!is_writable($absPath)) {
        if ($isWin) {
            $errors[] = "<code>$rel/</code> is not writable. Right-click the folder in "
                      . "Explorer → Properties → Security → give <em>Users</em> Full Control.";
        } else {
            $errors[] = "<code>$rel/</code> is not writable. "
                      . "Run: <code>sudo chmod -R 777 $absPath</code>";
        }
    }
}

// ── 7. Validate APP_URL matches browser URL ──────────────
if (defined('APP_URL') && defined('APP_SUBFOLDER')) {
    $scheme       = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $detectedBase = $scheme . '://' . $_SERVER['HTTP_HOST'] . '/' . APP_SUBFOLDER;
    if (rtrim(APP_URL, '/') !== rtrim($detectedBase, '/')) {
        $warnings[] = 'URL mismatch: <code>APP_URL</code> in config.php is '
                    . '<strong>' . APP_URL . '</strong> but your browser shows '
                    . '<strong>' . $detectedBase . '</strong>.<br>'
                    . '<small>Open <code>config/config.php</code> and set '
                    . '<code>APP_SUBFOLDER</code> to match your actual folder name.</small>';
    } else {
        $success[] = 'APP_URL correct: <code>' . APP_URL . '</code> ✓';
    }
}

// ── 8. Detect if running from wrong location ─────────────
$currentDir = __DIR__;
if ($isWin) {
    if (stripos($currentDir, 'htdocs') === false) {
        $warnings[] = 'Your project does not appear to be inside <code>htdocs</code>. '
                    . 'Current path: <code>' . htmlspecialchars($currentDir) . '</code>. '
                    . 'Move it to <code>C:\\xampp\\htdocs\\messenger\\</code>.';
    } else {
        $success[] = 'Project is inside htdocs ✓ &nbsp;<small>(' . htmlspecialchars($currentDir) . ')</small>';
    }
} else {
    if (stripos($currentDir, 'htdocs') === false && stripos($currentDir, 'www') === false) {
        $warnings[] = 'Project may not be in the correct web root. '
                    . 'Path: <code>' . htmlspecialchars($currentDir) . '</code>.';
    } else {
        $success[] = 'Project path looks correct ✓ &nbsp;<small>(' . htmlspecialchars($currentDir) . ')</small>';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Nexus Messenger — XAMPP Setup</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{
  background:#09090f;color:#f0f0f8;
  font-family:'Segoe UI',system-ui,sans-serif;font-size:14px;
  min-height:100vh;display:flex;justify-content:center;
  padding:40px 16px;
}
.wrap{max-width:700px;width:100%}
.logo{font-size:30px;font-weight:900;letter-spacing:-1px;
  background:linear-gradient(135deg,#7c5cfc,#c15cfc);
  -webkit-background-clip:text;-webkit-text-fill-color:transparent;
  background-clip:text;margin-bottom:4px}
.tagline{color:#8888aa;font-size:13px;margin-bottom:30px}
.card{
  background:#111118;border:1px solid rgba(255,255,255,0.08);
  border-radius:14px;padding:24px;margin-bottom:18px;
}
.card-title{
  font-size:11px;font-weight:700;text-transform:uppercase;
  letter-spacing:.8px;color:#666688;margin-bottom:14px;
  display:flex;align-items:center;gap:8px;
}
.item{
  display:flex;align-items:flex-start;gap:10px;
  padding:9px 0;border-bottom:1px solid rgba(255,255,255,0.04);
  line-height:1.55;
}
.item:last-child{border:none;padding-bottom:0}
.ic{flex-shrink:0;font-size:14px;margin-top:1px}
.ok  .ic{color:#4ade80} .ok {color:#d4fae8}
.err .ic{color:#f87171} .err{color:#fde8e8}
.wrn .ic{color:#fbbf24} .wrn{color:#fef3c7}
code{
  background:#1a1a2e;padding:2px 7px;border-radius:5px;
  font-size:11.5px;font-family:Consolas,monospace;color:#c4b5fd;
}
a{color:#a78bfa}
small{color:#8888aa;font-size:12px;display:block;margin-top:3px}
.btn{
  display:inline-block;margin-top:6px;padding:14px 32px;
  background:linear-gradient(135deg,#7c5cfc,#c15cfc);
  color:#fff;border-radius:11px;text-decoration:none;
  font-weight:700;font-size:15px;letter-spacing:.3px;
  box-shadow:0 4px 20px rgba(124,92,252,.35);
}
.btn:hover{opacity:.9}
.banner{border-radius:11px;padding:14px 18px;font-size:13px;margin-bottom:16px;line-height:1.65}
.b-err {background:rgba(248,113,113,.07);border:1px solid rgba(248,113,113,.2);color:#fca5a5}
.b-wrn {background:rgba(251,191,36,.07);border:1px solid rgba(251,191,36,.2);color:#fde68a}
.b-info{background:rgba(124,92,252,.07);border:1px solid rgba(124,92,252,.2);color:#c4b5fd}
.b-ok  {background:rgba(74,222,128,.06);border:1px solid rgba(74,222,128,.18);color:#bbf7d0}
.step-grid{display:grid;grid-template-columns:28px 1fr;gap:6px 12px;align-items:start}
.step-num{
  width:28px;height:28px;border-radius:50%;flex-shrink:0;
  background:rgba(124,92,252,.2);color:#c4b5fd;
  display:flex;align-items:center;justify-content:center;
  font-weight:700;font-size:13px;margin-top:2px;
}
.step-body{padding:3px 0 10px}
.accounts{display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:10px;margin-top:14px}
.acc{background:#1a1a24;border:1px solid rgba(255,255,255,0.06);border-radius:9px;padding:13px}
.acc strong{display:block;font-size:14px;margin-bottom:4px}
.acc span{color:#8888aa;font-size:12px}
.pill{display:inline-block;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600}
.pill-admin{background:rgba(124,92,252,.2);color:#c4b5fd}
.pill-user {background:rgba(74,222,128,.15);color:#86efac}
hr{border:none;border-top:1px solid rgba(255,255,255,0.07);margin:6px 0 16px}
</style>
</head>
<body>
<div class="wrap">

  <div class="logo">⚡ Nexus Messenger</div>
  <div class="tagline">XAMPP Setup Checker &nbsp;·&nbsp; <?= date('Y-m-d H:i:s') ?>
    &nbsp;·&nbsp; PHP <?= PHP_VERSION ?>
    &nbsp;·&nbsp; <?= $isWin ? 'Windows' : 'Linux/macOS' ?>
  </div>

  <!-- Summary banners -->
  <?php if (!empty($errors)): ?>
  <div class="banner b-err">
    ❌ <strong><?= count($errors) ?> error<?= count($errors) > 1 ? 's' : '' ?> found.</strong>
    Fix each red item below, then <strong>refresh this page</strong>.
  </div>
  <?php endif; ?>
  <?php if (!empty($warnings)): ?>
  <div class="banner b-wrn">
    ⚠️ <strong><?= count($warnings) ?> warning<?= count($warnings) > 1 ? 's' : '' ?>.</strong>
    The app may work, but fixing these is recommended.
  </div>
  <?php endif; ?>
  <?php if (empty($errors) && empty($warnings)): ?>
  <div class="banner b-ok">✅ <strong>All checks passed!</strong> Your XAMPP environment is fully configured.</div>
  <?php endif; ?>

  <!-- Errors -->
  <?php if (!empty($errors)): ?>
  <div class="card" style="border-color:rgba(248,113,113,.2)">
    <div class="card-title"><span style="color:#f87171">●</span> Errors — must fix before launching</div>
    <?php foreach ($errors as $msg): ?>
    <div class="item err"><span class="ic">✗</span><span><?= $msg ?></span></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Warnings -->
  <?php if (!empty($warnings)): ?>
  <div class="card" style="border-color:rgba(251,191,36,.2)">
    <div class="card-title"><span style="color:#fbbf24">●</span> Warnings</div>
    <?php foreach ($warnings as $msg): ?>
    <div class="item wrn"><span class="ic">⚠</span><span><?= $msg ?></span></div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <!-- Successes -->
  <div class="card">
    <div class="card-title"><span style="color:#4ade80">●</span> Passed checks (<?= count($success) ?>)</div>
    <?php if (empty($success)): ?>
      <div class="item" style="color:#666688">No checks have passed yet.</div>
    <?php else: foreach ($success as $msg): ?>
      <div class="item ok"><span class="ic">✓</span><span><?= $msg ?></span></div>
    <?php endforeach; endif; ?>
  </div>

  <?php if (empty($errors)): ?>

  <!-- AllowOverride fix tip (always useful for XAMPP) -->
  <div class="banner b-info" id="htaccess-fix">
    💡 <strong>XAMPP Tip — Enable .htaccess support (if not done yet):</strong><br>
    Open <code><?= $isWin ? 'C:\\xampp\\apache\\conf\\httpd.conf' : '/opt/lampp/etc/httpd.conf' ?></code>
    and find the block for <code>htdocs</code>. Change <code>AllowOverride None</code>
    to <code>AllowOverride All</code>, save, then click <strong>Restart</strong> in the
    XAMPP Control Panel. This enables the <code>.htaccess</code> security rules.
  </div>

  <!-- Security warning -->
  <div class="banner b-wrn">
    🔐 <strong>Security reminder:</strong> Delete <code>setup.php</code> from
    <code><?= $isWin ? 'C:\\xampp\\htdocs\\messenger\\' : '/opt/lampp/htdocs/messenger/' ?></code>
    immediately after you launch the app. Anyone who can reach this file could re-run setup.
  </div>

  <!-- Demo accounts -->
  <div class="card">
    <div class="card-title">👤 Demo Accounts &nbsp;(all use password: <code>password</code>)</div>
    <div class="accounts">
      <div class="acc">
        <strong>Admin &nbsp;<span class="pill pill-admin">admin</span></strong>
        <span>admin@nexusmessenger.com</span>
        <span style="color:#c4b5fd;font-size:11px;margin-top:5px;display:block">
          Has access to /admin/ dashboard
        </span>
      </div>
      <div class="acc">
        <strong>Alice &nbsp;<span class="pill pill-user">user</span></strong>
        <span>alice@example.com</span>
      </div>
      <div class="acc">
        <strong>Bob &nbsp;<span class="pill pill-user">user</span></strong>
        <span>bob@example.com</span>
      </div>
    </div>
  </div>

  <a href="index.php" class="btn">🚀 Launch Nexus Messenger</a>

  <?php else: ?>

  <!-- XAMPP fix guide when there are errors -->
  <div class="card">
    <div class="card-title">🛠 XAMPP Quick-Fix Guide</div>
    <div class="step-grid">
      <div class="step-num">1</div>
      <div class="step-body">
        Open the <strong>XAMPP Control Panel</strong> and make sure both
        <strong>Apache</strong> and <strong>MySQL</strong> show a green
        "Running" status. Click <em>Start</em> on each if not.
      </div>
      <div class="step-num">2</div>
      <div class="step-body">
        Confirm the <code>messenger</code> folder is inside
        <code><?= $isWin ? 'C:\\xampp\\htdocs\\' : '/opt/lampp/htdocs/' ?></code>
        — not in a subfolder of that, and not on your Desktop.
      </div>
      <div class="step-num">3</div>
      <div class="step-body">
        If database connection failed: open
        <a href="http://localhost/phpmyadmin" target="_blank">http://localhost/phpmyadmin</a>
        and log in with <code>root</code> / (blank password). If you can log in,
        the credentials in <code>config/config.php</code> are correct — just
        refresh this page.
      </div>
      <div class="step-num">4</div>
      <div class="step-body">
        For missing PHP extensions: open
        <code><?= $isWin ? 'C:\\xampp\\php\\php.ini' : '/opt/lampp/etc/php.ini' ?></code>,
        find the line for the missing extension (e.g. <code>;extension=pdo_mysql</code>)
        and remove the leading <code>;</code>. Save, then <strong>Restart Apache</strong>
        in the Control Panel.
      </div>
      <div class="step-num">5</div>
      <div class="step-body">
        Refresh this setup page — all items should turn green before launching.
      </div>
    </div>
  </div>

  <?php endif; ?>

</div><!-- /wrap -->
</body>
</html>
