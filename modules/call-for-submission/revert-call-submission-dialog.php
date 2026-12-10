<?php
// modules/call-for-submission/revert-call-submission-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/school.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$subId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$submission = $subId ? callSubmission($subId) : null;
$schoolInfo = schoolByHead($userId, DIVISION_ID);
$isOwner = $submission && $schoolInfo && (string) $schoolInfo['id'] === (string) $submission['school_id'];
$isClosed = $submission && isSubmissionClosedForEditing($submission['call_is_closed'] ?? false, $submission['is_recalibrating'] ?? false);
$curStatus = $submission['status'] ?? 'Draft';
$isApproved = $submission && ($curStatus === 'Approved');
$isRecommended = $submission && ($curStatus === 'Recommended');
$isSubmitted = $submission && ($curStatus === 'Submitted');
$canRevert = $submission && $isOwner && !$isClosed && $isSubmitted;
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader('Revert Submission to Draft') ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$submission || !$isOwner): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Submission not found or access denied.
                    </div>
                <?php elseif ($isClosed): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-lock mr-1"></i> This call for submission is already closed. Submissions can no longer be reverted to draft.
                    </div>
                <?php elseif ($isApproved): ?>
                    <div class="alert alert-success small mb-0">
                        <i class="fas fa-check-circle mr-1"></i> This submission has already been <strong>Approved</strong> by the Schools Division Superintendent and can no longer be reverted to draft.
                    </div>
                <?php elseif ($isRecommended): ?>
                    <div class="alert alert-success small mb-0">
                        <i class="fas fa-check-double mr-1"></i> This submission has already been <strong>Recommended</strong> by the Assistant Schools Division Superintendent and can no longer be reverted to draft.
                    </div>
                <?php elseif (!$isSubmitted): ?>
                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-info-circle mr-1"></i> This submission is already in Draft status.
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border py-2 mb-3 small">
                        <div class="font-weight-bold text-dark"><?= e($submission['call_title']) ?></div>
                        <?php if (!empty($submission['call_start_year']) && !empty($submission['call_end_year'])): ?>
                            <span class="badge badge-info"><?= e(callSpanLabel($submission['call_start_year'], $submission['call_end_year'])) ?></span>
                        <?php endif; ?>
                        <span class="text-muted ml-1"><?= e($submission['school_name']) ?></span>
                    </div>

                    <p class="small text-dark mb-2">
                        Because the Assistant Schools Division Superintendent has <strong>not yet recommended</strong> this submission, you can revert it back to <strong>Draft (Editing)</strong> state to make quick fixes to uploaded files, projects, objectives, or outcomes.
                    </p>
                    <div class="form-group mb-3">
                        <label for="revert-reason" class="small font-weight-bold mb-1">
                            Quick Note / Reason <span class="text-muted font-weight-normal">(Optional)</span>
                        </label>
                        <input type="text" name="reason" id="revert-reason" class="form-control form-control-sm"
                            maxlength="180" placeholder="e.g., Updating project timeline or correcting outcome target...">
                    </div>
                    <div class="alert alert-warning small py-2 mb-0">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        Remember to click <strong>Finalize &amp; Submit</strong> again once your quick fixes are complete so the ASDS can review and recommend your submission.
                    </div>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($canRevert): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($submission['id'])) ?>">
                    <button class="btn btn-warning" type="submit" name="revert-call-submission">
                        <i class="fas fa-undo mr-1"></i>Revert to Draft
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>
