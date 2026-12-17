<?php
require __DIR__ . '/blog/lib.php';
header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
echo discovery_sitemap_xml(false);
