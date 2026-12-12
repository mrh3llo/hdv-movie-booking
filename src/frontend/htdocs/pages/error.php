<?php
/**
 * @var string $errorTitle
 * @var string $errorMessage
 */
?>
<section class="page-section">
    <div class="container page-content">
        <div class="empty-state">
            <div class="empty-icon" aria-hidden="true">⚠</div>
            <h3><?= \Frontend\e($errorTitle) ?></h3>
            <p><?= \Frontend\e($errorMessage) ?></p>
            <p><a class="btn btn-primary" href="<?= \Frontend\app_url('/') ?>">Về trang chủ</a></p>
        </div>
    </div>
</section>
