<?php
// modules/call-for-submission/submit-call-submission-dialog.php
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
$isAlreadySubmitted = $submission && isSubmissionLockedStatus($submission['status'] ?? 'Draft');
$requiresDocs = !$submission || (bool) ($submission['call_requires_documents'] ?? true);

$completeness = ($submission && $isOwner && $requiresDocs) ? submissionAttachmentCompleteness($subId) : null;
$agendaCompleteness = ($submission && $isOwner)
    ? submissionProjectAgendaCompleteness($subId, $submission['call_start_year'] ?? null, $submission['call_end_year'] ?? null)
    : null;
$attCount = ($submission && $isOwner) ? countCallSubmissionAttachments($subId) : 0;
$projCount = ($submission && $isOwner) ? countCallSubmissionProjects($subId) : 0;
$reviewCheck = ($submission && $isOwner) ? submissionFinalizationReviewCheck($subId) : null;
$reviewSummary = $reviewCheck ? $reviewCheck['summary'] : null;
$reviewGatePassed = $reviewCheck ? (bool) $reviewCheck['allowed'] : false;
$reviewBlockers = $reviewCheck ? $reviewCheck['blockers'] : [];
$approvedProjectsCount = $reviewCheck ? (int) ($reviewCheck['approved_projects'] ?? 0) : 0;
$totalCheckedProjects = $reviewCheck ? (int) ($reviewCheck['total_projects'] ?? 0) : 0;
$unapprovedProjects = $reviewCheck ? ($reviewCheck['unapproved_projects'] ?? []) : [];
$hasRequiredContent = $requiresDocs ? ($attCount > 0 || $projCount > 0) : ($projCount > 0);
$canSubmit = $submission && $isOwner && !$isClosed && !$isAlreadySubmitted && $hasRequiredContent && $reviewGatePassed;
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader('Finalize & Submit') ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$submission || !$isOwner): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Submission not found or access denied.
                    </div>
                <?php elseif ($isClosed): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-lock mr-1"></i> This call for submission is already closed.
                    </div>
                <?php elseif ($isAlreadySubmitted): ?>
                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-check-circle mr-1"></i> This submission is already finalized.
                    </div>
                <?php elseif (!$hasRequiredContent): ?>
                    <div class="alert alert-warning small mb-0">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <?= $requiresDocs
                            ? 'Please upload at least one document or add at least one project before finalizing.'
                            : 'Please add at least one program or project before finalizing.' ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border py-2 mb-3 small">
                        <div class="font-weight-bold text-dark"><?= e($submission['call_title']) ?></div>
                        <?php if (!empty($submission['call_start_year']) && !empty($submission['call_end_year'])): ?>
                            <span class="badge badge-info"><?= e(callSpanLabel($submission['call_start_year'], $submission['call_end_year'])) ?></span>
                        <?php endif; ?>
                        <?php if (!$requiresDocs): ?>
                            <span class="badge badge-primary ml-1">SIIP</span>
                        <?php endif; ?>
                        <span class="text-muted ml-1"><?= e($submission['school_name']) ?></span>
                    </div>

                    <p class="small text-dark mb-2">
                        Review your submission summary before finalizing. Once submitted, <?= $requiresDocs ? 'files and projects' : 'programs, projects, objectives, and outcomes' ?> will be locked from editing unless you revert back to <strong>Draft</strong> while the call is still open.
                    </p>

                    <div class="card border-0 bg-light mb-3">
                        <div class="card-body py-2 px-3 small">
                            <?php if ($requiresDocs && $completeness): ?>
                                <div class="font-weight-bold text-primary text-uppercase mb-2">Document Chapter Completeness</div>
                                <ul class="list-unstyled mb-2">
                                    <?php foreach ($completeness['types'] as $t): ?>
                                        <li class="mb-1 d-flex align-items-center justify-content-between">
                                            <span>
                                                <?php if ($t['uploaded_count'] > 0): ?>
                                                    <i class="fas fa-check-circle text-success mr-1"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-exclamation-circle text-warning mr-1"></i>
                                                <?php endif; ?>
                                                <?= e($t['name']) ?>
                                            </span>
                                            <span class="badge badge-pill badge-<?= $t['uploaded_count'] > 0 ? 'success' : 'secondary' ?>">
                                                <?= $t['uploaded_count'] ?> <?= $t['uploaded_count'] === 1 ? 'file' : 'files' ?>
                                            </span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <hr class="my-2">
                                <div class="d-flex justify-content-between mb-2">
                                    <span><i class="fas fa-file-alt text-primary mr-1"></i> Total Documents</span>
                                    <strong><?= $attCount ?></strong>
                                </div>
                                <hr class="my-2">
                            <?php endif; ?>
                            <?php if ($agendaCompleteness && $agendaCompleteness['total_agendas'] > 0): ?>
                                <div class="font-weight-bold text-success text-uppercase mb-2">
                                    <?= $requiresDocs
                                        ? 'Projects per Agenda (Min ' . $agendaCompleteness['min_per_agenda'] . '/Agenda)'
                                        : 'Projects per Agenda' ?>
                                </div>
                                <ul class="list-unstyled mb-2">
                                    <?php foreach ($agendaCompleteness['agendas'] as $ag):
                                        $cnt = $ag['project_count'];
                                        $min = $ag['min_required'];
                                        ?>
                                        <li class="mb-1 d-flex align-items-center justify-content-between">
                                            <span>
                                                <?php if ($requiresDocs): ?>
                                                    <?php if ($ag['is_complete']): ?>
                                                        <i class="fas fa-check-circle text-success mr-1"></i>
                                                    <?php elseif ($cnt > 0): ?>
                                                        <i class="fas fa-exclamation-circle text-warning mr-1"></i>
                                                    <?php else: ?>
                                                        <i class="fas fa-circle text-secondary mr-1"></i>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <i class="fas fa-<?= $cnt > 0 ? 'check-circle text-info' : 'circle text-secondary' ?> mr-1"></i>
                                                <?php endif; ?>
                                                <?= e($ag['name']) ?>
                                            </span>
                                            <?php if ($requiresDocs): ?>
                                                <span class="badge badge-pill badge-<?= $ag['is_complete'] ? 'success' : ($cnt > 0 ? 'warning' : 'secondary') ?>">
                                                    <?= $cnt ?> / <?= $min ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="badge badge-pill badge-<?= $cnt > 0 ? 'info' : 'secondary' ?>">
                                                    <?= $cnt ?> <?= $cnt === 1 ? 'project' : 'projects' ?>
                                                </span>
                                            <?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                                <hr class="my-2">
                            <?php endif; ?>
                            <div class="d-flex justify-content-between">
                                <span><i class="fas fa-project-diagram text-success mr-1"></i> Total Programs &amp; Projects</span>
                                <strong><?= $projCount ?></strong>
                            </div>
                            <div class="d-flex justify-content-between mt-1">
                                <span><i class="fas fa-bullseye text-info mr-1"></i> Total Project Outcomes</span>
                                <strong><?= (int) ($reviewSummary['total_outcomes'] ?? 0) ?></strong>
                            </div>
                            <hr class="my-2">
                            <div class="font-weight-bold text-info text-uppercase mb-1">CID / SGOD Outcome Reviews</div>
                            <div class="d-flex justify-content-between">
                                <span><i class="fas fa-tasks text-primary mr-1"></i> Approved Projects</span>
                                <strong class="<?= ($totalCheckedProjects > 0 && $approvedProjectsCount === $totalCheckedProjects) ? 'text-success' : 'text-danger' ?>">
                                    <?= $approvedProjectsCount ?> / <?= $totalCheckedProjects ?>
                                </strong>
                            </div>
                            <div class="d-flex justify-content-between mt-1">
                                <span><i class="fas fa-check-circle text-success mr-1"></i> Approved Reviews</span>
                                <strong class="<?= ((int) ($reviewSummary['approved_reviews'] ?? 0)) > 0 ? 'text-success' : 'text-danger' ?>">
                                    <?= (int) ($reviewSummary['approved_reviews'] ?? 0) ?>
                                </strong>
                            </div>
                            <div class="d-flex justify-content-between mt-1">
                                <span><i class="fas fa-exclamation-circle text-danger mr-1"></i> For Revision Reviews</span>
                                <strong class="<?= ((int) ($reviewSummary['revision_reviews'] ?? 0)) > 0 ? 'text-danger' : 'text-muted' ?>">
                                    <?= (int) ($reviewSummary['revision_reviews'] ?? 0) ?>
                                </strong>
                            </div>
                            <div class="d-flex justify-content-between mt-1">
                                <span><i class="fas fa-question-circle text-warning mr-1"></i> Needs Clarification Reviews</span>
                                <strong class="<?= ((int) ($reviewSummary['clarification_reviews'] ?? 0)) > 0 ? 'text-warning' : 'text-muted' ?>">
                                    <?= (int) ($reviewSummary['clarification_reviews'] ?? 0) ?>
                                </strong>
                            </div>
                        </div>
                    </div>

                    <?php if (!$reviewGatePassed): ?>
                        <div class="alert alert-danger small py-2 mb-2">
                            <div class="font-weight-bold mb-1">
                                <i class="fas fa-ban mr-1"></i> Cannot Finalize Submission
                            </div>
                            <ul class="mb-0 pl-3">
                                <?php foreach ($reviewBlockers as $blk): ?>
                                    <li><?= e($blk) ?></li>
                                <?php endforeach; ?>
                            </ul>
                            <?php if (!empty($unapprovedProjects)): ?>
                                <div class="mt-2 pt-2 border-top border-danger">
                                    <div class="font-weight-bold mb-1">Projects pending CID/SGOD approval:</div>
                                    <ul class="mb-0 pl-3">
                                        <?php foreach ($unapprovedProjects as $up): ?>
                                            <li>
                                                <?= e($up['title']) ?>
                                                <?php if ($up['revision_reviews'] > 0): ?>
                                                    <span class="badge badge-danger ml-1"><?= $up['revision_reviews'] ?> For Revision</span>
                                                <?php endif; ?>
                                                <?php if ($up['clarification_reviews'] > 0): ?>
                                                    <span class="badge badge-warning ml-1"><?= $up['clarification_reviews'] ?> Clarification</span>
                                                <?php endif; ?>
                                                <?php if ($up['approved_reviews'] === 0 && $up['revision_reviews'] === 0 && $up['clarification_reviews'] === 0): ?>
                                                    <span class="badge badge-secondary ml-1">No approved review</span>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php
                    $missingDocs = ($requiresDocs && $completeness) ? ($completeness['total_types'] - $completeness['completed_types']) : 0;
                    $incompleteAgendas = ($requiresDocs && $agendaCompleteness) ? ($agendaCompleteness['total_agendas'] - $agendaCompleteness['completed_agendas']) : 0;
                    if ($missingDocs > 0 || $incompleteAgendas > 0):
                        $warnNotes = [];
                        if ($missingDocs > 0) {
                            $warnNotes[] = "{$missingDocs} document " . ($missingDocs === 1 ? 'category has' : 'categories have') . ' no uploaded files';
                        }
                        if ($incompleteAgendas > 0) {
                            $warnNotes[] = "{$incompleteAgendas} " . ($incompleteAgendas === 1 ? 'agenda has' : 'agendas have') . ' fewer than the minimum ' . $agendaCompleteness['min_per_agenda'] . ' projects';
                        }
                        ?>
                        <div class="alert alert-warning small py-2 mb-0">
                            <i class="fas fa-info-circle mr-1"></i>
                            <?= implode(' and ', $warnNotes) ?>.<?= $reviewGatePassed ? ' You can still finalize now or cancel to add the remaining items.' : '' ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($canSubmit): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($submission['id'])) ?>">
                    <button class="btn btn-success" type="submit" name="submit-call-submission">
                        <i class="fas fa-paper-plane mr-1"></i>Finalize &amp; Submit
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>
