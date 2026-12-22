<?php
$config = dirname(__DIR__).'/config.inc.php';
$hasConfig = is_file($config) && is_readable($config) && @filesize($config) > 0;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LanaiCMS · Upgrade</title>
    <link rel="stylesheet" href="../assets/vendor/bootstrap/css/bootstrap.min.css">
</head>
<body class="bg-light">
<main class="container py-5" style="max-width: 46rem">
    <div class="card shadow-sm p-4">
        <strong class="mb-3">LanaiCMS 3.4b</strong>
        <?php if ($hasConfig): ?>
        <h1 class="h3">Existing configuration detected</h1>
        <p>Setup is locked. No settings were changed. You do not need to enter your database or administrator details again.</p>
        <h2 class="h5">Upgrading from 3.3b?</h2>
        <p>After uploading the 3.4b files, sign in as a full administrator and open the upgrade page. This page does not change your database.</p>
        <div class="mb-3">
            <a class="btn btn-primary" href="../setting.php?modname=setting&amp;mf=upgrade">Open database upgrade</a>
            <a class="btn btn-link" href="../module.php?modname=member&amp;mf=memloginform">Sign in</a>
        </div>
        <?php else: ?>
        <h1 class="h3">Configuration unavailable</h1>
        <p>Check that the original <code>config.inc.php</code> is present and readable in the site root before upgrading.</p>
        <?php endif; ?>
        <a href="../">Return to site</a>
    </div>
</main>
</body>
</html>
