<?php

declare(strict_types=1);

$toastSuccess = flash('_success');
$toastError = flash('_error_message');
$toastWarning = flash('_warning');
$toastInfo = flash('_info');
?>
<div id="toast-root"
     class="pointer-events-none fixed inset-x-0 top-4 z-[90] flex flex-col items-center gap-2 px-4 sm:inset-x-auto sm:right-6 sm:top-6 sm:items-end"
     aria-live="polite"
     aria-atomic="true"
     data-flash-success="<?= $toastSuccess !== null ? e((string) $toastSuccess) : '' ?>"
     data-flash-error="<?= $toastError !== null ? e((string) $toastError) : '' ?>"
     data-flash-warning="<?= $toastWarning !== null ? e((string) $toastWarning) : '' ?>"
     data-flash-info="<?= $toastInfo !== null ? e((string) $toastInfo) : '' ?>"></div>
