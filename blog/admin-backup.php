<?php
/**
 * Full-Site Backup & Restore Module (Local ZIP + Google Drive OAuth2 / Drive v3).
 * Backs up all site files + full MySQL/SQLite database dump into a dated ZIP
 * archive, with one-click Local Download/Import and Google Drive Folder Sync/Restore.
 */

function backup_site_root(): string {
    return str_replace('\\', '/', dirname(__DIR__));
}

function backup_dir(): string {
    $dir = __DIR__ . '/data/backups';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (!is_file($dir . '/.htaccess')) @file_put_contents($dir . '/.htaccess', "Require all denied\n");
    return $dir;
}

function backup_human_bytes(int $b): string {
    if ($b >= 1073741824) return round($b / 1073741824, 2) . ' GB';
    if ($b >= 1048576) return round($b / 1048576, 1) . ' MB';
    return max(1, (int)round($b / 1024)) . ' KB';
}

function backup_is_safe_relpath(string $rel): bool {
    if ($rel === '' || strpos($rel, "\0") !== false) return false;
    $norm = str_replace('\\', '/', $rel);
    if ($norm[0] === '/' || preg_match('~^[a-zA-Z]:~', $norm) || strpos($norm, '://') !== false) return false;
    foreach (explode('/', $norm) as $seg) {
        if ($seg === '..' || $seg === '.') return false;
    }
    return true;
}

function backup_should_exclude(string $relPath): bool {
    $rel = ltrim(str_replace('\\', '/', $relPath), '/');
    if ($rel === '') return true;
    $prefixes = ['.git/', 'blog/data/backups/', 'node_modules/', '__backup_meta/'];
    foreach ($prefixes as $p) {
        if ($rel === rtrim($p, '/') || strpos($rel, $p) === 0) return true;
    }
    if (preg_match('~^blog/data/(fails-|blog\.sqlite)~i', $rel)) return true;
    if (preg_match('~(^|/)\.DS_Store$|(^|/)Thumbs\.db$|\.tmp$~i', $rel)) return true;
    return false;
}

function backup_db_driver(): string {
    return strtolower((string)db()->getAttribute(PDO::ATTR_DRIVER_NAME));
}

function backup_db_table_names(): array {
    $pdo = db();
    $drv = backup_db_driver();
    if ($drv === 'sqlite') {
        return $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }
    return $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) ?: [];
}

function backup_db_export(): array {
    $tables = [];
    $pdo = db();
    foreach (backup_db_table_names() as $tbl) {
        if (!preg_match('~^[a-zA-Z0-9_]+$~', (string)$tbl)) continue;
        $rows = $pdo->query("SELECT * FROM `$tbl`")->fetchAll(PDO::FETCH_ASSOC);
        $cols = [];
        if ($rows) {
            $cols = array_keys($rows[0]);
        } else {
            if (backup_db_driver() === 'sqlite') {
                foreach ($pdo->query("PRAGMA table_info(`$tbl`)")->fetchAll(PDO::FETCH_ASSOC) as $c) $cols[] = $c['name'];
            } else {
                foreach ($pdo->query("SHOW COLUMNS FROM `$tbl`")->fetchAll(PDO::FETCH_ASSOC) as $c) $cols[] = $c['Field'];
            }
        }
        $tables[$tbl] = ['columns' => $cols, 'rows' => $rows];
    }
    return [
        'format' => 'averpeak-db-v1',
        'engine' => backup_db_driver(),
        'exported_at' => date('c'),
        'tables' => $tables,
    ];
}

function backup_db_import(array $dump, bool $preserveGdrive = true, string &$err = ''): array {
    if (empty($dump['tables']) || !is_array($dump['tables'])) {
        $err = 'Backup database payload is missing or corrupted.';
        return [];
    }
    $pdo = db();
    $drv = backup_db_driver();
    $existingTables = array_flip(backup_db_table_names());

    // Preserve active Google Drive connection unless the backup itself includes one
    $savedGdrive = [];
    if ($preserveGdrive && isset($existingTables['settings'])) {
        foreach ($pdo->query("SELECT k, v FROM settings WHERE k LIKE 'gdrive_%'")->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $savedGdrive[$r['k']] = $r['v'];
        }
    }

    $restoredTables = 0;
    $restoredRows = 0;

    try {
        if ($drv === 'mysql') $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        else $pdo->exec('PRAGMA foreign_keys=OFF');

        if ($drv === 'sqlite') $pdo->beginTransaction();

        foreach ($dump['tables'] as $tbl => $info) {
            if (!preg_match('~^[a-zA-Z0-9_]+$~', (string)$tbl) || !isset($existingTables[$tbl])) continue;
            $rows = is_array($info['rows'] ?? null) ? $info['rows'] : [];
            $pdo->exec("DELETE FROM `$tbl`");
            if (!$rows) {
                $restoredTables++;
                continue;
            }
            $cols = array_values(array_filter(array_keys($rows[0]), function ($c) { return preg_match('~^[a-zA-Z0-9_]+$~', (string)$c); }));
            if (!$cols) continue;
            $colSql = implode(',', array_map(function ($c) { return "`$c`"; }, $cols));
            $phSql = implode(',', array_fill(0, count($cols), '?'));
            $st = $pdo->prepare("INSERT INTO `$tbl` ($colSql) VALUES ($phSql)");
            foreach ($rows as $row) {
                $vals = [];
                foreach ($cols as $c) $vals[] = array_key_exists($c, $row) ? $row[$c] : null;
                $st->execute($vals);
                $restoredRows++;
            }
            $restoredTables++;
        }

        if ($preserveGdrive && $savedGdrive && isset($existingTables['settings'])) {
            $hasToken = (string)$pdo->query("SELECT v FROM settings WHERE k='gdrive_refresh_token'")->fetchColumn();
            if ($hasToken === '') {
                $up = $pdo->prepare('REPLACE INTO settings VALUES (?,?)');
                foreach ($savedGdrive as $k => $v) $up->execute([$k, $v]);
            }
        }

        if ($drv === 'sqlite' && $pdo->inTransaction()) $pdo->commit();
    } catch (Throwable $e) {
        if ($drv === 'sqlite' && $pdo->inTransaction()) $pdo->rollBack();
        $err = 'Database restore failed: ' . $e->getMessage();
    } finally {
        if ($drv === 'mysql') $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        else $pdo->exec('PRAGMA foreign_keys=ON');
    }

    if ($err === '' && function_exists('discovery_sync_static')) {
        @discovery_sync_static();
    }
    return ['tables' => $restoredTables, 'rows' => $restoredRows];
}

// ---- Minimal Pure-PHP Streaming PKZIP Writer / Reader Fallback ----

function backup_purezip_write(string $destZip, array $files, array $virtualFiles, string &$err = ''): bool {
    $fp = @fopen($destZip, 'wb');
    if (!$fp) { $err = 'Could not create backup ZIP file.'; return false; }

    $cd = '';
    $count = 0;
    $offset = 0;
    $now = getdate();
    $dosTime = (($now['hours'] & 0x1F) << 11) | (($now['minutes'] & 0x3F) << 5) | (($now['seconds'] >> 1) & 0x1F);
    $dosDate = ((max(1980, $now['year']) - 1980) << 9) | (($now['mon'] & 0x0F) << 5) | ($now['mday'] & 0x1F);

    $addData = function (string $name, string $raw) use ($fp, &$cd, &$count, &$offset, $dosTime, $dosDate): void {
        $crc = crc32($raw) & 0xFFFFFFFF;
        $ulen = strlen($raw);
        $comp = function_exists('gzdeflate') ? gzdeflate($raw, 6) : false;
        if ($comp !== false && strlen($comp) < $ulen) {
            $method = 8;
            $payload = $comp;
        } else {
            $method = 0;
            $payload = $raw;
        }
        $clen = strlen($payload);
        $nlen = strlen($name);

        $localHdr = pack('VvvvvvVVVvv', 0x04034b50, 20, 0x0800, $method, $dosTime, $dosDate, $crc, $clen, $ulen, $nlen, 0) . $name;
        fwrite($fp, $localHdr . $payload);

        $cd .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0x0800, $method, $dosTime, $dosDate, $crc, $clen, $ulen, $nlen, 0, 0, 0, 0, 0, $offset) . $name;
        $offset += strlen($localHdr) + $clen;
        $count++;
    };

    foreach ($virtualFiles as $vName => $vData) {
        $addData($vName, $vData);
    }
    foreach ($files as [$rel, $abs]) {
        $raw = @file_get_contents($abs);
        if ($raw !== false) $addData($rel, $raw);
    }

    $cdOffset = $offset;
    $cdSize = strlen($cd);
    $eocd = pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, $cdSize, $cdOffset, 0);
    fwrite($fp, $cd . $eocd);
    fclose($fp);
    return true;
}

function backup_purezip_entries(string $zipPath, string &$err = ''): ?array {
    $data = @file_get_contents($zipPath);
    if (!is_string($data) || strlen($data) < 22) { $err = 'Invalid or empty ZIP archive.'; return null; }
    $len = strlen($data);
    $eocdPos = strrpos($data, "\x50\x4b\x05\x06", max(0, $len - 65557));
    if ($eocdPos === false) { $err = 'ZIP central directory not found.'; return null; }
    $eocd = unpack('Vsig/vdisk/vcdDisk/ventries/vtotal/VcdSize/VcdOff/vcomLen', substr($data, $eocdPos, 22));
    $pos = $eocd['cdOff'];
    $entries = [];

    for ($i = 0; $i < $eocd['total']; $i++) {
        if ($pos + 46 > $len || substr($data, $pos, 4) !== "\x50\x4b\x01\x02") {
            $err = 'Corrupted ZIP central directory.';
            return null;
        }
        $hdr = unpack('Vsig/vverMade/vverNeed/vflag/vmethod/vmtime/vmdate/Vcrc/Vclen/Vulen/vnlen/vxlen/vclen2/vdisk/viattr/Veattr/Vloff', substr($data, $pos, 46));
        $name = substr($data, $pos + 46, $hdr['nlen']);
        $pos += 46 + $hdr['nlen'] + $hdr['xlen'] + $hdr['clen2'];
        if (substr($name, -1) === '/') continue;

        $lPos = $hdr['loff'];
        if ($lPos + 30 > $len || substr($data, $lPos, 4) !== "\x50\x4b\x03\x04") {
            $err = 'Corrupted ZIP local header for ' . $name;
            return null;
        }
        $lh = unpack('Vsig/vver/vflag/vmethod/vmtime/vmdate/Vcrc/Vclen/Vulen/vnlen/vxlen', substr($data, $lPos, 30));
        $dataStart = $lPos + 30 + $lh['nlen'] + $lh['xlen'];
        $compData = substr($data, $dataStart, $hdr['clen']);
        if ($hdr['method'] === 0) {
            $raw = $compData;
        } elseif ($hdr['method'] === 8 && function_exists('gzinflate')) {
            $raw = @gzinflate($compData);
            if ($raw === false) { $err = 'Failed to decompress ' . $name; return null; }
        } else {
            $err = 'Unsupported ZIP compression method (' . $hdr['method'] . ') for ' . $name;
            return null;
        }
        $entries[$name] = $raw;
    }
    return $entries;
}

// ---- Full-Site Archive Build & Restore ----

function backup_collect_site_files(): array {
    $root = backup_site_root();
    $rootLen = strlen($root) + 1;
    $files = [];
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::LEAVES_ONLY
    );
    foreach ($it as $f) {
        if (!$f->isFile() || $f->isLink()) continue;
        $abs = str_replace('\\', '/', $f->getPathname());
        $rel = substr($abs, $rootLen);
        if (backup_should_exclude($rel)) continue;
        $files[] = [$rel, $abs];
    }
    usort($files, function ($a, $b) { return strcmp($a[0], $b[0]); });
    return $files;
}

function backup_zip_create(string $destZip, array &$stats = [], string &$err = ''): bool {
    @set_time_limit(300);
    $dbDump = backup_db_export();
    $dbJson = json_encode($dbDump, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($dbJson)) { $err = 'Failed to serialize database export.'; return false; }

    $files = backup_collect_site_files();
    $tableCounts = [];
    $totalRows = 0;
    foreach ($dbDump['tables'] as $t => $info) {
        $c = count($info['rows'] ?? []);
        $tableCounts[$t] = $c;
        $totalRows += $c;
    }
    $manifest = [
        'app' => 'averpeak',
        'version' => 1,
        'site' => SITE,
        'created_at' => date('c'),
        'engine' => $dbDump['engine'],
        'file_count' => count($files),
        'table_count' => count($tableCounts),
        'row_count' => $totalRows,
        'tables' => $tableCounts,
    ];
    $manifestJson = json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $stats = ['files' => count($files), 'tables' => count($tableCounts), 'rows' => $totalRows];

    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($destZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            $err = 'ZipArchive could not open ' . basename($destZip);
            return false;
        }
        $zip->addFromString('__backup_meta/manifest.json', $manifestJson);
        $zip->addFromString('__backup_meta/database.json', $dbJson);
        foreach ($files as [$rel, $abs]) {
            $zip->addFile($abs, $rel);
        }
        if (!$zip->close()) {
            $err = 'ZipArchive failed finalizing archive.';
            return false;
        }
        return true;
    }

    return backup_purezip_write($destZip, $files, [
        '__backup_meta/manifest.json' => $manifestJson,
        '__backup_meta/database.json' => $dbJson,
    ], $err);
}

function backup_restore_zip(string $zipPath, bool $keepConfigPhp, array &$stats = [], string &$err = ''): bool {
    @set_time_limit(300);
    if (!is_file($zipPath) || !filesize($zipPath)) {
        $err = 'Backup ZIP file is missing or empty.';
        return false;
    }

    $root = backup_site_root();
    $rootReal = realpath($root) ?: $root;
    $hasExistingConfig = is_file($root . '/blog/data/config.php');

    $manifest = null;
    $dbDump = null;
    $entriesToExtract = []; // for pure-php or verified list for ZipArchive

    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            $err = 'Could not open ZIP archive. Ensure the file is a valid .zip backup.';
            return false;
        }
        $mRaw = $zip->getFromName('__backup_meta/manifest.json');
        $dRaw = $zip->getFromName('__backup_meta/database.json');
        if (!is_string($mRaw) || !is_string($dRaw)) {
            $zip->close();
            $err = 'Invalid Averpeak backup: missing __backup_meta/manifest.json or database.json.';
            return false;
        }
        $manifest = json_decode($mRaw, true);
        $dbDump = json_decode($dRaw, true);
        if (!is_array($manifest) || ($manifest['app'] ?? '') !== 'averpeak' || !is_array($dbDump)) {
            $zip->close();
            $err = 'Backup manifest validation failed. Restore aborted without changes.';
            return false;
        }

        // Pre-validate EVERY ZIP entry for Zip Slip before writing any file
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string)$zip->getNameIndex($i);
            if ($name === '' || substr($name, -1) === '/') continue;
            if (!backup_is_safe_relpath($name)) {
                $zip->close();
                $err = 'Unsafe path inside backup archive (' . $name . '). Restore aborted.';
                return false;
            }
            $entriesToExtract[] = $name;
        }

        $written = 0;
        foreach ($entriesToExtract as $rel) {
            if (strpos($rel, '__backup_meta/') === 0) continue;
            if (backup_should_exclude($rel)) continue;
            if ($keepConfigPhp && $hasExistingConfig && $rel === 'blog/data/config.php') continue;

            $dest = $rootReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            $dir = dirname($dest);
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $dirReal = realpath($dir);
            if (!$dirReal || strpos(str_replace('\\', '/', $dirReal), str_replace('\\', '/', $rootReal)) !== 0) {
                continue;
            }
            $stream = $zip->getStream($rel);
            if (!$stream) continue;
            $out = @fopen($dest, 'wb');
            if ($out) {
                stream_copy_to_stream($stream, $out);
                fclose($out);
                $written++;
            }
            fclose($stream);
        }
        $zip->close();
    } else {
        $all = backup_purezip_entries($zipPath, $err);
        if ($all === null) return false;
        if (!isset($all['__backup_meta/manifest.json'], $all['__backup_meta/database.json'])) {
            $err = 'Invalid Averpeak backup: missing metadata files.';
            return false;
        }
        $manifest = json_decode($all['__backup_meta/manifest.json'], true);
        $dbDump = json_decode($all['__backup_meta/database.json'], true);
        if (!is_array($manifest) || ($manifest['app'] ?? '') !== 'averpeak' || !is_array($dbDump)) {
            $err = 'Backup manifest validation failed. Restore aborted without changes.';
            return false;
        }
        foreach ($all as $rel => $_raw) {
            if (!backup_is_safe_relpath($rel)) {
                $err = 'Unsafe path inside backup archive (' . $rel . '). Restore aborted.';
                return false;
            }
        }
        $written = 0;
        foreach ($all as $rel => $raw) {
            if (strpos($rel, '__backup_meta/') === 0) continue;
            if (backup_should_exclude($rel)) continue;
            if ($keepConfigPhp && $hasExistingConfig && $rel === 'blog/data/config.php') continue;
            $dest = $rootReal . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            $dir = dirname($dest);
            if (!is_dir($dir)) @mkdir($dir, 0755, true);
            $dirReal = realpath($dir);
            if (!$dirReal || strpos(str_replace('\\', '/', $dirReal), str_replace('\\', '/', $rootReal)) !== 0) {
                continue;
            }
            if (@file_put_contents($dest, $raw) !== false) $written++;
        }
    }

    $dbStats = backup_db_import($dbDump, true, $err);
    if ($err !== '') return false;

    $stats = [
        'files' => $written,
        'tables' => (int)($dbStats['tables'] ?? 0),
        'rows' => (int)($dbStats['rows'] ?? 0),
        'created_at' => (string)($manifest['created_at'] ?? ''),
    ];
    return true;
}

// ---- Google Drive OAuth 2.0 & Drive API v3 Helpers ----

function gdrive_client_id(): string {
    $env = trim((string)(getenv('GOOGLE_DRIVE_CLIENT_ID') ?: ''));
    return $env !== '' ? $env : trim((string)cfg('gdrive_client_id'));
}

function gdrive_client_secret(): string {
    $env = trim((string)(getenv('GOOGLE_DRIVE_CLIENT_SECRET') ?: ''));
    return $env !== '' ? $env : trim((string)cfg('gdrive_client_secret'));
}

function gdrive_folder_name(): string {
    $n = trim((string)cfg('gdrive_folder_name'));
    return $n !== '' ? $n : 'Averpeak Backups';
}

function gdrive_redirect_uri(): string {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $scheme = $isHttps ? 'https' : 'http';
    $host = (string)($_SERVER['HTTP_HOST'] ?? parse_url(SITE, PHP_URL_HOST) ?? 'averpeak.com');
    return $scheme . '://' . $host . '/admin?view=backup&gdrive_callback=1';
}

function gdrive_is_connected(): bool {
    return gdrive_client_id() !== '' && gdrive_client_secret() !== '' && trim((string)cfg('gdrive_refresh_token')) !== '';
}

function gdrive_http_json(string $method, string $url, array $headers = [], ?string $body = null, string &$err = ''): ?array {
    if (!function_exists('curl_init')) {
        $err = 'PHP cURL extension is required for Google Drive.';
        return null;
    }
    $ch = curl_init($url);
    $opts = [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_CONNECTTIMEOUT => 12,
        CURLOPT_HTTPHEADER => $headers,
    ];
    if ($body !== null) $opts[CURLOPT_POSTFIELDS] = $body;
    curl_setopt_array($ch, $opts);
    $raw = curl_exec($ch);
    $cErr = curl_error($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false) {
        $err = 'Google Drive network error: ' . $cErr;
        return null;
    }
    if ($code === 204 && trim((string)$raw) === '') return [];
    $dec = json_decode($raw, true);
    if (!is_array($dec)) {
        $err = 'Unexpected response from Google Drive (HTTP ' . $code . ').';
        return null;
    }
    if ($code >= 400 || !empty($dec['error'])) {
        $msg = is_array($dec['error'] ?? null) ? ($dec['error']['message'] ?? json_encode($dec['error'])) : (string)($dec['error_description'] ?? $dec['error'] ?? ('HTTP ' . $code));
        $err = 'Google Drive API error: ' . $msg;
        return null;
    }
    return $dec;
}

function gdrive_access_token(string &$err = ''): string {
    $cid = gdrive_client_id();
    $sec = gdrive_client_secret();
    $ref = trim((string)cfg('gdrive_refresh_token'));
    if ($cid === '' || $sec === '' || $ref === '') {
        $err = 'Google Drive account is not connected.';
        return '';
    }
    $tok = trim((string)cfg('gdrive_access_token'));
    $exp = (int)cfg('gdrive_token_expires');
    if ($tok !== '' && $exp > time() + 60) return $tok;

    $resp = gdrive_http_json(
        'POST',
        'https://oauth2.googleapis.com/token',
        ['Content-Type: application/x-www-form-urlencoded'],
        http_build_query([
            'client_id' => $cid,
            'client_secret' => $sec,
            'refresh_token' => $ref,
            'grant_type' => 'refresh_token',
        ]),
        $err
    );
    if (!$resp || empty($resp['access_token'])) return '';

    $newTok = (string)$resp['access_token'];
    $newExp = time() + max(300, (int)($resp['expires_in'] ?? 3500));
    set_value('gdrive_access_token', $newTok);
    set_value('gdrive_token_expires', (string)$newExp);
    return $newTok;
}

function gdrive_fetch_profile(string $token): array {
    $err = '';
    $about = gdrive_http_json('GET', 'https://www.googleapis.com/drive/v3/about?fields=user(displayName,emailAddress)', ['Authorization: Bearer ' . $token], null, $err);
    if (!empty($about['user'])) {
        set_value('gdrive_account_email', (string)($about['user']['emailAddress'] ?? ''));
        set_value('gdrive_account_name', (string)($about['user']['displayName'] ?? ''));
        return $about['user'];
    }
    return [];
}

function gdrive_ensure_folder(string $token, string &$err = ''): string {
    $fid = trim((string)cfg('gdrive_folder_id'));
    $folderName = gdrive_folder_name();
    if ($fid !== '') {
        $chkErr = '';
        $meta = gdrive_http_json('GET', 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fid) . '?fields=id,name,trashed', ['Authorization: Bearer ' . $token], null, $chkErr);
        if ($meta && empty($meta['trashed']) && ($meta['name'] ?? '') === $folderName) {
            return $fid;
        }
    }

    $escapedName = str_replace(["\\", "'"], ["\\\\", "\\'"], $folderName);
    $q = "mimeType='application/vnd.google-apps.folder' and name='{$escapedName}' and trashed=false";
    $found = gdrive_http_json('GET', 'https://www.googleapis.com/drive/v3/files?spaces=drive&fields=files(id,name)&q=' . rawurlencode($q), ['Authorization: Bearer ' . $token], null, $err);
    if ($found === null) return '';
    if (!empty($found['files'][0]['id'])) {
        $fid = (string)$found['files'][0]['id'];
        set_value('gdrive_folder_id', $fid);
        return $fid;
    }

    $created = gdrive_http_json(
        'POST',
        'https://www.googleapis.com/drive/v3/files?fields=id,name,webViewLink',
        ['Authorization: Bearer ' . $token, 'Content-Type: application/json'],
        json_encode(['name' => $folderName, 'mimeType' => 'application/vnd.google-apps.folder']),
        $err
    );
    if (!$created || empty($created['id'])) return '';
    $fid = (string)$created['id'];
    set_value('gdrive_folder_id', $fid);
    return $fid;
}

function gdrive_upload_zip(string $localZip, string $driveFilename, string &$err = ''): ?array {
    $token = gdrive_access_token($err);
    if ($token === '') return null;
    $folderId = gdrive_ensure_folder($token, $err);
    if ($folderId === '') return null;
    $size = (int)@filesize($localZip);
    if ($size <= 0) { $err = 'Local ZIP archive is empty.'; return null; }

    // 1. Initiate Resumable Upload session
    $initUrl = 'https://www.googleapis.com/upload/drive/v3/files?uploadType=resumable&fields=id,name,size,createdTime,webViewLink';
    $metaJson = json_encode(['name' => $driveFilename, 'parents' => [$folderId], 'mimeType' => 'application/zip']);

    $sessionUrl = '';
    $ch = curl_init($initUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 45,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json; charset=UTF-8',
            'X-Upload-Content-Type: application/zip',
            'X-Upload-Content-Length: ' . $size,
        ],
        CURLOPT_POSTFIELDS => $metaJson,
    ]);
    $raw = curl_exec($ch);
    $hdrLen = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $cErr = curl_error($ch);
    curl_close($ch);

    if ($raw === false) { $err = 'Failed starting Google Drive upload: ' . $cErr; return null; }
    $hdrs = substr($raw, 0, $hdrLen);
    if (preg_match('~^location:\s*(\S+)~mi', $hdrs, $m)) {
        $sessionUrl = trim($m[1]);
    }
    if ($code >= 400 || $sessionUrl === '') {
        $body = json_decode(substr($raw, $hdrLen), true);
        $err = 'Google Drive upload init failed: ' . ($body['error']['message'] ?? ('HTTP ' . $code));
        return null;
    }

    // 2. Stream chunks (4 MB) so large backups stay within shared-hosting PHP RAM limits
    $fp = @fopen($localZip, 'rb');
    if (!$fp) { $err = 'Could not read local backup ZIP.'; return null; }
    $chunkSize = 4 * 1024 * 1024;
    $offset = 0;
    $result = null;

    while ($offset < $size) {
        $buf = fread($fp, $chunkSize);
        $len = strlen((string)$buf);
        if ($len === 0) break;
        $end = $offset + $len - 1;

        $uch = curl_init($sessionUrl);
        curl_setopt_array($uch, [
            CURLOPT_CUSTOMREQUEST => 'PUT',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 180,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/zip',
                'Content-Length: ' . $len,
                "Content-Range: bytes {$offset}-{$end}/{$size}",
            ],
            CURLOPT_POSTFIELDS => $buf,
        ]);
        $uRaw = curl_exec($uch);
        $uCode = (int)curl_getinfo($uch, CURLINFO_HTTP_CODE);
        $uErr = curl_error($uch);
        curl_close($uch);

        if ($uRaw === false) { fclose($fp); $err = 'Google Drive chunk upload failed: ' . $uErr; return null; }
        if ($uCode === 200 || $uCode === 201) {
            $result = json_decode($uRaw, true);
            break;
        }
        if ($uCode !== 308) {
            fclose($fp);
            $dec = json_decode((string)$uRaw, true);
            $err = 'Google Drive upload error: ' . ($dec['error']['message'] ?? ('HTTP ' . $uCode));
            return null;
        }
        $offset += $len;
    }
    fclose($fp);
    return is_array($result) ? $result : ['id' => '', 'name' => $driveFilename, 'size' => $size];
}

function gdrive_list_backups(string &$err = ''): array {
    $token = gdrive_access_token($err);
    if ($token === '') return [];
    $folderId = gdrive_ensure_folder($token, $err);
    if ($folderId === '') return [];

    $q = "'{$folderId}' in parents and trashed=false and (mimeType='application/zip' or mimeType='application/x-zip-compressed' or name contains '.zip')";
    $url = 'https://www.googleapis.com/drive/v3/files?orderBy=createdTime%20desc&pageSize=30&fields=files(id,name,size,createdTime,webViewLink)&q=' . rawurlencode($q);
    $res = gdrive_http_json('GET', $url, ['Authorization: Bearer ' . $token], null, $err);
    return is_array($res['files'] ?? null) ? $res['files'] : [];
}

function gdrive_download_file(string $fileId, string $destPath, string &$err = ''): bool {
    if (!preg_match('~^[a-zA-Z0-9_-]{8,128}$~', $fileId)) { $err = 'Invalid Google Drive file ID.'; return false; }
    $token = gdrive_access_token($err);
    if ($token === '') return false;
    $fp = @fopen($destPath, 'wb');
    if (!$fp) { $err = 'Cannot write temporary backup download file.'; return false; }

    $ch = curl_init('https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId) . '?alt=media');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_FILE => $fp,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 300,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token],
    ]);
    $ok = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $cErr = curl_error($ch);
    curl_close($ch);
    fclose($fp);

    if (!$ok || $code >= 400) {
        @unlink($destPath);
        $err = $ok ? ('Google Drive download failed (HTTP ' . $code . ').') : ('Network error: ' . $cErr);
        return false;
    }
    return true;
}

function gdrive_delete_file(string $fileId, string &$err = ''): bool {
    if (!preg_match('~^[a-zA-Z0-9_-]{8,128}$~', $fileId)) { $err = 'Invalid Google Drive file ID.'; return false; }
    $token = gdrive_access_token($err);
    if ($token === '') return false;
    $res = gdrive_http_json('DELETE', 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId), ['Authorization: Bearer ' . $token], null, $err);
    return $res !== null;
}

// ---- Admin Request Handlers & View ----

function handle_backup_oauth_connect(): void {
    if (($_GET['view'] ?? '') !== 'backup' || empty($_GET['gdrive_connect'])) return;
    $cid = gdrive_client_id();
    $sec = gdrive_client_secret();
    if ($cid === '' || $sec === '') {
        $_SESSION['flash'] = 'Save your Google Client ID and Client Secret first.';
        header('Location: /admin?view=backup');
        exit;
    }
    $state = bin2hex(random_bytes(16));
    $_SESSION['gdrive_oauth_state'] = $state;
    $authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => $cid,
        'redirect_uri' => gdrive_redirect_uri(),
        'response_type' => 'code',
        'scope' => 'https://www.googleapis.com/auth/drive.file',
        'access_type' => 'offline',
        'prompt' => 'consent',
        'state' => $state,
    ]);
    header('Location: ' . $authUrl);
    exit;
}

function handle_backup_actions(&$msg, bool $post): void {
    handle_backup_oauth_connect();

    // Handle Google OAuth2 Callback
    if (($_GET['view'] ?? '') === 'backup' && isset($_GET['gdrive_callback'])) {
        if (!empty($_GET['error'])) {
            $msg = 'Google Drive connection cancelled: ' . (string)$_GET['error'];
            return;
        }
        $state = (string)($_GET['state'] ?? '');
        $code = (string)($_GET['code'] ?? '');
        $expected = (string)($_SESSION['gdrive_oauth_state'] ?? '');
        unset($_SESSION['gdrive_oauth_state']);
        if ($expected === '' || !hash_equals($expected, $state) || $code === '') {
            $msg = 'Google OAuth verification failed or expired. Please click Connect Google Account again.';
            return;
        }
        $err = '';
        $tokRes = gdrive_http_json(
            'POST',
            'https://oauth2.googleapis.com/token',
            ['Content-Type: application/x-www-form-urlencoded'],
            http_build_query([
                'code' => $code,
                'client_id' => gdrive_client_id(),
                'client_secret' => gdrive_client_secret(),
                'redirect_uri' => gdrive_redirect_uri(),
                'grant_type' => 'authorization_code',
            ]),
            $err
        );
        if (!$tokRes || empty($tokRes['access_token'])) {
            $msg = $err ?: 'Could not exchange Google authorization code.';
            return;
        }
        set_value('gdrive_access_token', (string)$tokRes['access_token']);
        set_value('gdrive_token_expires', (string)(time() + max(300, (int)($tokRes['expires_in'] ?? 3500))));
        if (!empty($tokRes['refresh_token'])) {
            set_value('gdrive_refresh_token', (string)$tokRes['refresh_token']);
        }
        gdrive_fetch_profile((string)$tokRes['access_token']);
        $folderErr = '';
        gdrive_ensure_folder((string)$tokRes['access_token'], $folderErr);
        audit_log('gdrive_connect', 'backup', null, (string)cfg('gdrive_account_email'));
        $_SESSION['flash'] = 'Google Drive connected successfully' . (cfg('gdrive_account_email') ? ' (' . cfg('gdrive_account_email') . ')' : '') . ' and folder "' . gdrive_folder_name() . '" is ready.';
        header('Location: /admin?view=backup');
        exit;
    }

    if (!$post) return;

    // 1. Download Full Site Backup Locally (.zip)
    if (isset($_POST['backup_local_download'])) {
        $dir = backup_dir();
        $fname = 'averpeak-backup-' . date('Y-m-d_H-i-s') . '.zip';
        $tmpZip = $dir . '/' . $fname;
        $stats = [];
        $err = '';
        if (!backup_zip_create($tmpZip, $stats, $err)) {
            @unlink($tmpZip);
            $msg = $err ?: 'Failed to build backup archive.';
            return;
        }
        audit_log('backup_local_download', 'backup', null, $fname . ' (' . ($stats['files'] ?? 0) . ' files, ' . ($stats['rows'] ?? 0) . ' rows)');
        while (ob_get_level() > 0) @ob_end_clean();
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        header('Content-Length: ' . (string)filesize($tmpZip));
        header('Cache-Control: no-store');
        readfile($tmpZip);
        @unlink($tmpZip);
        exit;
    }

    // 2. Restore Full Site from Uploaded Local ZIP
    if (isset($_POST['backup_local_restore'])) {
        $f = $_FILES['backup_zip'] ?? null;
        if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $msg = 'Upload a valid Averpeak backup .zip file first.';
            return;
        }
        $keepConfig = !empty($_POST['keep_config_php']);
        $dir = backup_dir();
        $tmpZip = $dir . '/restore-' . bin2hex(random_bytes(6)) . '.zip';
        if (!move_uploaded_file($f['tmp_name'], $tmpZip)) {
            $msg = 'Could not read uploaded ZIP archive.';
            return;
        }
        $stats = [];
        $err = '';
        $ok = backup_restore_zip($tmpZip, $keepConfig, $stats, $err);
        @unlink($tmpZip);
        if (!$ok) {
            $msg = $err ?: 'Restore failed.';
            return;
        }
        audit_log('backup_local_restore', 'backup', null, basename((string)($f['name'] ?? 'backup.zip')) . ' (' . ($stats['files'] ?? 0) . ' files, ' . ($stats['rows'] ?? 0) . ' rows)');
        $_SESSION['flash'] = 'Local backup restored cleanly: ' . (int)$stats['files'] . ' files and ' . (int)$stats['tables'] . ' database tables (' . (int)$stats['rows'] . ' rows).';
        header('Location: /admin?view=backup');
        exit;
    }

    // 3. Save Google Drive OAuth Settings
    if (isset($_POST['gdrive_save_config'])) {
        $cid = trim(is_string($_POST['gdrive_client_id'] ?? null) ? $_POST['gdrive_client_id'] : '');
        $sec = trim(is_string($_POST['gdrive_client_secret'] ?? null) ? $_POST['gdrive_client_secret'] : '');
        $fld = trim(is_string($_POST['gdrive_folder_name'] ?? null) ? $_POST['gdrive_folder_name'] : '') ?: 'Averpeak Backups';
        $fld = preg_replace('~[\x00-\x1F\x7F/\\\\]+~', ' ', $fld);
        set_value('gdrive_folder_name', substr(trim($fld), 0, 80) ?: 'Averpeak Backups');
        if ($cid !== '') set_value('gdrive_client_id', $cid);
        if ($sec !== '') set_value('gdrive_client_secret', $sec);
        audit_log('gdrive_config', 'backup', null, 'Folder: ' . gdrive_folder_name());
        $msg = 'Google Drive settings saved.';
        return;
    }

    // 4. Disconnect Google Drive
    if (isset($_POST['gdrive_disconnect'])) {
        foreach (['gdrive_refresh_token', 'gdrive_access_token', 'gdrive_token_expires', 'gdrive_account_email', 'gdrive_account_name', 'gdrive_folder_id'] as $k) {
            q('DELETE FROM settings WHERE k=?', [$k]);
        }
        audit_log('gdrive_disconnect', 'backup', null, 'Disconnected Google account');
        $msg = 'Google Drive account disconnected.';
        return;
    }

    // 5. Create Full Site ZIP & Upload to Google Drive Folder
    if (isset($_POST['backup_gdrive_create'])) {
        $dir = backup_dir();
        $fname = 'averpeak-backup-' . date('Y-m-d_H-i-s') . '.zip';
        $tmpZip = $dir . '/' . $fname;
        $stats = [];
        $err = '';
        if (!backup_zip_create($tmpZip, $stats, $err)) {
            @unlink($tmpZip);
            $msg = $err ?: 'Failed to create backup archive.';
            return;
        }
        $up = gdrive_upload_zip($tmpZip, $fname, $err);
        @unlink($tmpZip);
        if (!$up) {
            $msg = $err ?: 'Google Drive upload failed.';
            return;
        }
        set_value('gdrive_last_backup_at', date('Y-m-d H:i:s'));
        audit_log('backup_gdrive_create', 'backup', null, $fname . ' (' . ($stats['files'] ?? 0) . ' files, ' . ($stats['rows'] ?? 0) . ' rows)');
        $msg = 'Uploaded "' . $fname . '" to Google Drive folder "' . gdrive_folder_name() . '" (' . (int)$stats['files'] . ' files, ' . (int)$stats['rows'] . ' DB rows).';
        return;
    }

    // 6. Restore from Google Drive Backup ZIP
    if (isset($_POST['backup_gdrive_restore'])) {
        $fid = trim(is_string($_POST['drive_file_id'] ?? null) ? $_POST['drive_file_id'] : '');
        $fname = trim(is_string($_POST['drive_file_name'] ?? null) ? $_POST['drive_file_name'] : 'drive-backup.zip');
        $keepConfig = !empty($_POST['keep_config_php']);
        $dir = backup_dir();
        $tmpZip = $dir . '/gdrive-restore-' . bin2hex(random_bytes(6)) . '.zip';
        $err = '';
        if (!gdrive_download_file($fid, $tmpZip, $err)) {
            $msg = $err ?: 'Could not download backup from Google Drive.';
            return;
        }
        $stats = [];
        $ok = backup_restore_zip($tmpZip, $keepConfig, $stats, $err);
        @unlink($tmpZip);
        if (!$ok) {
            $msg = $err ?: 'Restore from Google Drive failed.';
            return;
        }
        audit_log('backup_gdrive_restore', 'backup', null, $fname . ' (' . ($stats['files'] ?? 0) . ' files, ' . ($stats['rows'] ?? 0) . ' rows)');
        $_SESSION['flash'] = 'Restored "' . $fname . '" from Google Drive: ' . (int)$stats['files'] . ' files and ' . (int)$stats['tables'] . ' database tables (' . (int)$stats['rows'] . ' rows).';
        header('Location: /admin?view=backup');
        exit;
    }

    // 7. Delete a Google Drive Backup ZIP
    if (isset($_POST['backup_gdrive_delete'])) {
        $fid = trim(is_string($_POST['drive_file_id'] ?? null) ? $_POST['drive_file_id'] : '');
        $fname = trim(is_string($_POST['drive_file_name'] ?? null) ? $_POST['drive_file_name'] : '');
        $err = '';
        if (gdrive_delete_file($fid, $err)) {
            audit_log('backup_gdrive_delete', 'backup', null, $fname ?: $fid);
            $msg = 'Removed "' . ($fname ?: $fid) . '" from Google Drive.';
        } else {
            $msg = $err ?: 'Failed to delete file from Google Drive.';
        }
    }
}

function render_backup_view(string $token): void {
    $drv = strtoupper(backup_db_driver());
    $tables = backup_db_table_names();
    $zipMode = class_exists('ZipArchive') ? 'ZipArchive (Native)' : 'Pure-PHP Deflate ZIP';
    $gdConnected = gdrive_is_connected();
    $gdEmail = trim((string)cfg('gdrive_account_email'));
    $gdName = trim((string)cfg('gdrive_account_name'));
    $gdFolderName = gdrive_folder_name();
    $gdFolderId = trim((string)cfg('gdrive_folder_id'));
    $gdCid = gdrive_client_id();
    $gdHasSecret = gdrive_client_secret() !== '';
    $gdRedirect = gdrive_redirect_uri();
    $gdLast = trim((string)cfg('gdrive_last_backup_at'));

    $driveFiles = [];
    $driveErr = '';
    if ($gdConnected) {
        $driveFiles = gdrive_list_backups($driveErr);
    }

    echo '<div class="backup-summary">'
        . '<div class="backup-stat"><small>Database engine</small><strong>' . h($drv) . ' (' . count($tables) . ' tables)</strong></div>'
        . '<div class="backup-stat"><small>ZIP engine</small><strong>' . h($zipMode) . '</strong></div>'
        . '<div class="backup-stat"><small>Google Drive</small><strong>' . ($gdConnected ? h($gdEmail ?: 'Connected') : 'Not connected') . '</strong></div>'
        . '<div class="backup-stat"><small>Last Drive backup</small><strong>' . ($gdLast ? h($gdLast) : 'None yet') . '</strong></div>'
        . '</div>';

    echo '<div class="sec-grid">';

    // Left Card: Local Backup & Restore
    echo '<section id="local-backup"><div class="sec-head"><h2>Local Backup &amp; Restore</h2><span class="sec-pill is-on">ZIP Archive</span></div>'
        . '<p class="gemini-note">Exports the complete website (all PHP/HTML/CSS/JS files, uploaded media, case studies, blog images, and full database dump) into a single dated <code>.zip</code> file.</p>'
        . '<div class="backup-subcard"><h3>1. Export Full Site (.zip)</h3>'
        . '<p class="gemini-note" style="margin-bottom:.75rem">Generates <code>averpeak-backup-YYYY-MM-DD_HH-ii-ss.zip</code> and downloads it straight to your device.</p>'
        . '<form method="post" action="/admin?view=backup#local-backup">' . $token
        . '<button class="btn" name="backup_local_download">Download Full Site Backup (.zip)</button></form></div>'
        . '<div class="backup-subcard"><h3>2. Import &amp; Restore from Local (.zip)</h3>'
        . '<p class="gemini-note" style="margin-bottom:.75rem">Upload a full backup <code>.zip</code> previously downloaded from Averpeak or Google Drive to restore website files and database tables.</p>'
        . '<form method="post" action="/admin?view=backup#local-backup" enctype="multipart/form-data" onsubmit="return confirm(\'Restore files and database from this ZIP? Current pages, posts, case studies, and settings will be replaced.\')">' . $token
        . '<label>Backup archive (.zip)<input type="file" name="backup_zip" accept=".zip,application/zip" required></label>'
        . '<label class="check"><input type="checkbox" name="keep_config_php" value="1" checked> Keep this server\'s current database credentials (<code>blog/data/config.php</code>)</label>'
        . '<button class="btn btn-ghost" name="backup_local_restore">Import &amp; Restore ZIP</button></form></div>'
        . '</section>';

    // Right Card: Google Drive Backup & Restore
    echo '<section id="gdrive-backup"><div class="sec-head"><h2>Google Drive Backup &amp; Restore</h2>'
        . '<span class="sec-pill' . ($gdConnected ? ' is-on' : '') . '">' . ($gdConnected ? 'Connected' : 'Not connected') . '</span></div>';

    if ($gdConnected) {
        $folderUrl = $gdFolderId !== '' ? 'https://drive.google.com/drive/folders/' . rawurlencode($gdFolderId) : '';
        echo '<div class="sec-user-row" style="margin-bottom:1rem"><div>'
            . '<strong>' . h($gdName ?: 'Google Account') . '</strong>'
            . '<small>' . h($gdEmail ?: 'Connected') . ' · Folder: <strong>' . h($gdFolderName) . '</strong>' . ($folderUrl ? ' · <a href="' . h($folderUrl) . '" target="_blank" rel="noopener">Open in Drive ↗</a>' : '') . '</small>'
            . '</div><form method="post" action="/admin?view=backup#gdrive-backup" style="margin:0" onsubmit="return confirm(\'Disconnect Google Drive? Existing backups in your Drive stay safe.\')">' . $token
            . '<button class="danger" name="gdrive_disconnect">Disconnect</button></form></div>';

        echo '<div class="backup-subcard"><h3>1. Create Dated Backup in Google Drive</h3>'
            . '<p class="gemini-note" style="margin-bottom:.75rem">Ensures the <strong>' . h($gdFolderName) . '</strong> folder exists in your Drive and uploads a dated full-site archive (<code>averpeak-backup-' . date('Y-m-d_H-i-s') . '.zip</code>).</p>'
            . '<form method="post" action="/admin?view=backup#gdrive-backup">' . $token
            . '<button class="btn" name="backup_gdrive_create">Backup Full Site to Google Drive Now</button></form></div>';

        echo '<div class="backup-subcard"><h3>2. Restore from Google Drive</h3>';
        if ($driveErr !== '') {
            echo '<p class="alert">' . h($driveErr) . '</p>';
        } elseif (!$driveFiles) {
            echo '<p class="gemini-note" style="margin:0">No backup ZIP files in <strong>' . h($gdFolderName) . '</strong> yet. Click <em>Backup Full Site to Google Drive Now</em> above to upload your first one.</p>';
        } else {
            echo '<div class="scroll"><table><thead><tr><th>Backup File</th><th>Size</th><th>Created</th><th>Actions</th></tr></thead><tbody>';
            foreach ($driveFiles as $df) {
                $dfId = (string)($df['id'] ?? '');
                $dfName = (string)($df['name'] ?? 'backup.zip');
                $dfSize = backup_human_bytes((int)($df['size'] ?? 0));
                $dfDate = !empty($df['createdTime']) ? date('M j, Y · g:i A', strtotime((string)$df['createdTime'])) : '—';
                echo '<tr><td><strong>' . h($dfName) . '</strong></td><td>' . h($dfSize) . '</td><td class="tbl-date">' . h($dfDate) . '</td>'
                    . '<td><div class="row-actions">'
                    . '<form method="post" action="/admin?view=backup#gdrive-backup" style="margin:0" onsubmit="return confirm(\'Restore full website files and database from ' . h($dfName) . '?\')">' . $token
                    . '<input type="hidden" name="drive_file_id" value="' . h($dfId) . '"><input type="hidden" name="drive_file_name" value="' . h($dfName) . '"><input type="hidden" name="keep_config_php" value="1">'
                    . '<button class="btn btn-sm" name="backup_gdrive_restore">Restore</button></form>'
                    . '<form method="post" action="/admin?view=backup#gdrive-backup" style="margin:0" onsubmit="return confirm(\'Delete ' . h($dfName) . ' from Google Drive?\')">' . $token
                    . '<input type="hidden" name="drive_file_id" value="' . h($dfId) . '"><input type="hidden" name="drive_file_name" value="' . h($dfName) . '">'
                    . '<button class="danger" name="backup_gdrive_delete">Delete</button></form>'
                    . '</div></td></tr>';
            }
            echo '</tbody></table></div>';
        }
        echo '</div>';
    } else {
        echo '<p class="gemini-note">Connect your Google account to automatically create an <strong>' . h($gdFolderName) . '</strong> folder in Google Drive, upload dated full-site ZIP backups, and restore directly from Drive.</p>';
    }

    echo '<details' . ($gdConnected ? '' : ' open') . '><summary>' . ($gdConnected ? 'Google Drive OAuth Settings' : 'Setup &amp; Connect Google Account') . '</summary>'
        . '<p class="gemini-note" style="margin:.6rem 0">In Google Cloud Console → <em>APIs &amp; Services → Credentials → OAuth 2.0 Client ID (Web application)</em>, enable the <strong>Google Drive API</strong> and add this Authorized Redirect URI:</p>'
        . '<div class="sec-invite-url"><input type="text" readonly value="' . h($gdRedirect) . '" onclick="this.select()"><button type="button" class="btn btn-sm btn-ghost" onclick="navigator.clipboard&&navigator.clipboard.writeText(' . h(json_encode($gdRedirect)) . ').then(()=>{this.textContent=\'Copied!\'})">Copy URI</button></div>'
        . '<form method="post" action="/admin?view=backup#gdrive-backup">' . $token
        . '<label>Drive Backup Folder Name<input type="text" name="gdrive_folder_name" value="' . h($gdFolderName) . '" maxlength="80" required></label>'
        . '<div class="grid-2col">'
        . '<label>Google Client ID<input type="text" name="gdrive_client_id" value="' . h($gdCid) . '" placeholder="123456789-abc.apps.googleusercontent.com"></label>'
        . '<label>Google Client Secret<input type="password" name="gdrive_client_secret" placeholder="' . ($gdHasSecret ? '•••••••• (leave blank to keep)' : 'GOCSPX-...') . '" autocomplete="off"></label>'
        . '</div><div class="head-actions">'
        . '<button class="btn btn-ghost" name="gdrive_save_config">Save Google Settings</button>'
        . ($gdCid !== '' && $gdHasSecret ? '<a class="btn" href="/admin?view=backup&amp;gdrive_connect=1">' . ($gdConnected ? 'Reconnect Google Account' : 'Connect Google Account ↗') . '</a>' : '')
        . '</div></form></details>';

    echo '</section></div>';
}
