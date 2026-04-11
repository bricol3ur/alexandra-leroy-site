<?php
define('ROOT', __DIR__);
define('CORE', ROOT . '/cms-core');
define('MODULES', ROOT . '/modules');
define('THEMES', ROOT . '/themes');

require_once ROOT . '/config/db.php';
require_once CORE . '/router.php';