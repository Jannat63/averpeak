<?php
require __DIR__ . '/lib.php';
header('Content-Type: application/rss+xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?><rss version="2.0"><channel><title>Averpeak Blog</title><link>' . SITE . '/blog/</link><description>SEO and digital marketing articles</description>';
foreach (array_slice(live(), 0, 20) as $p) if (!$p['noindex']) echo '<item><title>' . h($p['title']) . '</title><link>' . SITE . '/blog/' . $p['slug'] . '</link><guid>' . SITE . '/blog/' . $p['slug'] . '</guid><pubDate>' . date('r', strtotime($p['published_at'])) . '</pubDate><description>' . h($p['excerpt']) . '</description></item>';
echo '</channel></rss>';
