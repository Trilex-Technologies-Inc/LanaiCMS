#!/usr/bin/env bash
# Run from any directory. The database integration checks are separate.
set -euo pipefail
cd "$(dirname "$0")/.."
php_bin=${PHP_BIN:-php}
options=(-d short_open_tag=0 -d error_reporting=-1 -d display_errors=1 -d log_errors=0)
"$php_bin" "${options[@]}" -r '
if (PHP_VERSION_ID < 80300 || PHP_VERSION_ID >= 80400) {
    fwrite(STDERR, "Select a PHP 8.3 executable with PHP_BIN.\n");
    exit(1);
}
foreach (["mysqli","pdo_sqlite","dom","simplexml","gd","mbstring","fileinfo","zip"] as $ext) {
    if (!extension_loaded($ext)) {
        fwrite(STDERR, "Missing PHP extension $ext\n");
        exit(1);
    }
}
echo "Testing PHP ",PHP_VERSION,"\n";'
log=$(mktemp)
trap 'rm -f "$log"' EXIT
check_output() {
    if ! "$@" >"$log" 2>&1 || grep -Eq '^(PHP )?(Deprecated|Warning|Notice|Fatal error|Parse error):' "$log"; then
        cat "$log" >&2
        exit 1
    fi
}
# PHP 8.3 supports syntax checks for multiple files per invocation.
check_output find . -type f -name '*.php' -exec "$php_bin" "${options[@]}" -l '{}' +
printf 'Syntax passed for %s files.\n' "$(grep -c '^No syntax errors' "$log")"
for test in administrator/tests/*_test.php language/tests/*_test.php modules/*/tests/*_test.php tests/php83_runtime.php; do
    check_output "$php_bin" "${options[@]}" "$test"
    printf 'PASS %s\n' "$test"
done
