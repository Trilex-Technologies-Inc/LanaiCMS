<?php
if (!defined('LANAI_SEO_OUTPUT')) exit;
ob_start();
require dirname(__DIR__, 2).'/setconfig.inc.php';
ob_end_clean();
require_once __DIR__.'/metadata.php';
$site = LanaiMetadata::decode($obMeta->mtaSeo ?? null);
if (LANAI_SEO_OUTPUT === 'robots') {
    header('Content-Type: text/plain; charset=UTF-8');
    echo LanaiMetadata::robots($cfg, $site, file_get_contents(__DIR__.'/../../robots.txt'));
} else {
    header('Content-Type: application/xml; charset=UTF-8');
    echo LanaiMetadata::xml(LanaiMetadata::locations($db, $cfg, $site, property_exists($obMeta, 'mtaSeo')));
}
