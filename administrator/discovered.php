<?php
if (!defined('LANAI_ADMIN_REQUEST') || empty($isFullAdmin)) { http_response_code(403); exit; }
require_once dirname(__DIR__).'/include/lanai/discovery.php';
$folderManager=new LanaiDiscovery($db,$cfg['tablepre']);
$folderEsc=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$folderError='';
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST' && isset($_POST['install_folder'])) {
    try {
        if (!is_string($_POST['csrf_token'] ?? null) || !$sys_lanai->validateCsrfToken('install_folder',$_POST['csrf_token']) ||
            !is_string($_POST['install_folder'])) throw new InvalidArgumentException('Reload Modules and try again.');
        $folderDestination=$folderManager->install($_POST['install_folder']);
        if ($folderDestination==='setting.php?modname=module') $_SESSION['folder_notice']='Module registered and enabled.';
        header('Location: '.$folderDestination,true,303);
        exit;
    } catch (InvalidArgumentException $ex) {
        $folderError=$ex->getMessage();
    } catch (Throwable $ex) {
        $folderError='Could not register this folder. Check the database permissions.';
    }
}
$folders=$folderManager->scan();
$ready=[];
$existing=[];
foreach ($folders as $folder) {
    if (isset($folder['error']) || (!$folder['state'] && $folder['id']!=='seo')) $ready[]=$folder;
    elseif (!$folder['package']) $existing[]=$folder;
}
?>
<section class="mb-4" aria-labelledby="folder-title">
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
<h2 id="folder-title" class="h4 mb-0">Module discovery</h2>
<a class="btn btn-outline-primary btn-sm" href="setting.php?modname=module">Scan again</a>
</div>
<p class="text-muted mt-2">Copy a trusted module folder into <code>modules/</code> and refresh this page. Review its source before installing. Folder installs do not have the ZIP catalog’s checksum verification.</p>
<?php if ($folderError): ?><p role="alert" class="alert alert-warning"><?= $folderEsc($folderError) ?></p><?php endif ?>
<?php if (!empty($_SESSION['folder_notice'])): ?><p class="alert alert-success"><?= $folderEsc($_SESSION['folder_notice']) ?></p><?php unset($_SESSION['folder_notice']); endif ?>
<?php if (!$ready): ?><p class="border rounded p-3">No new module folders found.</p><?php endif ?>
<?php foreach ($ready as $folder): ?>
<div class="card mb-2 p-3">
<?php if (isset($folder['error'])): ?>
<strong>Check folder · <?= $folderEsc($folder['id']) ?></strong><span><?= $folderEsc($folder['error']) ?></span>
<?php else: ?>
<div class="d-flex gap-3 align-items-center justify-content-between flex-wrap">
<div><strong><?= $folderEsc($folder['name']) ?></strong> <?= $folderEsc($folder['version']) ?>
<div class="text-muted small">modules/<?= $folderEsc($folder['id']) ?>/ · <?= $folder['version']?'Manifest found':'Legacy folder' ?></div></div>
<?php if ($folder['package']): ?>
<a class="btn btn-primary" href="setting.php?modname=<?= $folderEsc($folder['id']) ?>">Open setup</a>
<?php else: ?>
<form method="post" action="setting.php?modname=module">
<?php $sys_lanai->renderCsrfField('install_folder') ?>
<button class="btn btn-primary" name="install_folder" value="<?= $folderEsc($folder['id']) ?>"><?= $folder['installer']?'Start installer':'Install module' ?></button>
</form>
<?php endif ?>
</div>
<?php if ($folder['setup']): ?><p class="mb-0 mt-2"><?= $folderEsc($folder['setup']) ?></p><?php endif ?>
<?php endif ?>
</div>
<?php endforeach ?>
<?php if ($existing): ?><h3 class="h6 mt-3">Registered folder modules</h3>
<?php foreach ($existing as $folder): ?>
<div class="d-flex flex-wrap gap-3 py-2 border-bottom">
<strong><?= $folderEsc($folder['name'].' '.$folder['version']) ?></strong>
<?php if ($folder['state']==='y'): ?>Enabled
<?php if ($folder['settings']): ?><a href="setting.php?modname=<?= $folderEsc($folder['id']) ?>">Open settings</a><?php endif ?>
<?php if ($folder['public']): ?><a href="module.php?modname=<?= $folderEsc($folder['id']) ?>">View module</a><?php endif ?>
<?php else: ?>Disabled<?php endif ?>
</div>
<?php endforeach; endif ?>
</section>
