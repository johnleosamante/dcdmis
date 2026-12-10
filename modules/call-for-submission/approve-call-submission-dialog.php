<?php
// modules/call-for-submission/approve-call-submission-dialog.php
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
$requiresDocs = !$submission || (bool) ($submission['call_requires_documents'] ?? true);

$completeness = ($submission && $requiresDocs) ? submissionAttachmentCompleteness($subId) : null;
$agendaCompleteness = $submission
    ? submissionProjectAgendaCompleteness($subId, $submission['call_start_year'] ?? null, $submission['call_end_year'] ?? null)
    : null;
$attCount = $submission ? countCallSubmissionAttachments($subId) : 0;
$projCount = $submission ? countCallSubmissionProjects($subId) : 0;
$reviewSummary = $submission ? submissionOutcomeReviewSummary($subId) : null;
$canAct = $canApprove && $submission && $curStatus === 'Recommended';
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader('Approve School Submission') ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$canApprove): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized. Only the Schools Division Superintendent can approve school submissions.
                    </div>
                <?php elseif (!$submission): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-exclamation-circle mr-1"></i> Submission record not found.
                    </div>
                <?php elseif ($curStatus === 'Approved'): ?>
                    <div class="alert alert-success small mb-0">
                        <i class="fas fa-check-circle mr-1"></i> This submission has already been approved
                        <?php if (!empty($submission['approved_by_name'])): ?>
                            by <strong><?= e($submission['approved_by_name']) ?></strong>
                        <?php endif; ?>
                        <?php if (!empty($submission['approved_at'])): ?>
                            on <?= toDatetime($submission['approved_at'], ' ') ?>
                        <?php endif; ?>.
                    </div>
                <?php elseif ($curStatus !== 'Recommended'): ?>
                    <div class="alert alert-warning small mb-0">
                        <i class="fas fa-hourglass-half mr-1"></i> This submission is currently <strong><?= e($curStatus) ?></strong>. It must first be recommended by the Assistant Schools Division Superintendent before SDS approval.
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

                    <div class="alert alert-info py-2 px-3 mb-3 small">
                        <i class="fas fa-check-double mr-1"></i>
                        <strong>Recommended by ASDS</strong>
                        <?php if (!empty($submission['recommended_by_name'])): ?>
                            &mdash; <?= e($submission['recommended_by_name']) ?>
                        <?php endif; ?>
                        <?php if (!empty($submission['recommended_at'])): ?>
                            <span class="text-muted">(<?= toDatetime($submission['recommended_at'], ' ') ?>)</span>
                        <?php endif; ?>
                        <?php if (!empty($submission['recommendation_remarks'])): ?>
                            <div class="mt-1 text-dark" style="white-space: pre-wrap;"><strong>ASDS Remarks:</strong> <?= e($submission['recommendation_remarks']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="card border-0 bg-light mb-3">
                        <div class="card-body py-2 px-3 small">
                            <div class="font-weight-bold text-primary text-uppercase mb-2">Submission Summary</div>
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

                    <div class="form-group mb-0">
                        <label for="approval-remarks" class="small font-weight-bold mb-1">
                            SDS Approval Remarks <span class="text-muted font-weight-normal">(Optional)</span>
                        </label>
                        <textarea name="remarks" id="approval-remarks" class="form-control" rows="3"
                            placeholder="Optional approval notes or directives..."></textarea>
                    </div>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($canAct): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($submission['id'])) ?>">
                    <button class="btn btn-success" type="submit" name="approve-call-submission">
                        <i class="fas fa-check-circle mr-1"></i>Approve Submission
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>
