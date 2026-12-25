<?php
/**
 * Admin multi-user authentication, RFC 6238 TOTP (2FA), recovery codes,
 * and one-time team invite helpers.
 */

define('ADMIN_MAX_USERS', 2);
define('ADMIN_TOTP_STEP', 30);
define('ADMIN_TOTP_WINDOW', 1);

function admin_users_migrate(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $count = (int)q('SELECT COUNT(*) FROM admin_users')->fetchColumn();
        if ($count > 0) return;
        $legacyEmail = strtolower(trim((string)cfg('admin_email')));
        $legacyHash = (string)cfg('admin_hash');
        if ($legacyEmail !== '' && $legacyHash !== '') {
            $ownerName = trim((string)cfg('ahsan_name')) ?: 'Owner';
            q(
                'INSERT INTO admin_users (name, email, password_hash, role, totp_secret, totp_enabled, last_totp_step, backup_codes_json, is_active, created_at, last_login_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                [$ownerName, $legacyEmail, $legacyHash, 'owner', '', 0, 0, '[]', 1, date('Y-m-d H:i:s'), '']
            );
        }
    } catch (Throwable $e) {
        // Non-fatal if tables are not yet ready.
    }
}

function admin_has_any_user(): bool {
    admin_users_migrate();
    return (int)q('SELECT COUNT(*) FROM admin_users WHERE is_active=1')->fetchColumn() > 0;
}

function admin_user_count(): int {
    admin_users_migrate();
    return (int)q('SELECT COUNT(*) FROM admin_users')->fetchColumn();
}

function admin_user_by_id(int $id): ?array {
    if ($id <= 0) return null;
    admin_users_migrate();
    $row = q('SELECT * FROM admin_users WHERE id=? AND is_active=1', [$id])->fetch();
    return $row ?: null;
}

function admin_user_by_email(string $email): ?array {
    $email = strtolower(trim($email));
    if ($email === '') return null;
    admin_users_migrate();
    $row = q('SELECT * FROM admin_users WHERE email=? AND is_active=1', [$email])->fetch();
    return $row ?: null;
}

function admin_all_users(): array {
    admin_users_migrate();
    return q('SELECT id, name, email, role, totp_enabled, backup_codes_json, is_active, created_at, last_login_at FROM admin_users ORDER BY id ASC')->fetchAll();
}

function admin_current_user(): ?array {
    $uid = (int)($_SESSION['admin_uid'] ?? 0);
    if ($uid > 0) return admin_user_by_id($uid);
    // Backward compatibility if an authenticated session existed before uid was stored
    $em = strtolower(trim((string)($_SESSION['admin_email'] ?? cfg('admin_email'))));
    return $em !== '' ? admin_user_by_email($em) : null;
}

function totp_generate_secret(int $bytes = 20): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $raw = random_bytes($bytes);
    $bits = '';
    for ($i = 0, $n = strlen($raw); $i < $n; $i++) {
        $bits .= str_pad(decbin(ord($raw[$i])), 8, '0', STR_PAD_LEFT);
    }
    $out = '';
    for ($i = 0, $n = strlen($bits); $i < $n; $i += 5) {
        $chunk = substr($bits, $i, 5);
        if (strlen($chunk) < 5) $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
        $out .= $alphabet[bindec($chunk)];
    }
    return $out;
}

function totp_base32_decode(string $b32): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $clean = strtoupper(preg_replace('~[^A-Z2-7]~', '', $b32));
    $bits = '';
    $out = '';
    for ($i = 0, $n = strlen($clean); $i < $n; $i++) {
        $val = strpos($alphabet, $clean[$i]);
        if ($val === false) continue;
        $bits .= str_pad(decbin($val), 5, '0', STR_PAD_LEFT);
    }
    for ($i = 0, $n = strlen($bits); $i + 8 <= $n; $i += 8) {
        $out .= chr(bindec(substr($bits, $i, 8)));
    }
    return $out;
}

function totp_code_at(string $secret, int $timeSlice): string {
    $key = totp_base32_decode($secret);
    if ($key === '') return '';
    $hi = intdiv($timeSlice, 0x100000000);
    $lo = $timeSlice & 0xFFFFFFFF;
    $binTime = pack('NN', $hi, $lo);
    $hm = hash_hmac('sha1', $binTime, $key, true);
    $offset = ord($hm[19]) & 0x0F;
    $binCode = ((ord($hm[$offset]) & 0x7F) << 24)
        | ((ord($hm[$offset + 1]) & 0xFF) << 16)
        | ((ord($hm[$offset + 2]) & 0xFF) << 8)
        | (ord($hm[$offset + 3]) & 0xFF);
    return str_pad((string)($binCode % 1000000), 6, '0', STR_PAD_LEFT);
}

function totp_verify(string $secret, string $inputCode, int $lastStep = 0, ?int &$matchedStep = null, ?int $now = null): bool {
    $digits = preg_replace('~\D+~', '', $inputCode);
    if (strlen($digits) !== 6 || $secret === '') return false;
    $curTime = $now ?? time();
    $curStep = intdiv($curTime, ADMIN_TOTP_STEP);
    for ($delta = -ADMIN_TOTP_WINDOW; $delta <= ADMIN_TOTP_WINDOW; $delta++) {
        $step = $curStep + $delta;
        if ($step <= 0 || ($lastStep > 0 && $step <= $lastStep)) continue;
        $expected = totp_code_at($secret, $step);
        if ($expected !== '' && hash_equals($expected, $digits)) {
            $matchedStep = $step;
            return true;
        }
    }
    return false;
}

function totp_otpauth_uri(string $email, string $secret, string $issuer = 'Averpeak'): string {
    $label = rawurlencode($issuer . ':' . $email);
    return 'otpauth://totp/' . $label . '?secret=' . rawurlencode($secret) . '&issuer=' . rawurlencode($issuer) . '&algorithm=SHA1&digits=6&period=' . ADMIN_TOTP_STEP;
}

function totp_generate_backup_codes(int $count = 8): array {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $max = strlen($chars) - 1;
    $plain = [];
    $hashed = [];
    for ($i = 0; $i < $count; $i++) {
        $raw = '';
        for ($j = 0; $j < 8; $j++) {
            $raw .= $chars[random_int(0, $max)];
        }
        $code = substr($raw, 0, 4) . '-' . substr($raw, 4, 4);
        $plain[] = $code;
        $hashed[] = password_hash(str_replace('-', '', $code), PASSWORD_DEFAULT);
    }
    return [$plain, $hashed];
}

function totp_consume_backup_code(array &$hashedList, string $input): bool {
    $norm = strtoupper(preg_replace('~[^A-Z0-9]~i', '', $input));
    if (strlen($norm) < 8) return false;
    foreach ($hashedList as $idx => $h) {
        if (is_string($h) && password_verify($norm, $h)) {
            array_splice($hashedList, $idx, 1);
            return true;
        }
    }
    return false;
}

function admin_invite_create(int $createdById, string $email = '', string $label = '', int $ttlHours = 48): array {
    $raw = bin2hex(random_bytes(24));
    $hash = hash('sha256', $raw);
    $now = date('Y-m-d H:i:s');
    $exp = date('Y-m-d H:i:s', time() + max(1, $ttlHours) * 3600);
    $cleanEmail = $email !== '' ? strtolower(trim($email)) : '';
    q(
        'INSERT INTO admin_invites (token_hash, email, label, created_by, expires_at, used_at, used_by, created_at) VALUES (?,?,?,?,?,?,?,?)',
        [$hash, $cleanEmail, trim(substr($label, 0, 80)), $createdById ?: null, $exp, '', null, $now]
    );
    return ['token' => $raw, 'expires_at' => $exp];
}

function admin_invite_lookup(string $rawToken): ?array {
    $rawToken = trim($rawToken);
    if ($rawToken === '' || !preg_match('~^[a-f0-9]{32,96}$~i', $rawToken)) return null;
    $hash = hash('sha256', $rawToken);
    $row = q('SELECT * FROM admin_invites WHERE token_hash=?', [$hash])->fetch();
    if (!$row) return null;
    if (!empty($row['used_at'])) return null;
    if (strtotime((string)$row['expires_at']) <= time()) return null;
    return $row;
}

function admin_qr_inline_script(): string {
    // Minimal offline ISO/IEC 18004 QR Code (Byte mode, ECC Level L, Versions 1..10) -> renders SVG into [data-qr-uri]
    return <<<'JS'
<script>
(function(){
  var GF_EXP = new Array(512), GF_LOG = new Array(256);
  for (var i = 0, x = 1; i < 255; i++) { GF_EXP[i] = x; GF_LOG[x] = i; x <<= 1; if (x & 256) x ^= 285; }
  for (var i = 255; i < 512; i++) GF_EXP[i] = GF_EXP[i - 255];
  function gfMul(a, b) { return (a && b) ? GF_EXP[GF_LOG[a] + GF_LOG[b]] : 0; }
  function rsGen(deg) {
    var g = [1];
    for (var i = 0; i < deg; i++) {
      var n = new Array(g.length + 1).fill(0);
      for (var j = 0; j < g.length; j++) { n[j] ^= g[j]; n[j + 1] ^= gfMul(g[j], GF_EXP[i]); }
      g = n;
    }
    return g;
  }
  function rsRem(data, deg) {
    var gen = rsGen(deg), res = data.slice();
    for (var i = 0; i < deg; i++) res.push(0);
    for (var i = 0; i < data.length; i++) {
      var c = res[i];
      if (!c) continue;
      for (var j = 0; j < gen.length; j++) res[i + j] ^= gfMul(gen[j], c);
    }
    return res.slice(data.length);
  }
  // ECC-L tables for Versions 1..10: [totalDataBytes, ecPerBlock, blocks] (v6/v8/v10 use 2 blocks)
  var VER_INFO = [
    null,
    [19, 7, 1], [34, 10, 1], [55, 15, 1], [80, 20, 1], [108, 26, 1],
    [136, 18, 2], [156, 20, 2], [194, 24, 2], [232, 30, 2], [274, 18, 4]
  ];
  var ALIGN = [null, [], [6,18], [6,22], [6,26], [6,30], [6,34], [6,22,38], [6,24,42], [6,26,46], [6,28,50]];
  var FMT_L = [0x77c4,0x72f3,0x7daa,0x789d,0x662f,0x6318,0x6c41,0x6976];

  function encodeQR(text) {
    var bytes = Array.prototype.map.call(new TextEncoder().encode(text), function(b){ return b; });
    var ver = 1;
    for (; ver <= 10; ver++) {
      var hdr = ver <= 9 ? 2 : 3;
      if (bytes.length + hdr <= VER_INFO[ver][0]) break;
    }
    if (ver > 10) return null;
    var spec = VER_INFO[ver], totalData = spec[0], ecLen = spec[1], blocks = spec[2];
    var bits = [];
    function pushBits(val, len) { for (var k = len - 1; k >= 0; k--) bits.push((val >> k) & 1); }
    pushBits(4, 4); // Byte mode
    pushBits(bytes.length, ver <= 9 ? 8 : 16);
    bytes.forEach(function(b){ pushBits(b, 8); });
    pushBits(0, Math.min(4, totalData * 8 - bits.length));
    while (bits.length % 8) bits.push(0);
    var dataBytes = [];
    for (var i = 0; i < bits.length; i += 8) {
      var v = 0; for (var k = 0; k < 8; k++) v = (v << 1) | bits[i + k];
      dataBytes.push(v);
    }
    var pads = [0xec, 0x11], pi = 0;
    while (dataBytes.length < totalData) dataBytes.push(pads[pi++ & 1]);

    // Split blocks cleanly (v6: 68*2, v7: 78*2, v8: 97*2, v9: 116*2; v10 has 2*68 + 2*69)
    var baseLen = Math.floor(totalData / blocks), extra = totalData % blocks;
    var dBlocks = [], eBlocks = [], pos = 0;
    for (var b = 0; b < blocks; b++) {
      var len = baseLen + (b >= blocks - extra ? 1 : 0);
      var slice = dataBytes.slice(pos, pos + len);
      pos += len;
      dBlocks.push(slice);
      eBlocks.push(rsRem(slice, ecLen));
    }
    var stream = [], maxD = baseLen + (extra ? 1 : 0);
    for (var i = 0; i < maxD; i++) for (var b = 0; b < blocks; b++) if (i < dBlocks[b].length) stream.push(dBlocks[b][i]);
    for (var i = 0; i < ecLen; i++) for (var b = 0; b < blocks; b++) stream.push(eBlocks[b][i]);
    var streamBits = [];
    stream.forEach(function(b){ for (var k = 7; k >= 0; k--) streamBits.push((b >> k) & 1); });

    var n = ver * 4 + 17;
    var m = Array.from({ length: n }, function(){ return new Array(n).fill(null); });
    var res = Array.from({ length: n }, function(){ return new Array(n).fill(false); });
    function setFn(r, c, val) {
      if (r < 0 || c < 0 || r >= n || c >= n) return;
      m[r][c] = val ? 1 : 0;
      res[r][c] = true;
    }
    function finder(r0, c0) {
      for (var dr = -1; dr <= 7; dr++) for (var dc = -1; dc <= 7; dc++) {
        var rr = r0 + dr, cc = c0 + dc;
        if (rr < 0 || cc < 0 || rr >= n || cc >= n) continue;
        var dark = (dr >= 0 && dr <= 6 && dc >= 0 && dc <= 6) && (dr === 0 || dr === 6 || dc === 0 || dc === 6 || (dr >= 2 && dr <= 4 && dc >= 2 && dc <= 4));
        setFn(rr, cc, dark);
      }
    }
    finder(0, 0); finder(0, n - 7); finder(n - 7, 0);
    for (var i = 8; i < n - 8; i++) { setFn(6, i, i % 2 === 0); setFn(i, 6, i % 2 === 0); }
    var ap = ALIGN[ver];
    for (var a = 0; a < ap.length; a++) for (var b = 0; b < ap.length; b++) {
      var ar = ap[a], ac = ap[b];
      if (res[ar][ac]) continue;
      for (var dr = -2; dr <= 2; dr++) for (var dc = -2; dc <= 2; dc++) {
        setFn(ar + dr, ac + dc, Math.max(Math.abs(dr), Math.abs(dc)) !== 1);
      }
    }
    setFn(n - 8, 8, true);
    for (var i = 0; i < 15; i++) {
      var rr1 = i < 6 ? i : (i < 8 ? i + 1 : n - 15 + i);
      var cc1 = 8;
      var rr2 = 8;
      var cc2 = i < 8 ? n - 1 - i : (i === 8 ? 7 : 14 - i);
      res[rr1][cc1] = true; res[rr2][cc2] = true;
    }
    if (ver >= 7) {
      var vInfo = [0,0,0,0,0,0,0, 0x07c94, 0x085bc, 0x09a99, 0x0a4d3][ver];
      for (var i = 0; i < 18; i++) {
        var bit = (vInfo >> i) & 1;
        setFn(Math.floor(i / 3), n - 11 + (i % 3), bit);
        setFn(n - 11 + (i % 3), Math.floor(i / 3), bit);
      }
    }
    // Place stream bits in zig-zag
    var bi = 0, dir = -1;
    for (var col = n - 1; col > 0; col -= 2) {
      if (col === 6) col--;
      for (var step = 0; step < n; step++) {
        var r = dir === -1 ? n - 1 - step : step;
        for (var dc = 0; dc < 2; dc++) {
          var c = col - dc;
          if (!res[r][c]) {
            m[r][c] = bi < streamBits.length ? streamBits[bi++] : 0;
          }
        }
      }
      dir = -dir;
    }
    // Mask 0 ((r+c)%2===0) vs Mask 2 (c%3===0) simple penalty pick
    function applyMask(maskId) {
      var g = m.map(function(row){ return row.slice(); });
      for (var r = 0; r < n; r++) for (var c = 0; c < n; c++) {
        if (res[r][c]) continue;
        var flip = maskId === 0 ? ((r + c) % 2 === 0) : maskId === 1 ? (r % 2 === 0) : maskId === 2 ? (c % 3 === 0) : ((r + c) % 3 === 0);
        if (flip) g[r][c] ^= 1;
      }
      var fmt = FMT_L[maskId];
      for (var i = 0; i < 15; i++) {
        var bit = (fmt >> i) & 1;
        var r1 = i < 6 ? i : (i < 8 ? i + 1 : n - 15 + i);
        var c2 = i < 8 ? n - 1 - i : (i === 8 ? 7 : 14 - i);
        g[r1][8] = bit; g[8][c2] = bit;
      }
      var pen = 0;
      for (var r = 0; r < n; r++) {
        var run = 1;
        for (var c = 1; c < n; c++) {
          if (g[r][c] === g[r][c - 1]) { run++; if (run === 5) pen += 3; else if (run > 5) pen++; }
          else run = 1;
        }
      }
      return { grid: g, pen: pen };
    }
    var best = null;
    for (var mk = 0; mk < 4; mk++) {
      var cand = applyMask(mk);
      if (!best || cand.pen < best.pen) best = cand;
    }
    return best.grid;
  }

  document.querySelectorAll('[data-qr-uri]').forEach(function(el){
    var uri = el.getAttribute('data-qr-uri');
    if (!uri) return;
    var g = encodeQR(uri);
    if (!g) return;
    var n = g.length, pad = 2, size = n + pad * 2;
    var path = '';
    for (var r = 0; r < n; r++) for (var c = 0; c < n; c++) {
      if (g[r][c]) path += 'M' + (c + pad) + ',' + (r + pad) + 'h1v1h-1z';
    }
    el.innerHTML = '<svg viewBox="0 0 ' + size + ' ' + size + '" width="188" height="188" role="img" aria-label="Authenticator QR code" style="display:block;border-radius:10px;background:#fff"><rect width="' + size + '" height="' + size + '" fill="#fff"/><path d="' + path + '" fill="#142B3A"/></svg>';
  });
})();
</script>
JS;
}
