<?php
require __DIR__ . '/blog/lib.php';
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-cache, must-revalidate');
echo discovery_llms_txt();
