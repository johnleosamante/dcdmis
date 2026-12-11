<?php
// modules/call-for-submission/close-call-for-submission-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/account.php');
require_once(root() . '/includes/database/position.php');
require_once(root() . '/includes/database/section.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$canManage = canManageCallForSubmissions($userId ?? null, $stationId ?? null, $code ?? null);
if (!$canManage) {
    modalConfirmDelete('Unauthorized. Only authorized Division office personnel can close calls for submission.');
    return;
}

$callSubmissionId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$callSubmission = $callSubmissionId ? callForSubmission($callSubmissionId) : null;
$title = 'Close Call for Submission';
$message = 'Closing this call for submission will disable new submissions and edits on unapproved drafts. Approved submissions will still allow project implementation progress logging, CID/SGOD monitoring feedback, and recalibration requests. Are you sure you want to continue?';

if (!$callSubmission) {
    $title = 'Call for Submission Not Found';
    $message = 'Sorry we can not find the call for submission you selected. Please refresh the page and try again.';
}
?>

<div class="modal-dialog">
    <div class="modal-content">
        <?php modalHeader($title); ?>
        <div class="modal-body">
            <?= e($message) ?>
        </div>

        <div class="modal-footer">
            <form action="" method="POST">
                <?= csrf_field();
                if ($callSubmission): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($callSubmission['id'])) ?>">
                    <button class="btn btn-danger" name="close-call-for-submission" type="submit">Yes, Continue</button>
                <?php endif;
                cancelModalButton() ?>
            </form>
        </div>
    </div>
</div>