<?php
if (!defined('LANAI_ADMIN_REQUEST') || empty($isFullAdmin)) {
    http_response_code(403);
    exit;
}
header('X-Frame-Options: DENY');
$upgradeFile = dirname(__DIR__, 3).'/install/upgrade_34.php';
?>
<section style="max-width:42rem">
<h2>LanaiCMS database upgrade</h2>
<?php if (!is_readable($upgradeFile)): ?>
    <p>The upgrade files are unavailable. If you already completed the upgrade, no action is needed. Otherwise upload the 3.4b upgrade files first.</p>
<?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
    <?php
    if (!$sys_lanai->validateCsrfToken('upgrade34', $_POST['csrf_token'] ?? null)
        || ($_POST['backup'] ?? '') !== 'confirmed') {
        http_response_code(403);
        echo '<p role="alert">Request rejected. Reopen the upgrade page and confirm your backup.</p>';
    } else {
        unset($_SESSION['csrf_upgrade34']);
        $oldMode = $db->SetFetchMode(ADODB_FETCH_ASSOC);
        try {
            require_once $upgradeFile;
            lanai_upgrade_34($db, $cfg['tablepre']);
            echo '<p class="alert alert-success" role="status">3.4b database upgrade complete.</p>
                <p>Remove the <code>install/</code> directory from the server. Check your rewrite rules, pages and sitemap.</p>
                <a class="btn btn-primary" href="setting.php?modname=module&amp;mf=packages">Manage optional packages</a>';
        } catch (Throwable $error) {
            error_log('LanaiCMS 3.4b upgrade stopped: '.$error->getMessage());
            echo '<p class="alert alert-danger" role="alert">Upgrade stopped. Some database changes may already be saved. Check the server error log and database permissions before retrying.</p>';
        } finally {
            $db->SetFetchMode($oldMode);
        }
    }
    ?>
<?php else: ?>
    <p>For sites running 3.3b with the 3.4b files uploaded. This adds SEO fields and a routes table and enables page slugs using the current database connection.</p>
    <p class="alert alert-warning">Back up this site and its database first. Database changes can take effect individually.</p>
    <form method="post" action="setting.php?modname=setting&amp;mf=upgrade">
        <?php $sys_lanai->renderCsrfField('upgrade34'); ?>
        <label class="d-block mb-3"><input type="checkbox" name="backup" value="confirmed" required> I have backed up the files and database.</label>
        <button class="btn btn-primary">Upgrade to 3.4b</button>
    </form>
<?php endif; ?>
</section>
