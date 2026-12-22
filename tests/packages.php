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
    $zip->extractTo($root,['administrator/packages.php','administrator/packages.json','include/lanai/packages.php']);
    $zip->close();
    mkdir($root.'/modules');
    require $root.'/administrator/packages.php';
    $files=[];
    foreach (LanaiPackages::catalog() as $id=>$meta) {
        $files[$id]=$directory.'/'.str_replace(' ','-',$meta['name']).'-'.$meta['version'].'.zip';
        verifyPackage(!lanai_package_enabled($id),"Core starts without $id");
    }
    file_put_contents($root.'/changed.zip',file_get_contents($files['shop']).'x');
    expectPackageFailure(fn()=>LanaiPackages::change('install','',$root.'/changed.zip'));
    expectPackageFailure(fn()=>LanaiPackages::change('install','',$files['ebay']));
    foreach (['shop','seo','ebay','service'] as $id) {
        LanaiPackages::change('install','',$files[$id]);
        verifyPackage(lanai_package_enabled($id),"Install $id");
        if ($id==='shop') verifyPackage(!lanai_package_enabled('ebay'),'Shop runs independently');
    }
    expectPackageFailure(fn()=>LanaiPackages::change('disable','shop'));
    foreach (['ebay','shop','seo','service'] as $id) {
        LanaiPackages::change('disable',$id);
        verifyPackage(!lanai_package_enabled($id) && LanaiPackages::version($id)!==null,"Disable and retain $id");
    }
    expectPackageFailure(fn()=>LanaiPackages::change('enable','ebay'));
    foreach (['shop','ebay','seo','service'] as $id) {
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
