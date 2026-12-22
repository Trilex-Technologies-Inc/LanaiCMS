<?php
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/install/upgrade_3.3b_to_3.4b.php';
if (!getenv('LANAI_TEST_DB') || !getenv('LANAI_TEST_USER')) {
    fwrite(STDERR, "Set LANAI_TEST_DB and LANAI_TEST_USER for a disposable local database.\n");
    exit(2);
}
$db = ADONewConnection('mysqli');
if (!$db->Connect('localhost', getenv('LANAI_TEST_USER'), getenv('LANAI_TEST_PASSWORD') ?: '', getenv('LANAI_TEST_DB'))) {
    throw new RuntimeException('Test connection failed.');
}
$t = 'upgrade_'.bin2hex(random_bytes(8)).'_';
$tables = ['user','content','meta','role','media','analytics_event','privacy_settings','user_mfa'];
try {
    foreach ($tables as $name) {
        $key = $name === 'meta' ? 'mtaId' : 'id';
        if (!$db->Execute("CREATE TABLE $t$name ($key INT PRIMARY KEY)")) throw new RuntimeException('Fixture failed.');
    }
    $db->Execute("INSERT INTO {$t}meta VALUES (1)");
    $db->Execute("INSERT INTO {$t}content VALUES (7)");
    require_once dirname(__DIR__).'/administrator/access.php';
    require_once dirname(__DIR__).'/include/lanai/class.system.php';
    define('LANAI_ADMIN_REQUEST', true);
    $route = lanai_admin_route(dirname(__DIR__), 'setting', 'upgrade');
    $sys_lanai = new Systems();
    $isFullAdmin = true;
    $cfg = ['tablepre' => $t];
    $_SESSION = [];
    $render = function ($method, $post) use ($db, $cfg, $route, $sys_lanai, $isFullAdmin) {
        $_SERVER['REQUEST_METHOD'] = $method;
        $_POST = $post;
        ob_start();
        include $route['file'];
        return ob_get_clean();
    };
    $form = $render('GET', []);
    if (!preg_match('/name="csrf_token" value="([^"]+)"/', $form, $match)) throw new RuntimeException('Missing token.');
    $post = ['csrf_token' => $match[1], 'backup' => 'confirmed'];
    foreach ([['csrf_token' => $match[1]], ['backup' => 'confirmed', 'csrf_token' => 'wrong']] as $bad) {
        if (!str_contains($render('POST', $bad), 'Request rejected')) throw new RuntimeException('Invalid request accepted.');
    }
    if (in_array($t.'seo_routes', $db->MetaTables('TABLES'), true)) throw new RuntimeException('Premature upgrade.');
    if (!str_contains($render('POST', $post), 'upgrade complete')) throw new RuntimeException('Browser upgrade failed.');
    if (!str_contains($render('POST', $post), 'Request rejected')) throw new RuntimeException('Token reused.');
    if ($db->GetOne("SELECT mtaSeo FROM {$t}meta") !== '{"routes":true}') throw new RuntimeException('Missing route flag.');
    $db->Execute("UPDATE {$t}meta SET mtaSeo=?, mtaSeoHistory=?", ['{"title":"Keep","index":false}', '[{}]']);
    $db->Execute("UPDATE {$t}content SET conSeo=?", ['{"title":"Page"}']);
    $db->Execute("INSERT INTO {$t}seo_routes VALUES ('sample',7,7)");
    lanai_upgrade_34($db, $t);
    lanai_upgrade_34($db, $t);
    if (json_decode($db->GetOne("SELECT mtaSeo FROM {$t}meta"), true) !== ['title'=>'Keep','index'=>false,'routes'=>true]
        || $db->GetOne("SELECT mtaSeoHistory FROM {$t}meta") !== '[{}]'
        || $db->GetOne("SELECT conSeo FROM {$t}content WHERE id=7") !== '{"title":"Page"}'
        || $db->GetOne("SELECT slug FROM {$t}seo_routes WHERE primaryId=7") !== 'sample') {
        throw new RuntimeException('Upgrade changed existing values.');
    }
    $db->Execute("UPDATE {$t}meta SET mtaSeo='invalid'");
    try {
        lanai_upgrade_34($db, $t);
        throw new RuntimeException('Accepted invalid JSON.');
    } catch (JsonException $expected) {
        if ($db->GetOne("SELECT mtaSeo FROM {$t}meta") !== 'invalid') throw new RuntimeException('Invalid JSON overwritten.');
    }
    echo "3.4b upgrade checks passed.\n";
} finally {
    foreach (array_merge($tables, ['seo_routes']) as $name) $db->Execute("DROP TABLE IF EXISTS $t$name");
}
