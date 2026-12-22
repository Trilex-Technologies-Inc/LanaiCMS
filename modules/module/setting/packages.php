<?php
if (!defined('LANAI_ADMIN_REQUEST') || empty($isFullAdmin)) { http_response_code(403); exit; }
require_once dirname(__DIR__,3).'/administrator/packages.php';
$escape = static fn($s)=>htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$message = $_SESSION['package_notice'] ?? '';
unset($_SESSION['package_notice']);
$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '')==='POST') {
    try {
        if (!is_string($_POST['csrf_token'] ?? null) || !$sys_lanai->validateCsrfToken('packages',$_POST['csrf_token'])) {
            throw new InvalidArgumentException('Reload the page and check the PHP upload limit.');
        }
        $action = $_POST['action'] ?? '';
        $path = null;
        if ($action==='install') {
            $file = $_FILES['package'] ?? [];
            if (($file['error'] ?? null)!==UPLOAD_ERR_OK || $file['size']>8388608 || !is_uploaded_file($file['tmp_name'])) {
                throw new InvalidArgumentException('Choose a ZIP within the PHP upload limit and 8 MB.');
            }
            $path = $file['tmp_name'];
        }
        $_SESSION['package_notice'] = LanaiPackages::change($action,$_POST['id'] ?? '',$path);
        header('Location: setting.php?modname=module&mf=packages',true,303);
        exit;
    } catch (InvalidArgumentException $e) {
        $error=$e->getMessage();
    } catch (Throwable $e) {
        $error='Package operation failed. Check file permissions and the server log.';
        error_log('Lanai packages: '.$e->getMessage());
    }
}
?>
<?php $installedView = ($_GET['installed'] ?? '') === '1'; ?>
<h2><?= $installedView ? 'Installed packages' : 'Upload package' ?></h2>
<p><a href="setting.php?modname=module">Discover modules copied into the modules folder</a></p>
<?php if ($message): ?><p class="alert alert-success"><?= $escape($message) ?></p><?php endif ?>
<?php if ($error): ?><p class="alert alert-danger"><?= $escape($error) ?></p><?php endif ?>
<?php if (!$installedView): ?>
<p>Back up your files and database before updating. Upload the original ZIP for this LanaiCMS release.</p>
<?php if (class_exists('ZipArchive')): ?>
<form method="post" action="setting.php?modname=module&amp;mf=packages" enctype="multipart/form-data" class="mb-4">
<?php $sys_lanai->renderCsrfField('packages') ?>
<input type="file" name="package" aria-label="Package ZIP" accept=".zip" required>
<button class="btn btn-primary" name="action" value="install">Install or update ZIP</button>
</form>
<?php else: ?><p class="alert alert-warning">Enable PHP ZIP to install packages from this screen.</p><?php endif ?>
<?php if (array_filter(lanai_package_ids(), [LanaiPackages::class, 'version'])): ?>
<p><a href="setting.php?modname=module&amp;mf=packages&amp;installed=1">Manage installed packages</a></p>
<?php endif ?>
<?php else: ?>
<p><a href="setting.php?modname=module&amp;mf=packages">Upload package</a></p>
<?php foreach (LanaiPackages::catalog() as $id=>$package):
    $version = LanaiPackages::version($id);
    if ($version === null) continue;
    $on = lanai_package_enabled($id);
?>
<section class="card p-3 mb-3">
<h3 class="h5"><?= $escape($package['name']) ?></h3>
<p><?= $escape($version) ?> · <?= $on?'Enabled':'Disabled' ?></p>
<form method="post" action="setting.php?modname=module&amp;mf=packages">
<?php $sys_lanai->renderCsrfField('packages') ?>
<input type="hidden" name="id" value="<?= $id ?>">
<?php if ($on): ?><a class="btn btn-outline-primary" href="<?= $escape($package['settings']) ?>">Open settings</a><?php endif ?>
<button class="btn btn-outline-secondary" name="action" value="<?= $on?'disable':'enable' ?>"><?= $on?'Disable':'Enable' ?></button>
</form>
</section>
<?php endforeach; endif ?>
<a href="setting.php?modname=module">Back to Modules</a>
