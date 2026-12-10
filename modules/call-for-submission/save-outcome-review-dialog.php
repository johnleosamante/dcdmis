<?php
// modules/call-for-submission/save-outcome-review-dialog.php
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

$canReview = canReviewProjectOutcomes($userId, $stationId, $code);
$outcomeId = isset($_GET['id']) ? sanitize(decipher($_GET['id'])) : null;
$outcome = ($canReview && $outcomeId) ? projectOutcome((int) $outcomeId) : null;
$outcomeSubStatus = $outcome['submission_status'] ?? 'Draft';
$isDraftOutcome = $outcome && $outcomeSubStatus === 'Draft';
$existingReview = ($outcome && $userId) ? projectOutcomeReviewByReviewer((int) $outcome['id'], $userId) : null;

$status = $existingReview['status'] ?? 'Approved';
$remarks = $existingReview['remarks'] ?? '';
$modalTitle = $existingReview ? 'Update Outcome Evaluation' : 'Evaluate Project Outcome';
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader($modalTitle) ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$canReview): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized. Only CID (EPS/PSDS) and SGOD personnel can evaluate
                        project outcomes.
                    </div>
                <?php elseif (!$outcome): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-exclamation-circle mr-1"></i> Project outcome record not found. Please refresh and
                        try again.
                    </div>
                <?php elseif (!$isDraftOutcome): ?>
                    <div class="alert alert-warning small mb-0">
                        <i class="fas fa-lock mr-1"></i> Outcome evaluation is only available during the planning stage while the submission is in <strong>Draft</strong> (not yet submitted) status. Current status: <strong><?= e($outcomeSubStatus) ?></strong>.
                    </div>
                <?php else: ?>
                    <div class="card bg-light border-0 mb-3">
                        <div class="card-body p-3 small">
                            <div class="mb-1">
                                <?php statusBadge($outcome['agenda_name'] ?? 'Agenda', 'secondary') ?>
                                <strong class="text-dark ml-1"><?= e($outcome['project_title'] ?? '') ?></strong>
                            </div>
                            <div class="text-muted mb-2">
                                <strong>Call:</strong> <?= e($outcome['call_title'] ?? '') ?>
                            </div>
                            <div class="mb-2">
                                <strong class="text-secondary">Objective:</strong>
                                <div><?= e($outcome['objective_description'] ?? '') ?></div>
                            </div>
                            <div>
                                <strong class="text-primary">Project Outcome:</strong>
                                <span class="ml-1">
                                    <?php statusBadge(outcomePhaseLabel($outcome['phase'] ?? 'Immediate', $outcome['target_year'] ?? null), outcomePhaseColor($outcome['phase'] ?? 'Immediate')) ?>
                                </span>
                                <div class="bg-white border rounded p-2 mt-1 text-dark font-weight-bold"
                                    style="white-space: pre-wrap;"><?= e($outcome['description']) ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold mb-0" for="review-status">Evaluation Status
                            <?php showAsterisk() ?></label>
                        <select name="status" id="review-status" class="form-control" required>
                            <option value="Approved" <?= $status === 'Approved' ? 'selected' : '' ?>>Approved</option>
                            <option value="For Revision" <?= $status === 'For Revision' ? 'selected' : '' ?>>For Revision
                            </option>
                            <option value="Needs Clarification" <?= $status === 'Needs Clarification' ? 'selected' : '' ?>>
                                Needs Clarification</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold mb-0" for="review-remarks">
                            Remarks / Technical Assistance Recommendations
                        </label>
                        <textarea name="remarks" id="review-remarks" class="form-control" rows="4"
                            placeholder="Enter evaluation feedback, comments, or recommendations..."><?= e($remarks) ?></textarea>
                        <small class="form-text text-muted">
                            Required when marking an outcome as <strong>For Revision</strong> or <strong>Needs
                                Clarification</strong>.
                        </small>
                    </div>

                    <?php requiredLegend(0) ?>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($canReview && $outcome && $isDraftOutcome): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($outcome['id'])) ?>">
                    <button class="btn btn-primary" type="submit" name="save-outcome-review">
                        <?= $existingReview ? 'Update Evaluation' : 'Submit Evaluation' ?>
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>