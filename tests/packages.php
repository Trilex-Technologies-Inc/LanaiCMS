<?php
// Run with php tests/packages.php /path/to/release. All changes are confined to a temporary copy.
if (PHP_SAPI!=='cli') exit;
$directory = realpath($argv[1] ?? '');
if (!$directory || !is_file($directory.'/LanaiCMS-3.4b.zip')) throw new RuntimeException('Supply the release directory.');
$root = sys_get_temp_dir().'/lanai-packages-'.bin2hex(random_bytes(10));
if (!mkdir($root,0700)) exit(2);
function verifyPackage(bool $value,string $message): void {
    if (!$value) throw new RuntimeException($message);
    echo "PASS $message\n";
}
function expectPackageFailure(Closure $test): void {
    try { $test(); } catch (InvalidArgumentException $expected) { return; }
    throw new RuntimeException('Package operation should have been blocked.');
}
try {
    $zip = new ZipArchive();
    if ($zip->open($directory.'/LanaiCMS-3.4b.zip')!==true) throw new RuntimeException('Unreadable core.');
    verifyPackage($zip->getFromName('config.inc.php')==='', 'Fresh configuration is empty');
    for ($i=0;$i<$zip->numFiles;$i++) {
        $name = $zip->getNameIndex($i);
        if (preg_match('#^(modules/(shop|seo|service)/|assets/service.css|assets/(js/)?shop-|assets/js/(seo-assistant|vitals)|assets/vendor/web-vitals/)|^datacenter/.+(?<!index.php)$#',$name)) {
            throw new RuntimeException("Unexpected core file $name");
        }
    }
    $zip->extractTo($root,['administrator/packages.php','administrator/packages.json','include/lanai/packages.php','modules/module/setting/packages.php']);
    $zip->close();
    define('LANAI_ADMIN_REQUEST', true);
    $renderPackages = static function(bool $installed=false) use ($root): string {
        $isFullAdmin = true;
        $sys_lanai = new class { public function renderCsrfField($key) {} };
        $_GET['installed'] = $installed ? '1' : '0';
        ob_start();
        require $root.'/modules/module/setting/packages.php';
        return ob_get_clean();
    };
    require $root.'/administrator/packages.php';
    verifyPackage(!isset(LanaiPackages::catalog()['service']), 'Public catalog excludes Service Manager');
    verifyPackage(!lanai_package_enabled('service'), 'Fresh installations have no Service Manager navigation');
    $fresh = $renderPackages();
    verifyPackage(str_contains($fresh, 'Install or update ZIP') && !str_contains($fresh, 'Manage installed packages')
        && !str_contains($fresh, '<section'), 'Fresh upload page has no package listings');
    $files=[];
    foreach (LanaiPackages::catalog() as $id=>$meta) {
        $files[$id]=$directory.'/'.str_replace(' ','-',$meta['name']).'-'.$meta['version'].'.zip';
        verifyPackage(!lanai_package_enabled($id),"Core starts without $id");
    }
    file_put_contents($root.'/changed.zip',file_get_contents($files['shop']).'x');
    expectPackageFailure(fn()=>LanaiPackages::change('install','',$root.'/changed.zip'));
    expectPackageFailure(fn()=>LanaiPackages::change('install','',$files['ebay']));
    foreach (['shop','seo','ebay'] as $id) {
        LanaiPackages::change('install','',$files[$id]);
        verifyPackage(lanai_package_enabled($id),"Install $id");
        if ($id==='shop') verifyPackage(!lanai_package_enabled('ebay'),'Shop runs independently');
    }
    $upload = $renderPackages();
    $installed = $renderPackages(true);
    foreach (LanaiPackages::catalog() as $meta) {
        verifyPackage(!str_contains($upload, $meta['name']) && str_contains($installed, $meta['name'])
            && !str_contains($installed, $meta['setup']), 'Only show installed controls in the separate view for '.$meta['id']);
    }
    expectPackageFailure(fn()=>LanaiPackages::change('disable','shop'));
    foreach (['ebay','shop','seo'] as $id) {
        LanaiPackages::change('disable',$id);
        verifyPackage(!lanai_package_enabled($id) && LanaiPackages::version($id)!==null,"Disable and retain $id");
    }
    expectPackageFailure(fn()=>LanaiPackages::change('enable','ebay'));
    foreach (['shop','ebay','seo'] as $id) {
        LanaiPackages::change('enable',$id);
        verifyPackage(lanai_package_enabled($id),"Re-enable $id");
    }
} finally {
    $tree = new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS);
    foreach (new RecursiveIteratorIterator($tree,RecursiveIteratorIterator::CHILD_FIRST) as $file) {
        if ($file->isDir() && !$file->isLink()) rmdir($file->getPathname());
        else unlink($file->getPathname());
    }
    rmdir($root);
}
