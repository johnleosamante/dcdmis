<?php
// modules/call-for-submission/request-recalibration-dialog.php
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
$isOwnerSchool = $submission && $schoolInfo && (string) $schoolInfo['id'] === (string) $submission['school_id'];
$subStatus = $submission['status'] ?? 'Draft';
$isApproved = $submission && $subStatus === 'Approved';
$pendingReq = $submission ? pendingRecalibrationRequest($subId) : null;
$backupCount = $submission ? countSubmissionBackups($subId) : 0;
$avgProgress = $submission ? submissionAverageProgress($subId) : 0.0;
$canRequest = $isOwnerSchool && $isApproved && !$pendingReq;
$canCancel = $isOwnerSchool && (bool) $pendingReq;
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader($pendingReq ? 'Pending Recalibration Request' : 'Request Submission Recalibration') ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$submission): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-exclamation-circle mr-1"></i> Submission record not found.
                    </div>
                <?php elseif (!$isOwnerSchool): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized. Only the designated School Head can request recalibration for this submission.
                    </div>
                <?php elseif ($pendingReq): ?>
                    <div class="alert alert-warning small mb-3">
                        <i class="fas fa-hourglass-half mr-1"></i>
                        <strong>Recalibration Request Pending ASDS Review.</strong>
                        Submitted on <?= toDatetime($pendingReq['created_at'], ' ') ?>.
                    </div>
                    <div class="card bg-light border-0 mb-3 small">
                        <div class="card-body p-3">
                            <div class="font-weight-bold text-dark mb-1"><?= e($submission['call_title']) ?></div>
                            <div class="text-muted font-weight-bold text-uppercase mb-1">Submitted Justification</div>
                            <div class="bg-white border rounded p-2 text-dark" style="white-space: pre-wrap;"><?= e($pendingReq['reason']) ?></div>
                        </div>
                    </div>
                    <p class="small text-muted mb-0">
                        Once the Assistant Schools Division Superintendent approves your request, a backup of your current approved submission will be saved and your submission will unlock for recalibration.
                    </p>
                <?php elseif (!$isApproved): ?>
                    <div class="alert alert-warning small mb-0">
                        <i class="fas fa-info-circle mr-1"></i> Recalibration can only be requested for submissions that have already been approved by the Schools Division Superintendent. Current status: <strong><?= e($subStatus) ?></strong>.
                    </div>
                <?php else: ?>
                    <div class="card bg-light border-0 mb-3 small">
                        <div class="card-body p-3">
                            <div class="font-weight-bold text-dark text-uppercase"><?= e($submission['school_name']) ?></div>
                            <div class="text-muted">
                                <?= e($submission['call_title']) ?>
                                <?php if (!empty($submission['call_start_year']) && !empty($submission['call_end_year'])): ?>
                                    <span class="badge badge-info ml-1"><?= e(callSpanLabel($submission['call_start_year'], $submission['call_end_year'])) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="text-muted mt-1">
                                Current Avg. Progress: <strong class="text-<?= projectProgressColor($avgProgress) ?>"><?= e(formatProgressPercent($avgProgress)) ?></strong>
                                &middot; Existing Backups: <strong><?= $backupCount ?></strong>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info py-2 px-3 small mb-3">
                        <i class="fas fa-archive mr-1"></i>
                        <strong>Automatic Backup Protection:</strong> When the ASDS approves this recalibration request, a complete immutable backup snapshot (Rev. <?= $backupCount + 1 ?>) of your currently approved submission&mdash;including documents, projects, objectives, outcomes, progress logs, and monitoring feedback&mdash;will be archived before unlocking for revision.
                    </div>

                    <div class="form-group mb-2">
                        <label for="recalibration-reason" class="small font-weight-bold mb-1">
                            Reason / Justification for Recalibration <?php showAsterisk() ?>
                        </label>
                        <textarea name="reason" id="recalibration-reason" class="form-control" rows="4" required
                            placeholder="Explain why targets cannot be met as originally approved (e.g., funding adjustments, calamities, operational changes, revised school priorities) and summarize the planned recalibrations..."></textarea>
                    </div>

                    <?php requiredLegend(0) ?>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($canRequest): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($submission['id'])) ?>">
                    <button class="btn btn-warning" type="submit" name="request-recalibration">
                        <i class="fas fa-sync-alt mr-1"></i>Send Recalibration Request to ASDS
                    </button>
                <?php elseif ($canCancel): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($pendingReq['id'])) ?>">
                    <button class="btn btn-outline-danger" type="submit" name="cancel-recalibration">
                        <i class="fas fa-times-circle mr-1"></i>Cancel Pending Request
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>
