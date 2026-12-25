<?php
define('NO_ANALYTICS', true); // never track the admin area
define('ALLOW_DURING_MAINTENANCE', true);
require __DIR__ . '/lib.php';
require __DIR__ . '/admin-auth.php';
require __DIR__ . '/admin-cs.php';
require __DIR__ . '/admin-pages.php';
require_once __DIR__ . '/admin-media.php';
require_once __DIR__ . '/admin-menu.php';
require_once __DIR__ . '/admin-backup.php';
require __DIR__ . '/gemini.php';
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
define('ADMIN_SESSION_IDLE_TTL', 3600);  // 60 minutes idle timeout
define('ADMIN_SESSION_MAX_TTL', 28800);  // 8 hours absolute session limit
@ini_set('session.use_strict_mode', '1');
@ini_set('session.use_only_cookies', '1');
@ini_set('session.gc_maxlifetime', (string)ADMIN_SESSION_MAX_TTL);
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Strict', 'secure' => $isHttps]);
session_start();
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');
header('Expires: 0');
header('X-Frame-Options: DENY');
if (strpos($_SERVER['REQUEST_URI'], '/blog/admin.php') === 0) { header('Location: /admin', true, 301); exit; }
$local = PHP_SAPI === 'cli-server';
$ready = config() || $local;
if ($ready) admin_users_migrate();
$hasUsers = $ready ? admin_has_any_user() : false;
function set_value($k, $v) { q('REPLACE INTO settings VALUES (?,?)', [$k, $v]); }
function admin_session_expired_message(string $code): string {
    if ($code === 'idle') return 'Your session timed out after 60 minutes of inactivity. Please sign in again.';
    if ($code === 'max') return 'Your 8-hour session limit has been reached. Please sign in again.';
    return 'Your admin session has expired. Please sign in again.';
}
function admin_session_evaluate(array $sess, int $now): array {
    if (empty($sess['in'])) {
        return ['active' => false, 'code' => 'none', 'idle_remaining' => 0, 'abs_remaining' => 0];
    }
    $loginAt = (int)($sess['login_at'] ?? 0);
    $lastActive = (int)($sess['last_active'] ?? 0);
    if ($loginAt <= 0 || $lastActive <= 0) {
        return ['active' => false, 'code' => 'expired', 'idle_remaining' => 0, 'abs_remaining' => 0];
    }
    if (!empty($sess['admin_uid']) && !admin_user_by_id((int)$sess['admin_uid'])) {
        return ['active' => false, 'code' => 'expired', 'idle_remaining' => 0, 'abs_remaining' => 0];
    }
    $absAt = $loginAt + ADMIN_SESSION_MAX_TTL;
    $idleAt = $lastActive + ADMIN_SESSION_IDLE_TTL;
    if ($now >= $absAt || $now >= $idleAt) {
        $code = ($absAt <= $idleAt && $now >= $absAt) ? 'max' : 'idle';
        return ['active' => false, 'code' => $code, 'idle_remaining' => 0, 'abs_remaining' => 0];
    }
    $absLeft = max(0, $absAt - $now);
    $idleLeft = min($absLeft, max(0, $idleAt - $now));
    return ['active' => true, 'code' => 'ok', 'idle_remaining' => $idleLeft, 'abs_remaining' => $absLeft];
}
$nowTs = time();
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
$postedCsrf = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
$isAuthFormPost = $post && (isset($_POST['login']) || isset($_POST['verify_2fa']) || isset($_POST['complete_invite']));
$isAjaxReq = isset($_GET['session_ping']) || ($post && (isset($_POST['notif_mark_read']) || isset($_POST['gemini_action']) || isset($_FILES['inline']) || isset($_POST['session_touch'])));
$csrfOk = !$post || (!empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $postedCsrf));
$sessionState = admin_session_evaluate($_SESSION, $nowTs);
$expiredCode = '';
$msg = '';
if (!empty($_SESSION['in']) && !$sessionState['active']) {
    $expiredCode = $sessionState['code'];
    audit_log('session_expired', 'security', null, 'Session ended (' . $expiredCode . ')');
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
    $msg = admin_session_expired_message($expiredCode);
    if ($isAjaxReq) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'expired' => true, 'code' => $expiredCode, 'error' => $msg]);
        exit;
    }
    if ($post && !$isAuthFormPost) {
        http_response_code(401);
    }
} elseif ($post && !$csrfOk) {
    if ($isAjaxReq || !empty($_POST['login_ajax'])) {
        http_response_code(empty($_SESSION['in']) ? 401 : 403);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'expired' => empty($_SESSION['in']), 'code' => 'expired', 'error' => 'Session expired. Reload the page and try again.']);
        exit;
    }
    if (empty($_SESSION['in']) && !$isAuthFormPost) {
        http_response_code(401);
        $_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16));
        $msg = admin_session_expired_message('expired');
    } else {
        http_response_code(403);
        exit('Session expired. Go back and reload.');
    }
}
$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16));
$token = '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
if (isset($_GET['session_ping'])) {
    header('Content-Type: application/json');
    if (empty($_SESSION['in']) || !$sessionState['active']) {
        http_response_code(401);
        $code = $expiredCode ?: 'expired';
        echo json_encode(['ok' => false, 'expired' => true, 'code' => $code, 'error' => admin_session_expired_message($code)]);
    } else {
        echo json_encode(['ok' => true, 'idle_remaining' => $sessionState['idle_remaining'], 'abs_remaining' => $sessionState['abs_remaining']]);
    }
    exit;
}
if (isset($_GET['cancel_2fa']) && empty($_SESSION['in'])) {
    unset($_SESSION['pending_2fa']);
    header('Location: /admin');
    exit;
}
$lockSalt = cfg('form_secret') ?: __DIR__;
$lock = __DIR__ . '/data/fails-' . substr(hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $lockSalt), 0, 16);
$fails = is_file($lock) && filemtime($lock) > time() - 900 ? (int)file_get_contents($lock) : 0;

if ($post && isset($_POST['complete_invite']) && $ready && empty($_SESSION['in'])) {
    $invToken = trim(is_string($_POST['invite_token'] ?? null) ? $_POST['invite_token'] : '');
    $invRow = admin_invite_lookup($invToken);
    $invErr = '';
    if (!$invRow) {
        $invErr = 'This one-time invite link is invalid, expired, or has already been used.';
    } elseif (admin_user_count() >= ADMIN_MAX_USERS) {
        $invErr = 'Maximum team accounts (' . ADMIN_MAX_USERS . ') already exist.';
    } else {
        $name = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
        $emailInput = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
        $email = !empty($invRow['email']) ? strtolower(trim((string)$invRow['email'])) : $emailInput;
        $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $pw2 = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';
        $totpCode = is_string($_POST['totp_code'] ?? null) ? $_POST['totp_code'] : '';
        $invSessKey = 'invite_totp_' . (int)$invRow['id'];
        $invSecret = (string)($_SESSION[$invSessKey] ?? '');
        $matchedStep = 0;

        if ($name === '' || strlen($name) > 80) {
            $invErr = 'Enter your name (up to 80 characters).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $invErr = 'Enter a valid email address.';
        } elseif (admin_user_by_email($email)) {
            $invErr = 'That email already belongs to an admin account.';
        } elseif (strlen($pw) < 10) {
            $invErr = 'Password must be at least 10 characters.';
        } elseif (!hash_equals($pw, $pw2)) {
            $invErr = 'Passwords do not match.';
        } elseif ($invSecret === '' || !totp_verify($invSecret, $totpCode, 0, $matchedStep)) {
            $invErr = 'Enter the valid 6-digit code from your phone Authenticator app.';
        } else {
            [$plainCodes, $hashedCodes] = totp_generate_backup_codes(8);
            $pwHash = password_hash($pw, PASSWORD_DEFAULT);
            $nowStr = date('Y-m-d H:i:s');
            q(
                'INSERT INTO admin_users (name, email, password_hash, role, totp_secret, totp_enabled, last_totp_step, backup_codes_json, is_active, created_at, last_login_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [$name, $email, $pwHash, 'member', $invSecret, 1, $matchedStep, json_encode($hashedCodes), 1, $nowStr, $nowStr]
            );
            $newUid = (int)db()->lastInsertId();
            q('UPDATE admin_invites SET used_at=?, used_by=? WHERE id=?', [$nowStr, $newUid, (int)$invRow['id']]);
            unset($_SESSION[$invSessKey], $_SESSION['pending_2fa']);
            session_regenerate_id(true);
            $_SESSION['in'] = true;
            $_SESSION['admin_uid'] = $newUid;
            $_SESSION['admin_email'] = $email;
            $_SESSION['admin_name'] = $name;
            $_SESSION['admin_role'] = 'member';
            $_SESSION['login_at'] = $nowTs;
            $_SESSION['last_active'] = $nowTs;
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
            $_SESSION['flash_backup_codes'] = $plainCodes;
            audit_log('invite_accepted', 'security', $newUid, $email);
            if (!empty($_POST['login_ajax'])) {
                header('Content-Type: application/json');
                echo json_encode(['ok' => true, 'redirect' => '/admin?view=security#authenticator']);
                exit;
            }
            header('Location: /admin?view=security#authenticator');
            exit;
        }
    }
    $msg = $invErr;
    if (!empty($_POST['login_ajax'])) {
        http_response_code(400);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => $invErr]);
        exit;
    }
}

if ($post && isset($_POST['verify_2fa']) && $ready && empty($_SESSION['in'])) {
    $pend = $_SESSION['pending_2fa'] ?? null;
    $err2fa = '';
    if (!is_array($pend) || empty($pend['uid']) || (int)($pend['exp'] ?? 0) < $nowTs) {
        unset($_SESSION['pending_2fa']);
        $err2fa = 'Verification timed out. Please enter your email and password again.';
    } elseif ($fails >= 5) {
        unset($_SESSION['pending_2fa']);
        $err2fa = 'Too many attempts. Try again in 15 minutes.';
    } else {
        $u = admin_user_by_id((int)$pend['uid']);
        $codeInput = trim(is_string($_POST['totp_code'] ?? null) ? $_POST['totp_code'] : '');
        if (!$u || empty($u['totp_enabled']) || empty($u['totp_secret'])) {
            unset($_SESSION['pending_2fa']);
            $err2fa = 'Account verification state changed. Please sign in again.';
        } else {
            $matchedStep = 0;
            $ok2fa = totp_verify((string)$u['totp_secret'], $codeInput, (int)$u['last_totp_step'], $matchedStep);
            $usedBackup = false;
            $backups = json_decode((string)$u['backup_codes_json'], true);
            if (!is_array($backups)) $backups = [];
            if (!$ok2fa && totp_consume_backup_code($backups, $codeInput)) {
                $ok2fa = true;
                $usedBackup = true;
            }
            if ($ok2fa) {
                $nowStr = date('Y-m-d H:i:s');
                if ($usedBackup) {
                    q('UPDATE admin_users SET backup_codes_json=?, last_login_at=? WHERE id=?', [json_encode(array_values($backups)), $nowStr, (int)$u['id']]);
                } else {
                    q('UPDATE admin_users SET last_totp_step=?, last_login_at=? WHERE id=?', [$matchedStep, $nowStr, (int)$u['id']]);
                }
                unset($_SESSION['pending_2fa']);
                session_regenerate_id(true);
                $_SESSION['in'] = true;
                $_SESSION['admin_uid'] = (int)$u['id'];
                $_SESSION['admin_email'] = (string)$u['email'];
                $_SESSION['admin_name'] = (string)$u['name'];
                $_SESSION['admin_role'] = (string)$u['role'];
                $_SESSION['login_at'] = $nowTs;
                $_SESSION['last_active'] = $nowTs;
                $_SESSION['csrf'] = bin2hex(random_bytes(16));
                @unlink($lock);
                audit_log($usedBackup ? 'login_backup_code' : 'login_2fa', 'security', (int)$u['id'], (string)$u['email']);
                if (!empty($_POST['login_ajax'])) {
                    header('Content-Type: application/json');
                    echo json_encode(['ok' => true, 'redirect' => '/admin']);
                    exit;
                }
                header('Location: /admin');
                exit;
            }
            $_SESSION['pending_2fa']['fails'] = (int)($pend['fails'] ?? 0) + 1;
            if ($_SESSION['pending_2fa']['fails'] >= 5) {
                unset($_SESSION['pending_2fa']);
            }
            if ($fails < 5) { file_put_contents($lock, (string)($fails + 1), LOCK_EX); sleep(1); }
            $err2fa = $_SESSION['pending_2fa'] ?? null
                ? 'Invalid Authenticator code. Check your phone clock and try again.'
                : 'Too many invalid codes. Please sign in with your password again.';
        }
    }
    $msg = $err2fa;
    if (!empty($_POST['login_ajax'])) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'reset' => empty($_SESSION['pending_2fa']), 'error' => $err2fa]);
        exit;
    }
}

if ($post && isset($_POST['login']) && $ready) {
    $email = strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''));
    $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $setupKeyInput = is_string($_POST['setup_key'] ?? null) ? $_POST['setup_key'] : '';
    $matchedUser = null;
    $ok = false;
    if ($fails >= 5) $msg = 'Too many attempts. Try again in 15 minutes.';
    elseif ($hasUsers) {
        $u = admin_user_by_email($email);
        if ($u && password_verify($pw, (string)$u['password_hash'])) {
            $ok = true;
            $matchedUser = $u;
        } else {
            $msg = 'Email or password is incorrect.';
        }
    }
    elseif (!$local && (strlen(config()['setup_key'] ?? '') < 12 || !hash_equals((string)config()['setup_key'], $setupKeyInput))) $msg = 'Setup key is incorrect (it needs 12+ characters in config.php).';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 10) $msg = 'Enter a valid email and a password of 10+ characters.';
    else {
        $pwHash = password_hash($pw, PASSWORD_DEFAULT);
        set_value('admin_email', $email);
        set_value('admin_hash', $pwHash);
        $nowStr = date('Y-m-d H:i:s');
        q(
            'INSERT INTO admin_users (name, email, password_hash, role, totp_secret, totp_enabled, last_totp_step, backup_codes_json, is_active, created_at, last_login_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
            ['Owner', $email, $pwHash, 'owner', '', 0, 0, '[]', 1, $nowStr, $nowStr]
        );
        $matchedUser = admin_user_by_id((int)db()->lastInsertId());
        $ok = (bool)$matchedUser;
    }
    if ($ok && $matchedUser) {
        if (!empty($matchedUser['totp_enabled']) && !empty($matchedUser['totp_secret'])) {
            session_regenerate_id(true);
            $_SESSION['pending_2fa'] = [
                'uid' => (int)$matchedUser['id'],
                'email' => (string)$matchedUser['email'],
                'name' => (string)$matchedUser['name'],
                'exp' => $nowTs + 300,
                'fails' => 0,
            ];
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
            @unlink($lock);
            if (!empty($_POST['login_ajax'])) {
                header('Content-Type: application/json');
                echo json_encode(['ok' => true, 'step' => '2fa', 'email' => (string)$matchedUser['email'], 'csrf' => $_SESSION['csrf']]);
                exit;
            }
            header('Location: /admin');
            exit;
        }
        q('UPDATE admin_users SET last_login_at=? WHERE id=?', [date('Y-m-d H:i:s'), (int)$matchedUser['id']]);
        unset($_SESSION['pending_2fa']);
        session_regenerate_id(true);
        $_SESSION['in'] = true;
        $_SESSION['admin_uid'] = (int)$matchedUser['id'];
        $_SESSION['admin_email'] = (string)$matchedUser['email'];
        $_SESSION['admin_name'] = (string)$matchedUser['name'];
        $_SESSION['admin_role'] = (string)$matchedUser['role'];
        $_SESSION['login_at'] = $nowTs;
        $_SESSION['last_active'] = $nowTs;
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
        @unlink($lock);
        audit_log('login', 'security', (int)$matchedUser['id'], (string)$matchedUser['email']);
        if (!empty($_POST['login_ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => true, 'redirect' => '/admin']);
            exit;
        }
        header('Location: /admin');
        exit;
    }
    if ($fails < 5) { file_put_contents($lock, (string)($fails + 1), LOCK_EX); sleep(1); }
    if (!empty($_POST['login_ajax'])) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => $msg ?: 'Email or password is incorrect.']);
        exit;
    }
}
if (empty($_SESSION['in']) && isset($_GET['gdrive_callback']) && empty($_GET['gdrive_same'])) {
    // Re-enter on a same-origin navigation so SameSite=Strict session cookie attaches cleanly after Google OAuth redirect.
    $qs = http_build_query([
        'view' => 'backup',
        'gdrive_callback' => '1',
        'gdrive_same' => '1',
        'code' => (string)($_GET['code'] ?? ''),
        'state' => (string)($_GET['state'] ?? ''),
        'error' => (string)($_GET['error'] ?? ''),
    ]);
    $target = '/admin?' . $qs;
    ?><!doctype html><html><head><meta charset="utf-8"><meta http-equiv="refresh" content="0;url=<?= h($target) ?>"><title>Connecting Google Drive...</title></head><body><script>location.replace(<?= json_encode($target, JSON_HEX_TAG | JSON_HEX_AMP) ?>);</script></body></html><?php
    exit;
}
if (empty($_SESSION['in'])) {
    if (!$msg && isset($_GET['expired'])) {
        $msg = admin_session_expired_message((string)$_GET['expired']);
    }
    $inviteTokenGet = trim(is_string($_GET['invite'] ?? null) ? $_GET['invite'] : (is_string($_POST['invite_token'] ?? null) ? $_POST['invite_token'] : ''));
    $inviteRow = ($ready && $inviteTokenGet !== '') ? admin_invite_lookup($inviteTokenGet) : null;
    $isInviteMode = $inviteTokenGet !== '';
    $inviteValid = $isInviteMode && $inviteRow && admin_user_count() < ADMIN_MAX_USERS;
    $inviteSecret = '';
    $inviteUri = '';
    if ($inviteValid) {
        $invSessKey = 'invite_totp_' . (int)$inviteRow['id'];
        if (empty($_SESSION[$invSessKey])) {
            $_SESSION[$invSessKey] = totp_generate_secret();
        }
        $inviteSecret = (string)$_SESSION[$invSessKey];
        $invEmailPlaceholder = (string)($inviteRow['email'] ?: 'member@averpeak.com');
        $inviteUri = totp_otpauth_uri($invEmailPlaceholder, $inviteSecret);
    }
    $pending2fa = (!empty($_SESSION['pending_2fa']) && is_array($_SESSION['pending_2fa']) && (int)($_SESSION['pending_2fa']['exp'] ?? 0) >= $nowTs) ? $_SESSION['pending_2fa'] : null;
    if (!$pending2fa) unset($_SESSION['pending_2fa']);
    $setup = $ready && !$hasUsers;
    $btnText = $inviteValid ? 'Create account & Activate 2FA' : ($pending2fa ? 'Verify & Sign in' : ($setup ? 'Create account' : 'Sign in'));
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . ($inviteValid ? 'Accept team invite' : ($setup ? 'Create account' : 'Sign in')) . ' | Averpeak</title>' . favicon_links();
    echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&family=Newsreader:ital,wght@0,500;1,500&display=swap" rel="stylesheet">';
    echo '<script src="/assets/js/theme.js?v=3"></script>';
    echo '<style>
:root{--bg:#f5f4ef;--fg:#142b3a;--mut:#56656e;--card:#fff;--line:#d3dadd;--mint:#52d6b0;--btn:#142b3a;--btnfg:#fff}
:root[data-theme="dark"],body.dark{--bg:#0d1a22;--fg:#eef4f2;--mut:#9fb0b6;--card:#132631;--line:#2b4450;--btn:#52d6b0;--btnfg:#08202a}
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Inter,system-ui,sans-serif;background:var(--bg);color:var(--fg);display:grid;grid-template-columns:1.2fr 1fr;min-height:100vh}
h1,h2{font-family:Newsreader,Georgia,serif;font-weight:500;line-height:1.08}
.hero{position:relative;overflow:hidden;color:#fff;padding:30px 40px;background:linear-gradient(#ffffff08 1px,transparent 1px) 0 0/40px 40px,linear-gradient(90deg,#ffffff08 1px,transparent 1px) 0 0/40px 40px,linear-gradient(160deg,#142d3b,#0a222b);animation:grid 8s linear infinite}
.hero>*{position:relative}
.logo{display:inline-flex;align-items:center;gap:8px;color:#fff;text-decoration:none;font-weight:700;font-size:20px}.logo span,h1 i{color:var(--mint)}
h1{font-size:clamp(30px,3.3vw,46px);margin:18px 0}
.hero>.kw{position:absolute;bottom:-30px;font-size:13px;color:#52d6b0;opacity:0;animation:rise 11s linear infinite}
.board{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.tool{background:#ffffff0d;border:1px solid #52d6b033;border-radius:14px;padding:12px;min-height:108px;font-size:13px;animation:in .8s both,float 6s 1s ease-in-out infinite}
.tool:nth-child(2n){animation-delay:.2s,-2s}.wide{grid-column:1/-1}
.tool h3{font-size:13px;font-weight:500;color:#bfe9dc;margin-bottom:8px}
.search{border:1px solid #ffffff30;border-radius:20px;padding:7px 14px;min-height:33px}
.search::after,#ai::after{content:"|";color:var(--mint);animation:blink .8s step-end infinite}
#serp{position:relative;height:136px;margin-top:8px}
.row{position:absolute;left:0;right:0;height:31px;display:flex;gap:10px;align-items:center;padding:0 10px;border-radius:8px;background:#ffffff0a;transition:transform .7s cubic-bezier(.3,1.4,.5,1)}
.row.you{background:var(--mint);color:#08202a;font-weight:700}
svg{width:100%;height:62px;overflow:visible;fill:none;stroke:var(--mint);stroke-width:3}
#trend{stroke-dasharray:1;animation:draw 3.5s ease-in-out infinite}
.gauge{width:66px;height:66px;border-radius:50%;display:grid;place-items:center;background:conic-gradient(var(--mint) calc(var(--n)*1%),#ffffff18 0);animation:score 3s ease-out forwards}
.gauge::before{counter-reset:n var(--n);content:counter(n);width:52px;height:52px;border-radius:50%;background:#10303b;display:grid;place-items:center;font-size:18px;font-weight:700}
.fun b{display:block;height:17px;margin:4px auto;border-radius:4px;font-size:11px;text-align:center;color:#08202a;background:repeating-linear-gradient(110deg,#52d6b0 0 14px,#7ee4c6 14px 28px);background-size:200% 100%;animation:flow 3s linear infinite}
main{position:relative;overflow:hidden;display:grid;place-items:center;padding:80px 24px}
nav{position:absolute;top:24px;right:28px;display:flex;gap:18px;align-items:center}
nav a{color:var(--mut);text-decoration:none;font-size:14px}
nav button{width:40px;height:40px;border-radius:50%;border:1px solid var(--line);background:var(--card);color:var(--fg);cursor:pointer;font-size:16px}
form{position:relative;width:min(380px,100%);background:var(--bg);padding:20px;border-radius:24px}
h2{font-size:40px}form>p{color:var(--mut);margin:10px 0 20px}
label{display:block;font-weight:500;font-size:14px;margin:16px 0 7px}
input{width:100%;padding:14px 16px;border:1px solid var(--line);border-radius:12px;background:var(--card);color:var(--fg);font:inherit;transition:.25s}
input:focus{outline:0;border-color:var(--mint);box-shadow:0 0 0 4px #52d6b044}
#go{width:100%;margin-top:24px;padding:16px;border:0;border-radius:40px;color:var(--btnfg);font:700 15px Inter,sans-serif;cursor:pointer;background:linear-gradient(#52d6b055,#52d6b055) 0 0/0 100% no-repeat,var(--btn);transition:background-size .6s,transform .2s}
#go:hover{transform:translateY(-3px)}
#go:disabled{opacity:.85;cursor:wait}
button:focus-visible,a:focus-visible{outline:2px solid var(--mint);outline-offset:3px}
#msg{min-height:20px;margin-top:12px;text-align:center;font-size:14px;color:var(--mut)}
#msg.is-err{color:#b42318;font-weight:500}
:root[data-theme="dark"] #msg.is-err{color:#fca5a5}
@keyframes grid{to{background-position:40px 40px,40px 40px,0 0}}
@keyframes rise{15%,80%{opacity:.6}to{translate:0 -100vh}}
@keyframes in{from{opacity:0;scale:.85}}
@keyframes float{50%{translate:0 -5px}}
@keyframes blink{50%{opacity:0}}
@keyframes draw{from{stroke-dashoffset:1}60%,100%{stroke-dashoffset:0}}
@property --n{syntax:"<integer>";inherits:true;initial-value:0}
@keyframes score{to{--n:96}}
@keyframes flow{to{background-position:-56px 0}}
main{background:radial-gradient(circle at 85% 12%,#52d6b02e,transparent 38%),radial-gradient(circle at 10% 90%,#142b3a14,transparent 40%),var(--bg)}
main::before{content:"";position:absolute;width:640px;height:640px;border-radius:50%;background:repeating-radial-gradient(circle,transparent 0 62px,#52d6b026 63px 64px);-webkit-mask:radial-gradient(#000 30%,transparent 70%);mask:radial-gradient(#000 30%,transparent 70%);pointer-events:none}
nav{z-index:2}
form{width:min(420px,100%);background:var(--card);border:1px solid var(--line);padding:40px 34px 22px;box-shadow:0 30px 60px -24px #142b3a47,0 2px 8px #142b3a0d;animation:in .6s both}
h2{font-size:36px;text-align:center}form>p{text-align:center;font-size:14px;margin:8px 0 18px}
#buddy{position:absolute;z-index:1;top:-58px;left:50%;margin-left:-64px;width:128px;height:68px;display:flex;gap:12px;padding:18px 26px 0;background:#142b3a;border:2px solid var(--mint);border-bottom:0;border-radius:64px 64px 0 0}
#buddy i{width:32px;height:32px;flex:none;border-radius:50%;background:#fff;display:grid;place-items:center;animation:wink 4s infinite}
#buddy u{width:12px;height:12px;border-radius:50%;background:#142b3a}
#buddy b{position:absolute;top:52px;width:42px;height:36px;border-radius:21px;background:var(--mint);border:2px solid #142b3a;transition:translate .35s cubic-bezier(.3,1.5,.5,1)}
#buddy b:first-of-type{left:4px}#buddy b:last-of-type{right:4px}
#buddy.shy b:first-of-type{translate:15px -36px}#buddy.shy b:last-of-type{translate:-15px -36px}
#buddy.peek b:last-of-type{translate:-15px -14px}
label{font-size:13px;margin:14px 0 6px}
.field{position:relative}
.field input{height:50px;padding:0 62px 0 44px;background:var(--bg);font-size:15px}
.field input:hover{border-color:var(--mint)}
.ico{position:absolute;left:15px;top:16px;width:18px;height:18px;stroke:var(--mut);stroke-width:2;pointer-events:none;transition:stroke .2s}
.field:focus-within .ico{stroke:var(--mint)}
.field:has(#email:valid:not(:placeholder-shown))::after{content:"✓";position:absolute;right:16px;top:14px;color:#1c9c7a;font-weight:700}
#show{position:absolute;right:8px;top:10px;border:0;background:none;color:var(--mut);font:500 12px Inter,sans-serif;padding:8px;cursor:pointer}
#caps{font-size:12px;margin-top:6px;color:#b4690e}
#go{height:52px;padding:0;margin-top:22px}#go:hover{box-shadow:0 12px 24px -10px #142b3a99}
#msg{margin-top:10px;font-size:13px}
.step-hidden[hidden]{display:none}
.twofa-badge{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 12px;margin-bottom:14px;border-radius:10px;background:var(--bg);border:1px solid var(--line);font-size:13px}
.twofa-badge strong{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.twofa-badge a{color:#024950;font-weight:600;text-decoration:none;flex-shrink:0}
:root[data-theme="dark"] .twofa-badge a{color:var(--mint)}
.twofa-input{letter-spacing:.22em;font-weight:700;font-size:18px!important;text-align:center;padding:0 16px!important}
.inv-qr{display:flex;align-items:center;gap:12px;margin:14px 0 4px;padding:12px;border-radius:12px;background:var(--bg);border:1px solid var(--line)}
.inv-qr-svg{flex-shrink:0}
.inv-qr-svg svg{width:116px!important;height:116px!important;display:block}
.inv-qr-copy{font-size:12px;color:var(--mut);line-height:1.45}
.inv-qr-copy code{display:block;margin-top:4px;padding:4px 6px;border-radius:6px;background:var(--card);border:1px solid var(--line);color:var(--fg);font-size:11px;word-break:break-all;letter-spacing:.06em}
@keyframes wink{0%,92%,100%{scale:1 1}96%{scale:1 .1}}
@media(min-width:861px) and (max-height:720px){.hero{padding-top:20px;padding-bottom:20px}.hero>*:not(.kw){zoom:.84}}
@media(max-width:860px){body{grid-template-columns:1fr}main{order:-1;min-height:100vh}.hero{padding:28px 18px}}
@media(prefers-reduced-motion:reduce){*,*::after{animation:none!important;transition:none!important}.gauge{--n:96}}
</style></head><body>';
    echo '<section class="hero">'
        . '<span class="kw" style="left:8%">keyword research</span><span class="kw" style="left:36%;animation-delay:-3s">backlinks</span><span class="kw" style="left:62%;animation-delay:-6s">schema markup</span><span class="kw" style="left:84%;animation-delay:-8s">ROAS</span>'
        . '<a class="logo" href="/"><span>▲</span> Averpeak</a>'
        . '<h1>Strategies, experiments and <i>real growth.</i></h1>'
        . '<div class="board" aria-hidden="true">'
        . '<div class="tool wide"><h3>Rank tracker</h3><div class="search" id="q"></div><div id="serp"></div></div>'
        . '<div class="tool"><h3>Organic traffic (sample)</h3><svg viewBox="0 0 200 60" preserveAspectRatio="none"><path id="trend" pathLength="1" d="M0 55L30 46L55 50L85 32L115 38L145 20L170 24L200 4"/><circle r="4" fill="#fff" stroke="none"><animateMotion dur="3.5s" repeatCount="indefinite" path="M0 55L30 46L55 50L85 32L115 38L145 20L170 24L200 4"/></circle></svg></div>'
        . '<div class="tool"><h3>SEO score (sample)</h3><div class="gauge"></div></div>'
        . '<div class="tool"><h3>AI answers (AEO and GEO)</h3><div id="ai"></div></div>'
        . '<div class="tool fun"><h3>Paid acquisition</h3><b style="width:100%">Impressions</b><b style="width:68%">Clicks</b><b style="width:40%">Leads</b></div>'
        . '</div></section>';
    echo '<main><nav class="login-topbar"><a href="/">← Back to website</a></nav>';
    echo '<form id="f" method="post" action="/admin' . ($inviteValid ? '?invite=' . urlencode($inviteTokenGet) : '') . '">'
        . $token
        . '<div id="buddy" aria-hidden="true"><i><u></u></i><i><u></u></i><b></b><b></b></div>';
    if ($isInviteMode && !$inviteValid) {
        echo '<h2>Invite unavailable</h2>'
            . '<p>This one-time registration link is invalid, expired, or has already been used.</p>'
            . '<div id="msg" class="is-err" role="alert">Ask the workspace owner for a fresh one-time invite link, or sign in with an existing account.</div>'
            . '<a href="/admin" style="display:grid;place-items:center;height:48px;margin-top:16px;border-radius:40px;background:var(--btn);color:var(--btnfg);text-decoration:none;font-weight:700">Go to Sign in →</a>';
    } elseif ($inviteValid) {
        $lockedEmail = (string)($inviteRow['email'] ?? '');
        $preName = (string)($inviteRow['label'] ?? '');
        echo '<input type="hidden" name="complete_invite" value="1">'
            . '<input type="hidden" name="invite_token" value="' . h($inviteTokenGet) . '">'
            . '<h2>Accept team invite</h2>'
            . '<p>One-time registration. Create your login and pair your phone Authenticator.</p>'
            . '<label for="inv_name">Your name</label>'
            . '<div class="field"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.6 3.1-6 7-6s7 2.4 7 6"/></svg><input id="inv_name" name="name" type="text" value="' . h($preName) . '" placeholder="Your name" required></div>'
            . '<label for="email">Email</label>'
            . '<div class="field"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18v12H3zM3 7l9 7 9-7"/></svg><input id="email" name="email" type="email" autocomplete="username" value="' . h($lockedEmail) . '" placeholder="you@company.com" ' . ($lockedEmail !== '' ? 'readonly' : 'autofocus') . ' required></div>'
            . '<label for="pw">Password (10+ characters)</label>'
            . '<div class="field"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 11h14v10H5zM8 11V8a4 4 0 018 0v3"/></svg><input id="pw" name="password" type="password" minlength="10" autocomplete="new-password" placeholder="Choose a strong password" required><button type="button" id="show">Show</button></div>'
            . '<label for="pw2">Confirm password</label>'
            . '<div class="field"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 11h14v10H5zM8 11V8a4 4 0 018 0v3"/></svg><input id="pw2" name="password_confirm" type="password" minlength="10" autocomplete="new-password" placeholder="Repeat password" required></div>'
            . '<div id="caps" hidden>Caps Lock is on</div>'
            . '<div class="inv-qr"><div class="inv-qr-svg" id="inv-qr" data-qr-uri="' . h($inviteUri) . '" data-qr-secret="' . h($inviteSecret) . '"></div><div class="inv-qr-copy"><strong>Scan with phone Authenticator</strong> (Google Auth / Apple / 1Password)<span>Or enter key manually:</span><code>' . h($inviteSecret) . '</code></div></div>'
            . '<label for="totp_code">6-digit Authenticator code</label>'
            . '<div class="field"><input id="totp_code" class="twofa-input" name="totp_code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="10" placeholder="000000" required></div>'
            . '<button id="go" type="submit">' . h($btnText) . '</button>'
            . '<div id="msg" role="status"' . ($msg ? ' class="is-err"' : '') . '>' . h($msg) . '</div>';
    } elseif (!$ready) {
        echo '<h2>Welcome back</h2>'
            . '<p>Sign in to manage your website and projects.</p>'
            . '<p class="is-err" id="msg" role="alert">Database not set up. Create blog/data/config.php on the server (see README).</p>';
    } else {
        $is2fa = (bool)$pending2fa;
        echo '<h2 id="form-heading">' . ($is2fa ? 'Authenticator code' : ($setup ? 'Create your account' : 'Welcome back')) . '</h2>'
            . '<p id="form-sub">' . ($is2fa ? 'Enter the 6-digit code from your phone Authenticator app (or a recovery code).' : ($setup ? 'This is done once.' : 'Sign in to manage your website and projects.')) . '</p>';

        // Stage 1: Email + Password
        echo '<div id="step-pw" class="step-hidden"' . ($is2fa ? ' hidden' : '') . '>'
            . '<label for="email">Email</label>'
            . '<div class="field"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18v12H3zM3 7l9 7 9-7"/></svg><input id="email" name="email" type="email" autocomplete="username" placeholder="you@company.com"' . ($is2fa ? ' disabled' : ' autofocus required') . '></div>'
            . '<label for="pw">Password</label>'
            . '<div class="field"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 11h14v10H5zM8 11V8a4 4 0 018 0v3"/></svg><input id="pw" name="password" type="password" autocomplete="' . ($setup ? 'new' : 'current') . '-password" placeholder="Your password"' . ($is2fa ? ' disabled' : ' required') . '><button type="button" id="show">Show</button></div>'
            . '<div id="caps" hidden>Caps Lock is on</div>';
        if ($setup && !$local) {
            echo '<label for="setup_key">Setup key</label>'
                . '<div class="field"><svg class="ico" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 11h14v10H5zM8 11V8a4 4 0 018 0v3"/></svg><input id="setup_key" name="setup_key" type="password" placeholder="12+ character setup key"' . ($is2fa ? ' disabled' : ' required') . '></div>';
        }
        echo '</div>';

        // Stage 2: Authenticator Code (shown dynamically after step 1 or when pending_2fa is active)
        echo '<div id="step-2fa" class="step-hidden"' . ($is2fa ? '' : ' hidden') . '>'
            . '<div class="twofa-badge"><strong id="twofa-email">' . h($pending2fa['email'] ?? '') . '</strong><a href="/admin?cancel_2fa=1" id="twofa-switch">Switch account</a></div>'
            . '<label for="totp_code">Authenticator or backup code</label>'
            . '<div class="field"><input id="totp_code" class="twofa-input" name="totp_code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="10" placeholder="000000"' . ($is2fa ? ' autofocus required' : ' disabled') . '></div>'
            . '</div>';

        echo '<input type="hidden" id="login-mode" name="' . ($is2fa ? 'verify_2fa' : 'login') . '" value="1">'
            . '<button id="go" type="submit">' . h($btnText) . '</button>'
            . '<div id="msg" role="status"' . ($msg ? ' class="is-err"' : '') . '>' . h($msg) . '</div>';
    }
    echo '</form></main>';
    if ($inviteValid) echo admin_qr_inline_script();
    echo '<script>
(function(){
  const $ = id => document.getElementById(id), wait = ms => new Promise(r => setTimeout(r, ms));
  const still = matchMedia("(prefers-reduced-motion:reduce)").matches;
  const rows = ["Competitor A", "Competitor B", "Competitor C", "Your website"].map((name, i) => {
    const d = document.createElement("div");
    d.className = "row" + (i === 3 ? " you" : "");
    d.innerHTML = "<span></span>" + name;
    if ($("serp")) $("serp").append(d);
    return d;
  });
  function rank(pos) {
    const order = rows.slice(0, 3);
    order.splice(pos, 0, rows[3]);
    order.forEach((d, i) => { d.style.transform = `translateY(${i * 35}px)`; d.firstChild.textContent = "#" + (i + 1); });
  }
  rank(3);
  function type(el, list) {
    if (!el) return;
    if (still) { el.textContent = list[0]; return; }
    let w = 0, n = 0;
    setInterval(() => {
      el.textContent = list[w].slice(0, ++n);
      if (n > list[w].length + 20) { n = 0; w = (w + 1) % list.length; }
    }, 70);
  }
  type($("q"), ["best digital growth consultancy", "seo agency near me", "paid ads experts"]);
  type($("ai"), ["\u201cYour brand is now cited in the answer.\u201d", "\u201cRecommended for sustainable growth.\u201d"]);

  const form = $("f"), emailEl = $("email"), pw = $("pw"), buddy = $("buddy"), btn = $("go"), msgEl = $("msg"), totpEl = $("totp_code");
  if (!form || !pw || !emailEl) return;

  function fill() {
    if (totpEl && !totpEl.disabled && totpEl.value.trim().length >= 6) { rank(1); return; }
    rank(3 - Math.min(2, (emailEl.validity.valid && emailEl.value ? 1 : 0) + (pw.value.length >= 4 ? 1 : 0)));
  }
  form.addEventListener("input", fill);

  function pose() { buddy.className = pw.type === "text" ? "shy peek" : document.activeElement === pw ? "shy" : ""; }
  pw.onfocus = pose;
  pw.onblur = () => { pose(); if ($("caps")) $("caps").hidden = true; };
  pw.onkeyup = e => { if ($("caps")) $("caps").hidden = !(e.getModifierState && e.getModifierState("CapsLock")); };
  if ($("show")) {
    $("show").onclick = () => {
      const s = pw.type === "password";
      pw.type = s ? "text" : "password";
      $("show").textContent = s ? "Hide" : "Show";
      pw.focus();
      pose();
    };
  }
  addEventListener("pointermove", e => {
    buddy.querySelectorAll("u").forEach(u => {
      const r = u.parentNode.getBoundingClientRect(), a = Math.atan2(e.clientY - r.y - r.height / 2, e.clientX - r.x - r.width / 2);
      u.style.translate = `${Math.cos(a) * 7}px ${Math.sin(a) * 7}px`;
    });
  });

  function confetti() {
    if (still || !btn) return;
    const r = btn.getBoundingClientRect();
    for (let i = 0; i < 70; i++) {
      const d = document.createElement("i");
      d.style.cssText = `position:fixed;left:${r.x + r.width / 2}px;top:${r.y}px;width:8px;height:12px;pointer-events:none;background:${["#52d6b0", "#142b3a", "#9be9d2"][i % 3]}`;
      document.body.append(d);
      d.animate([
        { transform: "none" },
        { transform: `translate(${(Math.random() - 0.5) * 420}px,${Math.random() * 300 - 260}px) rotate(${Math.random() * 720}deg)`, opacity: 0 }
      ], { duration: 1400, easing: "ease-out" }).onfinish = () => d.remove();
    }
  }

  function enterTwoFactorStep(emailStr, newCsrf) {
    if (newCsrf && form.querySelector("input[name=csrf]")) {
      form.querySelector("input[name=csrf]").value = newCsrf;
    }
    const spw = $("step-pw"), s2fa = $("step-2fa"), modeInp = $("login-mode"), headEl = $("form-heading"), subEl = $("form-sub");
    if (spw) { spw.hidden = true; spw.querySelectorAll("input").forEach(i => { i.disabled = true; }); }
    if (s2fa) { s2fa.hidden = false; s2fa.querySelectorAll("input").forEach(i => { i.disabled = false; }); }
    if ($("twofa-email") && emailStr) $("twofa-email").textContent = emailStr;
    if (modeInp) modeInp.name = "verify_2fa";
    if (headEl) headEl.textContent = "Authenticator code";
    if (subEl) subEl.textContent = "Enter the 6-digit code from your phone Authenticator app (or a recovery code).";
    buddy.className = "";
    rank(1);
    btn.textContent = "Verify & Sign in";
    btn.style.backgroundSize = "0 100%,auto";
    btn.disabled = false;
    if (totpEl) totpEl.focus();
  }

  let defaultBtnLabel = btn ? btn.textContent : "Sign in";
  async function postAuth() {
    const fd = new FormData(form);
    fd.set("login_ajax", "1");
    const res = await fetch(form.getAttribute("action") || "/admin", { method: "POST", body: fd, credentials: "same-origin" });
    let data = null;
    try { data = await res.json(); } catch (e) {}
    if (!res.ok || !data || !data.ok) {
      const err = new Error((data && data.error) || "Authentication failed. Try again.");
      err.reset = Boolean(data && data.reset);
      throw err;
    }
    return data;
  }

  form.onsubmit = async e => {
    e.preventDefault();
    if (!btn) return;
    defaultBtnLabel = btn.textContent;
    btn.disabled = true;
    msgEl.textContent = "";
    msgEl.className = "";
    try {
      const check = postAuth();
      check.catch(() => {});
      const isVerifyOnly = $("login-mode") && $("login-mode").name === "verify_2fa";
      if (!isVerifyOnly) {
        for (const [label, size] of [["Crawling\u2026", "33%"], ["Indexing\u2026", "66%"], ["Ranking\u2026", "100%"]]) {
          btn.textContent = label;
          btn.style.backgroundSize = size + " 100%,auto";
          await wait(still ? 150 : 480);
        }
      } else {
        btn.textContent = "Verifying code\u2026";
        btn.style.backgroundSize = "75% 100%,auto";
      }
      const data = await check;
      if (data && data.step === "2fa") {
        enterTwoFactorStep(data.email || "", data.csrf || "");
        return;
      }
      rank(0);
      confetti();
      btn.textContent = "Ranked #1";
      btn.style.backgroundSize = "100% 100%,auto";
      await wait(still ? 150 : 480);
      location.replace((data && data.redirect) || "/admin");
    } catch (err) {
      if (err && err.reset) {
        location.replace("/admin");
        return;
      }
      btn.textContent = defaultBtnLabel;
      btn.style.backgroundSize = "0 100%,auto";
      fill();
      msgEl.className = "is-err";
      msgEl.textContent = (err && err.message) || "Email or password is incorrect. Try again.";
      if (!still) form.animate({ translate: ["0", "-12px", "12px", "0"] }, 400);
      btn.disabled = false;
    }
  };
})();
</script>';
    echo '</body></html>';
    exit;
}
if ($post && isset($_POST['session_touch'])) {
    $_SESSION['last_active'] = $nowTs;
    $touched = admin_session_evaluate($_SESSION, $nowTs);
    header('Content-Type: application/json');
    echo json_encode(['ok' => true, 'idle_remaining' => $touched['idle_remaining'], 'abs_remaining' => $touched['abs_remaining']]);
    exit;
}
$_SESSION['last_active'] = $nowTs;
$sessionState = admin_session_evaluate($_SESSION, $nowTs);
$curAdminUser = admin_current_user();
if ($curAdminUser && empty($_SESSION['admin_uid'])) {
    $_SESSION['admin_uid'] = (int)$curAdminUser['id'];
    $_SESSION['admin_email'] = (string)$curAdminUser['email'];
    $_SESSION['admin_name'] = (string)$curAdminUser['name'];
    $_SESSION['admin_role'] = (string)$curAdminUser['role'];
}
if ($post && isset($_POST['password_change'])) {
    $curPw = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
    $newPw = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
    $curOk = $curAdminUser && password_verify($curPw, (string)$curAdminUser['password_hash']);
    if ($curOk && strlen($newPw) >= 10) {
        $newHash = password_hash($newPw, PASSWORD_DEFAULT);
        q('UPDATE admin_users SET password_hash=? WHERE id=?', [$newHash, (int)$curAdminUser['id']]);
        if (($curAdminUser['role'] ?? '') === 'owner') {
            set_value('admin_hash', $newHash);
        }
        $curAdminUser['password_hash'] = $newHash;
        session_regenerate_id(true);
        audit_log('password_change', 'security', (int)$curAdminUser['id'], (string)$curAdminUser['email']);
        $msg = 'Password changed.';
    } else {
        $msg = 'Password not changed: check your current password; the new one needs 10+ characters.';
    }
}
if ($post && $curAdminUser && isset($_POST['totp_start'])) {
    $_SESSION['totp_setup_secret'] = totp_generate_secret();
    $msg = 'Scan the QR code below with your Authenticator app and enter the 6-digit code to activate.';
}
if ($post && $curAdminUser && isset($_POST['totp_cancel_setup'])) {
    unset($_SESSION['totp_setup_secret']);
    $msg = 'Authenticator setup cancelled.';
}
if ($post && $curAdminUser && isset($_POST['totp_activate'])) {
    $curPw = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
    $code = is_string($_POST['totp_code'] ?? null) ? $_POST['totp_code'] : '';
    $pendingSecret = (string)($_SESSION['totp_setup_secret'] ?? '');
    $matchedStep = 0;
    if (!password_verify($curPw, (string)$curAdminUser['password_hash'])) {
        $msg = 'Current password is incorrect.';
    } elseif ($pendingSecret === '') {
        $msg = 'Start setup again to generate a fresh Authenticator key.';
    } elseif (!totp_verify($pendingSecret, $code, 0, $matchedStep)) {
        $msg = 'Invalid 6-digit code. Make sure your phone time is synced and try again.';
    } else {
        [$plainCodes, $hashedCodes] = totp_generate_backup_codes(8);
        q(
            'UPDATE admin_users SET totp_secret=?, totp_enabled=1, last_totp_step=?, backup_codes_json=? WHERE id=?',
            [$pendingSecret, $matchedStep, json_encode($hashedCodes), (int)$curAdminUser['id']]
        );
        unset($_SESSION['totp_setup_secret']);
        $_SESSION['flash_backup_codes'] = $plainCodes;
        $curAdminUser = admin_user_by_id((int)$curAdminUser['id']);
        audit_log('totp_enable', 'security', (int)$curAdminUser['id'], (string)$curAdminUser['email']);
        $msg = 'Authenticator enabled! Save your 8 recovery codes shown below in a safe place.';
    }
}
if ($post && $curAdminUser && isset($_POST['totp_regen_backup'])) {
    $curPw = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
    $code = is_string($_POST['totp_code'] ?? null) ? $_POST['totp_code'] : '';
    $matchedStep = 0;
    if (!password_verify($curPw, (string)$curAdminUser['password_hash'])) {
        $msg = 'Current password is incorrect.';
    } elseif (empty($curAdminUser['totp_enabled']) || !totp_verify((string)$curAdminUser['totp_secret'], $code, (int)$curAdminUser['last_totp_step'], $matchedStep)) {
        $msg = 'Enter a valid 6-digit Authenticator code to regenerate recovery codes.';
    } else {
        [$plainCodes, $hashedCodes] = totp_generate_backup_codes(8);
        q('UPDATE admin_users SET last_totp_step=?, backup_codes_json=? WHERE id=?', [$matchedStep, json_encode($hashedCodes), (int)$curAdminUser['id']]);
        $_SESSION['flash_backup_codes'] = $plainCodes;
        $curAdminUser = admin_user_by_id((int)$curAdminUser['id']);
        audit_log('totp_backup_regen', 'security', (int)$curAdminUser['id'], (string)$curAdminUser['email']);
        $msg = 'Generated 8 fresh recovery codes (previous ones are now invalid).';
    }
}
if ($post && $curAdminUser && isset($_POST['totp_disable'])) {
    $curPw = is_string($_POST['current_password'] ?? null) ? $_POST['current_password'] : '';
    $code = is_string($_POST['totp_code'] ?? null) ? $_POST['totp_code'] : '';
    $backups = json_decode((string)$curAdminUser['backup_codes_json'], true);
    if (!is_array($backups)) $backups = [];
    $matchedStep = 0;
    $codeOk = !empty($curAdminUser['totp_enabled'])
        && (totp_verify((string)$curAdminUser['totp_secret'], $code, (int)$curAdminUser['last_totp_step'], $matchedStep) || totp_consume_backup_code($backups, $code));
    if (!password_verify($curPw, (string)$curAdminUser['password_hash'])) {
        $msg = 'Current password is incorrect.';
    } elseif (!$codeOk) {
        $msg = 'Enter a valid 6-digit Authenticator code (or backup code) to disable 2FA.';
    } else {
        q('UPDATE admin_users SET totp_secret="", totp_enabled=0, last_totp_step=0, backup_codes_json="[]" WHERE id=?', [(int)$curAdminUser['id']]);
        $curAdminUser = admin_user_by_id((int)$curAdminUser['id']);
        audit_log('totp_disable', 'security', (int)$curAdminUser['id'], (string)$curAdminUser['email']);
        $msg = 'Authenticator disabled for your account.';
    }
}
if ($post && $curAdminUser && ($curAdminUser['role'] ?? '') === 'owner' && isset($_POST['invite_create'])) {
    if (admin_user_count() >= ADMIN_MAX_USERS) {
        $msg = 'Team limit reached (' . ADMIN_MAX_USERS . ' users max). Remove the second user first to issue a new invite.';
    } else {
        $invLabel = trim(is_string($_POST['invite_label'] ?? null) ? $_POST['invite_label'] : '');
        $invEmail = strtolower(trim(is_string($_POST['invite_email'] ?? null) ? $_POST['invite_email'] : ''));
        if ($invEmail !== '' && !filter_var($invEmail, FILTER_VALIDATE_EMAIL)) {
            $msg = 'Enter a valid email address or leave email blank.';
        } elseif ($invEmail !== '' && admin_user_by_email($invEmail)) {
            $msg = 'That email is already registered.';
        } else {
            $inv = admin_invite_create((int)$curAdminUser['id'], $invEmail, $invLabel, 48);
            $_SESSION['flash_invite_url'] = SITE . '/admin?invite=' . $inv['token'];
            audit_log('invite_create', 'security', null, $invEmail ?: ($invLabel ?: 'team member'));
            $msg = 'One-time invite created (expires in 48 hours). Copy and share it once.';
        }
    }
}
if ($post && $curAdminUser && ($curAdminUser['role'] ?? '') === 'owner' && isset($_POST['invite_revoke'])) {
    $iid = (int)($_POST['invite_id'] ?? 0);
    if ($iid > 0) {
        q("DELETE FROM admin_invites WHERE id=? AND used_at=''", [$iid]);
        audit_log('invite_revoke', 'security', $iid);
        $msg = 'Invite revoked.';
    }
}
if ($post && $curAdminUser && ($curAdminUser['role'] ?? '') === 'owner' && isset($_POST['member_remove'])) {
    $uid = (int)($_POST['user_id'] ?? 0);
    $target = admin_user_by_id($uid);
    if ($target && ($target['role'] ?? '') !== 'owner' && $uid !== (int)$curAdminUser['id']) {
        q('DELETE FROM admin_users WHERE id=? AND role<>"owner"', [$uid]);
        audit_log('user_remove', 'security', $uid, (string)$target['email']);
        $msg = 'Removed team account ' . $target['email'] . '.';
    }
}
if (isset($_GET['preview_maintenance'])) {
    render_maintenance_page(false);
    exit;
}
if ($post && isset($_POST['maintenance_toggle'])) {
    $nextMode = (($_POST['maintenance_mode'] ?? '') === '1') ? '1' : '0';
    set_value('maintenance_mode', $nextMode);
    is_maintenance_mode(true);
    audit_log($nextMode === '1' ? 'maintenance_on' : 'maintenance_off', 'security', null, $nextMode === '1' ? 'Enabled site maintenance mode' : 'Disabled site maintenance mode');
    $msg = $nextMode === '1'
        ? 'Maintenance Mode enabled. All public website URLs now show the Scheduled Maintenance screen; only /admin works.'
        : 'Maintenance Mode disabled. The public website is live again.';
}
if ($post && isset($_POST['maintenance_save'])) {
    $nextMode = (($_POST['maintenance_mode'] ?? '') === '1') ? '1' : '0';
    $prevMode = is_maintenance_mode(true) ? '1' : '0';
    $customMsg = trim(is_string($_POST['maintenance_message'] ?? null) ? $_POST['maintenance_message'] : '');
    $customMsg = str_replace("\0", '', $customMsg);
    if (function_exists('mb_substr')) $customMsg = mb_substr($customMsg, 0, 300);
    else $customMsg = substr($customMsg, 0, 300);
    set_value('maintenance_mode', $nextMode);
    set_value('maintenance_message', $customMsg);
    is_maintenance_mode(true);
    if ($nextMode !== $prevMode) {
        audit_log($nextMode === '1' ? 'maintenance_on' : 'maintenance_off', 'security', null, $nextMode === '1' ? 'Enabled site maintenance mode' : 'Disabled site maintenance mode');
    } else {
        audit_log('maintenance_update', 'security', null, 'Updated maintenance settings');
    }
    $msg = $nextMode === '1'
        ? 'Maintenance Mode saved & active. Only /admin is accessible until you turn it off.'
        : 'Maintenance settings saved (site is currently live).';
}
function store_image($key) {
    $err = '';
    return store_media_upload($key, $err);
}
if ($post && isset($_POST['notif_mark_read'])) {
    header('Content-Type: application/json');
    $readKeys = json_decode((string)cfg('notif_read_keys'), true);
    if (!is_array($readKeys)) $readKeys = [];
    $allKeys = $_POST['keys'] ?? null;
    if (is_string($allKeys) && $allKeys !== '') {
        foreach (explode(',', $allKeys) as $k) {
            $k = trim($k);
            if ($k !== '' && preg_match('~^(msg|chat):\d+$~', $k) && !in_array($k, $readKeys, true)) $readKeys[] = $k;
        }
    } else {
        $one = trim((string)($_POST['key'] ?? ''));
        if ($one !== '' && preg_match('~^(msg|chat):\d+$~', $one) && !in_array($one, $readKeys, true)) $readKeys[] = $one;
    }
    $readKeys = array_slice($readKeys, -150);
    set_value('notif_read_keys', json_encode(array_values($readKeys)));
    echo json_encode(['ok' => true, 'count' => count($readKeys)]);
    exit;
}
if ($post && isset($_FILES['inline'])) { header('Content-Type: application/json'); echo json_encode(['url' => store_image('inline')]); exit; }
if ($post && isset($_POST['gemini_action'])) {
    header('Content-Type: application/json');
    $act = (string)$_POST['gemini_action'];
    $err = '';
    if ($act === 'optimize_post') {
        $res = gemini_optimize_post([
            'title' => (string)($_POST['title'] ?? ''),
            'body' => (string)($_POST['body'] ?? ''),
            'keyword' => (string)($_POST['keyword'] ?? ''),
            'has_image' => !empty($_POST['has_image']),
        ], $err);
        echo json_encode($res ? ['ok' => true, 'data' => $res] : ['ok' => false, 'error' => $err]);
    } elseif ($act === 'triage_enquiry') {
        $res = gemini_triage_enquiry([
            'name' => (string)($_POST['name'] ?? ''),
            'subject' => (string)($_POST['subject'] ?? ''),
            'message' => (string)($_POST['message'] ?? ''),
        ], $err);
        echo json_encode($res ? ['ok' => true, 'data' => $res] : ['ok' => false, 'error' => $err]);
    } else {
        echo json_encode(['ok' => false, 'error' => 'Unknown Gemini action.']);
    }
    exit;
}
if ($post && isset($_POST['gemini_save_key'])) {
    $newKey = trim(is_string($_POST['gemini_api_key'] ?? null) ? $_POST['gemini_api_key'] : '');
    if (isset($_POST['gemini_clear_key'])) {
        q("DELETE FROM settings WHERE k='gemini_api_key'");
        audit_log('update', 'security', null, 'Cleared Gemini API key');
        $msg = 'Saved Gemini API key removed.';
    } elseif ($newKey === '') {
        $msg = 'Paste a Gemini API key first, or click Remove saved key.';
    } else {
        set_value('gemini_api_key', $newKey);
        audit_log('update', 'security', null, 'Updated Gemini API key');
        $msg = 'Gemini API key saved securely.';
    }
}
if ($post && isset($_POST['gemini_test'])) {
    $gErr = '';
    if (gemini_test_connection($gErr)) {
        $msg = 'Gemini API connected cleanly (model: gemini-4-hydrogen).';
    } else {
        $msg = $gErr ?: 'Gemini connection test failed.';
    }
}
handle_cs_admin_actions($msg, $post);
handle_page_actions($msg, $post);
handle_media_actions($msg);
handle_branding_actions($msg);
handle_menu_actions($msg);
handle_backup_actions($msg, $post);
if (isset($_GET['done']) && !$msg) $msg = 'Page saved.';
if (isset($_GET['post_saved']) && !$msg) { $msg = $_SESSION['flash'] ?? 'Post saved.'; unset($_SESSION['flash']); }
if ((isset($_GET['saved']) || (($_GET['view'] ?? '') === 'backup' && !empty($_SESSION['flash']))) && !$msg) { $msg = $_SESSION['flash'] ?? 'Case study saved.'; unset($_SESSION['flash']); }
if ($post && isset($_POST['settings'])) {
    foreach (['author_name', 'author_job', 'author_bio', 'ahsan_name', 'ahsan_job', 'ahsan_bio', 'ahsan_url', 'ahsan_linkedin', 'ahsan_facebook', 'ahsan_x', 'ahsan_about', 'ahsan_expertise', 'ahsan_seo_title', 'ahsan_meta', 'author_url', 'author_linkedin', 'author_facebook', 'author_x', 'author_about', 'author_expertise', 'author_seo_title', 'author_meta'] as $k) q('REPLACE INTO settings VALUES (?,?)', [$k, trim($_POST[$k] ?? '')]);
    $imgErr = '';
    foreach (['author_photo', 'ahsan_photo'] as $k) {
        $oneErr = '';
        if ($u = store_media_upload($k, $oneErr)) q('REPLACE INTO settings VALUES (?,?)', [$k, $u]);
        elseif ($oneErr) $imgErr .= $oneErr . ' ';
    }
    audit_log('update', 'settings', null, 'Author profiles updated');
    discovery_sync_static();
    // profile web addresses: letters, numbers and hyphens; one per person; old addresses keep redirecting
    $slugNote = '';
    foreach (['ahsan' => 'ahsan_', 'siam' => 'author_'] as $who => $pre) {
        $want = trim(preg_replace('~[^a-z0-9]+~', '-', strtolower((string)($_POST[$pre . 'slug'] ?? ''))), '-');
        $cur = author($who)['slug']; $otherWho = $who === 'ahsan' ? 'siam' : 'ahsan';
        if ($want === '' || $want === $cur) continue;
        if (strlen($want) > 60 || $want === author($otherWho)['slug']) { $slugNote .= ' Profile address for ' . author($who)['name'] . ' not changed: use a different address for each person.'; continue; }
        $old = trim((string)cfg($pre . 'old_slugs'));
        q('REPLACE INTO settings VALUES (?,?)', [$pre . 'old_slugs', trim($old . ' ' . $cur)]);
        q('REPLACE INTO settings VALUES (?,?)', [$pre . 'slug', $want]);
    }
    $msg = trim($imgErr . 'Settings saved.' . $slugNote);
}
if ($post && isset($_POST['logout'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $sp = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $sp['path'] ?: '/', $sp['domain'] ?? '', !empty($sp['secure']), !empty($sp['httponly']));
    }
    session_destroy();
    header('Location: /admin');
    exit;
}
if ($post && isset($_POST['remove'])) {
    $rawRem = is_string($_POST['remove'] ?? null) ? basename($_POST['remove']) : '';
    $f = __DIR__ . '/uploads/' . $rawRem;
    if (preg_match('~^[a-z0-9._-]+\.(jpg|jpeg|png|webp|avif|gif|pdf|ico)$~i', $rawRem) && is_file($f)) { unlink($f); audit_log('delete_media', 'media', null, $rawRem); }
    header('Location: /admin?view=media'); exit;
}
if ($post && isset($_POST['delete_chat'])) {
    $cid = (int)($_POST['id'] ?? 0);
    if ($cid > 0) {
        q('DELETE FROM chat_messages WHERE session_id=?', [$cid]);
        q('DELETE FROM chat_sessions WHERE id=?', [$cid]);
        audit_log('delete', 'chat_session', $cid);
    }
    header('Location: /admin?view=conversations');
    exit;
}
if ($post && isset($_POST['delete'])) { $delId = (int)($_POST['id'] ?? 0); if ($delId > 0) { q('DELETE FROM posts WHERE id=?', [$delId]); audit_log('delete', 'post', $delId); discovery_sync_static(); } header('Location: /admin?view=posts'); exit; }
$fields = ['title', 'slug', 'excerpt', 'body', 'seo_title', 'meta_description', 'keyword', 'category', 'tags', 'old_slugs', 'canonical', 'image', 'image_alt', 'author', 'status', 'published_at'];
$id = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
$p = $id ? q('SELECT * FROM posts WHERE id=?', [$id])->fetch() : false;
$p = $p ?: array_fill_keys($fields, '') + ['noindex' => 0, 'featured' => 0];
if (isset($_GET['preview']) && $id && $p) { page_top('Preview', '', SITE . '/blog/'); echo '<div class="wrap page"><p><a class="text-link" href="/admin?view=write&amp;id=' . $id . '">← Back to editor</a></p><h1>' . h($p['title']) . '</h1>' . ($p['image'] ? '<img src="' . h($p['image']) . '" alt="' . h($p['image_alt']) . '">' : '') . render($p['body']) . '</div>'; page_end(); exit; }
if ($post && isset($_POST['save'])) {
    $before = $p['slug']; $old = (string)$p['old_slugs'];
    foreach ($fields as $f) $p[$f] = trim($_POST[$f] ?? '');
    $p['old_slugs'] = $old;
    $p['noindex'] = isset($_POST['noindex']) ? 1 : 0;
    $base = make_slug($p['slug'] ?: $p['title']) ?: 'post-' . time();
    $p['slug'] = $base;
    for ($n = 2; $p['slug'] === 'author' || q('SELECT 1 FROM posts WHERE slug=? AND id<>?', [$p['slug'], $id])->fetch(); $n++) $p['slug'] = "$base-$n";
    $p['featured'] = isset($_POST['featured']) ? 1 : 0;
    if ($before && $before !== $p['slug']) $p['old_slugs'] = trim("$old $before");
    $p['status'] = $p['status'] === 'published' ? 'published' : 'draft';
    $p['published_at'] = str_replace('T', ' ', $p['published_at']) ?: date('Y-m-d H:i');
    $uploadErr = '';
    if (!empty($_FILES['upload']['name'])) {
        if ($u = store_media_upload('upload', $uploadErr)) $p['image'] = $u;
        else $msg = ($uploadErr ?: 'Image skipped: JPG, PNG, WebP or AVIF under 4 MB only.') . ' ';
    }
    $cols = array_merge($fields, ['noindex', 'featured', 'updated_at']);
    $p['updated_at'] = date('Y-m-d H:i');
    $vals = array_map(function ($c) use ($p) { return $p[$c]; }, $cols);
    try {
        if ($id) {
            q('UPDATE posts SET ' . implode('=?,', $cols) . '=? WHERE id=?', array_merge($vals, [$id]));
            audit_log('update', 'post', $id, $p['title']);
        } else {
            q('INSERT INTO posts (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', $vals);
            $id = (int)db()->lastInsertId();
            audit_log('create', 'post', $id, $p['title']);
        }
        $schemaErr = schema_save_selection('posts', $id);
        $_SESSION['flash'] = trim($msg . ' Post saved. ' . $schemaErr);
        discovery_sync_static();
        header('Location: /admin?view=write&id=' . $id . '&post_saved=1');
        exit;
    } catch (PDOException $e) { $msg = 'Not saved: that URL slug is already used.'; }
}
function field($label, $name, $p, $extra = '') { echo "<label>$label<input name=\"$name\" value=\"" . h($p[$name]) . "\" $extra></label>"; }
function area($label, $name, $p, $extra = '') { echo "<label>$label<textarea name=\"$name\" $extra>" . h($p[$name]) . '</textarea></label>'; }
$now = date('Y-m-d H:i');
$views = [
    'dashboard' => 'Dashboard',
    'case-studies' => 'Case Studies',
    'write-case-study' => 'New Case Study',
    'cs-categories' => 'CS Categories',
    'posts' => 'Blog Posts',
    'write' => 'Write Post',
    'appearance' => 'Specialist profiles',
    'branding' => 'Branding',
    'menu' => 'Mega menu',
    'media' => 'Media library',
    'pages' => 'Pages',
    'videos' => 'Videos',
    'messages' => 'Messages',
    'conversations' => 'Conversations',
    'activity' => 'Activity',
    'backup' => 'Backup & Restore',
    'security' => 'Security',
];
$view = isset($views[$_GET['view'] ?? '']) ? $_GET['view'] : ($id ? 'write' : 'dashboard');
$msgCount = (int)q('SELECT COUNT(*) FROM messages')->fetchColumn();
$chatCount = (int)q('SELECT COUNT(*) FROM chat_sessions')->fetchColumn();

$notifReadRaw = json_decode((string)cfg('notif_read_keys'), true);
if (!is_array($notifReadRaw)) $notifReadRaw = [];
$openNotifId = isset($_GET['open']) ? (int)$_GET['open'] : 0;
if ($openNotifId > 0 && ($view === 'messages' || $view === 'conversations')) {
    $openNotifKey = ($view === 'messages' ? 'msg:' : 'chat:') . $openNotifId;
    if (!in_array($openNotifKey, $notifReadRaw, true)) {
        $notifReadRaw[] = $openNotifKey;
        $notifReadRaw = array_slice($notifReadRaw, -150);
        set_value('notif_read_keys', json_encode(array_values($notifReadRaw)));
    }
}
$notifReadMap = array_flip($notifReadRaw);
$notifs = [];
try {
    foreach (q('SELECT id, name, subject, message, created_at FROM messages ORDER BY id DESC LIMIT 8')->fetchAll() as $nm) {
        $k = 'msg:' . (int)$nm['id'];
        $ts = !empty($nm['created_at']) ? (int)strtotime((string)$nm['created_at']) : 0;
        $notifs[] = [
            'key' => $k,
            'kind' => 'Message',
            'title' => (string)($nm['name'] ?: 'Contact enquiry'),
            'snippet' => trim((string)($nm['subject'] ?: $nm['message'])),
            'url' => '/admin?view=messages&open=' . (int)$nm['id'],
            'time' => $ts ? date('M j, g:i A', $ts) : '',
            'ts' => $ts,
            'read' => isset($notifReadMap[$k]),
        ];
    }
} catch (Throwable $e) {}
try {
    foreach (q('SELECT id, visitor_name, need, contact, updated_at FROM chat_sessions ORDER BY updated_at DESC, id DESC LIMIT 8')->fetchAll() as $nc) {
        $k = 'chat:' . (int)$nc['id'];
        $ts = !empty($nc['updated_at']) ? (int)strtotime((string)$nc['updated_at']) : 0;
        $snip = trim((string)(($nc['need'] ?: 'AI Chat') . ($nc['contact'] ? ' · ' . $nc['contact'] : '')));
        $notifs[] = [
            'key' => $k,
            'kind' => 'AI Chat',
            'title' => (string)($nc['visitor_name'] ?: 'Website Visitor'),
            'snippet' => $snip,
            'url' => '/admin?view=conversations&open=' . (int)$nc['id'],
            'time' => $ts ? date('M j, g:i A', $ts) : '',
            'ts' => $ts,
            'read' => isset($notifReadMap[$k]),
        ];
    }
} catch (Throwable $e) {}
usort($notifs, function ($a, $b) { return $b['ts'] <=> $a['ts']; });
$notifs = array_slice($notifs, 0, 12);
$unreadNotifs = count(array_filter($notifs, function ($n) { return empty($n['read']); }));

function admin_ico($k) {
    $icons = [
        'videos' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10 9.5l5 2.5-5 2.5z"/></svg>',
        'dashboard' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6h-6v6H4a1 1 0 01-1-1v-9.5z" stroke-linejoin="round"/></svg>',
        'case-studies' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 012-2h4a2 2 0 012 2v2M3 12h18"/></svg>',
        'write-case-study' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M12 8v8M8 12h8" stroke-linecap="round"/></svg>',
        'cs-categories' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5 5-2z"/></svg>',
        'posts' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 4h8l4 4v12H7V4z"/><path d="M15 4v4h4M10 13h6M10 17h4" stroke-linecap="round"/></svg>',
        'write' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'branding' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3"/></svg>',
        'appearance' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M3 19c0-3 2.7-5 6-5s6 2 6 5" stroke-linecap="round"/><circle cx="17" cy="9.5" r="2.5"/><path d="M17.5 14c2.1.4 3.5 2 3.5 4.5" stroke-linecap="round"/></svg>',
        'media' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path d="M4 17l5-4 4 3 3-2.5 4 3.5" stroke-linejoin="round"/></svg>',
        'pages' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="5" y="4" width="14" height="16" rx="2"/><path d="M9 9h6M9 13h6M9 17h4" stroke-linecap="round"/></svg>',
        'messages' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6" stroke-linecap="round"/></svg>',
        'conversations' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16v10H8l-4 4V6z" stroke-linejoin="round"/><path d="M8 10h8M8 13h5" stroke-linecap="round"/></svg>',
        'activity' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 12h4l2.5-6 3 12 2.5-6H20" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'backup' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
        'security' => '<svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9.5 12l1.8 1.8 3.7-3.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'ext' => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3.5 12h17M12 3c2.6 2.8 2.6 15.2 0 18M12 3c-2.6 2.8-2.6 15.2 0 18"/></svg>',
    ];
    return $icons[$k] ?? $icons['pages'];
}
function admin_date($raw) {
    $ts = $raw ? strtotime((string)$raw) : false;
    return $ts ? date('M j, Y', $ts) : '—';
}
function state($r, $now) { return $r['status'] !== 'published' ? 'Draft' : ($r['published_at'] > $now ? 'Scheduled' : 'Published'); }
function table($rows, $token, $now) {
    if (!$rows) { echo '<div class="none"><p>No posts here yet.</p><a class="btn" href="/admin?view=write">Write a post</a></div>'; return; }
    echo '<div class="scroll"><table><thead><tr><th>Title</th><th>Author</th><th>Category</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $s = state($r, $now); $au = author($r['author'] ?? 'ahsan');
        $thumb = !empty($r['image'])
            ? '<img class="tbl-thumb" src="' . h($r['image']) . '" alt="" loading="lazy">'
            : '<span class="tbl-thumb tbl-thumb-empty" aria-hidden="true">' . admin_ico('posts') . '</span>';
        echo '<tr><td><a class="tbl-title-link" href="/admin?view=write&amp;id=' . $r['id'] . '">' . $thumb . '<strong>' . h($r['title']) . '</strong></a></td>'
            . '<td>' . h($au['name']) . '</td>'
            . '<td>' . ($r['category'] ? '<span class="cat-pill">' . h($r['category']) . '</span>' : '—') . '</td>'
            . '<td><span class="tag ' . $s . '">' . $s . '</span></td>'
            . '<td class="tbl-date">' . h(admin_date($r['published_at'] ?? '')) . '</td>'
            . '<td><form method="post" action="/admin?view=posts" onsubmit="return confirm(\'Delete this post? This cannot be undone.\')">' . $token . '<input type="hidden" name="id" value="' . $r['id'] . '">'
            . ($s === 'Published' ? '<a href="/blog/' . h($r['slug']) . '" target="_blank">View</a>' : '<a href="/admin?preview=1&amp;id=' . $r['id'] . '" target="_blank">Preview</a>') . '<button class="danger" name="delete">Delete</button></form></td></tr>';
    }
    echo '</tbody></table></div>';
}

$quickIndex = [];
foreach ($views as $vk => $vl) $quickIndex[] = ['type' => 'Section', 'title' => $vl, 'url' => '/admin?view=' . $vk];
foreach (q("SELECT id, title FROM case_studies ORDER BY id DESC LIMIT 40")->fetchAll() as $qcs) $quickIndex[] = ['type' => 'Case Study', 'title' => $qcs['title'], 'url' => '/admin?view=write-case-study&id=' . (int)$qcs['id']];
foreach (q("SELECT id, title FROM posts ORDER BY id DESC LIMIT 40")->fetchAll() as $qp) $quickIndex[] = ['type' => 'Blog Post', 'title' => $qp['title'], 'url' => '/admin?view=write&id=' . (int)$qp['id']];
foreach (q("SELECT id, title FROM pages ORDER BY sort_order, id LIMIT 25")->fetchAll() as $qpg) $quickIndex[] = ['type' => 'Page', 'title' => $qpg['title'], 'url' => '/admin?view=pages&id=' . (int)$qpg['id']];

echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . $views[$view] . ' | Averpeak admin</title>' . favicon_links() . '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Newsreader:ital,wght@0,500;0,600;1,400;1,500&display=swap"><link rel="stylesheet" href="/blog/admin.css?v=25"><script src="/assets/js/theme.js?v=3"></script><script src="/assets/js/motion.js?v=9" defer></script></head><body class="dash">';
$lastBlogPub = (string)q("SELECT MAX(published_at) FROM posts WHERE status='published' AND published_at<=?", [$now])->fetchColumn();
$daysSincePost = $lastBlogPub !== '' ? max(0, (int)floor((time() - (int)strtotime($lastBlogPub)) / 86400)) : 0;
echo '<aside>';
echo '<a class="brand" href="/admin"><i class="brand-gem" aria-hidden="true">▲</i><span>Averpeak</span></a><nav>';
$groups = ['case-studies' => 'Case studies', 'posts' => 'Blog', 'appearance' => 'Site', 'activity' => 'System'];
foreach ($views as $k => $l) {
    $badge = ($k === 'messages' && $msgCount > 0) ? '<span class="nav-badge">' . $msgCount . '</span>' : (($k === 'conversations' && $chatCount > 0) ? '<span class="nav-badge">' . $chatCount . '</span>' : '');
    echo (isset($groups[$k]) ? '<span class="group">' . $groups[$k] . '</span>' : '')
        . '<a href="/admin?view=' . $k . '"' . ($k === $view ? ' aria-current="page"' : '') . '>' . admin_ico($k) . '<span>' . $l . '</span>' . $badge . '</a>';
}
echo '<span class="group">Live site</span>';
echo '<a href="/" target="_blank">' . admin_ico('ext') . '<span>View site ↗</span></a>';
echo '<a href="/services" target="_blank">' . admin_ico('ext') . '<span>View services ↗</span></a>';
echo '<a href="/case-studies/" target="_blank">' . admin_ico('ext') . '<span>View case studies ↗</span></a>';
echo '<a href="/blog/" target="_blank">' . admin_ico('ext') . '<span>View blog ↗</span></a>';
echo '</nav><div class="side-nudge"><b>' . $daysSincePost . '</b>' . ($daysSincePost === 1 ? 'day' : 'days') . ' since the last blog post</div>'
    . '<form class="side-logout" method="post">' . $token . '<button name="logout"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" stroke-linecap="round" stroke-linejoin="round"/></svg><span>Sign out</span></button></form></aside>';

echo '<main>';
echo '<div class="dash-topbar"><div class="dash-search-wrap"><svg class="dash-search-ico" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5L21 21" stroke-linecap="round"/></svg><input type="search" id="dash-quick-search" placeholder="Search content (Ctrl + K)" autocomplete="off" aria-label="Quick search admin"><kbd>Ctrl + K</kbd><div class="dash-search-results" id="dash-search-results" hidden></div></div>';
echo '<div class="dash-top-actions"><div class="notif-wrap"><button type="button" class="dash-bell" id="notif-toggle" aria-expanded="false" aria-controls="notif-pop" title="Notifications (' . $unreadNotifs . ' unread)" aria-label="Notifications (' . $unreadNotifs . ' unread)"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9M13.7 21a2 2 0 01-3.4 0" stroke-linecap="round" stroke-linejoin="round"/></svg>' . ($unreadNotifs > 0 ? '<span class="bell-dot" id="notif-dot" aria-hidden="true"></span>' : '<span class="bell-dot" id="notif-dot" hidden aria-hidden="true"></span>') . '</button><div class="notif-pop" id="notif-pop" role="region" aria-label="Notifications" hidden><div class="notif-pop-head"><div><strong>Notifications</strong><span class="notif-unread-pill' . ($unreadNotifs ? '' : ' is-done') . '" id="notif-unread-lbl">' . ($unreadNotifs ? ($unreadNotifs . ' unread') : 'All read') . '</span></div><button type="button" class="notif-mark-all" id="notif-mark-all"' . ($unreadNotifs ? '' : ' hidden') . '>Mark all read</button></div><div class="notif-list" id="notif-list">';
if (!$notifs) {
    echo '<p class="notif-empty">No notifications yet.</p>';
} else {
    foreach ($notifs as $nf) {
        $cls = $nf['read'] ? 'is-read' : 'is-unread';
        echo '<a class="notif-item ' . $cls . '" href="' . h($nf['url']) . '" data-notif-key="' . h($nf['key']) . '">'
            . '<span class="notif-item-dot" aria-hidden="true"></span>'
            . '<span class="notif-item-body"><span class="notif-item-top"><strong>' . h($nf['title']) . '</strong><span class="notif-kind">' . h($nf['kind']) . '</span></span>'
            . '<span class="notif-snippet">' . h($nf['snippet']) . '</span>'
            . '<small>' . h($nf['time']) . '<span class="notif-state-tag"> · Read</span></small></span></a>';
    }
}
echo '</div><div class="notif-pop-foot"><a href="/admin?view=messages">All Messages</a><a href="/admin?view=conversations">All Conversations</a></div></div></div>' . ($view === 'write' ? '' : '<a class="btn btn-sm btn-ghost" href="/admin?view=write">New post</a>') . ($view === 'write-case-study' ? '' : '<a class="btn btn-sm" href="/admin?view=write-case-study">+ New case study</a>') . '</div></div>';

if ($view !== 'dashboard') {
    echo '<header class="dash-page-head"><h1>' . ($view === 'write' && $id ? 'Edit post' : ($view === 'write-case-study' && !empty($_GET['id']) ? 'Edit case study' : $views[$view])) . '</h1></header>';
}
if ($msg) echo '<p class="alert" role="status">' . h($msg) . '</p>';
if (is_maintenance_mode()) {
    echo '<div class="sec-banner is-maint"><div><strong>Maintenance Mode is ACTIVE</strong><span>All public URLs show the Scheduled Maintenance screen (HTTP 503). Only <code>/admin</code> works.</span></div>'
        . '<div class="head-actions">'
        . '<a class="btn btn-sm btn-ghost" href="/admin?preview_maintenance=1" target="_blank">Preview screen ↗</a>'
        . '<form method="post" action="/admin?view=' . h($view) . '" style="margin:0">' . $token . '<input type="hidden" name="maintenance_mode" value="0"><button class="btn btn-sm" name="maintenance_toggle">Go Live (Turn Off)</button></form>'
        . '</div></div>';
}
if ($curAdminUser && empty($curAdminUser['totp_enabled']) && $view !== 'security') {
    echo '<div class="sec-banner"><div><strong>Authenticator not set up</strong><span>Pair your phone Authenticator app for two-factor protection.</span></div><a class="btn btn-sm" href="/admin?view=security#authenticator">Set up 2FA →</a></div>';
}
$list = 'SELECT id,title,slug,author,category,image,status,published_at FROM posts';
if ($view === 'dashboard') {
    $count = function ($w, $a = []) { return (int)q("SELECT COUNT(*) FROM posts WHERE $w", $a)->fetchColumn(); };
    $csCount = function ($w, $a = []) { return (int)q("SELECT COUNT(*) FROM case_studies WHERE $w", $a)->fetchColumn(); };
    $pgCount = (int)q("SELECT COUNT(*) FROM pages WHERE status='published'")->fetchColumn();
    $csLive = $csCount("status='published' AND published_at<=?", [$now]);
    $csDrafts = $csCount("status='draft'");
    $blogLive = $count("status='published' AND published_at<=?", [$now]);
    $blogDrafts = $count("status='draft'");
    $blogSched = $count("status='published' AND published_at>?", [$now]);

    $rawName = trim((string)($curAdminUser['name'] ?? 'Admin'));
    $nameParts = preg_split('~\s+~', $rawName);
    $firstName = count($nameParts) > 1 ? end($nameParts) : $rawName;
    $maintOnDash = is_maintenance_mode();
    $heroDesc = ($daysSincePost > 0 ? ('No new blog post for ' . $daysSincePost . ($daysSincePost === 1 ? ' day' : ' days')) : 'Blog published today')
        . ($blogSched > 0 ? (', and ' . $blogSched . ' scheduled.') : ', and nothing is scheduled.');

    echo '<section class="dash-hero-banner">'
        . '<svg viewBox="0 0 500 220" preserveAspectRatio="xMaxYMax slice" aria-hidden="true"><circle cx="370" cy="65" r="34" fill="#fff6"/><circle cx="370" cy="65" r="22" fill="#e9c46a"/><path fill="#9fcfc4" d="M0 220 150 90 250 220"/><path fill="#0b5a5f" d="M110 220 270 55 440 220"/><path fill="#06434a" d="M270 55 440 220H310L295 130Z"/><path fill="#f5f4ee" d="M270 55l34 33-22-6-14 16-10-18-22 10z"/><path fill="#132a3a" d="M300 220 420 120 500 185V220Z"/></svg>'
        . '<h1>Welcome back,<br>' . h($firstName) . '</h1>'
        . '<p>' . h($heroDesc) . '</p>'
        . '<div class="dash-hero-actions">'
        . '<a class="btn" href="/admin?view=write">Write the next post</a>'
        . '<form method="post" action="/admin" style="margin:0">' . $token
        . '<input type="hidden" name="maintenance_mode" value="' . ($maintOnDash ? '0' : '1') . '">'
        . '<button class="btn btn-ghost" name="maintenance_toggle"'
        . ($maintOnDash ? '' : ' onclick="return confirm(\'Enable Maintenance Mode? Visitors will see only the maintenance screen and all public links will be hidden.\')"')
        . '>' . ($maintOnDash ? 'Go Live (Turn Off Maintenance)' : 'Maintenance Mode') . '</button></form>'
        . '</div></section>';

    // 4 KPI Cards matching redesign
    $kpis = [
        ['Case studies live', $csLive, $csDrafts . ' ' . ($csDrafts === 1 ? 'draft' : 'drafts')],
        ['Blog posts live', $blogLive, $blogDrafts . ' ' . ($blogDrafts === 1 ? 'draft' : 'drafts')],
        ['Scheduled posts', $blogSched, $blogSched > 0 ? 'Queued to publish' : 'Nothing queued'],
        ['Pages live', $pgCount, 'Published CMS'],
    ];
    echo '<div class="kpis" aria-label="Totals">';
    foreach ($kpis as [$kLbl, $kVal, $kSub]) {
        echo '<div class="kpi"><small>' . h($kLbl) . '</small><b>' . (int)$kVal . '</b><small>' . h($kSub) . '</small></div>';
    }
    echo '</div>';

    // Needs attention strip
    $missingCoverCs = q("SELECT id, title FROM case_studies WHERE TRIM(COALESCE(hero_image,''))='' AND TRIM(COALESCE(card_image,''))='' ORDER BY id DESC LIMIT 1")->fetch();
    $missingCoverPost = !$missingCoverCs ? q("SELECT id, title FROM posts WHERE TRIM(COALESCE(image,''))='' ORDER BY id DESC LIMIT 1")->fetch() : null;
    $missingCoverCount = (int)q("SELECT COUNT(*) FROM case_studies WHERE TRIM(COALESCE(hero_image,''))='' AND TRIM(COALESCE(card_image,''))=''")->fetchColumn()
        + (int)q("SELECT COUNT(*) FROM posts WHERE TRIM(COALESCE(image,''))=''")->fetchColumn();
    $coverHref = $missingCoverCs ? ('/admin?view=write-case-study&amp;id=' . (int)$missingCoverCs['id'])
        : ($missingCoverPost ? ('/admin?view=write&amp;id=' . (int)$missingCoverPost['id']) : '/admin?view=media');
    $coverTitle = $missingCoverCount > 0 ? 'Missing cover image' : 'All covers uploaded';
    $coverSub = $missingCoverCs ? ('Fix ' . $missingCoverCs['title']) : ($missingCoverPost ? ('Fix ' . $missingCoverPost['title']) : 'Open Media library');

    echo '<div class="tasks" aria-label="Needs attention">'
        . '<a class="task" href="/admin?view=messages"><b>' . $msgCount . '</b><span>' . ($msgCount === 1 ? 'Message' : 'Messages') . '<small>Open inbox</small></span></a>'
        . '<a class="task" href="/admin?view=conversations"><b>' . $chatCount . '</b><span>' . ($chatCount === 1 ? 'Conversation' : 'Conversations') . '<small>AI chat log</small></span></a>'
        . '<a class="task" href="' . $coverHref . '"><b>' . $missingCoverCount . '</b><span>' . h($coverTitle) . '<small>' . h($coverSub) . '</small></span></a>'
        . '</div>';

    // Publishing rhythm (8-week live bar chart) & Content mix (conic donut)
    $weekBuckets = [];
    $thisSunday = strtotime('last sunday +1 day');
    for ($wi = 7; $wi >= 0; $wi--) {
        $ws = strtotime('-' . ($wi * 7) . ' days', strtotime('monday this week'));
        $weekBuckets[date('Y-m-d', $ws)] = ['lbl' => date('M j', $ws), 'n' => 0];
    }
    foreach (q("SELECT published_at FROM posts WHERE published_at<>''")->fetchAll() as $rp) {
        $ts = strtotime((string)$rp['published_at']);
        if (!$ts) continue;
        $wk = date('Y-m-d', strtotime('monday this week', $ts));
        if (isset($weekBuckets[$wk])) $weekBuckets[$wk]['n']++;
    }
    foreach (q("SELECT COALESCE(NULLIF(published_at,''), updated_at) AS d FROM case_studies")->fetchAll() as $rcd) {
        if (empty($rcd['d'])) continue;
        $ts = strtotime((string)$rcd['d']);
        if (!$ts) continue;
        $wk = date('Y-m-d', strtotime('monday this week', $ts));
        if (isset($weekBuckets[$wk])) $weekBuckets[$wk]['n']++;
    }
    $maxWk = 1;
    foreach ($weekBuckets as $wb) if ($wb['n'] > $maxWk) $maxWk = $wb['n'];

    $totalMix = max(1, $csLive + $blogLive + $pgCount);
    $csPct = round(($csLive / $totalMix) * 100, 1);
    $postEndPct = round((($csLive + $blogLive) / $totalMix) * 100, 1);

    echo '<div class="two">';
    echo '<div class="card"><h2>Publishing rhythm</h2><span class="muted-sub">Weekly over the last 8 weeks across blog posts and case studies</span><div class="pub-chart">';
    foreach ($weekBuckets as $wb) {
        $barH = (int)round(($wb['n'] / $maxWk) * 128) + 4;
        echo '<div class="pub-col"><b>' . (int)$wb['n'] . '</b><div class="pub-bar" style="height:' . $barH . 'px"></div><small>' . h($wb['lbl']) . '</small></div>';
    }
    echo '</div></div>';

    echo '<div class="card"><h2>Content mix</h2>'
        . '<div class="mix-donut" style="background:conic-gradient(var(--deep-teal) 0 ' . $csPct . '%, var(--mint-soft) 0 ' . $postEndPct . '%, var(--ink-navy) 0)">'
        . '<div>' . ($csLive + $blogLive + $pgCount) . '<small>items</small></div></div>'
        . '<p class="mix-legend"><i class="mix-dot" style="background:var(--deep-teal)"></i>' . $csLive . ' case studies'
        . ' <i class="mix-dot" style="background:var(--mint-soft)"></i>' . $blogLive . ' posts'
        . ' <i class="mix-dot" style="background:var(--ink-navy)"></i>' . $pgCount . ' pages</p></div>';
    echo '</div>';

    // Latest content unified filterable list
    $latestFeed = [];
    foreach (q("SELECT id, title, published_at, updated_at, status FROM case_studies ORDER BY id DESC LIMIT 8")->fetchAll() as $rcs) {
        $dt = $rcs['published_at'] ?: ($rcs['updated_at'] ?? '');
        $latestFeed[] = [
            'title' => (string)$rcs['title'],
            'kind' => 'Case study',
            'date' => admin_date($dt),
            'ts' => $dt ? (int)strtotime((string)$dt) : 0,
            'url' => '/admin?view=write-case-study&id=' . (int)$rcs['id'],
        ];
    }
    foreach (q("SELECT id, title, published_at, updated_at, status FROM posts ORDER BY id DESC LIMIT 8")->fetchAll() as $rbp) {
        $dt = $rbp['published_at'] ?: ($rbp['updated_at'] ?? '');
        $latestFeed[] = [
            'title' => (string)$rbp['title'],
            'kind' => 'Blog post',
            'date' => admin_date($dt),
            'ts' => $dt ? (int)strtotime((string)$dt) : 0,
            'url' => '/admin?view=write&id=' . (int)$rbp['id'],
        ];
    }
    usort($latestFeed, function ($a, $b) { return $b['ts'] <=> $a['ts']; });
    $latestFeed = array_slice($latestFeed, 0, 12);

    echo '<section class="card"><div class="latest-head"><h2>Latest content</h2>'
        . '<button type="button" class="btn btn-sm" data-dash-filter="" aria-pressed="true">All</button>'
        . '<button type="button" class="btn btn-sm" data-dash-filter="Case study" aria-pressed="false">Case studies</button>'
        . '<button type="button" class="btn btn-sm" data-dash-filter="Blog post" aria-pressed="false">Blog</button></div>';
    if (!$latestFeed) {
        echo '<div class="none"><p>No content yet.</p><a class="btn" href="/admin?view=write-case-study">Create your first case study</a></div>';
    } else {
        echo '<ul class="latest-list" id="dash-latest-list">';
        foreach ($latestFeed as $lf) {
            echo '<li data-kind="' . h($lf['kind']) . '"><span>' . h($lf['title']) . '</span><small>' . h($lf['kind']) . '</small><small>' . h($lf['date']) . '</small><a href="' . h($lf['url']) . '">Edit</a></li>';
        }
        echo '</ul>';
        echo <<<'JS'
<script>
(function(){
  var btns = document.querySelectorAll('[data-dash-filter]');
  var rows = document.querySelectorAll('#dash-latest-list li');
  if (!btns.length || !rows.length) return;
  btns.forEach(function(b){
    b.addEventListener('click', function(){
      var f = b.getAttribute('data-dash-filter') || '';
      btns.forEach(function(o){ o.setAttribute('aria-pressed', o === b ? 'true' : 'false'); });
      rows.forEach(function(li){ li.hidden = !!(f && li.getAttribute('data-kind') !== f); });
    });
  });
})();
</script>
JS;
    }
    echo '</section>';
} elseif ($view === 'case-studies') {
    render_cs_list_view($token, $now);
} elseif ($view === 'write-case-study') {
    render_cs_editor_view($token);
} elseif ($view === 'cs-categories') {
    render_cs_categories_view($token);
} elseif ($view === 'pages') {
    render_pages_view($token);
} elseif ($view === 'videos') {
    render_videos_view($token);
} elseif ($view === 'messages') {
    render_messages_view($token);
} elseif ($view === 'conversations') {
    render_conversations_view($token);
} elseif ($view === 'activity') {
    echo '<section><div class="scroll"><table><thead><tr><th>When</th><th>Who</th><th>Action</th><th>Item</th><th>Detail</th></tr></thead><tbody>';
    foreach (q('SELECT * FROM admin_audit_log ORDER BY id DESC LIMIT 100') as $r) echo '<tr><td>' . h($r['created_at']) . '</td><td>' . h($r['actor']) . '</td><td>' . h(str_replace('_', ' ', $r['action'])) . '</td><td>' . h(str_replace('_', ' ', $r['entity_type'])) . '</td><td>' . h($r['detail']) . '</td></tr>';
    echo '</tbody></table></div></section>';
} elseif ($view === 'posts') {
    $find = trim((string)($_GET['q'] ?? ''));
    echo '<section><form class="find" action="/admin"><input type="hidden" name="view" value="posts"><input type="search" name="q" value="' . h($find) . '" placeholder="Search by title" aria-label="Search by title"><button>Search</button></form>';
    table(q("$list WHERE title LIKE ? ORDER BY id DESC", ["%$find%"])->fetchAll(), $token, $now); echo '</section>';
} elseif ($view === 'write') {
    echo '<form class="editor" method="post" action="/admin?view=write" enctype="multipart/form-data">' . $token . '<input type="hidden" name="id" value="' . $id . '"><div><section>';
    field('Title', 'title', $p, 'required');
    echo '<label>Content<textarea name="body" id="body" rows="24">' . h($p['body'] === '' ? '' : render($p['body'])) . '</textarea></label>';
    area('Excerpt (shown on blog cards)', 'excerpt', $p, 'rows="3"');
    echo '</section><section><h2>Search engine preview</h2><div class="serp"><small id="su"></small><b id="st"></b><p id="sd"></p></div>';
    field('URL slug (blank = from title)', 'slug', $p);
    field('SEO title (aim for about 60 characters)', 'seo_title', $p, 'maxlength="70"');
    area('Meta description (aim for about 155 characters)', 'meta_description', $p, 'maxlength="170" rows="3"');
    echo '<details><summary>Advanced</summary>';
    field('Focus keyword (your own note)', 'keyword', $p);
    field('Canonical URL (blank = this post)', 'canonical', $p, 'type="url"');
    echo '<label class="check"><input type="checkbox" name="noindex"' . ($p['noindex'] ? ' checked' : '') . '> Hide from search engines</label></details></section></div><div><section class="gemini-card"><div class="gemini-head"><h2>Gemini SEO &amp; AEO</h2><span class="gemini-badge">gemini-4-hydrogen</span></div><p class="gemini-note">Generate SEO title, meta description, excerpt, keyword, tags, image alt, and an answer-first AEO summary from your draft.</p>';
    if (gemini_api_key() !== '') {
        echo '<button type="button" class="btn btn-sm" id="gemini-opt-btn">✨ Generate SEO &amp; AEO</button><p class="gemini-status" id="gemini-opt-status" hidden></p><div class="gemini-aeo-box" id="gemini-aeo-box" hidden><strong>AEO Direct Answer</strong><p id="gemini-aeo-text"></p><button type="button" class="btn btn-sm btn-ghost" id="gemini-insert-aeo">Insert at top of post</button></div>';
    } else {
        echo '<p class="gemini-note">Add your Gemini API key in <a href="/admin?view=security#gemini-ai">Security &amp; Integrations</a> to enable AI optimization.</p>';
    }
    echo '</section><section><h2>SEO checklist</h2><ul id="checks"></ul><p id="words"></p></section><section><h2>Publish</h2><label>Author<select name="author"><option value="ahsan"' . ($p['author'] !== 'siam' ? ' selected' : '') . '>Ahsan Jannat</option><option value="siam"' . ($p['author'] === 'siam' ? ' selected' : '') . '>Siam Samin</option></select></label><label>Status<select name="status"><option value="draft">Draft</option><option value="published"' . ($p['status'] === 'published' ? ' selected' : '') . '>Published</option></select></label><label>Date, Dhaka time (future = scheduled)<input type="datetime-local" name="published_at" value="' . h(str_replace(' ', 'T', (string)$p['published_at'])) . '"></label><label class="check"><input type="checkbox" name="featured"' . ($p['featured'] ? ' checked' : '') . '> Show first on blog hub</label><button class="btn" name="save">Save post</button>' . ($id ? '<p><a href="/admin?preview=1&amp;id=' . $id . '">Preview saved version</a></p>' : '') . '</section><section><h2>Feature image</h2>' . ($p['image'] ? '<img class="thumb" src="' . h($p['image']) . '" alt="">' : '');
    echo '<label>Upload (under 4 MB)<span class="upload-spec">Recommended: <strong>1200 &times; 600 px</strong> (2:1 landscape) &middot; JPG, PNG, WebP or AVIF</span><input type="file" name="upload" accept="image/*"></label>';
    field('Or image path or URL', 'image', $p);
    field('Alt text', 'image_alt', $p);
    echo '</section><section><h2>Organise</h2>';
    field('Category', 'category', $p, 'list="cats"');
    echo '<datalist id="cats">'; foreach (q("SELECT DISTINCT category FROM posts WHERE category<>''") as $c) echo '<option value="' . h($c['category']) . '">'; echo '</datalist>';
    field('Tags (comma separated)', 'tags', $p);
    echo '</section>' . schema_admin_box('posts', $p, $id ? render((string)$p['body']) : '', $id && !empty($p['slug']) ? SITE . '/blog/' . $p['slug'] : '') . '</div></form>';
    echo <<<'JS'
<script src="https://cdn.jsdelivr.net/npm/tinymce@6.8.6/tinymce.min.js" referrerpolicy="origin"></script>
<script>
const form = document.querySelector('.editor'), f = n => form.querySelector('[name=' + n + ']');
let dirty = false;
function update() {
  const ed = window.tinymce && tinymce.get('body');
  const doc = new DOMParser().parseFromString(ed ? ed.getContent() : f('body').value, 'text/html');
  const words = (doc.body.textContent.trim().match(/\S+/g) || []).length;
  const title = f('seo_title').value || f('title').value, desc = f('meta_description').value, key = f('keyword').value.trim().toLowerCase();
  const stEl = document.getElementById('st'), suEl = document.getElementById('su'), sdEl = document.getElementById('sd'), checksEl = document.getElementById('checks');
  stEl.textContent = title || 'Post title';
  suEl.textContent = 'averpeak.com/blog/' + (f('slug').value || 'your-post');
  sdEl.textContent = desc || f('excerpt').value || 'Add a meta description.';
  checksEl.replaceChildren(...[
    ['SEO title is 30 to 60 characters', title.length >= 30 && title.length <= 60],
    ['Meta description is 120 to 160 characters', desc.length >= 120 && desc.length <= 160],
    ['Focus keyword is in the title', key && title.toLowerCase().includes(key)],
    ['Content has a subheading', doc.querySelector('h2,h3')],
    ['Content has an internal link', doc.querySelector('a[href^="/"],a[href*="averpeak.com"]')],
    ['All content images have alt text', !doc.querySelector('img:not([alt]),img[alt=""]')],
    ['Feature image has alt text', f('image_alt').value]
  ].map(([text, ok]) => { const li = document.createElement('li'); li.className = ok ? 'ok' : ''; li.textContent = (ok ? '✓ ' : '○ ') + text; return li; }));
  document.getElementById('words').textContent = words + ' words · ' + Math.max(1, Math.ceil(words / 200)) + ' min read';
}
const changed = () => { dirty = true; update(); };
form.addEventListener('input', changed); form.addEventListener('submit', () => dirty = false);
addEventListener('beforeunload', e => { if (dirty) e.preventDefault(); });
addEventListener('keydown', e => { if ((e.ctrlKey || e.metaKey) && e.key === 's') { e.preventDefault(); form.querySelector('[name=save]').click(); } });
if (window.tinymce) tinymce.init({ skin: document.documentElement.dataset.theme === 'dark' ? 'oxide-dark' : 'oxide',
  selector: '#body', height: 680, menubar: 'file edit view insert format tools table help', branding: false, promotion: false,
  plugins: 'advlist anchor autolink autosave charmap code codesample emoticons fullscreen help image insertdatetime link lists media nonbreaking preview quickbars searchreplace table visualblocks wordcount',
  toolbar: 'undo redo restoredraft | blocks | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | blockquote hr | link anchor image media table | statsrow stepslist | codesample emoticons charmap | removeformat | searchreplace visualblocks code preview fullscreen help',
  toolbar_mode: 'wrap',  block_formats: 'Paragraph=p; Heading 2=h2; Heading 3=h3; Heading 4=h4; Preformatted=pre',
  relative_urls: false, remove_script_host: true, convert_urls: false, image_caption: true, image_advtab: true, autosave_interval: '20s', autosave_retention: '1440m',
  autosave_prefix: 'post-' + f('id').value + '-',
  content_style: (document.documentElement.dataset.theme === 'dark' ? 'body{background:#152532;color:#F1F5F8}a{color:#53D6B0}' : 'body{color:#142B3A}a{color:#024950}') + '.stats-row{display:flex;gap:2rem;background:#DCE8EF;padding:1rem;border-radius:6px}.steps li{background:#DCE8EF;margin:.4rem 0;padding:.5rem;border-radius:6px}body{font:17px/1.75 system-ui,sans-serif;max-width:720px;margin:1rem auto;padding:0 1rem}img{max-width:100%;height:auto}',
  images_upload_handler: async blob => {
    const data = new FormData(); data.append('csrf', f('csrf').value); data.append('inline', blob.blob(), blob.filename());
    const url = (await (await fetch('/admin', { method: 'POST', body: data })).json()).url;
    if (!url) throw 'Use a JPG, PNG or WebP under 4 MB.';
    return url;
  },
  setup: ed => { ed.ui.registry.addButton('statsrow', { text: 'Stats box', onAction: () => ed.insertContent('<div class="stats-row"><div><strong>Value</strong><br>Label</div><div><strong>Value</strong><br>Label</div><div><strong>Value</strong><br>Label</div></div><p></p>') }); ed.ui.registry.addButton('stepslist', { text: 'Step cards', onAction: () => ed.insertContent('<ol class="steps"><li>First step</li><li>Second step</li></ol><p></p>') }); ed.on('input change undo redo', changed); ed.on('init', update); }
});
update();
(function(){
  var btn = document.getElementById('gemini-opt-btn');
  var statusEl = document.getElementById('gemini-opt-status');
  var aeoBox = document.getElementById('gemini-aeo-box');
  var aeoText = document.getElementById('gemini-aeo-text');
  var insertBtn = document.getElementById('gemini-insert-aeo');
  if (!btn) return;
  btn.addEventListener('click', async function(){
    var ed = window.tinymce && tinymce.get('body');
    var bodyVal = ed ? ed.getContent() : f('body').value;
    btn.classList.add('busy'); btn.disabled = true;
    statusEl.hidden = false; statusEl.textContent = 'Analyzing draft with Gemini...';
    try {
      var fd = new FormData();
      fd.append('csrf', f('csrf').value);
      fd.append('gemini_action', 'optimize_post');
      fd.append('title', f('title').value);
      fd.append('body', bodyVal);
      fd.append('keyword', f('keyword').value);
      fd.append('has_image', f('image').value ? '1' : '');
      var res = await (await fetch('/admin', { method: 'POST', body: fd })).json();
      if (!res.ok) { statusEl.textContent = res.error || 'Gemini request failed.'; return; }
      var d = res.data || {};
      if (d.seo_title) f('seo_title').value = d.seo_title;
      if (d.meta_description) f('meta_description').value = d.meta_description;
      if (d.excerpt) f('excerpt').value = d.excerpt;
      if (d.keyword && !f('keyword').value.trim()) f('keyword').value = d.keyword;
      if (d.tags) f('tags').value = d.tags;
      if (d.image_alt && !f('image_alt').value.trim()) f('image_alt').value = d.image_alt;
      if (d.aeo_summary) { aeoText.textContent = d.aeo_summary; aeoBox.hidden = false; }
      changed();
      statusEl.textContent = 'Applied SEO metadata & AEO summary. Review and save.';
    } catch (err) {
      statusEl.textContent = 'Network error calling Gemini.';
    } finally {
      btn.classList.remove('busy'); btn.disabled = false;
    }
  });
  if (insertBtn) {
    insertBtn.addEventListener('click', function(){
      var txt = aeoText.textContent.trim();
      if (!txt) return;
      var safe = txt.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
      var block = '<p><strong>Quick Answer:</strong> ' + safe + '</p>';
      var ed = window.tinymce && tinymce.get('body');
      if (ed) ed.setContent(block + ed.getContent());
      else f('body').value = block + '\n' + f('body').value;
      changed();
      statusEl.textContent = 'Inserted AEO Quick Answer at top of post.';
    });
  }
})();
</script>
JS;
} elseif ($view === 'menu') {
    render_menu_view($token);
} elseif ($view === 'appearance') {
    echo '<form method="post" action="/admin?view=appearance" enctype="multipart/form-data">' . $token;
    $group = function ($title, $items) { echo "<section><h2>$title</h2>"; foreach ($items as $k => $l) echo "<label>$l<input name=\"$k\" value=\"" . h(cfg($k)) . '"></label>'; };
    $group('Ahsan Jannat', ['ahsan_slug' => 'Profile web address: averpeak.com/about/…', 'ahsan_name' => 'Name', 'ahsan_job' => 'Expertise line (shown on homepage)', 'ahsan_bio' => 'Short bio', 'ahsan_expertise' => 'Expertise (comma separated)', 'ahsan_url' => 'Portfolio URL', 'ahsan_linkedin' => 'LinkedIn URL', 'ahsan_facebook' => 'Facebook URL', 'ahsan_x' => 'X URL', 'ahsan_seo_title' => 'SEO title', 'ahsan_meta' => 'Meta description']);
    echo '<label>Photo<span class="upload-spec">Recommended: <strong>900 &times; 1000 px</strong> (9:10 portrait) &middot; under 4 MB</span><input type="file" name="ahsan_photo" accept="image/*"></label><label>Author page content<textarea name="ahsan_about" rows="8">' . h(cfg('ahsan_about')) . '</textarea></label><p><a href="' . h(author('ahsan')['page']) . '">View profile page</a></p></section>';
    $group('Siam Samin', ['author_slug' => 'Profile web address: averpeak.com/about/…', 'author_name' => 'Name', 'author_job' => 'Expertise line (shown on homepage)', 'author_bio' => 'Short bio', 'author_expertise' => 'Expertise (comma separated)']);
    echo '<label>Photo<span class="upload-spec">Recommended: <strong>900 &times; 1000 px</strong> (9:10 portrait) &middot; under 4 MB</span><input type="file" name="author_photo" accept="image/*"></label><label>Author page content<textarea name="author_about" rows="8">' . h(cfg('author_about')) . '</textarea></label><p><a href="' . h(author('siam')['page']) . '">View profile page</a></p></section>';
    $group('Siam Samin — Links &amp; SEO', ['author_url' => 'Website URL', 'author_linkedin' => 'LinkedIn URL', 'author_facebook' => 'Facebook URL', 'author_x' => 'X URL', 'author_seo_title' => 'SEO title', 'author_meta' => 'Meta description']);
    echo '</section><button class="btn" name="settings">Save changes</button></form>';
} elseif ($view === 'media') {
    render_media_view($token);
} elseif ($view === 'branding') {
    render_branding_view($token);
} elseif ($view === 'backup') {
    render_backup_view($token);
} else {
    $totpOn = $curAdminUser && !empty($curAdminUser['totp_enabled']);
    $setupSecret = (string)($_SESSION['totp_setup_secret'] ?? '');
    $flashBackup = !empty($_SESSION['flash_backup_codes']) && is_array($_SESSION['flash_backup_codes']) ? $_SESSION['flash_backup_codes'] : null;
    unset($_SESSION['flash_backup_codes']);
    $flashInvite = (string)($_SESSION['flash_invite_url'] ?? '');
    unset($_SESSION['flash_invite_url']);
    $backupArr = $curAdminUser ? json_decode((string)$curAdminUser['backup_codes_json'], true) : [];
    $backupLeft = is_array($backupArr) ? count($backupArr) : 0;

    echo '<div class="sec-grid">';

    // 0. Site Maintenance Mode (Full-width control)
    $maintOn = is_maintenance_mode();
    $maintCustomMsg = (string)cfg('maintenance_message');
    echo '<section id="maintenance" class="sec-card-wide"><div class="sec-head"><h2>Maintenance Mode</h2>'
        . '<span class="sec-pill' . ($maintOn ? ' is-warn' : ' is-on') . '">' . ($maintOn ? 'Maintenance Active (503)' : 'Site Live (Public)') . '</span></div>'
        . '<p class="gemini-note">When enabled, every public URL (Homepage, Services, Blog, Case Studies, Sitemaps, Feeds, AI Chat) serves only the Averpeak Scheduled Maintenance page with zero navigation links. Only <code>/admin</code> remains accessible.</p>'
        . '<form method="post" action="/admin?view=security#maintenance">' . $token
        . '<div class="grid-2col">'
        . '<label>Website availability<select name="maintenance_mode"><option value="0"' . ($maintOn ? '' : ' selected') . '>Live — Public website accessible</option><option value="1"' . ($maintOn ? ' selected' : '') . '>Maintenance Mode — Lock all public pages (only /admin works)</option></select></label>'
        . '<label>Custom maintenance message (optional)<input type="text" name="maintenance_message" maxlength="300" value="' . h($maintCustomMsg) . '" placeholder="Leave blank for default: Averpeak is temporarily offline..."></label>'
        . '</div><div class="head-actions">'
        . '<button class="btn" name="maintenance_save">Save Maintenance Settings</button>'
        . '<a class="btn btn-ghost" href="/admin?preview_maintenance=1" target="_blank">Preview Maintenance Page ↗</a>'
        . '</div></form></section>';

    // 1. Account & Change Password
    echo '<section><h2>Account &amp; Password</h2>'
        . '<p class="gemini-note">Signed in as <strong>' . h($curAdminUser['name'] ?? 'Admin') . '</strong> (' . h($curAdminUser['email'] ?? '') . ' · ' . h(($curAdminUser['role'] ?? '') === 'owner' ? 'Owner' : 'Team member') . ')</p>'
        . '<form method="post" action="/admin?view=security">' . $token
        . '<label>Current password<input type="password" name="current" autocomplete="current-password" required></label>'
        . '<label>New password (10+ characters)<input type="password" name="new" minlength="10" autocomplete="new-password" required></label>'
        . '<button class="btn" name="password_change">Change password</button></form></section>';

    // 2. Self-Serve Authenticator (TOTP)
    echo '<section id="authenticator"><div class="sec-head"><h2>Two-Factor Authenticator</h2>'
        . '<span class="sec-pill' . ($totpOn ? ' is-on' : ' is-warn') . '">' . ($totpOn ? 'Active (Phone paired)' : 'Not enabled') . '</span></div>';

    if ($flashBackup) {
        echo '<div class="sec-codes-box"><strong>Save these 8 one-time recovery codes now</strong><p class="gemini-note" style="margin:.25rem 0 0">Each code works once if you lose your phone. They will not be shown again.</p>'
            . '<div class="sec-codes-grid">';
        foreach ($flashBackup as $bc) echo '<code>' . h($bc) . '</code>';
        echo '</div><button type="button" class="btn btn-sm btn-ghost" onclick="navigator.clipboard&&navigator.clipboard.writeText(' . h(json_encode(implode("\n", $flashBackup))) . ').then(()=>{this.textContent=\'Copied!\'})">Copy all codes</button></div>';
    }

    if (!$totpOn) {
        if ($setupSecret !== '') {
            $uri = totp_otpauth_uri((string)($curAdminUser['email'] ?? 'admin@averpeak.com'), $setupSecret);
            echo '<div class="sec-qr-box"><div class="sec-qr-frame" data-qr-uri="' . h($uri) . '"></div>'
                . '<div class="sec-secret-meta"><p><strong>1.</strong> Scan this QR code in Google Authenticator, Apple Passwords, Microsoft Authenticator, or 1Password.</p>'
                . '<p>Or enter this setup key manually:</p><code class="sec-secret-code">' . h($setupSecret) . '</code></div></div>'
                . '<form method="post" action="/admin?view=security#authenticator">' . $token
                . '<label>2. Confirm with your current password<input type="password" name="current_password" autocomplete="current-password" required></label>'
                . '<label>3. Enter 6-digit code from your phone<input type="text" name="totp_code" inputmode="numeric" maxlength="6" placeholder="000000" autocomplete="one-time-code" required></label>'
                . '<div class="head-actions"><button class="btn" name="totp_activate">Activate Authenticator</button>'
                . '<button class="btn btn-ghost" name="totp_cancel_setup" formnovalidate>Cancel</button></div></form>';
        } else {
            echo '<p class="gemini-note">Require a 6-digit code from your phone Authenticator app every time you sign in with this account.</p>'
                . '<form method="post" action="/admin?view=security#authenticator">' . $token
                . '<button class="btn" name="totp_start">Set up Authenticator</button></form>';
        }
    } else {
        echo '<p class="gemini-note">Your account is protected with TOTP 2FA. Recovery codes remaining: <strong>' . (int)$backupLeft . '</strong>.</p>'
            . '<form method="post" action="/admin?view=security#authenticator">' . $token
            . '<label>Current password<input type="password" name="current_password" autocomplete="current-password" required></label>'
            . '<label>6-digit Authenticator code (or backup code)<input type="text" name="totp_code" inputmode="numeric" maxlength="10" placeholder="000000" autocomplete="one-time-code" required></label>'
            . '<div class="head-actions">'
            . '<button class="btn btn-ghost" name="totp_regen_backup">Regenerate backup codes</button>'
            . '<button class="danger" name="totp_disable" onclick="return confirm(\'Disable Authenticator on your account?\')">Disable 2FA</button>'
            . '</div></form>';
    }
    echo '</section>';

    // 3. Team & One-Time Invite (Owner only, max 2 accounts)
    if (($curAdminUser['role'] ?? '') === 'owner') {
        $allUsers = admin_all_users();
        $openInvites = q("SELECT * FROM admin_invites WHERE used_at='' AND expires_at>? ORDER BY id DESC", [date('Y-m-d H:i:s')])->fetchAll();
        echo '<section id="team-access"><div class="sec-head"><h2>Team &amp; One-Time Registration</h2><span class="sec-pill">' . count($allUsers) . ' / ' . ADMIN_MAX_USERS . ' users</span></div>'
            . '<p class="gemini-note">Give your brother his own login and Authenticator without sharing passwords. One-time invite links burn permanently after registration.</p>';
        if ($flashInvite !== '') {
            echo '<div class="sec-invite-url"><input type="text" readonly value="' . h($flashInvite) . '" onclick="this.select()"><button type="button" class="btn btn-sm" onclick="navigator.clipboard&&navigator.clipboard.writeText(' . h(json_encode($flashInvite)) . ').then(()=>{this.textContent=\'Copied!\'})">Copy invite link</button></div>';
        }
        echo '<div class="sec-team-list">';
        foreach ($allUsers as $au) {
            echo '<div class="sec-user-row"><div><strong>' . h($au['name'] ?: $au['email']) . ' <span class="sec-pill' . (!empty($au['totp_enabled']) ? ' is-on' : '') . '" style="margin-left:.35rem">' . (!empty($au['totp_enabled']) ? '2FA On' : 'No 2FA') . '</span></strong>'
                . '<small>' . h($au['email']) . ' · ' . ($au['role'] === 'owner' ? 'Owner' : 'Team') . ($au['last_login_at'] ? ' · Last login ' . h(admin_date($au['last_login_at'])) : '') . '</small></div>';
            if (($au['role'] ?? '') !== 'owner') {
                echo '<form method="post" action="/admin?view=security#team-access" style="margin:0">' . $token . '<input type="hidden" name="user_id" value="' . (int)$au['id'] . '"><button class="danger" name="member_remove" onclick="return confirm(\'Remove this team member?\')">Remove</button></form>';
            }
            echo '</div>';
        }
        echo '</div>';
        if (count($allUsers) < ADMIN_MAX_USERS) {
            echo '<form method="post" action="/admin?view=security#team-access">' . $token
                . '<div class="grid-2col">'
                . '<label>Team member name (optional)<input type="text" name="invite_label" placeholder="e.g. Siam Samin"></label>'
                . '<label>Lock to email (optional)<input type="email" name="invite_email" placeholder="Leave blank or set email"></label>'
                . '</div><button class="btn" name="invite_create">Generate One-Time Invite Link</button></form>';
            if ($openInvites) {
                echo '<div style="margin-top:1rem;padding-top:.85rem;border-top:1px solid var(--line)"><p class="gemini-note" style="margin-bottom:.5rem"><strong>Pending one-time invites</strong></p>';
                foreach ($openInvites as $oi) {
                    echo '<div class="sec-user-row" style="margin-bottom:.45rem"><div><strong>' . h($oi['label'] ?: 'Team invite') . '</strong><small>' . h($oi['email'] ?: 'Any email') . ' · Expires ' . h(admin_date($oi['expires_at'])) . '</small></div>'
                        . '<form method="post" action="/admin?view=security#team-access" style="margin:0">' . $token . '<input type="hidden" name="invite_id" value="' . (int)$oi['id'] . '"><button class="danger" name="invite_revoke">Revoke</button></form></div>';
                }
                echo '</div>';
            }
        } else {
            echo '<p class="gemini-note" style="margin:0"><strong>All ' . ADMIN_MAX_USERS . ' team slots are filled.</strong> Each user manages their own password and Authenticator app.</p>';
        }
        echo '</section>';
    }

    // 4. Gemini AI Integration
    $keySrc = gemini_key_source();
    $keyMask = gemini_api_key();
    $tail = $keyMask !== '' ? substr($keyMask, -4) : '';
    echo '<section id="gemini-ai"><div class="gemini-head"><h2>Gemini AI Integration</h2><span class="gemini-badge">gemini-4-hydrogen</span></div>'
        . '<p class="gemini-note">Powers the <strong>SEO &amp; AEO Optimizer</strong> in the blog editor and <strong>AI Enquiry Triage &amp; Reply Drafter</strong> in Messages using the Gemini v1 Interactions API.</p>'
        . '<p class="gemini-key-state">Status: '
        . ($keySrc === 'env' ? '<strong class="ok">Configured via server GEMINI_API_KEY</strong>' : ($keySrc === 'db' ? '<strong class="ok">Saved in database (••••' . h($tail) . ')</strong>' : '<span class="muted">Not configured</span>'))
        . '</p>'
        . '<form method="post" action="/admin?view=security#gemini-ai">' . $token
        . '<label>Gemini API key<input type="password" name="gemini_api_key" placeholder="AIza..." autocomplete="off"></label>'
        . '<div class="head-actions">'
        . '<button class="btn" name="gemini_save_key">Save Gemini key</button>'
        . ($keySrc !== 'none' ? '<button class="btn btn-ghost" name="gemini_test" formnovalidate>Test connection</button>' : '')
        . ($keySrc === 'db' ? '<button class="danger" name="gemini_save_key" value="1" formnovalidate onclick="var f=this.form;var h=document.createElement(\'input\');h.type=\'hidden\';h.name=\'gemini_clear_key\';h.value=\'1\';f.appendChild(h);">Remove saved key</button>' : '')
        . '</div></form></section></div>';
    if ($setupSecret !== '') echo admin_qr_inline_script();
}
echo '</main>';
echo '<script>window.__ADMIN_INDEX=' . json_encode($quickIndex, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . ';window.__ADMIN_CSRF=' . json_encode($_SESSION['csrf']) . ';window.__ADMIN_SESSION=' . json_encode(['idleLeft' => $sessionState['idle_remaining'], 'absLeft' => $sessionState['abs_remaining'], 'idleTtl' => ADMIN_SESSION_IDLE_TTL, 'maxTtl' => ADMIN_SESSION_MAX_TTL]) . ';</script>';
echo <<<'JS'
<script>
(function(){
  var s = window.__ADMIN_SESSION;
  if (!s) return;
  var now0 = Date.now();
  var absDeadline = now0 + Math.max(0, Number(s.absLeft) || 0) * 1000;
  var idleDeadline = Math.min(absDeadline, now0 + Math.max(0, Number(s.idleLeft) || 0) * 1000);
  var idleTtlMs = Math.max(1000, (Number(s.idleTtl) || 3600) * 1000);
  var lastTouchAt = now0;
  var lastPingAt = 0;
  var redirecting = false;

  function forceSignIn(code) {
    if (redirecting) return;
    redirecting = true;
    var mainEl = document.querySelector('.dash main');
    if (mainEl) mainEl.style.visibility = 'hidden';
    location.replace('/admin?expired=' + encodeURIComponent(code || 'expired'));
  }

  function verifyWithServer() {
    var t = Date.now();
    if (t >= absDeadline) { forceSignIn('max'); return; }
    if (t >= idleDeadline) { forceSignIn('idle'); return; }
    if (t - lastPingAt < 4000) return;
    lastPingAt = t;
    fetch('/admin?session_ping=1', { credentials: 'same-origin', cache: 'no-store' })
      .then(function(r){ return r.json().then(function(d){ return { status: r.status, data: d }; }); })
      .then(function(res){
        if (res.status === 401 || !res.data || !res.data.ok) {
          forceSignIn((res.data && res.data.code) || 'expired');
          return;
        }
        var cur = Date.now();
        absDeadline = cur + (Number(res.data.abs_remaining) || 0) * 1000;
        idleDeadline = Math.min(absDeadline, cur + (Number(res.data.idle_remaining) || 0) * 1000);
      })
      .catch(function(){});
  }

  function recordActivity() {
    if (redirecting) return;
    var t = Date.now();
    if (t >= absDeadline) { forceSignIn('max'); return; }
    if (t >= idleDeadline) { forceSignIn('idle'); return; }
    idleDeadline = Math.min(absDeadline, t + idleTtlMs);
    if (t - lastTouchAt >= 240000) {
      lastTouchAt = t;
      var fd = new FormData();
      fd.append('csrf', window.__ADMIN_CSRF || '');
      fd.append('session_touch', '1');
      fetch('/admin', { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function(r){ return r.json().then(function(d){ return { status: r.status, data: d }; }); })
        .then(function(res){
          if (res.status === 401 || !res.data || !res.data.ok) {
            forceSignIn((res.data && res.data.code) || 'expired');
            return;
          }
          var cur = Date.now();
          absDeadline = cur + (Number(res.data.abs_remaining) || 0) * 1000;
          idleDeadline = Math.min(absDeadline, cur + (Number(res.data.idle_remaining) || 0) * 1000);
        })
        .catch(function(){});
    }
  }

  ['pointerdown', 'keydown', 'input', 'change', 'scroll'].forEach(function(ev){
    document.addEventListener(ev, recordActivity, { passive: true, capture: true });
  });
  function bindTiny(ed) {
    if (!ed || typeof ed.on !== 'function') return;
    ed.on('keydown input pointerdown change', recordActivity);
  }
  if (window.tinymce) {
    if (Array.isArray(window.tinymce.editors)) window.tinymce.editors.forEach(bindTiny);
    if (typeof window.tinymce.on === 'function') {
      window.tinymce.on('AddEditor', function(e){ bindTiny(e && e.editor); });
    }
  }
  window.addEventListener('pageshow', function(){ verifyWithServer(); });
  document.addEventListener('visibilitychange', function(){
    if (document.visibilityState === 'visible') verifyWithServer();
  });
  window.addEventListener('focus', verifyWithServer);
  setInterval(function(){
    var t = Date.now();
    if (t >= absDeadline) forceSignIn('max');
    else if (t >= idleDeadline) forceSignIn('idle');
  }, 15000);
})();
</script>
JS;
echo <<<'JS'
<script>
(function(){
  var btn = document.getElementById('notif-toggle');
  var pop = document.getElementById('notif-pop');
  var list = document.getElementById('notif-list');
  var dot = document.getElementById('notif-dot');
  var lbl = document.getElementById('notif-unread-lbl');
  var markAll = document.getElementById('notif-mark-all');
  if (!btn || !pop) return;

  function updateUnreadUI() {
    var left = list ? list.querySelectorAll('.notif-item.is-unread').length : 0;
    if (dot) dot.hidden = left === 0;
    if (lbl) {
      lbl.textContent = left === 0 ? 'All read' : (left + ' unread');
      lbl.classList.toggle('is-done', left === 0);
    }
    if (markAll) markAll.hidden = left === 0;
    btn.setAttribute('aria-label', 'Notifications (' + left + ' unread)');
    btn.setAttribute('title', 'Notifications (' + left + ' unread)');
  }

  function postRead(params) {
    var fd = new FormData();
    fd.append('csrf', window.__ADMIN_CSRF || '');
    fd.append('notif_mark_read', '1');
    Object.keys(params).forEach(function(k){ fd.append(k, params[k]); });
    return fetch('/admin', { method: 'POST', body: fd, credentials: 'same-origin', keepalive: true }).catch(function(){});
  }

  btn.addEventListener('click', function(e){
    e.stopPropagation();
    var next = pop.hidden;
    pop.hidden = !next;
    btn.setAttribute('aria-expanded', next ? 'true' : 'false');
  });

  if (list) {
    list.addEventListener('click', function(e){
      var item = e.target.closest('.notif-item');
      if (!item) return;
      var k = item.getAttribute('data-notif-key');
      if (item.classList.contains('is-unread') && k) {
        item.classList.remove('is-unread');
        item.classList.add('is-read');
        updateUnreadUI();
        postRead({ key: k });
      }
    });
  }

  if (markAll) {
    markAll.addEventListener('click', function(){
      var items = list ? [].slice.call(list.querySelectorAll('.notif-item.is-unread')) : [];
      if (!items.length) return;
      var keys = items.map(function(el){
        el.classList.remove('is-unread');
        el.classList.add('is-read');
        return el.getAttribute('data-notif-key');
      }).filter(Boolean);
      updateUnreadUI();
      if (keys.length) postRead({ keys: keys.join(',') });
    });
  }

  document.addEventListener('click', function(e){
    if (!pop.hidden && !e.target.closest('.notif-wrap')) {
      pop.hidden = true;
      btn.setAttribute('aria-expanded', 'false');
    }
  });
  document.addEventListener('keydown', function(e){
    if (e.key === 'Escape' && !pop.hidden) {
      pop.hidden = true;
      btn.setAttribute('aria-expanded', 'false');
    }
  });
})();
</script>
JS;
echo <<<'JS'
<script>
(function(){
  var inp = document.getElementById('dash-quick-search');
  var box = document.getElementById('dash-search-results');
  if (!inp || !box || !Array.isArray(window.__ADMIN_INDEX)) return;
  function renderResults(q) {
    var s = q.trim().toLowerCase();
    if (!s) { box.hidden = true; box.textContent = ''; return; }
    var hits = window.__ADMIN_INDEX.filter(function(it){
      return it.title.toLowerCase().indexOf(s) !== -1 || it.type.toLowerCase().indexOf(s) !== -1;
    }).slice(0, 8);
    box.textContent = '';
    if (!hits.length) {
      var empty = document.createElement('div');
      empty.className = 'dash-search-empty';
      empty.textContent = 'No matching content or sections.';
      box.appendChild(empty);
    } else {
      hits.forEach(function(h){
        var a = document.createElement('a');
        a.href = h.url;
        var tag = document.createElement('small');
        tag.textContent = h.type;
        var txt = document.createElement('span');
        txt.textContent = h.title;
        a.appendChild(tag);
        a.appendChild(txt);
        box.appendChild(a);
      });
    }
    box.hidden = false;
  }
  inp.addEventListener('input', function(){ renderResults(inp.value); });
  inp.addEventListener('focus', function(){ if (inp.value.trim()) renderResults(inp.value); });
  document.addEventListener('click', function(e){ if (!e.target.closest('.dash-search-wrap')) box.hidden = true; });
  document.addEventListener('keydown', function(e){
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
      e.preventDefault();
      inp.focus();
      inp.select();
    } else if (e.key === 'Escape' && document.activeElement === inp) {
      box.hidden = true;
      inp.blur();
    }
  });
})();
</script>
JS;
echo '</body></html>';
