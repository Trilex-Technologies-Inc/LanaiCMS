<?php
// Run against a backed-up 3.3b installation. DDL may commit automatically.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
require_once $root.'/include/lanai/php_compat.php';
require_once $root.'/include/adodb/adodb.inc.php';
require_once $root.'/modules/seo/module.php';

function lanai_upgrade_34($db, string $tablepre): void
{
    if (!preg_match('/^[A-Za-z0-9_]*$/D', $tablepre)) throw new RuntimeException('Invalid table prefix.');
    $tables = $db->MetaTables('TABLES');
    foreach (['user','content','meta','role','media','analytics_event','privacy_settings','user_mfa'] as $suffix) {
        if (!is_array($tables) || !in_array($tablepre.$suffix, $tables, true)) {
            throw new RuntimeException("Missing {$tablepre}{$suffix}. Check the prefix and run the 3.3b upgrade first for older sites.");
        }
    }
    $table = $tablepre.'meta';
    $db->SetFetchMode(ADODB_FETCH_ASSOC);
    $row = $db->GetRow("SELECT * FROM $table WHERE mtaId=1");
    if (!$row) throw new RuntimeException('Missing site metadata row 1. Restore it before upgrading.');
    $raw = array_change_key_case($row)['mtaseo'] ?? null;
    $settings = $raw === null || $raw === '' ? new stdClass() : json_decode($raw, false, 512, JSON_THROW_ON_ERROR);
    if (!is_object($settings)) throw new RuntimeException('Expected an SEO settings object. Existing settings were left unchanged.');
    LanaiSeo::upgrade($db, $tablepre);
    $columns = $db->MetaColumns($tablepre.'seo_routes');
    if (!$columns || array_diff(['slug','conid','primaryid'], array_keys(array_change_key_case($columns)))) {
        throw new RuntimeException('Unexpected SEO routes schema. Review the existing table before enabling routes.');
    }
    if (($settings->routes ?? null) !== true) {
        $settings->routes = true;
        $json = json_encode($settings, JSON_THROW_ON_ERROR);
        if (!$db->Execute("UPDATE $table SET mtaSeo=? WHERE mtaId=1 AND mtaSeo <=> ?", [$json,$raw])
            || $db->Affected_Rows() !== 1) {
            throw new RuntimeException('Could not update SEO settings. Check for concurrent changes and retry.');
        }
    }
}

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
