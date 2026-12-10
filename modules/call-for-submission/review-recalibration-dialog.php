<?php
// modules/call-for-submission/review-recalibration-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/position.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$canRecommend = canRecommendCallSubmissions($userId, $stationId);
$reqId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$req = ($canRecommend && $reqId > 0) ? recalibrationRequestById($reqId) : null;
$isPending = $req && ($req['status'] ?? '') === 'Pending';
$isApprovedSub = $req && ($req['submission_status'] ?? 'Draft') === 'Approved';
$canAct = $canRecommend && $isPending && $isApprovedSub;

$subId = $req ? (int) $req['submission_id'] : 0;
$projCount = $subId ? countCallSubmissionProjects($subId) : 0;
$attCount = $subId ? countCallSubmissionAttachments($subId) : 0;
$avgProgress = $subId ? submissionAverageProgress($subId) : 0.0;
$backupCount = $subId ? countSubmissionBackups($subId) : 0;
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader('Review Recalibration Request (ASDS)') ?>

        <form method="POST" action="" id="review-recalibration-form">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$canRecommend): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized. Only the Assistant Schools Division Superintendent can review recalibration requests.
                    </div>
                <?php elseif (!$req): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-exclamation-circle mr-1"></i> Recalibration request record not found.
                    </div>
                <?php elseif (!$isPending): ?>
                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-info-circle mr-1"></i> This recalibration request has already been marked as <strong><?= e($req['status']) ?></strong>
                        <?php if (!empty($req['reviewed_at'])): ?>
                            on <?= toDatetime($req['reviewed_at'], ' ') ?>
                        <?php endif; ?>.
                    </div>
                <?php elseif (!$isApprovedSub): ?>
                    <div class="alert alert-warning small mb-0">
                        <i class="fas fa-exclamation-triangle mr-1"></i> The underlying submission is no longer in Approved status (current status: <strong><?= e($req['submission_status']) ?></strong>).
                    </div>
                <?php else: ?>
                    <div class="card bg-light border-0 mb-3 small">
                        <div class="card-body p-3">
                            <div class="font-weight-bold text-dark text-uppercase"><?= e($req['school_name']) ?></div>
                            <div class="text-muted">
                                <?= e($req['call_title']) ?>
                                <?php if (!empty($req['call_start_year']) && !empty($req['call_end_year'])): ?>
                                    <span class="badge badge-info ml-1"><?= e(callSpanLabel($req['call_start_year'], $req['call_end_year'])) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="text-muted mt-1">
                                Requested by: <strong><?= e($req['requested_by_name'] ?? 'School Head') ?></strong>
                                &middot; <?= toDatetime($req['created_at'], ' ') ?>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between">
                                <span>Approved Snapshot Contents:</span>
                                <span>
                                    <strong><?= $attCount ?></strong> <?= $attCount === 1 ? 'file' : 'files' ?>,
                                    <strong><?= $projCount ?></strong> <?= $projCount === 1 ? 'project' : 'projects' ?>
                                    (Avg. <strong class="text-<?= projectProgressColor($avgProgress) ?>"><?= e(formatProgressPercent($avgProgress)) ?></strong>)
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3 small">
                        <div class="font-weight-bold text-muted text-uppercase mb-1">School Head's Recalibration Justification</div>
                        <div class="bg-light border rounded p-2 text-dark" style="white-space: pre-wrap;"><?= e($req['reason']) ?></div>
                    </div>

                    <div class="alert alert-success py-2 px-3 small mb-3">
                        <i class="fas fa-archive mr-1"></i>
                        <strong>Approving will automatically:</strong>
                        <ol class="mb-0 pl-3 mt-1">
                            <li>Save a full immutable backup (<strong>Rev. <?= $backupCount + 1 ?></strong>) of the currently approved submission, including attachments, projects, objectives, outcomes, progress logs, and CID/SGOD feedback.</li>
                            <li>Unlock the submission as <strong>Draft (Recalibrating)</strong> so the School Head can revise targets and resubmit for ASDS recommendation and SDS approval.</li>
                        </ol>
                    </div>

                    <div class="form-group mb-0">
                        <label for="recalibration-review-remarks" class="small font-weight-bold mb-1">
                            ASDS Remarks <span class="text-muted font-weight-normal">(Optional for approval; required if declining)</span>
                        </label>
                        <textarea name="remarks" id="recalibration-review-remarks" class="form-control" rows="3"
                            placeholder="Enter approval directives or reason for declining..."></textarea>
                    </div>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($canAct): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($req['id'])) ?>">
                    <button class="btn btn-success" type="submit" name="approve-recalibration" id="btn-approve-recal">
                        <i class="fas fa-archive mr-1"></i>Approve &amp; Back Up
                    </button>
                    <button class="btn btn-danger" type="submit" name="decline-recalibration" id="btn-decline-recal">
                        <i class="fas fa-times-circle mr-1"></i>Decline
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>

<?php if ($canAct): ?>
<script>
(function () {
    var remarksEl = document.getElementById('recalibration-review-remarks');
    var approveBtn = document.getElementById('btn-approve-recal');
    var declineBtn = document.getElementById('btn-decline-recal');
    if (!remarksEl || !approveBtn || !declineBtn) return;

    approveBtn.addEventListener('click', function () {
        remarksEl.removeAttribute('required');
    });
    declineBtn.addEventListener('click', function () {
        remarksEl.setAttribute('required', 'required');
    });
})();
</script>
<?php endif; ?>
