<?php
// Run against a disposable database using LANAI_TEST_DB and LANAI_TEST_USER.
if (PHP_SAPI!=='cli' || !getenv('LANAI_TEST_DB')) exit(1);
require dirname(__DIR__).'/include/adodb/adodb.inc.php';
$db=ADONewConnection('mysqli');
if (!$db->Connect('localhost',getenv('LANAI_TEST_USER'),getenv('LANAI_TEST_PASSWORD') ?: '',getenv('LANAI_TEST_DB'))) exit(1);
$key='disc_'.bin2hex(random_bytes(5)).'_';
$root=sys_get_temp_dir().'/'.$key;
mkdir($root.'/include/lanai',0700,true);
mkdir($root.'/modules');
foreach (['discovery','packages'] as $file) {
    copy(dirname(__DIR__)."/include/lanai/$file.php","$root/include/lanai/$file.php");
    require "$root/include/lanai/$file.php";
}
function checkFolder($value,$title) {
    if (!$value) throw new RuntimeException($title);
    echo "PASS $title\n";
}
function rejectFolder($fn) {
    try { $fn(); } catch (InvalidArgumentException $ex) { return; }
    throw new RuntimeException('Expected rejection');
}
$fixture=function($id,$meta=null,$entry='index.php') use ($root) {
    $dir="$root/modules/$id";
    mkdir($dir.'/setting',0700,true);
    file_put_contents($dir.'/module.php','<?php throw new Exception("Scan ran PHP");');
    file_put_contents($dir.'/'.$entry,'<?php throw new Exception("Scan ran entry");');
    if ($meta!==null) file_put_contents($dir.'/lanai.json',json_encode($meta+['id'=>$id,'name'=>'Sample','version'=>'1.0.0']));
};
$_SESSION=['uid'=>12];
try {
    if (!$db->Execute("CREATE TABLE {$key}module (modId INT AUTO_INCREMENT PRIMARY KEY,modTitle VARCHAR(50),modName VARCHAR(50),
        modActive CHAR(1),modOrder INT,modSetting CHAR(1))")) throw new RuntimeException('Test database unavailable');
    $manager=new LanaiDiscovery($db,$key);
    $fixture('content');
    $fixture('sample',[],'setting/index.php');
    $fixture('classic',null,'setting/install.php');
    $fixture('plain');
    $fixture('bad',['id'=>'different']);
    $fixture('future',['core'=>'5.0']);
    $fixture('extra',['requires'=>['sample'=>'1.0.0']]);
    $fixture('cycle',['requires'=>['cycle'=>'1.0.0']]);
    symlink("$root/modules/sample","$root/modules/linked");
    $list=$manager->scan();
    checkFolder(!isset($list['content']) && isset($list['sample']['settings'],$list['classic']['installer'],$list['plain']['public']),'Metadata-only scan ignores built-ins');
    foreach (['bad','linked','future','extra','cycle'] as $id) {
        checkFolder(isset($list[$id]['error']),"Blocked $id");
        rejectFolder(fn()=>$manager->install($id));
    }
    rejectFolder(fn()=>$manager->install('../sample'));
    rejectFolder(fn()=>$manager->install('content'));
    checkFolder(!$manager->allowed('sample',true) && !$manager->allowed('plain'),'Uninstalled folders unavailable');
    checkFolder($manager->install('sample')==='setting.php?modname=sample' && $manager->allowed('sample',true),'Registered with settings');
    rejectFolder(fn()=>$manager->install('sample'));
    checkFolder($db->GetOne("SELECT COUNT(*) FROM {$key}module")==1,'No duplicate registrations');
    $manager->install('extra');
    $manager->install('plain');
    checkFolder($manager->allowed('extra') && $manager->allowed('plain'),'Registered dependency and plain folder');
    $db->Execute("UPDATE {$key}module SET modActive='n' WHERE modName='sample'");
    checkFolder(!$manager->allowed('sample') && !$manager->allowed('extra'),'Disabled dependency blocks access');
    checkFolder(!$manager->allowed('classic',true,'install') && $manager->install('classic')==='setting.php?modname=classic&mf=install'
        && $manager->allowed('classic',true,'install') && !$manager->allowed('classic'),'Legacy setup access only after selection');
    $_SESSION['uid']=13;
    checkFolder(!$manager->allowed('classic',true,'install'),'Setup grant isolated by user');
} finally {
    $db->Execute("DROP TABLE IF EXISTS {$key}module");
    $tree=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($tree as $f) {
        if ($f->isLink() || $f->isFile()) unlink($f->getPathname());
        else rmdir($f->getPathname());
    }
    rmdir($root);
}
