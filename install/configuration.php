<?php
function lanai_install_config(array $data): string
{
    $dir = rtrim($data['cfg_dir'], '/\\');
    $storage = $dir . DIRECTORY_SEPARATOR . 'datacenter';
    $values = [];
    foreach (['dbname','dbhost','dbuser','dbpw','tablepre','cfg_title','cfg_email',
              'cfg_theme','cfg_sendmail','cfg_lang'] as $key) {
        $values[$key] = (string) $data[$key];
    }
    $values += [
        'dbtype' => 'mysqli',
        'cfg_footer' => $data['cfg_footer'] ?? '',
        'cfg_url' => rtrim($data['cfg_url'], '/'),
        'cfg_dir' => $dir,
        'cfg_datadir' => $storage,
        'cfg_packagedir' => $storage . DIRECTORY_SEPARATOR . 'package',
        'cfg_off' => 'no',
        'cfg_offsettime' => (int) $data['cfg_offsettime'],
        'cfg_smtp_host' => (string) $data['smtp_host'],
        'cfg_smtp_port' => (string) $data['smtp_port'],
        'cfg_seo' => 'no',
        'cfg_captcha_provider' => 'default',
        'cfg_turnstile_site_key' => '',
        'cfg_turnstile_secret_key' => '',
    ];
    $php = "<?php\n";
    foreach ($values as $name => $value) {
        $php .= '$' . $name . ' = ' . var_export($value, true) . ";\n";
    }
    return $php;
}
