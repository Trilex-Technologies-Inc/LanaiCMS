<?php
require_once __DIR__.'/configuration.php';
if (empty($_SESSION['lanai_database_ready']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    return;
}
$configFile = dirname(__DIR__).'/config.inc.php';
$content = lanai_install_config($_SESSION);
$existing = @file_get_contents($configFile);
if ($existing === '' || !file_exists($configFile)) {
    // Check again under the lock in case another installer finished first.
    $file = @fopen($configFile, 'c+b');
    if ($file) {
        if (flock($file, LOCK_EX)) {
            if (fstat($file)['size'] === 0 && @fwrite($file, $content) !== strlen($content)) {
                ftruncate($file, 0);
            }
            fflush($file);
            flock($file, LOCK_UN);
        }
        fclose($file);
    }
    $existing = @file_get_contents($configFile);
}
$cfg = is_string($existing) && trim(str_replace("\r\n", "\n", $existing)) === trim($content);
$_SESSION['lanai_config_verified'] = $cfg;
?>
<div class="container mt-4">
    <div class="card shadow-sm p-4">
        <h5 class="mb-3"><?= _SETUP_CHECK_CONFIG; ?></h5>
        <?php if ($cfg) : ?>
            <p class="text-success"><?= _SETUP_OK ?> - Configuration verified successfully.</p>
        <?php else : ?>
            <p class="text-danger"><?= _SETUP_FAILD ?> - Check permissions and compare config.inc.php with the previous step. Existing nonempty files are preserved.</p>
        <?php endif; ?>

        <div class="d-flex justify-content-between mt-4">
            <!-- Back Button -->
            <button type="button" class="btn btn-outline-secondary" onclick="history.back();">
                &lt; <?= _SETUP_BACK; ?>
            </button>

            <!-- Next Button (only after verification) -->
            <?php if ($cfg) : ?>
                <form method="POST" action="<?= $_SERVER['PHP_SELF']; ?>">
                    <input type="hidden" name="step" value="<?= ($_REQUEST['step'] + 1); ?>">
                    <button type="submit" class="btn btn-primary">
                        <?= _SETUP_CLEANUP; ?> &gt;
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
