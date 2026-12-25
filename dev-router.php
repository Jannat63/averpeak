<?php
// Local testing only: does the job of the .htaccess files for PHP's built-in server.
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$u = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
$notFound = function () { $_GET['slug'] = '__not-found__'; require __DIR__ . '/page.php'; return true; };
if (preg_match('~^/blog/data|/\.|\\\\~i', $u)) return $notFound();
if ($u === '/sitemap.xml') { require __DIR__ . '/sitemap.php'; return true; }
if ($u === '/llms.txt') { require __DIR__ . '/llms.php'; return true; }
if ($u === '/case-studies') { header('Location: /case-studies/', true, 301); return true; }
if (preg_match('~^/case-studies/([a-z0-9-]+)/$~', $u, $m)) { header('Location: /case-studies/' . $m[1], true, 301); return true; }
if ($u === '/case-studies/') { require __DIR__ . '/case-studies/index.php'; return true; }
if (preg_match('~^/case-studies/([a-z0-9-]+)$~', $u, $m)) { $_GET['slug'] = $m[1]; require __DIR__ . '/case-studies/index.php'; return true; }
if ($u === '/blog' || preg_match('~^/blog/([a-z0-9-]+)/$~', $u, $m)) { header('Location: ' . ($u === '/blog' ? '/blog/' : '/blog/' . $m[1]), true, 301); return true; }
if ($u === '/blog/sitemap.xml') { require __DIR__ . '/blog/sitemap.php'; return true; }
if (preg_match('~^/about/([a-z0-9-]+)/?$~', $u, $m)) { $_GET['slug'] = $m[1]; require __DIR__ . '/blog/author.php'; return true; }
if ($u === '/blog/author') { require __DIR__ . '/blog/author.php'; return true; }
if ($u === '/admin' || $u === '/admin/') { require __DIR__ . '/blog/admin.php'; return true; }
if ($u === '/blog/feed.xml') { require __DIR__ . '/blog/feed.php'; return true; }
if (preg_match('~^/blog/([a-z0-9-]+)$~', $u, $m)) { $_GET['slug'] = $m[1]; require __DIR__ . '/blog/index.php'; return true; }
if ($u === '/') { require __DIR__ . '/index.php'; return true; }
if (preg_match('~^/([a-z0-9-]+)/?$~', $u, $m) && !file_exists(__DIR__ . $u)) { $_GET['slug'] = $m[1]; require __DIR__ . '/page.php'; return true; }
if ($u === '/404.html') return $notFound();
if ($u === '/blog/' || file_exists(__DIR__ . $u)) return false;
return $notFound();
