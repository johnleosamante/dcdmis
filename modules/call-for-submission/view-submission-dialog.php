<?php
// modules/call-for-submission/view-submission-dialog.php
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

$subId = isset($_GET['id']) ? sanitize(decipher($_GET['id'])) : null;
$submission = $subId ? callSubmission((int) $subId) : null;

$canManage = canManageCallForSubmissions($userId, $stationId, $code);
$canRecommend = canRecommendCallSubmissions($userId, $stationId);
$canApprove = canApproveCallSubmissions($userId, $stationId);
$schoolInfo = schoolByHead($userId, DIVISION_ID);
$isOwnerSchool = $submission && $schoolInfo && (string) $schoolInfo['id'] === (string) $submission['school_id'];

if (!$submission || (!$canManage && !$canRecommend && !$canApprove && !$isOwnerSchool)) {
    modalConfirmDelete('Submission record not found or access denied.');
    return;
}

$cfs = callForSubmission((int) $submission['call_id']);
$requiresDocs = !$cfs || (bool) ($cfs['requires_documents'] ?? true);
$attachments = callSubmissionAttachments((int) $submission['id']);
$projects = callSubmissionProjects((int) $submission['id']);
?>

<div class="modal-dialog modal-lg">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">
                <i class="fas fa-file-invoice text-primary mr-2"></i>
                Submission Details: <?= e($submission['school_name']) ?>
            </h5>
            <button id="close-modal-button" type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
        </div>

        <div class="modal-body">
            <div class="card bg-light border-0 mb-3">
                <div class="card-body p-3">
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <span class="small text-muted font-weight-bold text-uppercase d-block">Call for Submission</span>
                            <span class="font-weight-bold"><?= e($cfs['title'] ?? 'Call for Submission') ?></span>
                            <div class="mt-1">
                                <?php if (!empty($cfs['start_year']) && !empty($cfs['end_year'])): ?>
                                    <?php statusBadge(callSpanLabel($cfs['start_year'], $cfs['end_year']), 'info') ?>
                                <?php endif; ?>
                                <?php if (!$requiresDocs): ?>
                                    <?php statusBadge('SIIP', 'primary') ?>
                                <?php endif; ?>
                                <?php
                                $subStatus = $submission['status'] ?? 'Draft';
                                if ($subStatus === 'Approved') {
                                    statusBadge('Approved', 'success');
                                } elseif ($subStatus === 'Recommended') {
                                    statusBadge('Recommended · Pending SDS Approval', 'info');
                                } elseif ($subStatus === 'Submitted') {
                                    statusBadge('Pending ASDS Recommendation', 'primary');
                                } else {
                                    statusBadge('Draft', 'warning');
                                }
                                ?>
                                <?php if (!empty($cfs['is_closed'])): ?>
                                    <?php statusBadge('Closed', 'danger') ?>
                                <?php else: ?>
                                    <?php statusBadge('Open', 'info') ?>
                                <?php endif ?>
                            </div>
                        </div>
                        <div class="col-md-6 mb-2">
                            <span class="small text-muted font-weight-bold text-uppercase d-block">School Information</span>
                            <div class="font-weight-bold text-dark"><?= e($submission['school_name']) ?></div>
                            <small class="text-muted">School Head: <?= e($submission['submitted_by_name'] ?? 'School Representative') ?></small>
                            <?php if (($submission['status'] ?? '') === 'Approved' && !empty($submission['approved_at'])): ?>
                                <small class="text-success font-weight-bold d-block">
                                    Approved: <?= toDatetime($submission['approved_at'], ' ') ?>
                                    <?= !empty($submission['approved_by_name']) ? 'by ' . e($submission['approved_by_name']) : '' ?>
                                </small>
                            <?php elseif (($submission['status'] ?? '') === 'Recommended' && !empty($submission['recommended_at'])): ?>
                                <small class="text-info font-weight-bold d-block">
                                    Recommended: <?= toDatetime($submission['recommended_at'], ' ') ?>
                                    <?= !empty($submission['recommended_by_name']) ? 'by ' . e($submission['recommended_by_name']) : '' ?>
                                </small>
                            <?php elseif (!empty($submission['submitted_at'])): ?>
                                <small class="text-primary font-weight-bold d-block">Submitted: <?= toDatetime($submission['submitted_at'], ' ') ?></small>
                            <?php else: ?>
                                <small class="text-muted d-block">Draft started: <?= toDatetime($submission['created_at'], ' ') ?></small>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($requiresDocs || !empty($attachments)): ?>
            <h6 class="font-weight-bold text-primary mb-2">
                <i class="fas fa-paperclip mr-1"></i> Attached Documents (<?= count($attachments) ?>)
            </h6>
            <?php if (empty($attachments)): ?>
                <div class="alert alert-light border small text-muted text-center py-3 mb-3">
                    No document attachments found for this submission.
                </div>
            <?php else: ?>
                <div class="table-responsive mb-3">
                    <table class="table table-bordered table-sm table-hover mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th width="28%">Document Type</th>
                                <th width="47%">Description / File</th>
                                <th width="25%">Uploaded On</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attachments as $att):
                                $ext = strtolower($att['file_extension'] ?? '');
                                $iconClass = in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])
                                    ? 'image'
                                    : ($ext === 'pdf'
                                        ? 'pdf'
                                        : (in_array($ext, ['xls', 'xlsx'])
                                            ? 'excel'
                                            : (in_array($ext, ['doc', 'docx'])
                                                ? 'word'
                                                : (in_array($ext, ['ppt', 'pptx']) ? 'powerpoint' : 'alt'))));
                                $fileUrl = uri() . '/' . ltrim($att['file_name'], '/');
                                ?>
                                <tr>
                                    <td class="align-middle">
                                        <span class="badge badge-info"><?= e($att['attachment_type_name'] ?? 'Document') ?></span>
                                    </td>
                                    <td class="align-middle">
                                        <a href="<?= e($fileUrl) ?>" target="_blank"
                                            class="font-weight-bold d-inline-flex align-items-center" title="Open file">
                                            <i class="fas fa-file-<?= $iconClass ?> mr-2 text-primary"></i>
                                            <span><?= !empty($att['description']) ? e($att['description']) : e(basename($att['file_name'])) ?></span>
                                        </a>
                                        <span class="badge badge-light border text-uppercase ml-1"><?= e($ext) ?></span>
                                    </td>
                                    <td class="align-middle small text-muted">
                                        <?= toDatetime($att['created_at'], ' ') ?>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
            <?php endif ?>

            <h6 class="font-weight-bold text-success mb-2">
                <i class="fas fa-project-diagram mr-1"></i> Projects (<?= count($projects) ?>)
            </h6>
            <?php if (empty($projects)): ?>
                <div class="alert alert-light border small text-muted text-center py-3 mb-0">
                    No projects attached to this submission.
                </div>
            <?php else: ?>
                <?php
                $isApprovedSub = ($submission['status'] ?? 'Draft') === 'Approved';
                foreach ($projects as $proj):
                    $objectives = projectObjectives((int) $proj['id']);
                    $projPct = round((float) ($proj['progress_percentage'] ?? 0), 2);
                    $projProgColor = projectProgressColor($projPct);
                    ?>
                    <div class="card mb-2 border-left-success">
                        <div class="card-header py-2 bg-white d-flex align-items-center justify-content-between flex-wrap">
                            <div>
                                <?php statusBadge($proj['agenda_name'] ?? 'Agenda', 'secondary') ?>
                                <a href="<?= customUri('primedx', 'Submission Project Details', $proj['id']) ?>" class="font-weight-bold text-primary ml-1">
                                    <?= e($proj['title']) ?>
                                </a>
                            </div>
                            <div class="small text-muted d-flex align-items-center">
                                <?php if ($isApprovedSub): ?>
                                    <a href="#" onclick="loadData('<?= uri() ?>/modules/call-for-submission/view-project-progress-history-dialog.php?id=<?= cipher($proj['id']) ?>'); return false;"
                                        class="badge badge-<?= $projProgColor ?> mr-2 px-2 py-1" title="View implementation progress history">
                                        <i class="fas fa-chart-line mr-1"></i><?= e(formatProgressPercent($projPct)) ?>
                                    </a>
                                <?php endif; ?>
                                <?= e($proj['start_year']) ?>&ndash;<?= e($proj['end_year']) ?>
                            </div>
                        </div>
                        <?php if (!empty($objectives)): ?>
                            <div class="card-body py-2 px-3 small">
                                <ul class="mb-0 pl-3">
                                    <?php foreach ($objectives as $obj):
                                        $outcomes = projectOutcomesByObjective((int) $obj['id']);
                                        ?>
                                        <li class="mb-1">
                                            <strong class="text-dark"><?= e($obj['description']) ?></strong>
                                            <?php if (!empty($outcomes)): ?>
                                                <ul class="pl-3 mt-1 text-muted">
                                                    <?php foreach ($outcomes as $out): ?>
                                                        <li>
                                                            <span class="badge badge-<?= outcomePhaseColor($out['phase'] ?? 'Immediate') ?> mr-1">
                                                                <?= e(outcomePhaseLabel($out['phase'] ?? 'Immediate', $out['target_year'] ?? null)) ?>
                                                            </span>
                                                            <?= e($out['description']) ?>
                                                        </li>
                                                    <?php endforeach ?>
                                                </ul>
                                            <?php endif ?>
                                        </li>
                                    <?php endforeach ?>
                                </ul>
                            </div>
                        <?php endif ?>
                    </div>
                <?php endforeach ?>
            <?php endif ?>
        </div>

        <div class="modal-footer">
            <?php
            $viewSubClosedForEdit = $cfs && isSubmissionClosedForEditing($cfs['is_closed'] ?? false, $submission['is_recalibrating'] ?? false);
            if ($isOwnerSchool && !$viewSubClosedForEdit && ($submission['status'] ?? 'Draft') === 'Submitted'):
                ?>
                <button type="button" class="btn btn-warning"
                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/revert-call-submission-dialog.php?id=<?= cipher($submission['id']) ?>')">
                    <i class="fas fa-undo mr-1"></i>Revert to Draft
                </button>
            <?php endif; ?>
            <?php if ($canRecommend && ($submission['status'] ?? 'Draft') === 'Submitted'): ?>
                <button type="button" class="btn btn-success"
                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/recommend-call-submission-dialog.php?id=<?= cipher($submission['id']) ?>')">
                    <i class="fas fa-check-double mr-1"></i>Recommend
                </button>
            <?php endif; ?>
            <?php if ($canApprove && ($submission['status'] ?? 'Draft') === 'Recommended'): ?>
                <button type="button" class="btn btn-success"
                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/approve-call-submission-dialog.php?id=<?= cipher($submission['id']) ?>')">
                    <i class="fas fa-check-circle mr-1"></i>Approve
                </button>
            <?php endif; ?>
            <?php
            $previewPendingRecal = ($canRecommend && ($submission['status'] ?? 'Draft') === 'Approved')
                ? pendingRecalibrationRequest((int) $submission['id'])
                : null;
            if ($previewPendingRecal):
                ?>
                <button type="button" class="btn btn-warning"
                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/review-recalibration-dialog.php?id=<?= cipher($previewPendingRecal['id']) ?>')">
                    <i class="fas fa-sync-alt mr-1"></i>Review Recalibration
                </button>
            <?php endif; ?>
            <a href="<?= customUri('primedx', 'School Submission Details', $submission['id']) ?>" class="btn btn-primary">
                Open Full Page
            </a>
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
        </div>
    </div>
</div>
