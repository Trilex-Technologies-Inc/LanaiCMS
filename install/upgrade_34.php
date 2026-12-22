<?php
require_once dirname(__DIR__).'/include/lanai/metadata.php';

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
    LanaiMetadata::upgrade($db, $tablepre);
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
