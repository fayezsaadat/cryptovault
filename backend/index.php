<?php
/**
 * ============================================================
 * CryptoVault (Educational Demo) - Single Backend Router
 * ============================================================
 * Every frontend request comes here:
 *     ./backend/index.php?action=<name>
 * and gets a JSON response. Everything is written to MySQL.
 *
 * Auth model (simple, good enough for a demo):
 *   After login the frontend receives the user's id and sends it
 *   back on every request as "Authorization: Bearer <id>".
 *   For a production app you would swap this for JWT or PHP
 *   sessions, but the data-persistence flow is identical.
 * ============================================================
 */

error_reporting(E_ALL);
ini_set('display_errors', '0'); // never print PHP errors into JSON

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/helpers.php';

$action = trim((string) ($_GET['action'] ?? ''));
$data   = input();

/** Return the user id from the Authorization: Bearer <id> header. */
function current_user_id(): ?int
{
    return get_auth_user_id();
}

/** Guard: require a logged-in user, else 401. */
function require_user(): int
{
    $id = current_user_id();
    if (!$id) {
        json_response(['ok' => false, 'message' => 'Not authenticated'], 401);
    }
    return $id;
}

/** Guard: require an admin, else 403. */
function require_admin(): void
{
    if (!verify_admin()) {
        json_response(['ok' => false, 'message' => 'Admin access required'], 403);
    }
}

/** Add a notification row for a user. */
function notify(int $userId, string $title, string $body): void
{
    db()->prepare('INSERT INTO notifications (user_id, title, body) VALUES (?, ?, ?)')
        ->execute([$userId, $title, $body]);
}

try {
    switch ($action) {

        /* ==================== AUTH ==================== */

        case 'register': {
            $email = strtolower(trim($data['email'] ?? ''));
            $password = (string) ($data['password'] ?? '');
            $name = trim($data['name'] ?? '') ?: (explode('@', $email)[0] ?? 'Investor');

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
                json_response(['ok' => false, 'message' => 'Valid email and 6+ char password required']);
            }

            $exists = db()->prepare('SELECT id FROM users WHERE email = ?');
            $exists->execute([$email]);
            if ($exists->fetch()) {
                json_response(['ok' => false, 'message' => 'Email already registered']);
            }

            $otp = (string) random_int(100000, 999999);
            $uid = (string) random_int(10000000, 99999999);
            $referralCode = 'CV' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
            // All accounts are real. New accounts always start with a zero balance.
            $accountType = 'real';
            $invite = trim($data['invitedBy'] ?? '') ?: null;
            $startBalance = 0.00;

            $stmt = db()->prepare(
                'INSERT INTO users (uid, name, email, password_hash, role, otp, verified, referral_code, referred_by, account_type, available, frozen)
                 VALUES (?, ?, ?, ?, "user", ?, 0, ?, ?, ?, ?, 0)'
            );
            $stmt->execute([$uid, $name, $email, password_hash($password, PASSWORD_DEFAULT), $otp, $referralCode, $invite, $accountType, $startBalance]);
            $userId = (int) db()->lastInsertId();

            db()->prepare('INSERT INTO wallets (user_id, available, frozen, deposit_address) VALUES (?, 0, 0, ?)')
                ->execute([$userId, 'T' . strtoupper(substr(bin2hex(random_bytes(8)), 0, 16))]);

            // The OTP is returned so you can verify without email set up. Remove in production.
            json_response(['ok' => true, 'message' => 'Registered', 'otp_demo' => $otp, 'uid' => $uid, 'user_id' => $userId]);
            break;
        }

        case 'verify': {
            $email = strtolower(trim($data['email'] ?? ''));
            $otp = trim($data['otp'] ?? '');
            $stmt = db()->prepare('SELECT id, verified FROM users WHERE email = ? AND otp = ?');
            $stmt->execute([$email, $otp]);
            $u = $stmt->fetch();
            if (!$u) {
                json_response(['ok' => false, 'message' => 'Invalid OTP']);
            }
            // No starting bonus. Accounts begin at zero and are funded via deposits.
            db()->prepare('UPDATE users SET verified = 1, otp = NULL WHERE id = ?')
                ->execute([$u['id']]);
            notify((int) $u['id'], 'Welcome to CryptoVault', 'Your account is verified. Make a deposit to start trading.');
            json_response(['ok' => true, 'message' => 'Verified', 'user_id' => (int) $u['id']]);
            break;
        }

        case 'login': {
            $email = strtolower(trim($data['email'] ?? ''));
            $password = (string) ($data['password'] ?? '');
            $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $u = $stmt->fetch();
            if (!$u || !password_verify($password, $u['password_hash'])) {
                json_response(['ok' => false, 'message' => 'Invalid email or password']);
            }
            if ((int) $u['blocked'] === 1) {
                json_response(['ok' => false, 'message' => 'Account is blocked']);
            }
            if ((int) $u['verified'] !== 1) {
                json_response(['ok' => false, 'message' => 'Please verify your email first', 'needs_verify' => true]);
            }
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
            $device = substr($_SERVER['HTTP_USER_AGENT'] ?? 'unknown', 0, 200);
            db()->prepare('INSERT INTO login_history (user_id, ip, device) VALUES (?, ?, ?)')
                ->execute([$u['id'], $ip, $device]);

            unset($u['password_hash'], $u['otp']);
            // token = user id (see auth model note at top).
            json_response(['ok' => true, 'message' => 'Signed in', 'token' => (string) $u['id'], 'user' => $u]);
            break;
        }

        case 'me': {
            $id = require_user();
            $stmt = db()->prepare('SELECT id, uid, name, email, role, verified, kyc_status, referral_code, referred_by, two_factor, account_type, available, frozen, created_at FROM users WHERE id = ?');
            $stmt->execute([$id]);
            $u = $stmt->fetch();
            if (!$u) json_response(['ok' => false, 'message' => 'User not found'], 404);
            json_response(['ok' => true, 'user' => $u]);
            break;
        }

        /* ==================== WALLET / TRANSACTIONS ==================== */

        case 'get_wallet': {
            $id = require_user();
            $stmt = db()->prepare('SELECT available, frozen, deposit_address FROM wallets WHERE user_id = ?');
            $stmt->execute([$id]);
            $w = $stmt->fetch() ?: ['available' => 0, 'frozen' => 0, 'deposit_address' => ''];
            json_response(['ok' => true, 'wallet' => $w, 'deposit_addresses' => getDepositAddresses()]);
            break;
        }

        case 'get_ledger': {
            $id = require_user();
            $stmt = db()->prepare('SELECT * FROM ledger WHERE user_id = ? ORDER BY id DESC LIMIT 200');
            $stmt->execute([$id]);
            json_response(['ok' => true, 'ledger' => $stmt->fetchAll()]);
            break;
        }

        case 'create_recharge': {
            $id = require_user();
            $amount = round((float) ($data['amount'] ?? 0), 2);
            if ($amount <= 0) json_response(['ok' => false, 'message' => 'Amount must be positive']);
            $note = 'Deposit via ' . preg_replace('/[^A-Z0-9]/', '', strtoupper($data['network'] ?? 'USDT'));
            db()->prepare('INSERT INTO ledger (user_id, type, amount, status, note) VALUES (?, "recharge", ?, "pending", ?)')
                ->execute([$id, $amount, $note]);
            notify($id, 'Deposit submitted', "{$amount} USDT is pending review.");
            json_response(['ok' => true, 'message' => 'Deposit request submitted']);
            break;
        }

        case 'create_withdraw': {
            $id = require_user();
            $amount = round((float) ($data['amount'] ?? 0), 2);
            $address = trim($data['address'] ?? '');
            if ($amount <= 0 || $address === '') json_response(['ok' => false, 'message' => 'Amount and address required']);

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('SELECT available FROM users WHERE id = ? FOR UPDATE');
                $stmt->execute([$id]);
                $u = $stmt->fetch();
                if (!$u || (float) $u['available'] < $amount) {
                    $pdo->rollBack();
                    json_response(['ok' => false, 'message' => 'Insufficient balance']);
                }
                $pdo->prepare('UPDATE users SET available = available - ?, frozen = frozen + ? WHERE id = ?')
                    ->execute([$amount, $amount, $id]);
                $pdo->prepare('UPDATE wallets SET available = available - ?, frozen = frozen + ? WHERE user_id = ?')
                    ->execute([$amount, $amount, $id]);
                $net = preg_replace('/[^A-Z0-9]/', '', strtoupper($data['network'] ?? 'USDT'));
                $pdo->prepare('INSERT INTO ledger (user_id, type, amount, status, note) VALUES (?, "withdraw", ?, "pending", ?)')
                    ->execute([$id, $amount, "Withdraw {$net} to {$address}"]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            notify($id, 'Withdrawal submitted', "{$amount} USDT is frozen and pending review.");
            json_response(['ok' => true, 'message' => 'Withdrawal request submitted']);
            break;
        }

        case 'internal_transfer': {
            $id = require_user();
            $toUid = trim($data['to_uid'] ?? '');
            $amount = round((float) ($data['amount'] ?? 0), 2);
            if ($amount <= 0 || $toUid === '') json_response(['ok' => false, 'message' => 'Recipient and amount required']);

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $from = $pdo->prepare('SELECT id, uid, available FROM users WHERE id = ? FOR UPDATE');
                $from->execute([$id]);
                $f = $from->fetch();
                $to = $pdo->prepare('SELECT id, uid FROM users WHERE uid = ?');
                $to->execute([$toUid]);
                $t = $to->fetch();
                if (!$f || !$t || $f['id'] === $t['id'] || (float) $f['available'] < $amount) {
                    $pdo->rollBack();
                    json_response(['ok' => false, 'message' => 'Transfer failed (check UID and balance)']);
                }
                $pdo->prepare('UPDATE users SET available = available - ? WHERE id = ?')->execute([$amount, $f['id']]);
                $pdo->prepare('UPDATE users SET available = available + ? WHERE id = ?')->execute([$amount, $t['id']]);
                $pdo->prepare('UPDATE wallets SET available = available - ? WHERE user_id = ?')->execute([$amount, $f['id']]);
                $pdo->prepare('UPDATE wallets SET available = available + ? WHERE user_id = ?')->execute([$amount, $t['id']]);
                $pdo->prepare('INSERT INTO ledger (user_id, type, amount, status, note) VALUES (?, "transfer", ?, "completed", ?)')
                    ->execute([$f['id'], $amount, 'Transfer to ' . $t['uid']]);
                $pdo->prepare('INSERT INTO ledger (user_id, type, amount, status, note) VALUES (?, "transfer", ?, "completed", ?)')
                    ->execute([$t['id'], $amount, 'Transfer from ' . $f['uid']]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            notify((int) $t['id'], 'Transfer received', "{$amount} USDT from {$f['uid']}");
            json_response(['ok' => true, 'message' => 'Transfer completed']);
            break;
        }

        /* ==================== TRADING (virtual) ==================== */

        case 'open_trade': {
            $id = require_user();
            $asset = trim($data['asset'] ?? 'BTC/USDT');
            $direction = ($data['direction'] ?? 'long') === 'short' ? 'short' : 'long';
            $entry = round((float) ($data['entry_price'] ?? 0), 6);
            $amount = round((float) ($data['amount'] ?? 0), 2);
            $leverage = max(1, min(125, (int) ($data['leverage'] ?? 1)));
            // Take Profit / Stop Loss are PERCENTAGES (of trade amount), not price targets.
            $tpPercent = max(0, round((float) ($data['tp_percent'] ?? 0), 2));
            $slPercent = max(0, round((float) ($data['sl_percent'] ?? 0), 2));
            if ($entry <= 0 || $amount <= 0) json_response(['ok' => false, 'message' => 'Invalid trade parameters']);

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('SELECT available FROM users WHERE id = ? FOR UPDATE');
                $stmt->execute([$id]);
                $u = $stmt->fetch();
                if (!$u || (float) $u['available'] < $amount) {
                    $pdo->rollBack();
                    json_response(['ok' => false, 'message' => 'Insufficient balance']);
                }
                $pdo->prepare('UPDATE users SET available = available - ? WHERE id = ?')->execute([$amount, $id]);
                $pdo->prepare('UPDATE wallets SET available = available - ? WHERE user_id = ?')->execute([$amount, $id]);
                $pdo->prepare('INSERT INTO trades (user_id, asset, direction, entry_price, exit_price, investment_amount, leverage, tp_percent, sl_percent, status, result) VALUES (?, ?, ?, ?, 0, ?, ?, ?, ?, "open", "pending")')
                    ->execute([$id, $asset, $direction, $entry, $amount, $leverage, $tpPercent, $slPercent]);
                $tradeId = (int) $pdo->lastInsertId();
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            json_response(['ok' => true, 'message' => 'Trade opened', 'trade_id' => $tradeId]);
            break;
        }

        case 'close_trade': {
            $id = require_user();
            $tradeId = (int) ($data['trade_id'] ?? 0);
            $exit = round((float) ($data['exit_price'] ?? 0), 6);
            if ($tradeId <= 0 || $exit <= 0) json_response(['ok' => false, 'message' => 'Invalid parameters']);

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('SELECT * FROM trades WHERE id = ? AND user_id = ? AND status = "open" FOR UPDATE');
                $stmt->execute([$tradeId, $id]);
                $tr = $stmt->fetch();
                if (!$tr) {
                    $pdo->rollBack();
                    json_response(['ok' => false, 'message' => 'Open trade not found']);
                }

                // ---- Profit/Loss algorithm (TP & SL are PERCENTAGES) ----
                //   Trade Amount = Capital x Leverage
                //   Profit       = Trade Amount x (TP% / 100)
                //   Loss         = Trade Amount x (SL% / 100)
                $capital    = (float) $tr['investment_amount'];
                $leverage   = (int) $tr['leverage'];
                $tradeAmount = $capital * $leverage;
                $tpPercent  = (float) $tr['tp_percent'];
                $slPercent  = (float) $tr['sl_percent'];

                // Which side did the market move? Favorable -> TP profit, else SL loss.
                $priceMove = ((float) $exit - (float) $tr['entry_price']) / (float) $tr['entry_price'];
                if ($tr['direction'] === 'short') $priceMove = -$priceMove;

                if ($priceMove >= 0) {
                    // favorable: award the take-profit amount (if TP set), else scale by the move
                    $pnl = $tpPercent > 0
                        ? $tradeAmount * ($tpPercent / 100)
                        : $tradeAmount * $priceMove;
                    $result = 'win';
                } else {
                    // unfavorable: apply the stop-loss amount (if SL set), else scale by the move
                    $pnl = $slPercent > 0
                        ? -($tradeAmount * ($slPercent / 100))
                        : $tradeAmount * $priceMove; // priceMove is negative here
                    $result = 'loss';
                }
                $pnl = round($pnl, 2);

                // A loss can never exceed the user's capital in this contract model.
                if ($pnl < -$capital) $pnl = -$capital;

                $returnAmount = round($capital + $pnl, 2);
                if ($returnAmount < 0) $returnAmount = 0;

                $pdo->prepare('UPDATE trades SET status = "closed", exit_price = ?, profit_loss = ?, result = ?, closed_at = NOW() WHERE id = ?')
                    ->execute([$exit, $pnl, $result, $tradeId]);
                $pdo->prepare('UPDATE users SET available = available + ? WHERE id = ?')->execute([$returnAmount, $id]);
                $pdo->prepare('UPDATE wallets SET available = available + ? WHERE user_id = ?')->execute([$returnAmount, $id]);
                $pdo->prepare('INSERT INTO ledger (user_id, type, amount, status, note) VALUES (?, "trade", ?, "completed", ?)')
                    ->execute([$id, $pnl, "{$tr['asset']} {$tr['direction']} closed"]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            json_response(['ok' => true, 'message' => 'Trade closed', 'profit_loss' => $pnl]);
            break;
        }

        case 'get_trades': {
            $id = require_user();
            $stmt = db()->prepare('SELECT * FROM trades WHERE user_id = ? ORDER BY id DESC LIMIT 200');
            $stmt->execute([$id]);
            json_response(['ok' => true, 'trades' => $stmt->fetchAll()]);
            break;
        }

        /* ==================== KYC ==================== */

        case 'submit_kyc': {
            $id = require_user();
            $country = trim($data['country'] ?? '');
            $docType = trim($data['doc_type'] ?? '');
            if ($country === '' || $docType === '') json_response(['ok' => false, 'message' => 'Country and document type required']);
            db()->prepare('INSERT INTO kyc_requests (user_id, country, doc_type, front_file, back_file, status) VALUES (?, ?, ?, ?, ?, "pending")')
                ->execute([$id, $country, $docType, $data['front_file'] ?? '', $data['back_file'] ?? '']);
            db()->prepare('UPDATE users SET kyc_status = "pending" WHERE id = ?')->execute([$id]);
            notify($id, 'KYC submitted', 'Your verification documents are pending review.');
            json_response(['ok' => true, 'message' => 'KYC submitted']);
            break;
        }

        case 'get_kyc': {
            $id = require_user();
            $stmt = db()->prepare('SELECT id, country, doc_type, status, rejection_reason, created_at FROM kyc_requests WHERE user_id = ? ORDER BY id DESC');
            $stmt->execute([$id]);
            json_response(['ok' => true, 'kyc' => $stmt->fetchAll()]);
            break;
        }

        /* ==================== INVESTMENTS ==================== */

        case 'get_plans': {
            $rows = db()->query('SELECT * FROM plans WHERE active = 1')->fetchAll();
            json_response(['ok' => true, 'plans' => $rows]);
            break;
        }

        case 'buy_investment': {
            $id = require_user();
            $planId = (int) ($data['plan_id'] ?? 0);
            $amount = round((float) ($data['amount'] ?? 0), 2);

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $plan = $pdo->prepare('SELECT * FROM plans WHERE id = ? AND active = 1');
                $plan->execute([$planId]);
                $p = $plan->fetch();
                $stmt = $pdo->prepare('SELECT available FROM users WHERE id = ? FOR UPDATE');
                $stmt->execute([$id]);
                $u = $stmt->fetch();
                if (!$p || !$u) { $pdo->rollBack(); json_response(['ok' => false, 'message' => 'Plan or user not found']); }
                if ($amount < (float) $p['min_amount'] || $amount > (float) $p['max_amount']) {
                    $pdo->rollBack();
                    json_response(['ok' => false, 'message' => "Amount must be between {$p['min_amount']} and {$p['max_amount']}"]);
                }
                if ((float) $u['available'] < $amount) { $pdo->rollBack(); json_response(['ok' => false, 'message' => 'Insufficient balance']); }

                $profit = round($amount * (float) $p['daily_rate'] / 100 * (int) $p['days'], 2);
                $pdo->prepare('UPDATE users SET available = available - ? WHERE id = ?')->execute([$amount, $id]);
                $pdo->prepare('UPDATE wallets SET available = available - ? WHERE user_id = ?')->execute([$amount, $id]);
                $pdo->prepare('INSERT INTO investments (user_id, plan_id, amount, profit, status, started_at, ends_at) VALUES (?, ?, ?, ?, "active", NOW(), DATE_ADD(NOW(), INTERVAL ? DAY))')
                    ->execute([$id, $planId, $amount, $profit, (int) $p['days']]);
                $pdo->prepare('INSERT INTO ledger (user_id, type, amount, status, note) VALUES (?, "investment", ?, "completed", ?)')
                    ->execute([$id, $amount, $p['name']]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            notify($id, 'Investment started', "You invested {$amount} USDT.");
            json_response(['ok' => true, 'message' => 'Investment created']);
            break;
        }

        case 'get_investments': {
            $id = require_user();
            $stmt = db()->prepare('SELECT i.*, p.name AS plan_name FROM investments i JOIN plans p ON p.id = i.plan_id WHERE i.user_id = ? ORDER BY i.id DESC');
            $stmt->execute([$id]);
            json_response(['ok' => true, 'investments' => $stmt->fetchAll()]);
            break;
        }

        case 'settle_investments': {
            // Matures any finished investments for the current user.
            $id = require_user();
            $pdo = db();
            $due = $pdo->prepare('SELECT * FROM investments WHERE user_id = ? AND status = "active" AND ends_at <= NOW()');
            $due->execute([$id]);
            $count = 0;
            while ($inv = $due->fetch()) {
                $payout = round((float) $inv['amount'] + (float) $inv['profit'], 2);
                $pdo->prepare('UPDATE users SET available = available + ? WHERE id = ?')->execute([$payout, $id]);
                $pdo->prepare('UPDATE wallets SET available = available + ? WHERE user_id = ?')->execute([$payout, $id]);
                $pdo->prepare('UPDATE investments SET status = "completed" WHERE id = ?')->execute([$inv['id']]);
                $pdo->prepare('INSERT INTO ledger (user_id, type, amount, status, note) VALUES (?, "profit", ?, "completed", ?)')
                    ->execute([$id, $payout, 'Investment matured']);
                notify($id, 'Investment completed', "You received {$payout} USDT.");
                $count++;
            }
            json_response(['ok' => true, 'settled' => $count]);
            break;
        }

        /* ==================== NOTIFICATIONS ==================== */

        case 'get_notifications': {
            $id = require_user();
            $stmt = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100');
            $stmt->execute([$id]);
            json_response(['ok' => true, 'notifications' => $stmt->fetchAll()]);
            break;
        }

        case 'read_notifications': {
            $id = require_user();
            db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$id]);
            json_response(['ok' => true]);
            break;
        }

        case 'get_login_history': {
            $id = require_user();
            $stmt = db()->prepare('SELECT ip, device, created_at FROM login_history WHERE user_id = ? ORDER BY id DESC LIMIT 50');
            $stmt->execute([$id]);
            json_response(['ok' => true, 'logins' => $stmt->fetchAll()]);
            break;
        }

        /* ==================== ADMIN (review only) ==================== */

        case 'admin_get_users': {
            require_admin();
            $rows = db()->query('SELECT id, uid, name, email, role, verified, kyc_status, account_type, available, frozen, blocked, created_at FROM users ORDER BY id DESC')->fetchAll();
            json_response(['ok' => true, 'users' => $rows]);
            break;
        }

        case 'admin_get_ledger': {
            require_admin();
            $rows = db()->query('SELECT * FROM ledger ORDER BY id DESC LIMIT 300')->fetchAll();
            json_response(['ok' => true, 'ledger' => $rows]);
            break;
        }

        case 'admin_get_kyc': {
            require_admin();
            $rows = db()->query('SELECT * FROM kyc_requests ORDER BY id DESC')->fetchAll();
            json_response(['ok' => true, 'kyc' => $rows]);
            break;
        }

        case 'approve_recharge': {
            require_admin();
            $ledgerId = (int) ($data['id'] ?? 0);
            $approve = !empty($data['approve']);
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $r = $pdo->prepare('SELECT * FROM ledger WHERE id = ? AND type = "recharge" AND status = "pending" FOR UPDATE');
                $r->execute([$ledgerId]);
                $row = $r->fetch();
                if (!$row) { $pdo->rollBack(); json_response(['ok' => false, 'message' => 'Pending deposit not found']); }
                $pdo->prepare('UPDATE ledger SET status = ? WHERE id = ?')->execute([$approve ? 'completed' : 'rejected', $ledgerId]);
                if ($approve) {
                    $pdo->prepare('UPDATE users SET available = available + ? WHERE id = ?')->execute([$row['amount'], $row['user_id']]);
                    $pdo->prepare('UPDATE wallets SET available = available + ? WHERE user_id = ?')->execute([$row['amount'], $row['user_id']]);
                    notify((int) $row['user_id'], 'Deposit approved', "{$row['amount']} USDT credited.");
                } else {
                    notify((int) $row['user_id'], 'Deposit rejected', "Your deposit of {$row['amount']} USDT was rejected.");
                }
                $pdo->commit();
            } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
            json_response(['ok' => true]);
            break;
        }

        case 'approve_withdraw': {
            require_admin();
            $ledgerId = (int) ($data['id'] ?? 0);
            $approve = !empty($data['approve']);
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $r = $pdo->prepare('SELECT * FROM ledger WHERE id = ? AND type = "withdraw" AND status = "pending" FOR UPDATE');
                $r->execute([$ledgerId]);
                $row = $r->fetch();
                if (!$row) { $pdo->rollBack(); json_response(['ok' => false, 'message' => 'Pending withdrawal not found']); }
                $pdo->prepare('UPDATE ledger SET status = ? WHERE id = ?')->execute([$approve ? 'completed' : 'rejected', $ledgerId]);
                if ($approve) {
                    // funds leave the frozen bucket permanently
                    $pdo->prepare('UPDATE users SET frozen = frozen - ? WHERE id = ?')->execute([$row['amount'], $row['user_id']]);
                    $pdo->prepare('UPDATE wallets SET frozen = frozen - ? WHERE user_id = ?')->execute([$row['amount'], $row['user_id']]);
                    notify((int) $row['user_id'], 'Withdrawal approved', "{$row['amount']} USDT sent.");
                } else {
                    // refund frozen back to available
                    $pdo->prepare('UPDATE users SET frozen = frozen - ?, available = available + ? WHERE id = ?')->execute([$row['amount'], $row['amount'], $row['user_id']]);
                    $pdo->prepare('UPDATE wallets SET frozen = frozen - ?, available = available + ? WHERE user_id = ?')->execute([$row['amount'], $row['amount'], $row['user_id']]);
                    notify((int) $row['user_id'], 'Withdrawal rejected', "{$row['amount']} USDT returned to your balance.");
                }
                $pdo->commit();
            } catch (Throwable $e) { $pdo->rollBack(); throw $e; }
            json_response(['ok' => true]);
            break;
        }

        case 'approve_kyc': {
            require_admin();
            $kycId = (int) ($data['id'] ?? 0);
            $approve = !empty($data['approve']);
            $reason = trim($data['reason'] ?? '');
            $k = db()->prepare('SELECT * FROM kyc_requests WHERE id = ?');
            $k->execute([$kycId]);
            $row = $k->fetch();
            if (!$row) json_response(['ok' => false, 'message' => 'KYC request not found']);
            db()->prepare('UPDATE kyc_requests SET status = ?, rejection_reason = ? WHERE id = ?')
                ->execute([$approve ? 'approved' : 'rejected', $reason, $kycId]);
            db()->prepare('UPDATE users SET kyc_status = ? WHERE id = ?')
                ->execute([$approve ? 'approved' : 'rejected', $row['user_id']]);
            notify((int) $row['user_id'], 'KYC ' . ($approve ? 'approved' : 'rejected'), $approve ? 'Your identity is verified.' : ('Reason: ' . $reason));
            json_response(['ok' => true]);
            break;
        }

        case 'admin_stats': {
            require_admin();
            $pdo = db();
            $stats = [
                'users'           => (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
                'pending_deposits'=> (int) $pdo->query('SELECT COUNT(*) FROM ledger WHERE type="recharge" AND status="pending"')->fetchColumn(),
                'pending_withdraws'=> (int) $pdo->query('SELECT COUNT(*) FROM ledger WHERE type="withdraw" AND status="pending"')->fetchColumn(),
                'pending_kyc'     => (int) $pdo->query('SELECT COUNT(*) FROM kyc_requests WHERE status="pending"')->fetchColumn(),
                'open_tickets'    => (int) $pdo->query('SELECT COUNT(*) FROM support_tickets WHERE status IN ("open")')->fetchColumn(),
                'open_trades'     => (int) $pdo->query('SELECT COUNT(*) FROM trades WHERE status="open"')->fetchColumn(),
                'total_balance'   => (float) $pdo->query('SELECT COALESCE(SUM(available+frozen),0) FROM users')->fetchColumn(),
                'total_volume'    => (float) $pdo->query('SELECT COALESCE(SUM(ABS(amount)),0) FROM ledger')->fetchColumn(),
            ];
            json_response(['ok' => true, 'stats' => $stats]);
            break;
        }

        case 'admin_block_user': {
            require_admin();
            $userId = (int) ($data['user_id'] ?? 0);
            $block = !empty($data['block']) ? 1 : 0;
            // never let an admin block themselves or another admin
            $target = db()->prepare('SELECT role FROM users WHERE id = ?');
            $target->execute([$userId]);
            $role = $target->fetchColumn();
            if ($role === 'admin') json_response(['ok' => false, 'message' => 'Cannot block an admin account']);
            db()->prepare('UPDATE users SET blocked = ? WHERE id = ?')->execute([$block, $userId]);
            db()->prepare('INSERT INTO admin_logs (admin_name, action, target_uid, reason) VALUES (?, ?, ?, ?)')
                ->execute(['admin', $block ? 'block_user' : 'unblock_user', (string) $userId, '']);
            notify($userId, 'Account ' . ($block ? 'blocked' : 'unblocked'), $block ? 'Your account has been suspended by an administrator.' : 'Your account has been reactivated.');
            json_response(['ok' => true]);
            break;
        }

        case 'admin_update_balance': {
            require_admin();
            $userId = (int) ($data['user_id'] ?? 0);
            $mode   = $data['mode'] ?? 'set';               // set | add | subtract
            $amount = round((float) ($data['amount'] ?? 0), 2);
            if ($userId <= 0) json_response(['ok' => false, 'message' => 'Invalid user']);
            if ($amount < 0) json_response(['ok' => false, 'message' => 'Amount cannot be negative']);

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('SELECT available FROM users WHERE id = ? FOR UPDATE');
                $stmt->execute([$userId]);
                $row = $stmt->fetch();
                if (!$row) { $pdo->rollBack(); json_response(['ok' => false, 'message' => 'User not found']); }

                $current = (float) $row['available'];
                if ($mode === 'add')       $new = $current + $amount;
                elseif ($mode === 'subtract') $new = $current - $amount;
                else                        $new = $amount;   // set
                if ($new < 0) $new = 0;                       // never below zero
                $new = round($new, 2);

                $pdo->prepare('UPDATE users SET available = ? WHERE id = ?')->execute([$new, $userId]);
                $pdo->prepare('UPDATE wallets SET available = ? WHERE user_id = ?')->execute([$new, $userId]);
                $delta = round($new - $current, 2);
                $pdo->prepare('INSERT INTO ledger (user_id, type, amount, status, note) VALUES (?, "adjustment", ?, "completed", ?)')
                    ->execute([$userId, $delta, 'Admin balance ' . $mode]);
                $pdo->prepare('INSERT INTO admin_logs (admin_name, action, target_uid, reason) VALUES (?, ?, ?, ?)')
                    ->execute(['admin', 'update_balance', (string) $userId, "{$mode} {$amount} -> {$new}"]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            notify($userId, 'Balance updated', 'An administrator adjusted your account balance.');
            json_response(['ok' => true, 'available' => $new]);
            break;
        }

        case 'admin_freeze_balance': {
            require_admin();
            $userId = (int) ($data['user_id'] ?? 0);
            $action = $data['action'] ?? 'freeze';          // freeze | unfreeze
            $amount = round((float) ($data['amount'] ?? 0), 2);
            if ($userId <= 0 || $amount <= 0) json_response(['ok' => false, 'message' => 'Invalid parameters']);

            $pdo = db();
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare('SELECT available, frozen FROM users WHERE id = ? FOR UPDATE');
                $stmt->execute([$userId]);
                $row = $stmt->fetch();
                if (!$row) { $pdo->rollBack(); json_response(['ok' => false, 'message' => 'User not found']); }

                $available = (float) $row['available'];
                $frozen    = (float) $row['frozen'];

                if ($action === 'freeze') {
                    if ($amount > $available) { $pdo->rollBack(); json_response(['ok' => false, 'message' => 'Amount exceeds available balance']); }
                    $available -= $amount; $frozen += $amount;
                } else { // unfreeze
                    if ($amount > $frozen) { $pdo->rollBack(); json_response(['ok' => false, 'message' => 'Amount exceeds frozen balance']); }
                    $frozen -= $amount; $available += $amount;
                }
                $available = round($available, 2);
                $frozen = round($frozen, 2);

                $pdo->prepare('UPDATE users SET available = ?, frozen = ? WHERE id = ?')->execute([$available, $frozen, $userId]);
                $pdo->prepare('UPDATE wallets SET available = ?, frozen = ? WHERE user_id = ?')->execute([$available, $frozen, $userId]);
                $pdo->prepare('INSERT INTO admin_logs (admin_name, action, target_uid, reason) VALUES (?, ?, ?, ?)')
                    ->execute(['admin', $action . '_balance', (string) $userId, (string) $amount]);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            notify($userId, 'Funds ' . ($action === 'freeze' ? 'frozen' : 'unfrozen'),
                ($action === 'freeze' ? $amount . ' USDT has been frozen by an administrator.' : $amount . ' USDT has been unfrozen.'));
            json_response(['ok' => true, 'available' => $available, 'frozen' => $frozen]);
            break;
        }

        case 'admin_edit_user': {
            require_admin();
            $userId = (int) ($data['user_id'] ?? 0);
            if ($userId <= 0) json_response(['ok' => false, 'message' => 'Invalid user']);

            $pdo = db();
            $stmt = $pdo->prepare('SELECT role, available, frozen FROM users WHERE id = ?');
            $stmt->execute([$userId]);
            $u = $stmt->fetch();
            if (!$u) json_response(['ok' => false, 'message' => 'User not found']);
            if ($u['role'] === 'admin') json_response(['ok' => false, 'message' => 'Cannot edit an admin account here']);

            // collect the editable fields (all optional)
            $name      = isset($data['name']) ? trim((string) $data['name']) : null;
            $email     = isset($data['email']) ? strtolower(trim((string) $data['email'])) : null;
            $uid       = isset($data['uid']) ? trim((string) $data['uid']) : null;
            $available = isset($data['available']) ? round((float) $data['available'], 2) : null;
            $frozen    = isset($data['frozen']) ? round((float) $data['frozen'], 2) : null;
            $kyc       = isset($data['kyc_status']) ? (string) $data['kyc_status'] : null;

            if ($available !== null && $available < 0) $available = 0;
            if ($frozen !== null && $frozen < 0) $frozen = 0;
            $kycAllowed = ['not_submitted', 'pending', 'approved', 'rejected'];
            if ($kyc !== null && !in_array($kyc, $kycAllowed, true)) $kyc = null;

            $pdo->beginTransaction();
            try {
                if ($name !== null && $name !== '') {
                    $pdo->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([$name, $userId]);
                }
                if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    // make sure the email isn't taken by someone else
                    $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? AND id <> ?');
                    $chk->execute([$email, $userId]);
                    if ($chk->fetch()) { $pdo->rollBack(); json_response(['ok' => false, 'message' => 'Email already in use']); }
                    $pdo->prepare('UPDATE users SET email = ? WHERE id = ?')->execute([$email, $userId]);
                }
                if ($uid !== null && $uid !== '') {
                    // UID must be unique across users
                    $chk = $pdo->prepare('SELECT id FROM users WHERE uid = ? AND id <> ?');
                    $chk->execute([$uid, $userId]);
                    if ($chk->fetch()) { $pdo->rollBack(); json_response(['ok' => false, 'message' => 'UID already in use']); }
                    $pdo->prepare('UPDATE users SET uid = ? WHERE id = ?')->execute([$uid, $userId]);
                }
                if ($kyc !== null) {
                    $pdo->prepare('UPDATE users SET kyc_status = ? WHERE id = ?')->execute([$kyc, $userId]);
                }
                if ($available !== null) {
                    $pdo->prepare('UPDATE users SET available = ? WHERE id = ?')->execute([$available, $userId]);
                    $pdo->prepare('UPDATE wallets SET available = ? WHERE user_id = ?')->execute([$available, $userId]);
                    $delta = round($available - (float) $u['available'], 2);
                    if ($delta != 0.0) {
                        $pdo->prepare('INSERT INTO ledger (user_id, type, amount, status, note) VALUES (?, "adjustment", ?, "completed", ?)')
                            ->execute([$userId, $delta, 'Admin edit balance']);
                    }
                }
                if ($frozen !== null) {
                    $pdo->prepare('UPDATE users SET frozen = ? WHERE id = ?')->execute([$frozen, $userId]);
                    $pdo->prepare('UPDATE wallets SET frozen = ? WHERE user_id = ?')->execute([$frozen, $userId]);
                }
                $pdo->prepare('INSERT INTO admin_logs (admin_name, action, target_uid, reason) VALUES (?, ?, ?, ?)')
                    ->execute(['admin', 'edit_user', (string) $userId, 'Profile/balance edited']);
                $pdo->commit();
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
            notify($userId, 'Account updated', 'An administrator updated your account details.');
            json_response(['ok' => true]);
            break;
        }

        case 'admin_get_tickets': {
            require_admin();
            $rows = db()->query(
                'SELECT t.*, u.name AS user_name, u.email AS user_email
                 FROM support_tickets t JOIN users u ON u.id = t.user_id
                 ORDER BY t.status = "open" DESC, t.id DESC'
            )->fetchAll();
            json_response(['ok' => true, 'tickets' => $rows]);
            break;
        }

        case 'admin_get_ticket_messages': {
            require_admin();
            $ticketId = (int) ($data['ticket_id'] ?? 0);
            $stmt = db()->prepare('SELECT sender, body, created_at FROM ticket_messages WHERE ticket_id = ? ORDER BY id ASC');
            $stmt->execute([$ticketId]);
            json_response(['ok' => true, 'messages' => $stmt->fetchAll()]);
            break;
        }

        case 'admin_reply_ticket': {
            require_admin();
            $ticketId = (int) ($data['ticket_id'] ?? 0);
            $message = trim($data['message'] ?? '');
            if ($message === '') json_response(['ok' => false, 'message' => 'Message required']);
            $own = db()->prepare('SELECT user_id FROM support_tickets WHERE id = ?');
            $own->execute([$ticketId]);
            $t = $own->fetch();
            if (!$t) json_response(['ok' => false, 'message' => 'Ticket not found'], 404);
            db()->prepare('INSERT INTO ticket_messages (ticket_id, sender, body) VALUES (?, "admin", ?)')->execute([$ticketId, $message]);
            db()->prepare('UPDATE support_tickets SET status = "answered" WHERE id = ?')->execute([$ticketId]);
            notify((int) $t['user_id'], 'Support replied', 'An admin replied to your ticket.');
            json_response(['ok' => true]);
            break;
        }

        case 'admin_close_ticket': {
            require_admin();
            $ticketId = (int) ($data['ticket_id'] ?? 0);
            db()->prepare('UPDATE support_tickets SET status = "closed" WHERE id = ?')->execute([$ticketId]);
            json_response(['ok' => true]);
            break;
        }

        case 'admin_get_kyc_files': {
            // Return the uploaded document images for one KYC request (for review).
            require_admin();
            $kycId = (int) ($data['id'] ?? 0);
            $stmt = db()->prepare('SELECT front_file, back_file FROM kyc_requests WHERE id = ?');
            $stmt->execute([$kycId]);
            $row = $stmt->fetch();
            if (!$row) json_response(['ok' => false, 'message' => 'Not found'], 404);
            json_response(['ok' => true, 'front' => $row['front_file'], 'back' => $row['back_file']]);
            break;
        }

        case 'admin_update_deposit_address': {
            require_admin();
            $network = preg_replace('/[^A-Z0-9]/', '', strtoupper($data['network'] ?? ''));
            $address = trim($data['address'] ?? '');
            if ($network === '' || $address === '') json_response(['ok' => false, 'message' => 'Network and address required']);
            saveDepositAddresses([$network => $address]);
            json_response(['ok' => true]);
            break;
        }

        case 'admin_broadcast': {
            // Send a notification to every user.
            require_admin();
            $title = trim($data['title'] ?? '');
            $body = trim($data['body'] ?? '');
            if ($title === '' || $body === '') json_response(['ok' => false, 'message' => 'Title and body required']);
            $users = db()->query('SELECT id FROM users WHERE role = "user"')->fetchAll();
            $stmt = db()->prepare('INSERT INTO notifications (user_id, title, body) VALUES (?, ?, ?)');
            foreach ($users as $u) $stmt->execute([$u['id'], $title, $body]);
            json_response(['ok' => true, 'sent' => count($users)]);
            break;
        }

        case 'admin_get_table': {
            // Generic read-only table viewer for the admin DB browser.
            require_admin();
            $allowed = ['users','wallets','ledger','kyc_requests','plans','investments','notifications','login_history','admin_logs','deposit_addresses','trades','support_tickets','ticket_messages'];
            $table = $data['table'] ?? '';
            if (!in_array($table, $allowed, true)) {
                json_response(['ok' => false, 'message' => 'Unknown table'], 400);
            }
            // Hide password hashes even from admins.
            $cols = '*';
            if ($table === 'users') {
                $cols = 'id, uid, name, email, role, verified, kyc_status, referral_code, referred_by, account_type, available, frozen, blocked, created_at';
            }
            // KYC file blobs are huge; exclude them from the browser view.
            if ($table === 'kyc_requests') {
                $cols = 'id, user_id, country, doc_type, status, rejection_reason, created_at';
            }
            $rows = db()->query("SELECT {$cols} FROM {$table} ORDER BY 1 DESC LIMIT 500")->fetchAll();
            json_response(['ok' => true, 'table' => $table, 'rows' => $rows, 'count' => count($rows)]);
            break;
        }

        case 'admin_tables_overview': {
            // Row counts for every table, for the DB dashboard.
            require_admin();
            $tables = ['users','wallets','ledger','kyc_requests','plans','investments','notifications','login_history','admin_logs','deposit_addresses','trades','support_tickets','ticket_messages'];
            $out = [];
            foreach ($tables as $t) {
                $out[$t] = (int) db()->query("SELECT COUNT(*) FROM {$t}")->fetchColumn();
            }
            json_response(['ok' => true, 'tables' => $out]);
            break;
        }

        /* ==================== SUPPORT ==================== */

        case 'create_ticket': {
            $id = require_user();
            $subject = trim($data['subject'] ?? '');
            $message = trim($data['message'] ?? '');
            if ($subject === '' || $message === '') json_response(['ok' => false, 'message' => 'Subject and message required']);
            $pdo = db();
            $pdo->prepare('INSERT INTO support_tickets (user_id, subject, status) VALUES (?, ?, "open")')->execute([$id, $subject]);
            $ticketId = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO ticket_messages (ticket_id, sender, body) VALUES (?, "user", ?)')->execute([$ticketId, $message]);
            json_response(['ok' => true, 'ticket_id' => $ticketId]);
            break;
        }

        case 'get_tickets': {
            $id = require_user();
            $stmt = db()->prepare('SELECT * FROM support_tickets WHERE user_id = ? ORDER BY id DESC');
            $stmt->execute([$id]);
            json_response(['ok' => true, 'tickets' => $stmt->fetchAll()]);
            break;
        }

        case 'get_ticket_messages': {
            $id = require_user();
            $ticketId = (int) ($data['ticket_id'] ?? 0);
            // ensure the ticket belongs to this user
            $own = db()->prepare('SELECT id FROM support_tickets WHERE id = ? AND user_id = ?');
            $own->execute([$ticketId, $id]);
            if (!$own->fetch()) json_response(['ok' => false, 'message' => 'Ticket not found'], 404);
            $stmt = db()->prepare('SELECT sender, body, created_at FROM ticket_messages WHERE ticket_id = ? ORDER BY id ASC');
            $stmt->execute([$ticketId]);
            json_response(['ok' => true, 'messages' => $stmt->fetchAll()]);
            break;
        }

        case 'reply_ticket': {
            $id = require_user();
            $ticketId = (int) ($data['ticket_id'] ?? 0);
            $message = trim($data['message'] ?? '');
            if ($message === '') json_response(['ok' => false, 'message' => 'Message required']);
            $own = db()->prepare('SELECT id FROM support_tickets WHERE id = ? AND user_id = ?');
            $own->execute([$ticketId, $id]);
            if (!$own->fetch()) json_response(['ok' => false, 'message' => 'Ticket not found'], 404);
            db()->prepare('INSERT INTO ticket_messages (ticket_id, sender, body) VALUES (?, "user", ?)')->execute([$ticketId, $message]);
            db()->prepare('UPDATE support_tickets SET status = "open" WHERE id = ?')->execute([$ticketId]);
            json_response(['ok' => true]);
            break;
        }

        /* ==================== SETTINGS ==================== */

        case 'update_profile': {
            $id = require_user();
            $name = trim($data['name'] ?? '');
            if ($name === '') json_response(['ok' => false, 'message' => 'Name required']);
            db()->prepare('UPDATE users SET name = ? WHERE id = ?')->execute([$name, $id]);
            json_response(['ok' => true, 'message' => 'Profile updated']);
            break;
        }

        case 'change_password': {
            $id = require_user();
            $current = (string) ($data['current'] ?? '');
            $new = (string) ($data['new'] ?? '');
            if (strlen($new) < 6) json_response(['ok' => false, 'message' => 'New password must be 6+ characters']);
            $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
            $stmt->execute([$id]);
            $u = $stmt->fetch();
            if (!$u || !password_verify($current, $u['password_hash'])) json_response(['ok' => false, 'message' => 'Current password is incorrect']);
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $id]);
            json_response(['ok' => true, 'message' => 'Password changed']);
            break;
        }

        case 'health': {
            // Quick check that DB is reachable. Visit ?action=health after install.
            db()->query('SELECT 1');
            json_response(['ok' => true, 'message' => 'Backend and database are working.']);
            break;
        }

        default:
            json_response(['ok' => false, 'message' => 'Unknown action: ' . $action], 404);
    }
} catch (PDOException $e) {
    @file_put_contents(__DIR__ . '/logs/api-error.log', '[' . date('Y-m-d H:i:s') . "] {$action}: " . $e->getMessage() . "\n", FILE_APPEND);
    json_response(['ok' => false, 'message' => CV_DEBUG ? ('DB error: ' . $e->getMessage()) : 'A database error occurred.'], 500);
} catch (Throwable $e) {
    @file_put_contents(__DIR__ . '/logs/api-error.log', '[' . date('Y-m-d H:i:s') . "] {$action}: " . $e->getMessage() . "\n", FILE_APPEND);
    json_response(['ok' => false, 'message' => CV_DEBUG ? ('Error: ' . $e->getMessage()) : 'An error occurred.'], 500);
}
