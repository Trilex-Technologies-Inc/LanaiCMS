<?php
if (stripos($_SERVER['PHP_SELF'], "module.php") === false) {
    die("You can't access this file directly...");
}

$module_name = basename(dirname(__FILE__));
$modfunction = "modules/$module_name/module.php";
include_once($modfunction);

if (!empty($_SESSION['uid']) && (int)$_SESSION['uid'] > 0) {
    include __DIR__ . '/meminfo.php';
    return;
}

$mem_lanai = new User();
$captcha_provider = isset($cfg['captcha_provider']) ? $cfg['captcha_provider'] : 'default';
if ($captcha_provider !== 'cloudflare') {
    $captcha_provider = 'default';
}
$turnstile_site_key = isset($cfg['turnstile_site_key']) ? trim($cfg['turnstile_site_key']) : '';
$turnstile_secret_key = isset($cfg['turnstile_secret_key']) ? trim($cfg['turnstile_secret_key']) : '';
$turnstile_enabled = ($captcha_provider === 'cloudflare' && $turnstile_site_key !== '' && $turnstile_secret_key !== '');
?>

<?php if ($turnstile_enabled) { ?>
<script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
<?php } ?>
<div class="card shadow-sm border-0 mt-3 m-auto" style="max-width: 400px;">
    <div class="card-body">
        <?php if (!empty($_SESSION['uid']) && $_SESSION['uid'] > 0): ?>
            <div class="d-flex align-items-center mb-3">
                <?php if ($mem_lanai->isUserImageExist($_SESSION['uid'])): ?>
                    <img src="<?= "datacenter/uimage/u" . $_SESSION['uid'] . ".gif"; ?>" class="rounded-circle me-3" width="96" height="96" alt="User">
                <?php else: ?>
                    <img src="datacenter/uimage/u0.gif" class="rounded-circle me-3" width="96" height="96" alt="User">
                <?php endif; ?>

                <?php $mem = $mem_lanai->getUser($_SESSION['uid']); ?>
                <div>
                    <h5 class="mb-1"><?= $mem->fields['userFname'] . " " . $mem->fields['userLname']; ?></h5>
                    <div class="d-flex flex-wrap gap-3 mt-2">
                        <a href="module.php?modname=member&mf=meminfo" class="text-decoration-none">
                            <img src="theme/<?= $cfg['theme']; ?>/images/user.gif" class="me-1" alt=""> <?= _USER_INFO; ?>
                        </a>

                        <?php
                        $loginFormStaff = false;
                        if ($mem_lanai->getUserPrivilege($_SESSION['uid']) != "a") {
                            require_once __DIR__ . '/../../administrator/access.php';
                            $loginFormStaff = (bool)lanai_staff_modules($mem->fields, static function ($capability) use ($sys_lanai) {
                                return $sys_lanai->userHasCapability($capability);
                            });
                        }
                        ?>
                        <?php if ($mem_lanai->getUserPrivilege($_SESSION['uid']) == "a" || $loginFormStaff): ?>
                            <a href="setting.php?modname=setting" class="text-decoration-none">
                                <img src="theme/<?= $cfg['theme']; ?>/images/setting.gif" class="me-1" alt=""> <?= _SITE_SETTING; ?>
                            </a>
                        <?php endif; ?>

                        <a href="module.php?modname=member&mf=memlogout" class="text-decoration-none text-danger">
                            <img src="theme/<?= $cfg['theme']; ?>/images/logout.gif" class="me-1" alt=""> <?= _USER_LOGOUT; ?>
                        </a>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <h5 class="text-primary mb-4"><?= _MEMBER_LOGIN; ?></h5>

            <div class="mb-3">
                <a href="module.php?modname=member&mf=memsignup" class="me-3 text-decoration-none">
                    <img src="theme/<?= $cfg['theme']; ?>/images/user2.gif" class="me-1" alt=""> <?= _USER_SIGNUP; ?>
                </a>
                <a href="module.php?modname=member&mf=memlostpass" class="text-decoration-none">
                    <img src="theme/<?= $cfg['theme']; ?>/images/config.gif" class="me-1" alt=""> <?= _USER_LOST; ?>
                </a>
            </div>

            <form method="post" action="module.php" class="p-3 border rounded bg-light">
                <input type="hidden" name="modname" value="member">
                <input type="hidden" name="mf" value="memlogin"><?php $sys_lanai->renderCsrfField('login'); ?>

                <div class="mb-3">
                    <label class="form-label"><?= _USERNAME; ?></label>
                    <input type="text" name="username" class="form-control" placeholder="<?= _USERNAME; ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label"><?= _PASSWORD; ?></label>
                    <input type="password" name="password" class="form-control" placeholder="<?= _PASSWORD; ?>" required>
                </div>

                <?php if ($captcha_provider === 'default') { ?>
                    <div class="mb-3">
                        <label for="login-captext" class="form-label"><?= _MEMBER_CAPTEXT; ?></label>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <input type="text" id="login-captext" name="captext" class="form-control" style="flex: 1 1 10rem; min-width: 0;" maxlength="5" placeholder="<?= defined('_ENTER_CAPTCHA') ? _ENTER_CAPTCHA : 'Enter captcha'; ?>">
                            <img src="images/captcha.php?hash=<?= md5(time()); ?>" alt="Captcha" class="border rounded flex-shrink-0">
                        </div>
                        <small class="text-muted">Enter the captcha text as shown above.</small>
                    </div>
                <?php } elseif ($turnstile_enabled) { ?>
                    <div class="mb-3">
                        <label class="form-label"><?= _MEMBER_CAPTEXT; ?></label>
                        <div class="cf-turnstile" data-sitekey="<?= $turnstile_site_key; ?>" data-theme="light" data-language="en"></div>
                        <small class="text-muted">Complete the verification to sign in.</small>
                    </div>
                <?php } else { ?>
                    <div class="alert alert-warning">
                        Turnstile is not fully configured. Please set both Site Key and Secret Key in Config.
                    </div>
                <?php } ?>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary"><?= _SIGNIN; ?></button>
                    <button type="reset" class="btn btn-secondary"><?= _RESET; ?></button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
