<?php
if (session_id() == '') {
    session_start();
}

// A new installation may already have written or manually copied its configuration.
$step = $_REQUEST['step'] ?? '';
$finishing = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (
    ($step === '5' && !empty($_SESSION['lanai_database_ready'])) ||
    ($step === '6' && !empty($_SESSION['lanai_config_verified']))
);
$configPath = dirname(__DIR__).'/config.inc.php';
if (!$finishing && (file_exists($configPath) || is_link($configPath))
    && (!is_file($configPath) || !is_readable($configPath) || @filesize($configPath) !== 0)) {
    require __DIR__.'/upgrade_notice.php';
    return;
}
define('LANAI_INSTALL_ENTRY', true);

include_once("../include/lanai/class.system.php");
$sys_lanai = new Systems();

require_once __DIR__.'/../include/lanai/localization.php';
$installLanguage = $_REQUEST['set'] ?? ($_SESSION['lang'] ?? 'english');
if (!is_string($installLanguage) || !isset(lanai_languages()[$installLanguage])) $installLanguage = 'english';
$_SESSION['lang'] = $installLanguage;
require_once __DIR__.'/language/lang-'.$installLanguage.'.php';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(lanai_language_locale($installLanguage), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <title>Setup</title>

    <!-- Bootstrap CSS -->
    <link href="../assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(180deg, #f8f9fa 0%, #e9ecef 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .setup-container {
            max-width: 800px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            margin: 60px auto;
            padding: 40px;
        }
        .setup-logo {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin-bottom: 30px;
        }
        .setup-logo .brand {
            font-size: 2.25rem;
            font-weight: 700;
            line-height: 1;
        }
        .setup-logo .brand .brand-lanai {
            color: #fd7e14;
        }
        .setup-logo .brand .brand-cms {
            color: #212529;
        }
        .setup-logo .version {
            margin-top: 6px;
            font-size: 0.9rem;
            font-weight: 500;
            color: #6c757d;
        }
        .setup-footer {
            text-align: center;
            font-size: 0.9rem;
            color: #6c757d;
            margin-top: auto;
            padding: 20px 0;
        }
    </style>
</head>
<body>

    <div class="container setup-container">
        <div class="setup-logo">
            <div class="brand"><span class="brand-lanai">LANAI</span> <span class="brand-cms">CMS</span></div>
            <div class="version">Version 3.4b</div>
        </div>

        <div class="content">
            <?php
            if (empty($_REQUEST['step'])) {
                include_once("step_a.php");
            } else {
                $step = (string) $_REQUEST['step'];
                if ((in_array($step, ['4','5'], true) && empty($_SESSION['lanai_database_ready']))
                    || ($step === '6' && empty($_SESSION['lanai_config_verified']))) {
                    echo '<div class="alert alert-warning">Complete database setup and configuration verification first.</div>';
                } elseif (in_array($step, ['a','b','1','2','3','4','5','6'], true)) {
                    include_once("step_" . $_REQUEST['step'] . ".php");
                } else {
                    ?>
                    <div class="alert alert-warning text-center" role="alert">
                        <img src="../theme/default/images/worning.gif" alt="Warning" class="me-2 align-middle">
                        <strong>ขออภัยไม่พบไฟล์ที่ใช้ในการติดตั้งละหน่ายซีเอ็มเอ็ส!</strong>
                    </div>
                    <?php
                }
            }
            ?>
        </div>
    </div>

    <footer class="setup-footer">
        &reg; La Nai Content Management System.
    </footer>

    <!-- Bootstrap JS -->
    <script src="../assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>
