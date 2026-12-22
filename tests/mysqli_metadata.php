<?php
// Run with LANAI_TEST_DB and LANAI_TEST_USER set for a local MySQL/MariaDB test database.
if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__).'/include/adodb/adodb.inc.php';
if (!getenv('LANAI_TEST_DB') || !getenv('LANAI_TEST_USER')) {
    fwrite(STDERR, "Set LANAI_TEST_DB and LANAI_TEST_USER to run the metadata test.\n");
    exit(2);
}
$db = ADONewConnection('mysqli');
if (!$db->Connect('localhost', getenv('LANAI_TEST_USER'), getenv('LANAI_TEST_PASSWORD') ?: '', getenv('LANAI_TEST_DB'))) {
    throw new RuntimeException('Test database connection failed.');
}
$table = 'lanai_metadata_'.bin2hex(random_bytes(6));
if (!$db->Execute("CREATE TEMPORARY TABLE $table (id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    label VARCHAR(37), price DECIMAL(10,2), payload BLOB)")) {
    throw new RuntimeException('Could not create temporary table.');
}
set_error_handler(static function ($level, $message, $file, $line) {
    throw new ErrorException($message, 0, $level, $file, $line);
}, E_WARNING | E_DEPRECATED);
try {
    $fields = $db->MetaColumns($table);
    if (!$fields['ID']->unsigned || !$fields['ID']->auto_increment || !$fields['ID']->primary_key
        || $fields['LABEL']->type !== 'varchar' || (int)$fields['LABEL']->max_length !== 37
        || (int)$fields['PRICE']->scale !== 2 || !$fields['PAYLOAD']->binary) {
        throw new RuntimeException('Missing or incorrect temporary column metadata.');
    }
} finally {
    restore_error_handler();
    $db->Execute("DROP TEMPORARY TABLE $table");
}
echo "Temporary column metadata passed without warnings or deprecations.\n";
