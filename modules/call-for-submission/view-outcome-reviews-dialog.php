<?php
// modules/call-for-submission/view-outcome-reviews-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/account.php');
require_once(root() . '/includes/database/school.php');
require_once(root() . '/includes/database/position.php');
require_once(root() . '/includes/database/section.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$outcomeId = isset($_GET['id']) ? sanitize(decipher($_GET['id'])) : null;
$outcome = $outcomeId ? projectOutcome((int) $outcomeId) : null;

$canManage = canManageCallForSubmissions($userId ?? null, $stationId ?? null, $code ?? null);
$canRecommend = canRecommendCallSubmissions($userId ?? null, $stationId ?? null);
$canApprove = canApproveCallSubmissions($userId ?? null, $stationId ?? null);
$canReview = canReviewProjectOutcomes($userId ?? null, $stationId ?? null, $code ?? null);
$canMonitor = canMonitorProjectProgress($userId ?? null, $stationId ?? null, $code ?? null);
$schoolInfo = !empty($userId) ? schoolByHead($userId, DIVISION_ID) : null;
$isOwnerSchool = $outcome && $schoolInfo && (string) $schoolInfo['id'] === (string) $outcome['school_id'];
$isApprovedOutcome = $outcome && (($outcome['submission_status'] ?? 'Draft') === 'Approved');
$authorized = $canManage || $canRecommend || $canApprove || $canReview || $isOwnerSchool || ($canMonitor && $isApprovedOutcome);

$reviews = ($outcome && $authorized) ? projectOutcomeReviews((int) $outcome['id']) : [];
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader('Outcome Reviews & Evaluations') ?>

        <div class="modal-body">
            <?php if (!$authorized): ?>
                <div class="alert alert-danger small mb-0">
                    <i class="fas fa-ban mr-1"></i> Unauthorized to view evaluations for this outcome.
                </div>
            <?php elseif (!$outcome): ?>
                <div class="alert alert-danger small mb-0">
                    <i class="fas fa-exclamation-circle mr-1"></i> Project outcome record not found.
                </div>
            <?php else: ?>
                <div class="card bg-light border-0 mb-3">
                    <div class="card-body p-3 small">
                        <div class="mb-1">
                            <?php statusBadge($outcome['agenda_name'] ?? 'Agenda', 'secondary') ?>
                            <strong class="text-dark ml-1"><?= e($outcome['project_title'] ?? '') ?></strong>
                        </div>
                        <div class="mb-2 text-muted">
                            <strong>Objective:</strong> <?= e($outcome['objective_description'] ?? '') ?>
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

                <h6 class="font-weight-bold text-primary mb-2">
                    <i class="fas fa-comments mr-1"></i> Evaluator Feedback (<?= count($reviews) ?>)
                </h6>

                <?php if (empty($reviews)): ?>
                    <div class="alert alert-light border small text-muted text-center py-4 mb-0">
                        <i class="fas fa-clipboard-list fa-2x mb-2 text-gray-300 d-block"></i>
                        No evaluations have been submitted for this outcome yet.
                    </div>
                <?php else: ?>
                    <?php foreach ($reviews as $rev):
                        $statusColor = $rev['status'] === 'Approved'
                            ? 'success'
                            : ($rev['status'] === 'For Revision' ? 'danger' : 'warning');
                        $divColor = $rev['functional_division_id'] === 'CID' ? 'primary' : 'info';
                        ?>
                        <div class="card border-left-<?= $statusColor ?> mb-2">
                            <div class="card-body py-2 px-3 small">
                                <div class="d-flex align-items-center justify-content-between flex-wrap mb-1">
                                    <div>
                                        <strong class="text-dark"><?= e($rev['reviewer_name'] ?? 'Evaluator') ?></strong>
                                        <?php if (!empty($rev['reviewer_position'])): ?>
                                            <span class="text-muted">&middot; <?= e($rev['reviewer_position']) ?></span>
                                        <?php endif; ?>
                                        <span class="ml-1"><?php statusBadge($rev['functional_division_id'], $divColor) ?></span>
                                    </div>
                                    <div class="mt-1 mt-md-0">
                                        <?php statusBadge($rev['status'], $statusColor) ?>
                                        <span
                                            class="text-muted ml-1"><?= toDatetime($rev['updated_at'] ?: $rev['created_at'], ' ') ?></span>
                                    </div>
                                </div>
                                <?php if (!empty($rev['remarks'])): ?>
                                    <div class="bg-light rounded p-2 mt-1 text-dark" style="white-space: pre-wrap;">
                                        <?= e($rev['remarks']) ?></div>
                                <?php else: ?>
                                    <div class="text-muted font-italic">No additional remarks provided.</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="modal-footer">
            <?php if ($canReview && $outcome): ?>
                <button type="button" class="btn btn-primary"
                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/save-outcome-review-dialog.php?id=<?= cipher($outcome['id']) ?>')">
                    <i class="fas fa-clipboard-check mr-1"></i>Evaluate
                </button>
            <?php endif; ?>
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        </div>
    </div>
</div>