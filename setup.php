<?php
/**
 * ============================================================
 * CryptoVault - One-time Account Setup / Password Reset
 * ============================================================
 * WHY THIS EXISTS:
 * The demo and admin passwords in schema.sql are pre-hashed
 * strings. On some setups those hashes don't match, so login
 * fails with "email or password". This script fixes that by
 * generating the hashes with YOUR host's own PHP, which always
 * produces a compatible hash.
 *
 * HOW TO USE:
 *   1. Upload the whole project (this file sits in the root).
 *   2. Open in your browser:  https://yoursite.com/setup.php
 *   3. It creates/updates the admin + demo accounts.
 *   4. DELETE this file afterwards (important for security).
 *
 * You can also set your own passwords by adding query params:
 *   setup.php?admin_pass=YourAdminPass&demo_pass=YourDemoPass
 * ============================================================
 */

header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/backend/config/database.php';

$adminPass = isset($_GET['admin_pass']) ? (string) $_GET['admin_pass'] : 'admin123';
$demoPass  = isset($_GET['demo_pass'])  ? (string) $_GET['demo_pass']  : 'demo123';

$accounts = [
    [
        'uid' => '100001', 'name' => 'CryptoVault Admin', 'email' => 'admin@cryptovault.io',
        'pass' => $adminPass, 'role' => 'admin', 'kyc' => 'approved', 'ref' => 'ADMIN10',
        'type' => 'real', 'balance' => 0.00,
    ],
    [
        'uid' => '20000002', 'name' => 'Test User', 'email' => 'demo@cryptovault.io',
        'pass' => $demoPass, 'role' => 'user', 'kyc' => 'not_submitted', 'ref' => 'DEMO22',
        'type' => 'real', 'balance' => 0.00,
    ],
];

$results = [];
try {
    $pdo = db();
    foreach ($accounts as $a) {
        $hash = password_hash($a['pass'], PASSWORD_DEFAULT);

        // does the user already exist?
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$a['email']]);
        $existing = $stmt->fetch();

        if ($existing) {
            // update password + make sure the account is usable
            $pdo->prepare('UPDATE users SET password_hash = ?, role = ?, verified = 1, blocked = 0, kyc_status = ? WHERE email = ?')
                ->execute([$hash, $a['role'], $a['kyc'], $a['email']]);
            $userId = (int) $existing['id'];
            $results[] = "✅ Updated <b>{$a['email']}</b> (password reset to the value you set)";
        } else {
            // create fresh
            $pdo->prepare(
                'INSERT INTO users (uid, name, email, password_hash, role, verified, kyc_status, referral_code, account_type, available, frozen)
                 VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?, ?, 0)'
            )->execute([$a['uid'], $a['name'], $a['email'], $hash, $a['role'], $a['kyc'], $a['ref'], $a['type'], $a['balance']]);
            $userId = (int) $pdo->lastInsertId();
            $results[] = "✅ Created <b>{$a['email']}</b>";
        }

        // ensure a wallet row exists for this user
        $w = $pdo->prepare('SELECT id FROM wallets WHERE user_id = ?');
        $w->execute([$userId]);
        if (!$w->fetch()) {
            $pdo->prepare('INSERT INTO wallets (user_id, available, frozen, deposit_address) VALUES (?, ?, 0, ?)')
                ->execute([$userId, $a['balance'], 'T' . strtoupper(substr(md5($a['email']), 0, 16))]);
        } else {
            // keep wallet available in sync with the seed balance for the demo user
            $pdo->prepare('UPDATE wallets SET available = ? WHERE user_id = ?')->execute([$a['balance'], $userId]);
        }
        // sync the users.available too
        $pdo->prepare('UPDATE users SET available = ? WHERE id = ?')->execute([$a['balance'], $userId]);
    }
    $ok = true;
} catch (Throwable $e) {
    $ok = false;
    $err = $e->getMessage();
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CryptoVault Setup</title>
<style>
  body{font-family:'Segoe UI',Tahoma,sans-serif;background:#0b0e11;color:#eaecef;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:20px}
  .box{background:#161a1e;border:1px solid #2b3139;border-radius:18px;max-width:520px;width:100%;padding:30px;box-shadow:0 20px 60px rgba(0,0,0,.5)}
  h1{margin:0 0 6px;font-size:22px}
  .logo{width:44px;height:44px;border-radius:12px;background:linear-gradient(135deg,#fcd535,#0ecb81);display:flex;align-items:center;justify-content:center;font-weight:900;color:#000;margin-bottom:16px}
  .row{background:#0b0e11;border:1px solid #2b3139;border-radius:10px;padding:12px 14px;margin:8px 0;font-size:14px}
  .ok{color:#0ecb81} .err{color:#f6465d}
  .cred{background:rgba(252,213,53,.08);border:1px solid rgba(252,213,53,.3);border-radius:12px;padding:14px;margin-top:16px;font-size:14px}
  code{background:#0b0e11;padding:2px 7px;border-radius:6px;color:#fcd535}
  .warn{background:rgba(246,70,93,.1);border:1px solid rgba(246,70,93,.3);color:#f6465d;border-radius:12px;padding:14px;margin-top:16px;font-size:13px}
  a.btn{display:inline-block;margin-top:18px;background:#fcd535;color:#000;padding:12px 20px;border-radius:11px;text-decoration:none;font-weight:700}
</style>
</head>
<body>
  <div class="box">
    <div class="logo">CV</div>
    <h1>CryptoVault Setup</h1>
    <?php if ($ok): ?>
      <p class="muted" style="color:#848e9c">Accounts are ready. You can now sign in.</p>
      <?php foreach ($results as $r): ?><div class="row"><?= $r ?></div><?php endforeach; ?>
      <div class="cred">
        <b>Login details</b><br><br>
        Admin → <code>admin@cryptovault.io</code> / <code><?= htmlspecialchars($adminPass) ?></code><br>
        Demo → <code>demo@cryptovault.io</code> / <code><?= htmlspecialchars($demoPass) ?></code>
      </div>
      <div class="warn">
        ⚠️ For security, <b>delete setup.php</b> from your host now that setup is complete.
      </div>
      <a class="btn" href="login.html">Go to Login →</a>
    <?php else: ?>
      <p class="err">❌ Setup failed. The database connection or tables may not be ready.</p>
      <div class="row err"><?= htmlspecialchars($err ?? 'Unknown error') ?></div>
      <p style="color:#848e9c;font-size:13px">Make sure you (1) imported <code>database/schema.sql</code> in phpMyAdmin, and (2) put the correct database credentials in <code>backend/config/config.php</code>.</p>
    <?php endif; ?>
  </div>
</body>
</html>
