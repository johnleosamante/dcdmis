<?php
// modules/call-for-submission/sds-return-call-submission-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/position.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$canApprove = canApproveCallSubmissions($userId, $stationId);
$subId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$submission = ($canApprove && $subId) ? callSubmission($subId) : null;
$curStatus = $submission['status'] ?? 'Draft';
$canReturn = $canApprove && $submission && in_array($curStatus, ['Recommended', 'Approved'], true);
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader('Return Submission to Draft (SDS)') ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$canApprove): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized. Only the Schools Division Superintendent can perform this action.
                    </div>
                <?php elseif (!$submission): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-exclamation-circle mr-1"></i> Submission record not found.
                    </div>
                <?php elseif (!$canReturn): ?>
                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-info-circle mr-1"></i> Only Recommended or Approved submissions can be returned by the Schools Division Superintendent.
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border py-2 mb-3 small">
                        <div class="font-weight-bold text-dark text-uppercase"><?= e($submission['school_name']) ?></div>
                        <div class="text-muted"><?= e($submission['call_title']) ?></div>
                        <div class="mt-1">
                            Current Status: <?php statusBadge($curStatus, $curStatus === 'Approved' ? 'success' : 'info') ?>
                        </div>
                    </div>

                    <p class="small text-dark mb-2">
                        Returning this submission to <strong>Draft</strong> unlocks it for the School Head to make revisions<?= !empty($submission['call_is_closed']) ? ' (even though this call is closed)' : '' ?>, after which it will go back through ASDS recommendation and your approval.
                    </p>

                    <?php if ($curStatus === 'Approved'): ?>
                        <div class="alert alert-info py-2 px-3 small mb-3">
                            <i class="fas fa-archive mr-1"></i>
                            <strong>Revoking an Approved Submission:</strong>
                            An immutable backup snapshot of the current approved baseline will be archived automatically, and any pending recalibration request on this submission will be cancelled.
                        </div>
                    <?php endif; ?>

                    <div class="form-group mb-1">
                        <label for="sds-return-remarks" class="small font-weight-bold mb-1">
                            SDS Remarks / Required Revisions <?php showAsterisk() ?>
                        </label>
                        <textarea name="remarks" id="sds-return-remarks" class="form-control" rows="4"
                            placeholder="Explain what the school needs to revise or complete before resubmitting..." required></textarea>
                    </div>
                    <?php requiredLegend(0) ?>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($canReturn): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($submission['id'])) ?>">
                    <button class="btn btn-warning" type="submit" name="sds-return-call-submission">
                        <i class="fas fa-undo mr-1"></i>Return to Draft
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>
