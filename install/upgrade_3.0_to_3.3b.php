<?php
$upgradeWeb = PHP_SAPI !== 'cli';
$siteRoot = dirname(__DIR__);
require_once $siteRoot . DIRECTORY_SEPARATOR . 'include' . DIRECTORY_SEPARATOR . 'lanai' . DIRECTORY_SEPARATOR . 'class.mfa.php';
require_once $siteRoot . DIRECTORY_SEPARATOR . 'modules' . DIRECTORY_SEPARATOR . 'privacy' . DIRECTORY_SEPARATOR . 'module.php';

if ($upgradeWeb) {
    $https = isset($_SERVER['HTTPS']) && is_string($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== '' && strtolower($_SERVER['HTTPS']) !== 'off';
    if (!$https) {
        http_response_code(400);
        exit('Use HTTPS to open the browser upgrade page.');
    }
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', array('GET', 'POST'), true)) {
        header('Allow: GET, POST');
        http_response_code(405);
        exit('Method not allowed.');
    }
    chdir($siteRoot);
    if (session_id() === '') {
        session_start();
    }
    $configFile = $siteRoot . DIRECTORY_SEPARATOR . 'config.inc.php';
    if (!is_file($configFile)) {
        http_response_code(500);
        exit('config.inc.php was not found in the site root.');
    }
    require_once $configFile;
    require_once $siteRoot . DIRECTORY_SEPARATOR . 'include' . DIRECTORY_SEPARATOR . 'lanai' . DIRECTORY_SEPARATOR . 'php_compat.php';
    require_once $siteRoot . DIRECTORY_SEPARATOR . 'include' . DIRECTORY_SEPARATOR . 'adodb' . DIRECTORY_SEPARATOR . 'adodb.inc.php';
    require_once $siteRoot . DIRECTORY_SEPARATOR . 'include' . DIRECTORY_SEPARATOR . 'lanai' . DIRECTORY_SEPARATOR . 'class.system.php';
    require_once $siteRoot . DIRECTORY_SEPARATOR . 'administrator' . DIRECTORY_SEPARATOR . 'access.php';
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex, nofollow');

    foreach (array('dbtype', 'dbhost', 'dbuser', 'dbpw', 'dbname', 'tablepre') as $configKey) {
        if (!isset($$configKey) || !is_string($$configKey)) {
            http_response_code(500);
            exit('A required database setting is missing from config.inc.php.');
        }
    }
    if (!preg_match('/^[A-Za-z0-9_]*$/D', $tablepre)) {
        http_response_code(500);
        exit('The configured table prefix is invalid.');
    }
    $db = ADONewConnection(lanai_normalize_dbtype($dbtype));
    if (!$db || !$db->NConnect($dbhost, $dbuser, $dbpw, $dbname)) {
        http_response_code(500);
        exit('Could not connect to the configured database.');
    }
    $sys_lanai = new Systems();

    $upgradeCsrf = $sys_lanai->getCsrfToken('upgrade_3_0_to_3_3b');
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postedToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
        if (!$sys_lanai->validateCsrfToken('upgrade_3_0_to_3_3b', $postedToken)) {
            http_response_code(403);
            exit('Invalid upgrade request. Reload this page and try again.');
        }
        if (($_POST['confirm'] ?? '') !== 'yes' || ($_POST['confirmation'] ?? '') !== 'UPGRADE') {
            http_response_code(400);
            exit('Check the backup confirmation and type UPGRADE to continue.');
        }
        $attemptsAllowed = upgradeWebLoginAttempts($siteRoot, 'check');
        if ($attemptsAllowed === null) {
            http_response_code(503);
            exit('Upgrade authentication is temporarily unavailable. Contact the site administrator.');
        }
        if (!$attemptsAllowed) {
            http_response_code(429);
            exit('Too many failed upgrade attempts. Wait 15 minutes and try again.');
        }
        $username = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $upgradeUser = $username !== '' && $password !== ''
            ? $db->Execute(
                'SELECT * FROM `' . $tablepre . 'user` WHERE userLogin=' . $db->qstr($username) .
                    " AND userActive='y' LIMIT 1"
            )
            : false;
        if (!$upgradeUser || $upgradeUser->EOF || !lanai_admin_allowed($upgradeUser->fields)
            || !$sys_lanai->verifyPassword($password, $upgradeUser->fields['userPassword'])) {
            if (upgradeWebLoginAttempts($siteRoot, 'failure') === null) {
                http_response_code(503);
                exit('Upgrade authentication is temporarily unavailable. Contact the site administrator.');
            }
            http_response_code(403);
            exit('Administrator credentials were not accepted.');
        }
        $databaseTables = $db->MetaTables('TABLES');
        if (!is_array($databaseTables)) {
            http_response_code(503);
            exit('Could not verify administrator multi-factor authentication.');
        }
        if (in_array(strtolower($tablepre . 'user_mfa'), array_map('strtolower', $databaseTables), true)) {
            $cfg = isset($cfg) && is_array($cfg) ? $cfg : array();
            $cfg['tablepre'] = $tablepre;
            $mfa = lanai_mfa_service();
            $mfaState = $mfa->state((int) $upgradeUser->fields['userId']);
            if ($mfaState && !empty($mfaState['mfaEnabled'])) {
                $mfaCode = isset($_POST['mfa_code']) && is_string($_POST['mfa_code']) ? trim($_POST['mfa_code']) : '';
                if (!$mfa->ready() || !$mfa->verify((int) $upgradeUser->fields['userId'], $mfaCode)) {
                    if (upgradeWebLoginAttempts($siteRoot, 'failure') === null) {
                        http_response_code(503);
                        exit('Upgrade authentication is temporarily unavailable. Contact the site administrator.');
                    }
                    http_response_code(403);
                    exit('Administrator credentials were not accepted.');
                }
            }
        }
        if (upgradeWebLoginAttempts($siteRoot, 'success') === null) {
            http_response_code(503);
            exit('Upgrade authentication is temporarily unavailable. Contact the site administrator.');
        }
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>LanaiCMS database upgrade</title><body><main><h1>LanaiCMS database upgrade</h1><ul>';
    } else {
        $csrf = htmlspecialchars($upgradeCsrf, ENT_QUOTES, 'UTF-8');
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>LanaiCMS database upgrade</title><body><main><h1>LanaiCMS 3.0 to 3.3b database upgrade</h1>';
        echo '<p>This tool changes the configured database. Back up your database and files first, and test on a staging copy if possible.</p>';
        echo '<p>It adds missing 3.3b tables and columns, widens legacy user fields, registers new modules and roles, and assigns legacy staff/member accounts to default roles. It does not delete old tables or migrate retired News/log data.</p>';
        echo '<form method="post"><input type="hidden" name="csrf_token" value="' . $csrf . '"><p><label>Administrator username: <input name="username" autocomplete="username" required></label></p><p><label>Administrator password: <input type="password" name="password" autocomplete="current-password" required></label></p><p><label>Authenticator code, if enabled: <input name="mfa_code" inputmode="numeric" autocomplete="one-time-code"></label></p><p><label><input type="checkbox" name="confirm" value="yes" required> I have a verified backup and authorize this database change.</label></p><p><label>Type UPGRADE to proceed: <input name="confirmation" required autocomplete="off"></label></p><button type="submit">Run upgrade</button></form></main></body></html>';
        exit;
    }
}

function upgradeFail($message)
{
    global $upgradeWeb;
    if ($upgradeWeb) {
        http_response_code(500);
        echo '<li><strong>FAILED:</strong> ' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</li></ul><p>Stop here and resolve the error before retrying. Existing changes may already have been applied; the upgrade can be rerun after the problem is fixed.</p></main></body></html>';
    } else {
        fwrite(STDERR, "[FAIL] " . $message . PHP_EOL);
    }
    exit(1);
}

function upgradeWebLoginAttempts($siteRoot, $action)
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!is_string($ip) || $ip === '' || !function_exists('sys_get_temp_dir')) {
        return null;
    }
    $path = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR .
        'lanai-upgrade-attempts-' . hash('sha256', $siteRoot . '|' . $ip) . '.json';
    $handle = @fopen($path, 'c+');
    if ($handle === false) {
        return null;
    }
    if (!flock($handle, LOCK_EX)) {
        fclose($handle);
        return null;
    }

    $contents = stream_get_contents($handle);
    $attempts = $contents === '' ? array() : json_decode($contents, true);
    if (!is_array($attempts)) {
        flock($handle, LOCK_UN);
        fclose($handle);
        return null;
    }
    $now = time();
    $cutoff = $now - 900;
    $attempts = array_values(array_filter($attempts, static function ($timestamp) use ($cutoff, $now) {
        return is_int($timestamp) && $timestamp > $cutoff && $timestamp <= $now;
    }));
    if ($action === 'failure') {
        $attempts[] = $now;
    } elseif ($action === 'success') {
        $attempts = array();
    }
    $written = ftruncate($handle, 0) && rewind($handle)
        && fwrite($handle, json_encode($attempts)) !== false && fflush($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    if (!$written) {
        return null;
    }
    return count($attempts) < 5;
}

function upgradeExecute($db, $description, $sql)
{
    global $upgradeWeb;
    if ($db->Execute($sql) === false) {
        throw new RuntimeException($description . ': ' . $db->ErrorMsg());
    }
    if ($upgradeWeb) {
        echo '<li>[OK] ' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '</li>';
    } else {
        echo "[OK] " . $description . PHP_EOL;
    }
}

function upgradeSkip($message)
{
    global $upgradeWeb;
    if ($upgradeWeb) {
        echo '<li>[SKIP] ' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</li>';
    } else {
        echo "[SKIP] " . $message . PHP_EOL;
    }
}

function upgradeQuotedTable($prefix, $name)
{
    return '`' . $prefix . $name . '`';
}

function upgradeEnsureColumn($db, $prefix, $table, $column, $definition)
{
    $tableName = $prefix . $table;
    $columns = $db->MetaColumns($tableName);
    if (!is_array($columns)) {
        throw new RuntimeException('Could not inspect table ' . $tableName . '.');
    }
    $names = array_map('strtolower', array_keys($columns));
    if (in_array(strtolower($column), $names, true)) {
        upgradeSkip($tableName . '.' . $column . ' already exists');
        return;
    }
    upgradeExecute(
        $db,
        'Add ' . $tableName . '.' . $column,
        'ALTER TABLE ' . upgradeQuotedTable($prefix, $table) .
            ' ADD COLUMN `' . $column . '` ' . $definition
    );
}

function upgradeWidenVarchar($db, $prefix, $table, $column, $length)
{
    $tableName = $prefix . $table;
    $result = $db->Execute(
        'SHOW COLUMNS FROM ' . upgradeQuotedTable($prefix, $table) .
            ' LIKE ' . $db->qstr($column)
    );
    if ($result === false || $result->EOF) {
        throw new RuntimeException('Could not inspect ' . $tableName . '.' . $column . '.');
    }
    $field = array_change_key_case($result->fields, CASE_LOWER);
    if (!isset($field['type']) || !preg_match('/^varchar\((\d+)\)$/i', $field['type'], $matches)) {
        throw new RuntimeException('Expected ' . $tableName . '.' . $column . ' to be a VARCHAR column.');
    }
    if ((int) $matches[1] >= $length) {
        upgradeSkip($tableName . '.' . $column . ' is already wide enough');
        return;
    }
    upgradeExecute(
        $db,
        'Widen ' . $tableName . '.' . $column,
        'ALTER TABLE ' . upgradeQuotedTable($prefix, $table) .
            ' MODIFY COLUMN `' . $column . '` VARCHAR(' . (int) $length . ') DEFAULT NULL'
    );
}

function upgradeEnsureModule($db, $prefix, $name)
{
    $moduleTable = upgradeQuotedTable($prefix, 'module');
    $privilegeTable = upgradeQuotedTable($prefix, 'privilege');
    $moduleName = $db->qstr($name);
    $result = $db->Execute('SELECT modId FROM ' . $moduleTable . ' WHERE modName=' . $moduleName . ' LIMIT 1');
    if ($result === false) {
        throw new RuntimeException('Could not inspect registered modules: ' . $db->ErrorMsg());
    }
    if ($result->EOF) {
        upgradeExecute(
            $db,
            'Register module ' . $name,
            'INSERT INTO ' . $moduleTable .
                ' (modTitle, modName, modActive, modOrder, modSetting) VALUES (' .
                $moduleName . ', ' . $moduleName . ", 'y', 2, 'y')"
        );
    } else {
        upgradeSkip('Module ' . $name . ' is already registered');
    }

    $result = $db->Execute('SELECT modId FROM ' . $moduleTable . ' WHERE modName=' . $moduleName . ' LIMIT 1');
    if ($result === false || $result->EOF) {
        throw new RuntimeException('Could not find registered module ' . $name . '.');
    }
    $moduleId = (int) $result->fields['modId'];
    $privilege = $db->Execute(
        'SELECT modId FROM ' . $privilegeTable .
        " WHERE modId=" . $moduleId . " AND userPrivilege='a' LIMIT 1"
    );
    if ($privilege === false) {
        throw new RuntimeException('Could not inspect administrator access for ' . $name . ': ' . $db->ErrorMsg());
    }
    if ($privilege->EOF) {
        upgradeExecute(
            $db,
            'Grant administrator access to ' . $name,
            'INSERT INTO ' . $privilegeTable .
                " (modAccess, modId, userPrivilege) VALUES ('y', " . $moduleId . ", 'a')"
        );
    } else {
        upgradeSkip('Administrator access for ' . $name . ' is already registered');
    }
}

if (!$upgradeWeb) {
    $configFile = $siteRoot . DIRECTORY_SEPARATOR . 'config.inc.php';
    if (!is_file($configFile)) {
        upgradeFail('config.inc.php was not found in the site root.');
    }
    require_once $configFile;
    require_once $siteRoot . DIRECTORY_SEPARATOR . 'include' . DIRECTORY_SEPARATOR . 'lanai' . DIRECTORY_SEPARATOR . 'php_compat.php';
    require_once $siteRoot . DIRECTORY_SEPARATOR . 'include' . DIRECTORY_SEPARATOR . 'adodb' . DIRECTORY_SEPARATOR . 'adodb.inc.php';
    foreach (array('dbtype', 'dbhost', 'dbuser', 'dbpw', 'dbname', 'tablepre') as $configKey) {
        if (!isset($$configKey) || !is_string($$configKey)) {
            upgradeFail('The database setting ' . $configKey . ' is missing from config.inc.php.');
        }
    }
    $db = ADONewConnection(lanai_normalize_dbtype($dbtype));
    if (!$db || !$db->NConnect($dbhost, $dbuser, $dbpw, $dbname)) {
        upgradeFail('Could not connect to the configured database.');
    }
}
if (!is_string($tablepre) || !preg_match('/^[A-Za-z0-9_]*$/D', $tablepre)) {
    upgradeFail('The configured table prefix contains unsupported characters.');
}

$databaseTables = $db->MetaTables('TABLES');
if (!is_array($databaseTables)) {
    upgradeFail('Could not list database tables.');
}
$tableNames = array_map('strtolower', $databaseTables);
foreach (array('user', 'content', 'banner', 'module', 'privilege', 'meta') as $requiredTable) {
    if (!in_array(strtolower($tablepre . $requiredTable), $tableNames, true)) {
        upgradeFail('Expected legacy table ' . $tablepre . $requiredTable . ' was not found; no migration was run.');
    }
}

try {
    $userTable = upgradeQuotedTable($tablepre, 'user');
    $userWidths = array(
        'userFname' => 100,
        'userLname' => 100,
        'userAddress1' => 150,
        'userAddress2' => 150,
        'userCity' => 100,
        'userState' => 100,
        'userPhone' => 20,
        'userFax' => 20,
        'userMobile' => 20,
        'userEmail' => 254,
        'userURL' => 255,
        'userLogin' => 50,
        'userPassword' => 255
    );
    foreach ($userWidths as $column => $length) {
        upgradeWidenVarchar($db, $tablepre, 'user', $column, $length);
    }

    upgradeEnsureColumn($db, $tablepre, 'user', 'userActivationToken', 'VARCHAR(64) DEFAULT NULL');
    upgradeEnsureColumn($db, $tablepre, 'user', 'userRoleId', 'INT(11) DEFAULT NULL');
    upgradeEnsureColumn($db, $tablepre, 'content', 'conAllowComments', "ENUM('y','n') NOT NULL DEFAULT 'n'");
    upgradeEnsureColumn($db, $tablepre, 'content', 'conPending', "ENUM('y','n') NOT NULL DEFAULT 'n'");
    upgradeEnsureColumn($db, $tablepre, 'banner', 'banColor', "VARCHAR(20) NOT NULL DEFAULT '#000000'");
    upgradeEnsureColumn($db, $tablepre, 'banner', 'banActive', "ENUM('y','n') NOT NULL DEFAULT 'y'");
    upgradeEnsureColumn($db, $tablepre, 'meta', 'mtaSiteName', 'VARCHAR(150) DEFAULT NULL');

    $schemas = array(
        'role' => 'CREATE TABLE IF NOT EXISTS ' . upgradeQuotedTable($tablepre, 'role') . ' (
            roleId INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            roleName VARCHAR(50) NOT NULL,
            roleTitle VARCHAR(100) NOT NULL,
            roleOrder INT(10) UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (roleId),
            UNIQUE KEY roleName (roleName)
        )',
        'capability' => 'CREATE TABLE IF NOT EXISTS ' . upgradeQuotedTable($tablepre, 'capability') . ' (
            capId INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            capName VARCHAR(50) NOT NULL,
            capTitle VARCHAR(150) NOT NULL,
            PRIMARY KEY (capId),
            UNIQUE KEY capName (capName)
        )',
        'role_capability' => 'CREATE TABLE IF NOT EXISTS ' . upgradeQuotedTable($tablepre, 'role_capability') . ' (
            roleId INT(10) UNSIGNED NOT NULL,
            capId INT(10) UNSIGNED NOT NULL,
            PRIMARY KEY (roleId, capId)
        )',
        'analytics_event' => 'CREATE TABLE IF NOT EXISTS ' . upgradeQuotedTable($tablepre, 'analytics_event') . ' (
            eventId BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            eventTime DATETIME NOT NULL,
            eventPage VARCHAR(500) NOT NULL,
            eventCountry VARCHAR(20) NOT NULL DEFAULT \'Unknown\',
            visitorHash CHAR(64) NOT NULL,
            PRIMARY KEY (eventId),
            KEY analytics_event_time (eventTime),
            KEY analytics_event_page (eventPage(191)),
            KEY analytics_event_country (eventCountry),
            KEY analytics_event_visitor (visitorHash)
        )',
        'ctype' => 'CREATE TABLE IF NOT EXISTS ' . upgradeQuotedTable($tablepre, 'ctype') . ' (
            ctpId INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            ctpName VARCHAR(50) NOT NULL,
            ctpTitle VARCHAR(100) NOT NULL,
            ctpSlug VARCHAR(50) NOT NULL,
            ctpActive ENUM(\'y\',\'n\') NOT NULL DEFAULT \'y\',
            ctpOrder INT(10) UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (ctpId),
            UNIQUE KEY ctpName (ctpName),
            UNIQUE KEY ctpSlug (ctpSlug)
        )',
        'cfield' => 'CREATE TABLE IF NOT EXISTS ' . upgradeQuotedTable($tablepre, 'cfield') . ' (
            cfdId INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            ctpId INT(10) UNSIGNED NOT NULL,
            cfdName VARCHAR(50) NOT NULL,
            cfdLabel VARCHAR(100) NOT NULL,
            cfdType ENUM(\'text\',\'textarea\',\'richtext\',\'number\',\'date\',\'select\',\'checkbox\',\'image\',\'file\') NOT NULL DEFAULT \'text\',
            cfdOptions TEXT,
            cfdRequired ENUM(\'y\',\'n\') NOT NULL DEFAULT \'n\',
            cfdOrder INT(10) UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (cfdId),
            UNIQUE KEY ctpId_cfdName (ctpId, cfdName),
            KEY ctpId (ctpId)
        )',
        'citem' => 'CREATE TABLE IF NOT EXISTS ' . upgradeQuotedTable($tablepre, 'citem') . ' (
            citId INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            ctpId INT(10) UNSIGNED NOT NULL,
            citTitle VARCHAR(255) NOT NULL,
            citSlug VARCHAR(255),
            citActive ENUM(\'y\',\'n\') NOT NULL DEFAULT \'y\',
            citCreated DATETIME,
            citUpdated DATETIME,
            userId INT(10) UNSIGNED,
            PRIMARY KEY (citId),
            KEY ctpId_citActive (ctpId, citActive)
        )',
        'cvalue' => 'CREATE TABLE IF NOT EXISTS ' . upgradeQuotedTable($tablepre, 'cvalue') . ' (
            citId INT(10) UNSIGNED NOT NULL,
            cfdId INT(10) UNSIGNED NOT NULL,
            cvalText TEXT,
            cvalNumber DECIMAL(20,4),
            PRIMARY KEY (citId, cfdId),
            KEY cfdId (cfdId)
        )',
        'media' => 'CREATE TABLE IF NOT EXISTS ' . upgradeQuotedTable($tablepre, 'media') . ' (
            mediaId INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            fileName VARCHAR(255) NOT NULL,
            origName VARCHAR(255) NOT NULL,
            filePath VARCHAR(255) NOT NULL,
            thumbPath VARCHAR(255) DEFAULT NULL,
            mediaType ENUM(\'image\',\'file\') NOT NULL DEFAULT \'file\',
            mimeType VARCHAR(100) DEFAULT NULL,
            fileSize INT(10) UNSIGNED DEFAULT NULL,
            width INT(10) UNSIGNED DEFAULT NULL,
            height INT(10) UNSIGNED DEFAULT NULL,
            altText VARCHAR(255) DEFAULT NULL,
            title VARCHAR(255) NOT NULL DEFAULT \'\',
            caption TEXT DEFAULT NULL,
            explorerRoot VARCHAR(64) DEFAULT NULL,
            explorerPath TEXT DEFAULT NULL,
            explorerTrashId VARCHAR(32) DEFAULT NULL,
            userId INT(10) UNSIGNED DEFAULT NULL,
            createdAt DATETIME DEFAULT NULL,
            PRIMARY KEY (mediaId)
        )',
        'api_token' => 'CREATE TABLE IF NOT EXISTS ' . upgradeQuotedTable($tablepre, 'api_token') . ' (
            tokenId INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
            userId INT(10) UNSIGNED NOT NULL,
            tokenHash CHAR(64) NOT NULL,
            label VARCHAR(100) DEFAULT NULL,
            createdAt DATETIME DEFAULT NULL,
            lastUsedAt DATETIME DEFAULT NULL,
            PRIMARY KEY (tokenId),
            UNIQUE KEY tokenHash (tokenHash)
        )'
    );
    foreach ($schemas as $name => $sql) {
        upgradeExecute($db, 'Ensure table ' . $tablepre . $name, $sql);
    }

    upgradeExecute(
        $db,
        'Ensure MFA table',
        LanaiMfa::schema($tablepre . 'user_mfa')
    );
    upgradeExecute(
        $db,
        'Ensure privacy settings table',
        LanaiPrivacy::schema($tablepre . 'privacy_settings')
    );
    foreach (LanaiPrivacyData::schemas($tablepre) as $name => $sql) {
        upgradeExecute($db, 'Ensure privacy table ' . $tablepre . $name, $sql);
    }

    $roles = array(
        array('administrator', 'Administrator', 1),
        array('editor', 'Editor', 2),
        array('author', 'Author', 3),
        array('contributor', 'Contributor', 4),
        array('subscriber', 'Subscriber', 5)
    );
    $roleTable = upgradeQuotedTable($tablepre, 'role');
    foreach ($roles as $role) {
        $name = $db->qstr($role[0]);
        $title = $db->qstr($role[1]);
        upgradeExecute(
            $db,
            'Ensure role ' . $role[0],
            'INSERT INTO ' . $roleTable . ' (roleName, roleTitle, roleOrder) SELECT ' .
                $name . ', ' . $title . ', ' . (int) $role[2] .
                ' WHERE NOT EXISTS (SELECT 1 FROM ' . $roleTable . ' WHERE roleName=' . $name . ')'
        );
    }

    $capabilities = array(
        array('access_admin', 'Access admin area'),
        array('manage_options', 'Manage site settings'),
        array('manage_users', 'Manage users and roles'),
        array('manage_modules', 'Manage modules and themes'),
        array('manage_content_types', 'Manage custom content types'),
        array('edit_content', 'Edit any content'),
        array('edit_own_content', 'Edit own content only'),
        array('publish_content', 'Publish/activate content'),
        array('delete_content', 'Delete content'),
        array('manage_media', 'Manage media library')
    );
    $capabilityTable = upgradeQuotedTable($tablepre, 'capability');
    foreach ($capabilities as $capability) {
        $name = $db->qstr($capability[0]);
        $title = $db->qstr($capability[1]);
        upgradeExecute(
            $db,
            'Ensure capability ' . $capability[0],
            'INSERT INTO ' . $capabilityTable . ' (capName, capTitle) SELECT ' .
                $name . ', ' . $title .
                ' WHERE NOT EXISTS (SELECT 1 FROM ' . $capabilityTable . ' WHERE capName=' . $name . ')'
        );
    }

    $roleCapabilities = array(
        'administrator' => array('access_admin', 'manage_options', 'manage_users', 'manage_modules', 'manage_content_types', 'edit_content', 'edit_own_content', 'publish_content', 'delete_content', 'manage_media'),
        'editor' => array('access_admin', 'manage_content_types', 'edit_content', 'publish_content', 'delete_content', 'manage_media'),
        'author' => array('access_admin', 'edit_own_content', 'publish_content', 'manage_media'),
        'contributor' => array('access_admin', 'edit_own_content'),
        'subscriber' => array('access_admin')
    );
    $roleCapabilityTable = upgradeQuotedTable($tablepre, 'role_capability');
    foreach ($roleCapabilities as $roleName => $names) {
        foreach ($names as $capabilityName) {
            $role = $db->Execute('SELECT roleId FROM ' . $roleTable . ' WHERE roleName=' . $db->qstr($roleName) . ' LIMIT 1');
            $capability = $db->Execute('SELECT capId FROM ' . $capabilityTable . ' WHERE capName=' . $db->qstr($capabilityName) . ' LIMIT 1');
            if ($role === false || $role->EOF || $capability === false || $capability->EOF) {
                throw new RuntimeException('Could not resolve default role capabilities.');
            }
            upgradeExecute(
                $db,
                'Ensure ' . $roleName . ' capability ' . $capabilityName,
                'INSERT IGNORE INTO ' . $roleCapabilityTable . ' (roleId, capId) VALUES (' .
                    (int) $role->fields['roleId'] . ', ' . (int) $capability->fields['capId'] . ')'
            );
        }
    }

    foreach (array('role', 'media', 'apitoken') as $moduleName) {
        upgradeEnsureModule($db, $tablepre, $moduleName);
    }

    $editor = $db->Execute('SELECT roleId FROM ' . $roleTable . " WHERE roleName='editor' LIMIT 1");
    $subscriber = $db->Execute('SELECT roleId FROM ' . $roleTable . " WHERE roleName='subscriber' LIMIT 1");
    if ($editor === false || $editor->EOF || $subscriber === false || $subscriber->EOF) {
        throw new RuntimeException('Could not resolve default roles for legacy account assignments.');
    }
    upgradeExecute(
        $db,
        'Assign Editor role to legacy m accounts without an assigned role',
        'UPDATE ' . $userTable . ' SET userRoleId=' . (int) $editor->fields['roleId'] .
            " WHERE userPrivilege='m' AND userRoleId IS NULL"
    );
    upgradeExecute(
        $db,
        'Assign Subscriber role to legacy u accounts without an assigned role',
        'UPDATE ' . $userTable . ' SET userRoleId=' . (int) $subscriber->fields['roleId'] .
            " WHERE userPrivilege='u' AND userRoleId IS NULL"
    );

    if ($upgradeWeb) {
        echo '</ul><p>Upgrade completed. Review the site in a browser, then remove this script from the server.</p></main></body></html>';
    } else {
        echo PHP_EOL . "Upgrade completed. Review the site in a browser, then remove this script from the server." . PHP_EOL;
    }
} catch (Throwable $error) {
    upgradeFail($error->getMessage());
}
