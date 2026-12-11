<?php
// modules/call-for-submission/return-call-submission-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/position.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$canRecommend = canRecommendCallSubmissions($userId, $stationId);
$subId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$submission = ($canRecommend && $subId) ? callSubmission($subId) : null;
$curStatus = $submission['status'] ?? 'Draft';
$isApproved = $submission && $curStatus === 'Approved';
$canReturn = $canRecommend && $submission && in_array($curStatus, ['Submitted', 'Recommended'], true);
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader('Return Submission to Draft') ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$canRecommend): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized. Only the Assistant Schools Division Superintendent can return school submissions for revision.
                    </div>
                <?php elseif (!$submission): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-exclamation-circle mr-1"></i> Submission record not found.
                    </div>
                <?php elseif ($isApproved): ?>
                    <div class="alert alert-success small mb-0">
                        <i class="fas fa-check-circle mr-1"></i> This submission has already been <strong>Approved</strong> by the Schools Division Superintendent and can no longer be returned by the ASDS.
                    </div>
                <?php elseif (!$canReturn): ?>
                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-info-circle mr-1"></i> This submission is already in Draft status.
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border py-2 mb-3 small">
                        <div class="font-weight-bold text-dark text-uppercase"><?= e($submission['school_name']) ?></div>
                        <div class="text-muted"><?= e($submission['call_title']) ?></div>
                        <div class="mt-1">
                            Current Status: <?php statusBadge($curStatus, $curStatus === 'Recommended' ? 'info' : 'primary') ?>
                        </div>
                    </div>

                    <p class="small text-dark mb-2">
                        Returning this submission to <strong>Draft</strong> unlocks it for the School Head to upload revised documents or update projects, objectives, and outcomes<?= !empty($submission['call_is_closed']) ? ' (even though this call is closed)' : '' ?>, then resubmit for your recommendation.
                    </p>

                    <div class="form-group mb-1">
                        <label for="return-remarks" class="small font-weight-bold mb-1">
                            Reason / Remarks for Revision <?php showAsterisk() ?>
                        </label>
                        <textarea name="remarks" id="return-remarks" class="form-control" rows="4"
                            placeholder="Explain what the school needs to revise or complete before resubmitting..." required></textarea>
                    </div>
                    <?php requiredLegend(0) ?>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($canReturn): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($submission['id'])) ?>">
                    <button class="btn btn-warning" type="submit" name="return-call-submission">
                        <i class="fas fa-undo mr-1"></i>Return to Draft
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>
