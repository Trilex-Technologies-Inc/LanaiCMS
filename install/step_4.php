<?php require_once __DIR__.'/configuration.php'; ?>
<div class="container mt-4">
    <div class="card shadow-sm">
        <div class="card-body">
            <h5 class="card-title text-primary mb-3">
                <?=_SETUP_COPY_CODE; ?> <code>config.inc.php</code>
            </h5>

            <div class="mb-3">
                <label for="configCode" class="form-label fw-semibold">Generated Configuration</label>
                <textarea id="configCode" class="form-control" rows="15" readonly><?= htmlspecialchars(lanai_install_config($_SESSION), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
            </div>

            <form method="POST" action="<?=$_SERVER['PHP_SELF']; ?>" class="d-flex justify-content-between" id="configForm">
                <button type="button" class="btn btn-outline-secondary" onclick="history.back();">
                    &lt; <?=_SETUP_BACK; ?>
                </button>

                <input type="hidden" name="step" value="<?=($_REQUEST['step']+1)?>">
                <button type="submit" class="btn btn-primary">
                    <?=_SETUP_VERIFY_CONFIG; ?> &gt;
                </button>
            </form>
        </div>
    </div>
</div>
