<?php
// Run against a backed-up 3.3b installation. DDL may commit automatically.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
require_once $root.'/include/lanai/php_compat.php';
require_once $root.'/include/adodb/adodb.inc.php';
require_once __DIR__.'/upgrade_34.php';

if (realpath($_SERVER['SCRIPT_FILENAME']) !== __FILE__) return;

try {
    require $root.'/config.inc.php';
    foreach (['dbtype','dbhost','dbuser','dbpw','dbname','tablepre'] as $name) {
        if (!isset($$name) || !is_string($$name)) throw new RuntimeException("Missing database setting $name.");
    }
    $db = ADONewConnection(lanai_normalize_dbtype($dbtype));
    if (!$db || !$db->NConnect($dbhost, $dbuser, $dbpw, $dbname)) throw new RuntimeException('Database unavailable.');
    lanai_upgrade_34($db, $tablepre);
    echo "LanaiCMS 3.4b database upgrade complete. Verify the site and install the current rewrite rules.\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Upgrade stopped. '.$error->getMessage().PHP_EOL);
    exit(1);
}
