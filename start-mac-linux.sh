#!/bin/sh
cd "$(dirname "$0")" && echo "Open http://localhost:8080/blog/admin.php" && php -S localhost:8080 dev-router.php
