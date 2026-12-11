<?php
// modules/call-for-submission/recommend-call-submission-dialog.php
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
$requiresDocs = !$submission || (bool) ($submission['call_requires_documents'] ?? true);

$completeness = ($submission && $requiresDocs) ? submissionAttachmentCompleteness($subId) : null;
$agendaCompleteness = $submission
    ? submissionProjectAgendaCompleteness($subId, $submission['call_start_year'] ?? null, $submission['call_end_year'] ?? null)
    : null;
$attCount = $submission ? countCallSubmissionAttachments($subId) : 0;
$projCount = $submission ? countCallSubmissionProjects($subId) : 0;
$reviewSummary = $submission ? submissionOutcomeReviewSummary($subId) : null;
$canAct = $canRecommend && $submission && $curStatus === 'Submitted';
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader('Recommend School Submission') ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$canRecommend): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized. Only the Assistant Schools Division Superintendent can recommend school submissions.
                    </div>
                <?php elseif (!$submission): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-exclamation-circle mr-1"></i> Submission record not found.
                    </div>
                <?php elseif ($curStatus === 'Draft'): ?>
                    <div class="alert alert-warning small mb-0">
                        <i class="fas fa-edit mr-1"></i> This submission is still in <strong>Draft</strong> status. The School Head must finalize and submit it first before recommendation.
                    </div>
                <?php elseif ($curStatus === 'Approved'): ?>
                    <div class="alert alert-success small mb-0">
                        <i class="fas fa-check-circle mr-1"></i> This submission has already been <strong>Approved</strong> by the Schools Division Superintendent
                        <?php if (!empty($submission['approved_by_name'])): ?>
                            (<?= e($submission['approved_by_name']) ?>)
                        <?php endif; ?>
                        <?php if (!empty($submission['approved_at'])): ?>
                            on <?= toDatetime($submission['approved_at'], ' ') ?>
                        <?php endif; ?>.
                    </div>
                <?php elseif ($curStatus === 'Recommended'): ?>
                    <div class="alert alert-success small mb-0">
                        <i class="fas fa-check-double mr-1"></i> This submission has already been recommended
                        <?php if (!empty($submission['recommended_by_name'])): ?>
                            by <strong><?= e($submission['recommended_by_name']) ?></strong>
                        <?php endif; ?>
                        <?php if (!empty($submission['recommended_at'])): ?>
                            on <?= toDatetime($submission['recommended_at'], ' ') ?>
                        <?php endif; ?>.
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border py-2 mb-3 small">
                        <div class="font-weight-bold text-dark text-uppercase"><?= e($submission['school_name']) ?></div>
                        <div class="text-muted">
                            <?= e($submission['call_title']) ?>
                            <?php if (!empty($submission['call_start_year']) && !empty($submission['call_end_year'])): ?>
                                <span class="badge badge-info ml-1"><?= e(callSpanLabel($submission['call_start_year'], $submission['call_end_year'])) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="text-muted mt-1">
                            School Head: <strong><?= e($submission['submitted_by_name'] ?? 'School Head') ?></strong>
                            <?php if (!empty($submission['submitted_at'])): ?>
                                &middot; Finalized: <?= toDatetime($submission['submitted_at'], ' ') ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card border-0 bg-light mb-3">
                        <div class="card-body py-2 px-3 small">
                            <div class="font-weight-bold text-primary text-uppercase mb-2">Submission Readiness Summary</div>
                            <?php if ($requiresDocs && $completeness): ?>
                                <div class="d-flex justify-content-between mb-1">
                                    <span><i class="fas fa-file-alt text-primary mr-1"></i> Documents</span>
                                    <span>
                                        <strong><?= $attCount ?></strong> <?= $attCount === 1 ? 'file' : 'files' ?>
                                        <span class="badge badge-<?= $completeness['completed_types'] === $completeness['total_types'] ? 'success' : 'warning' ?> ml-1">
                                            <?= $completeness['completed_types'] ?>/<?= $completeness['total_types'] ?> categories
                                        </span>
                                    </span>
                                </div>
                            <?php endif; ?>
                            <div class="d-flex justify-content-between mb-1">
                                <span><i class="fas fa-project-diagram text-success mr-1"></i> Programs &amp; Projects</span>
                                <span>
                                    <strong><?= $projCount ?></strong> <?= $projCount === 1 ? 'project' : 'projects' ?>
                                    <?php if ($requiresDocs && $agendaCompleteness): ?>
                                        <span class="badge badge-<?= $agendaCompleteness['completed_agendas'] === $agendaCompleteness['total_agendas'] ? 'success' : 'warning' ?> ml-1">
                                            <?= $agendaCompleteness['completed_agendas'] ?>/<?= $agendaCompleteness['total_agendas'] ?> agendas met
                                        </span>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span><i class="fas fa-bullseye text-info mr-1"></i> Project Outcomes</span>
                                <strong><?= (int) ($reviewSummary['total_outcomes'] ?? 0) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span><i class="fas fa-clipboard-check text-secondary mr-1"></i> CID/SGOD Evaluations</span>
                                <span>
                                    <span class="text-success font-weight-bold"><?= (int) ($reviewSummary['approved_reviews'] ?? 0) ?> Approved</span>
                                    &middot;
                                    <span class="text-danger font-weight-bold"><?= (int) ($reviewSummary['revision_reviews'] ?? 0) ?> For Revision</span>
                                    &middot;
                                    <span class="text-warning font-weight-bold"><?= (int) ($reviewSummary['clarification_reviews'] ?? 0) ?> Clarification</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <?php if ((int) ($reviewSummary['outcomes_needing_attention'] ?? 0) > 0): ?>
                        <div class="alert alert-warning small py-2 mb-3">
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            Note: <strong><?= (int) $reviewSummary['outcomes_needing_attention'] ?></strong> outcome(s) currently have <em>For Revision</em> or <em>Needs Clarification</em> evaluations from CID/SGOD.
                        </div>
                    <?php endif; ?>

                    <div class="form-group mb-0">
                        <label for="recommend-remarks" class="small font-weight-bold mb-1">
                            ASDS Recommendation Remarks <span class="text-muted font-weight-normal">(Optional)</span>
                        </label>
                        <textarea name="remarks" id="recommend-remarks" class="form-control" rows="3"
                            placeholder="Optional endorsement notes or remarks..."></textarea>
                    </div>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($canAct): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($submission['id'])) ?>">
                    <button class="btn btn-success" type="submit" name="recommend-call-submission">
                        <i class="fas fa-check-double mr-1"></i>Recommend Submission
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>
