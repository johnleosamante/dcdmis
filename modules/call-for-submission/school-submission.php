<?php
// modules/call-for-submission/school-submission.php
// Detailed view of a school's submission (ASDS section users & owning School Head)

if (!$isPrimedx) {
    require_once(root() . '/modules/error/403.php');
    return;
}

$subId = isset($_GET['id']) ? sanitize(decipher($_GET['id'])) : null;
$submission = $subId ? callSubmission((int) $subId) : null;

if (!$submission) {
    require_once(root() . '/modules/error/no-results-found.php');
    return;
}

$canManage = canManageCallForSubmissions($userId, $stationId, $code);
$canRecommend = canRecommendCallSubmissions($userId, $stationId);
$canApprove = canApproveCallSubmissions($userId, $stationId);
$schoolInfo = schoolByHead($userId, DIVISION_ID);
$isOwnerSchool = $schoolInfo && (string) $schoolInfo['id'] === (string) $submission['school_id'];

if (!$canManage && !$canRecommend && !$canApprove && !$isOwnerSchool) {
    require_once(root() . '/modules/error/403.php');
    return;
}

messageAlert($showAlert, $message, $success);

$cfsId = (int) $submission['call_id'];
$attachments = callSubmissionAttachments((int) $submission['id']);
$projects = callSubmissionProjects((int) $submission['id']);
$isClosed = (bool) ($submission['call_is_closed'] ?? false);
$isRecalibrating = (bool) ($submission['is_recalibrating'] ?? false);
$isClosedForEdit = isSubmissionClosedForEditing($isClosed, $isRecalibrating);
$requiresDocs = (bool) ($submission['call_requires_documents'] ?? true);
$isOverdue = !empty($submission['call_due_date']) && strtotime($submission['call_due_date']) < strtotime(date('Y-m-d'));
$subStatus = $submission['status'] ?? 'Draft';
$isApproved = $subStatus === 'Approved';
$isRecommended = $subStatus === 'Recommended';
$isSubmitted = $subStatus === 'Submitted';
$isFinalized = isSubmissionLockedStatus($subStatus);
$canEdit = !$isClosedForEdit && !$isFinalized && $isOwnerSchool;

$pendingRecal = pendingRecalibrationRequest((int) $submission['id']);
$recalRequests = submissionRecalibrationRequests((int) $submission['id']);
$backups = submissionBackups((int) $submission['id']);
$latestDeclinedRecal = null;
foreach ($recalRequests as $rr) {
    if (($rr['status'] ?? '') === 'Declined') {
        $latestDeclinedRecal = $rr;
        break;
    }
    if (($rr['status'] ?? '') === 'Approved' || ($rr['status'] ?? '') === 'Pending') {
        break;
    }
}

$completeness = $requiresDocs ? submissionAttachmentCompleteness((int) $submission['id']) : ['types' => [], 'completed_types' => 0, 'total_types' => 0];
$agendaCompleteness = submissionProjectAgendaCompleteness(
    (int) $submission['id'],
    $submission['call_start_year'] ?? null,
    $submission['call_end_year'] ?? null
);
$reviewGate = submissionFinalizationReviewCheck((int) $submission['id']);
$reviewSummary = $reviewGate['summary'];
$needsAttention = (int) ($reviewSummary['outcomes_needing_attention'] ?? 0);
$avgProgress = ($isApproved && !empty($projects)) ? submissionAverageProgress((int) $submission['id']) : 0.0;
$avgProgressColor = projectProgressColor($avgProgress);

$backLink = ($isOwnerSchool && !$canManage)
    ? customUri('primedx', 'My Submissions')
    : customUri('primedx', 'Call for Submission Details', $cfsId);
?>

<div class="d-flex align-items-center justify-content-between flex-row mt-2 mb-3">
    <nav class="d-flex align-items-center flex-row m-0">
        <ol class="breadcrumb m-0 p-0 bg-transparent">
            <li class="breadcrumb-item"><a href="<?= "{$baseUri}/{$activeApp}" ?>">Dashboard</a></li>
            <?php if ($canManage): ?>
                <li class="breadcrumb-item">
                    <a href="<?= customUri('primedx', 'Call for Submissions') ?>">Call for Submissions</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="<?= customUri('primedx', 'Call for Submission Details', $cfsId) ?>">
                        <?= e($submission['call_title']) ?>
                    </a>
                </li>
            <?php else: ?>
                <li class="breadcrumb-item">
                    <a href="<?= customUri('primedx', 'My Submissions') ?>">My Submissions</a>
                </li>
            <?php endif; ?>
            <li class="breadcrumb-item active"><?= e($submission['school_name']) ?></li>
        </ol>
    </nav>
</div>

<div class="card border-left-primary shadow mb-4">
    <div class="card-header py-3">
        <?php contentTitleWithActions($submission['school_name'], function () use ($isClosedForEdit, $requiresDocs, $isOwnerSchool, $isSubmitted, $isRecommended, $isApproved, $canRecommend, $canApprove, $canEdit, $pendingRecal, $cfsId, $submission, $backLink, $attachments, $projects) {
            if ($canEdit) {
                if ($requiresDocs) {
                    modalButtonSplit(
                        uri() . '/modules/call-for-submission/save-document-file-dialog.php?id=' . cipher($cfsId),
                        'Upload File',
                        'fa-upload',
                        'Upload a document file',
                        'primary'
                    );
                }
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/save-submission-project-dialog.php?id=' . cipher($cfsId),
                    'Add Project',
                    'fa-plus-circle',
                    'Add a project',
                    'success'
                );
                if ($requiresDocs ? (!empty($attachments) || !empty($projects)) : !empty($projects)) {
                    modalButtonSplit(
                        uri() . '/modules/call-for-submission/submit-call-submission-dialog.php?id=' . cipher($submission['id']),
                        'Finalize & Submit',
                        'fa-paper-plane',
                        'Finalize and submit for ASDS recommendation',
                        'warning'
                    );
                }
            } elseif (!$isClosedForEdit && $isOwnerSchool && $isSubmitted) {
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/revert-call-submission-dialog.php?id=' . cipher($submission['id']),
                    'Revert to Draft',
                    'fa-undo',
                    'Unlock submission to make edits or revisions',
                    'warning'
                );
            }
            if ($isOwnerSchool && $isApproved) {
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/request-recalibration-dialog.php?id=' . cipher($submission['id']),
                    $pendingRecal ? 'Recalibration Pending' : 'Request Recalibration',
                    'fa-sync-alt',
                    $pendingRecal ? 'View or cancel pending recalibration request' : 'Request recalibration from ASDS with backup of approved submission',
                    $pendingRecal ? 'secondary' : 'warning'
                );
            }
            if ($canRecommend && $pendingRecal) {
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/review-recalibration-dialog.php?id=' . cipher($pendingRecal['id']),
                    'Review Recalibration',
                    'fa-sync-alt',
                    'Approve recalibration (creates backup) or decline request',
                    'warning'
                );
            }
            if ($canRecommend && $isSubmitted) {
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/recommend-call-submission-dialog.php?id=' . cipher($submission['id']),
                    'Recommend',
                    'fa-check-double',
                    'Recommend this finalized submission (ASDS)',
                    'success'
                );
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/return-call-submission-dialog.php?id=' . cipher($submission['id']),
                    'Return to Draft',
                    'fa-undo',
                    'Return submission to School Head with remarks',
                    'warning'
                );
            } elseif ($canRecommend && $isRecommended) {
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/return-call-submission-dialog.php?id=' . cipher($submission['id']),
                    'Return to Draft',
                    'fa-undo',
                    'Revoke recommendation and return to Draft with remarks',
                    'warning'
                );
            }
            if ($canApprove && $isRecommended) {
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/approve-call-submission-dialog.php?id=' . cipher($submission['id']),
                    'Approve',
                    'fa-check-circle',
                    'Approve this recommended submission (SDS)',
                    'success'
                );
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/sds-return-call-submission-dialog.php?id=' . cipher($submission['id']),
                    'Return to Draft',
                    'fa-undo',
                    'Return submission for revision with SDS remarks',
                    'warning'
                );
            } elseif ($canApprove && $isApproved) {
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/sds-return-call-submission-dialog.php?id=' . cipher($submission['id']),
                    'Return to Draft',
                    'fa-undo',
                    'Revoke approval and return to Draft with remarks',
                    'warning'
                );
            }
            linkButtonSplit($backLink, 'Back', 'fa-arrow-circle-left', 'Back', 'secondary');
        }); ?>
        <div class="small text-muted mt-2">
            <span><strong><?= e($submission['call_title']) ?></strong></span>
            <?php if (!empty($submission['call_start_year']) && !empty($submission['call_end_year'])): ?>
                <?php statusBadge(callSpanLabel($submission['call_start_year'], $submission['call_end_year']), 'info') ?>
            <?php endif; ?>
            <?php if (!$requiresDocs): ?>
                <?php statusBadge('SIIP', 'primary') ?>
            <?php endif; ?>
            <?php if ($isApproved): ?>
                <?php statusBadge('Approved', 'success') ?>
            <?php elseif ($isRecommended): ?>
                <?php statusBadge('Recommended · Pending SDS Approval', 'info') ?>
            <?php elseif ($isSubmitted): ?>
                <?php statusBadge('Pending ASDS Recommendation', 'primary') ?>
            <?php else: ?>
                <?php statusBadge('Draft', 'warning') ?>
            <?php endif; ?>
            <?php if ($isClosed): ?>
                <?php statusBadge('Closed', 'danger') ?>
            <?php else: ?>
                <?php statusBadge('Open', 'info') ?>
                <?php if ($isOverdue && !$isFinalized): ?>
                    <?php statusBadge('Overdue', 'warning') ?>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($isRecalibrating): ?>
                <?php statusBadge('Recalibration Mode', 'warning') ?>
            <?php endif; ?>
            <?php if ($pendingRecal): ?>
                <?php statusBadge('Recalibration Requested', 'warning') ?>
            <?php endif; ?>
            <?php if (!empty($backups)): ?>
                <?php statusBadge(count($backups) . ' ' . (count($backups) === 1 ? 'Approved Backup' : 'Approved Backups'), 'secondary') ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">School ID / Station</div>
                <div class="font-weight-bold text-dark"><?= e($submission['school_id']) ?></div>
                <div class="small text-muted"><?= e($submission['school_name']) ?></div>
            </div>
            <div class="col-md-3 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Due Date</div>
                <div class="font-weight-bold text-dark">
                    <?= !empty($submission['call_due_date']) ? toLongDate($submission['call_due_date']) : 'No deadline' ?>
                </div>
                <?php if (!empty($submission['call_start_year']) && !empty($submission['call_end_year'])): ?>
                    <small
                        class="text-muted"><?= e(callSpanLabel($submission['call_start_year'], $submission['call_end_year'])) ?></small>
                <?php endif; ?>
            </div>
            <div class="col-md-3 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">School Head</div>
                <div class="font-weight-bold text-dark">
                    <?= e($submission['submitted_by_name'] ?? 'School Head') ?>
                </div>
                <?php if ($isFinalized && !empty($submission['submitted_at'])): ?>
                    <small class="text-success font-weight-bold d-block">Submitted:
                        <?= toDatetime($submission['submitted_at'], ' ') ?></small>
                <?php else: ?>
                    <small class="text-muted d-block">Started: <?= toDatetime($submission['created_at'], ' ') ?></small>
                <?php endif; ?>
            </div>
            <div class="col-md-3 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Submission Totals</div>
                <div class="mt-1">
                    <?php $countA = count($attachments); ?>
                    <?php $countP = count($projects); ?>
                    <?php if ($requiresDocs || $countA > 0): ?>
                        <span class="badge badge-pill badge-primary px-2 py-1 mr-1">
                            <?= $countA ?>     <?= $countA === 1 ? 'file' : 'files' ?>
                        </span>
                    <?php endif; ?>
                    <span class="badge badge-pill badge-success px-2 py-1">
                        <?= $countP ?> <?= $countP === 1 ? 'project' : 'projects' ?>
                    </span>
                    <?php if ($isApproved && $countP > 0): ?>
                        <span class="badge badge-pill badge-<?= $avgProgressColor ?> px-2 py-1 ml-1"
                            title="Average implementation completion across all projects">
                            <?= e(formatProgressPercent($avgProgress)) ?> avg
                        </span>
                    <?php endif; ?>
                </div>
                <?php if ($isApproved && $countP > 0): ?>
                    <div class="progress mt-2" style="height: 6px;" title="Overall implementation completion: <?= e(formatProgressPercent($avgProgress)) ?>">
                        <div class="progress-bar bg-<?= $avgProgressColor ?>" role="progressbar"
                            style="width: <?= min(100, max(0, $avgProgress)) ?>%;"
                            aria-valuenow="<?= $avgProgress ?>" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                <?php endif; ?>
                <small class="text-muted d-block mt-1">Last updated: <?= toDate($submission['updated_at']) ?></small>
            </div>
        </div>

        <?php if ($completeness['total_types'] > 0): ?>
            <hr class="my-3">
            <div class="small d-flex align-items-center justify-content-between flex-wrap">
                <div class="font-weight-bold text-muted text-uppercase mr-2 mb-1 mb-md-0">
                    <i class="fas fa-tasks mr-1"></i>Document Checklist
                    (<?= $completeness['completed_types'] ?>/<?= $completeness['total_types'] ?>):
                </div>
                <div class="d-flex flex-wrap" style="gap: 6px;">
                    <?php foreach ($completeness['types'] as $ct):
                        $done = $ct['uploaded_count'] > 0;
                        ?>
                        <span class="badge badge-<?= $done ? 'success' : 'light border text-muted' ?> px-2 py-1">
                            <i class="fas fa-<?= $done ? 'check-circle' : 'circle' ?> mr-1"></i>
                            <?= e($ct['name']) ?><?= $done ? ' (' . $ct['uploaded_count'] . ')' : '' ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($agendaCompleteness['total_agendas'] > 0): ?>
            <hr class="my-3">
            <div class="small d-flex align-items-center justify-content-between flex-wrap">
                <div class="font-weight-bold text-muted text-uppercase mr-2 mb-1 mb-md-0">
                    <i class="fas fa-project-diagram mr-1"></i>Projects per Agenda
                    <?php if ($requiresDocs): ?>
                        (<?= $agendaCompleteness['completed_agendas'] ?>/<?= $agendaCompleteness['total_agendas'] ?> met &middot; min <?= $agendaCompleteness['min_per_agenda'] ?>/agenda):
                    <?php else: ?>
                        (<?= $agendaCompleteness['total_projects'] ?> total):
                    <?php endif; ?>
                </div>
                <div class="d-flex flex-wrap" style="gap: 6px;">
                    <?php foreach ($agendaCompleteness['agendas'] as $ag):
                        $cnt = $ag['project_count'];
                        if ($requiresDocs) {
                            $min = $ag['min_required'];
                            $badgeClass = $ag['is_complete'] ? 'success' : ($cnt > 0 ? 'warning' : 'light border text-muted');
                            $icon = $ag['is_complete'] ? 'check-circle' : ($cnt > 0 ? 'exclamation-circle' : 'circle');
                            $pillLabel = e($ag['name']) . " ({$cnt}/{$min})";
                            $pillTitle = e($ag['name']) . ": {$cnt} of {$min} minimum projects";
                        } else {
                            $badgeClass = $cnt > 0 ? 'info' : 'light border text-muted';
                            $icon = $cnt > 0 ? 'check-circle' : 'circle';
                            $pillLabel = e($ag['name']) . " ({$cnt})";
                            $pillTitle = e($ag['name']) . ": {$cnt} " . ($cnt === 1 ? 'project' : 'projects');
                        }
                        ?>
                        <span class="badge badge-<?= $badgeClass ?> px-2 py-1" title="<?= $pillTitle ?>">
                            <i class="fas fa-<?= $icon ?> mr-1"></i>
                            <?= $pillLabel ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!$isFinalized && $reviewGate['total_projects'] > 0):
            $appProjCnt = (int) $reviewGate['approved_projects'];
            $totProjCnt = (int) $reviewGate['total_projects'];
            $allProjApp = (bool) $reviewGate['allowed'];
            ?>
            <hr class="my-3">
            <div class="small d-flex align-items-center justify-content-between flex-wrap">
                <div class="font-weight-bold text-muted text-uppercase mr-2 mb-1 mb-md-0">
                    <i class="fas fa-clipboard-check mr-1"></i>CID / SGOD Project Approval
                    (<?= $appProjCnt ?>/<?= $totProjCnt ?> approved):
                </div>
                <div>
                    <?php if ($allProjApp): ?>
                        <span class="badge badge-success px-2 py-1">
                            <i class="fas fa-check-circle mr-1"></i>All projects approved &middot; Ready to finalize
                        </span>
                    <?php else: ?>
                        <span class="badge badge-warning px-2 py-1">
                            <i class="fas fa-hourglass-half mr-1"></i><?= $totProjCnt - $appProjCnt ?>
                            <?= ($totProjCnt - $appProjCnt) === 1 ? 'project' : 'projects' ?> pending CID/SGOD approval before finalization
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($isApproved): ?>
    <div class="alert alert-success px-3 py-2 mb-4 small d-flex align-items-start">
        <i class="fas fa-check-circle mt-1 mr-2 flex-shrink-0"></i>
        <div>
            <strong>Approved by Schools Division Superintendent</strong>
            <?php if (!empty($submission['approved_by_name'])): ?>
                &mdash; <?= e($submission['approved_by_name']) ?>
            <?php endif; ?>
            <?php if (!empty($submission['approved_at'])): ?>
                <span class="text-muted">(<?= toDatetime($submission['approved_at'], ' ') ?>)</span>
            <?php endif; ?>
            <?php if (!empty($submission['approval_remarks'])): ?>
                <div class="mt-1 text-dark" style="white-space: pre-wrap;"><strong>SDS Remarks:</strong> <?= e($submission['approval_remarks']) ?></div>
            <?php endif; ?>
            <?php if (!empty($submission['recommended_by_name']) || !empty($submission['recommended_at'])): ?>
                <div class="mt-1 text-muted">
                    Recommended by ASDS <?= e($submission['recommended_by_name'] ?? '') ?>
                    <?= !empty($submission['recommended_at']) ? 'on ' . toDatetime($submission['recommended_at'], ' ') : '' ?>
                    <?php if (!empty($submission['recommendation_remarks'])): ?>
                        &middot; <em><?= e($submission['recommendation_remarks']) ?></em>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <?php if ($isOwnerSchool && !empty($projects)): ?>
                <div class="mt-1 text-dark">
                    <i class="fas fa-chart-line mr-1 text-primary"></i>
                    You can now log implementation progress and remarks for each project in the <strong>Projects</strong> table below.
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php elseif ($isRecommended): ?>
    <div class="alert alert-info px-3 py-2 mb-4 small d-flex align-items-start">
        <i class="fas fa-check-double mt-1 mr-2 flex-shrink-0"></i>
        <div>
            <strong>Recommended by Assistant Schools Division Superintendent &mdash; Pending SDS Approval</strong>
            <?php if (!empty($submission['recommended_by_name'])): ?>
                &mdash; <?= e($submission['recommended_by_name']) ?>
            <?php endif; ?>
            <?php if (!empty($submission['recommended_at'])): ?>
                <span class="text-muted">(<?= toDatetime($submission['recommended_at'], ' ') ?>)</span>
            <?php endif; ?>
            <?php if ($canApprove): ?>
                <div class="mt-1 text-dark">Click <strong>Approve</strong> above to officially approve this submission, or <strong>Return to Draft</strong> if revisions are needed.</div>
            <?php endif; ?>
            <?php if (!empty($submission['recommendation_remarks'])): ?>
                <div class="mt-1 text-dark" style="white-space: pre-wrap;"><strong>ASDS Remarks:</strong> <?= e($submission['recommendation_remarks']) ?></div>
            <?php endif; ?>
        </div>
    </div>
<?php elseif ($isSubmitted): ?>
    <div class="alert alert-primary px-3 py-2 mb-4 small d-flex align-items-center justify-content-between flex-wrap">
        <div class="d-flex align-items-center mr-2">
            <i class="fas fa-hourglass-half mr-2 flex-shrink-0"></i>
            <span>
                <strong>Awaiting ASDS Recommendation.</strong>
                <?= $canRecommend
                    ? 'This submission has been finalized by the School Head. Click <strong>Recommend</strong> above to endorse it for SDS approval, or <strong>Return to Draft</strong> if revisions are needed.'
                    : ($isOwnerSchool && !$isClosedForEdit
                        ? 'This submission has been finalized and is pending ASDS recommendation. You can still revert back to Draft to make quick fixes while it has not yet been recommended.'
                        : 'This submission has been finalized and is pending recommendation by the Assistant Schools Division Superintendent.') ?>
            </span>
        </div>
        <?php if ($isOwnerSchool && !$isClosedForEdit): ?>
            <button type="button" class="btn btn-warning btn-sm mt-2 mt-md-0 flex-shrink-0" data-toggle="modal" data-target="#modal"
                onclick="loadData('<?= uri() ?>/modules/call-for-submission/revert-call-submission-dialog.php?id=<?= cipher($submission['id']) ?>')">
                <i class="fas fa-undo mr-1"></i>Revert to Draft
            </button>
        <?php endif; ?>
    </div>
<?php elseif (!empty($submission['approval_remarks'])): ?>
    <div class="alert alert-warning px-3 py-2 mb-4 small d-flex align-items-start">
        <i class="fas fa-undo mt-1 mr-2 flex-shrink-0"></i>
        <div>
            <strong>Returned to Draft by SDS</strong>
            <?php if (!empty($submission['approved_by_name'])): ?>
                (<?= e($submission['approved_by_name']) ?>)
            <?php endif; ?>:
            <div class="mt-1 text-dark" style="white-space: pre-wrap;"><?= e($submission['approval_remarks']) ?></div>
        </div>
    </div>
<?php elseif (!empty($submission['recommendation_remarks'])): ?>
    <div class="alert alert-warning px-3 py-2 mb-4 small d-flex align-items-start">
        <i class="fas fa-undo mt-1 mr-2 flex-shrink-0"></i>
        <div>
            <strong>Returned to Draft by ASDS</strong>
            <?php if (!empty($submission['recommended_by_name'])): ?>
                (<?= e($submission['recommended_by_name']) ?>)
            <?php endif; ?>:
            <div class="mt-1 text-dark" style="white-space: pre-wrap;"><?= e($submission['recommendation_remarks']) ?></div>
        </div>
    </div>
<?php endif; ?>

<?php if ($pendingRecal): ?>
    <div class="alert alert-warning px-3 py-2 mb-4 small d-flex align-items-start justify-content-between flex-wrap">
        <div class="mr-3">
            <i class="fas fa-sync-alt mr-1"></i>
            <strong>Recalibration Request Pending ASDS Review</strong>
            <span class="text-muted">(Requested by <?= e($pendingRecal['requested_by_name'] ?? 'School Head') ?> on <?= toDatetime($pendingRecal['created_at'], ' ') ?>)</span>
            <div class="mt-1 text-dark" style="white-space: pre-wrap;"><strong>Justification:</strong> <?= e($pendingRecal['reason']) ?></div>
        </div>
        <div class="mt-2 mt-md-0 flex-shrink-0">
            <?php if ($canRecommend): ?>
                <button type="button" class="btn btn-warning btn-sm" data-toggle="modal" data-target="#modal"
                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/review-recalibration-dialog.php?id=<?= cipher($pendingRecal['id']) ?>')">
                    <i class="fas fa-archive mr-1"></i>Review &amp; Back Up
                </button>
            <?php elseif ($isOwnerSchool): ?>
                <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#modal"
                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/request-recalibration-dialog.php?id=<?= cipher($submission['id']) ?>')">
                    View / Cancel Request
                </button>
            <?php endif; ?>
        </div>
    </div>
<?php elseif ($isRecalibrating && !$isFinalized): ?>
    <div class="alert alert-info px-3 py-2 mb-4 small d-flex align-items-start">
        <i class="fas fa-sync-alt mt-1 mr-2 flex-shrink-0"></i>
        <div>
            <strong>Recalibration Mode Active.</strong>
            Your previously approved submission has been safely archived in <strong>Approved Submission Backups</strong> below.
            Update your projects, objectives, outcomes, or documents as needed, then click <strong>Finalize &amp; Submit</strong> to route the recalibrated submission for ASDS recommendation and SDS approval.
        </div>
    </div>
<?php elseif ($isApproved && $latestDeclinedRecal): ?>
    <div class="alert alert-light border px-3 py-2 mb-4 small">
        <i class="fas fa-info-circle text-danger mr-1"></i>
        <strong>Last Recalibration Request Declined by ASDS</strong>
        <?php if (!empty($latestDeclinedRecal['reviewed_at'])): ?>
            (<?= toDatetime($latestDeclinedRecal['reviewed_at'], ' ') ?>)
        <?php endif; ?>:
        <span class="text-dark" style="white-space: pre-wrap;"><?= e($latestDeclinedRecal['review_remarks'] ?? '') ?></span>
    </div>
<?php endif; ?>

<?php if ($needsAttention > 0): ?>
    <div class="alert alert-danger px-3 py-2 mb-4 small d-flex justify-content-between">
        <i class="fas fa-exclamation-triangle mt-1 mr-2 flex-shrink-0"></i>
        <span><strong>CID / SGOD Evaluation Feedback:</strong>
            <?php
            $parts = [];
            if ((int) $reviewSummary['outcomes_for_revision'] > 0) {
                $n = (int) $reviewSummary['outcomes_for_revision'];
                $parts[] = "<strong>{$n}</strong> " . ($n === 1 ? 'outcome' : 'outcomes') . ' marked <em>For Revision</em>';
            }
            if ((int) $reviewSummary['outcomes_needs_clarification'] > 0) {
                $n = (int) $reviewSummary['outcomes_needs_clarification'];
                $parts[] = "<strong>{$n}</strong> " . ($n === 1 ? 'outcome' : 'outcomes') . ' marked <em>Needs Clarification</em>';
            }
            echo implode(' and ', $parts);
            ?>. Open the highlighted project(s) below to view evaluator remarks.
        </span>
    </div>
<?php endif; ?>

<!-- Uploaded Documents -->
<?php if ($requiresDocs || !empty($attachments)): ?>
    <div class="card border-left-info shadow mb-4">
        <div class="card-header py-3">
            <?php if ($canEdit && !empty($attachments)) {
                contentTitleWithModal('Documents (' . count($attachments) . ')', uri() . '/modules/call-for-submission/save-document-file-dialog.php?id=' . cipher($cfsId), 'Upload File', 'fa-upload', 'primary');
            } else {
                contentTitle('Documents (' . count($attachments) . ')');
            } ?>
        </div>
        <div class="card-body">
            <?php if (empty($attachments)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-folder-open fa-3x mb-2 text-gray-300 d-block"></i>
                    <p class="lead mb-1">No documents attached yet</p>
                    <p class="small text-muted">Upload supporting files, profiles, and annexes for this call for submission.</p>
                    <?php if ($canEdit): ?>
                        <?php modalButtonSplit(
                            uri() . '/modules/call-for-submission/save-document-file-dialog.php?id=' . cipher($cfsId),
                            'Upload File',
                            'fa-upload',
                            'Upload a document file',
                            'primary'
                        ) ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th width="5%" class="text-center">#</th>
                                <th width="65%">Document Type / Description / File</th>
                                <th width="15%" class="text-center">Uploaded On</th>
                                <th width="5%" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($attachments as $i => $att):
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
                                $fullPath = root() . '/' . ltrim($att['file_name'], '/\\');
                                $fileExists = !empty($att['file_name']) && file_exists($fullPath);
                                $downloadLabel = (!empty($att['description']) ? $att['description'] : ($att['attachment_type_name'] ?? 'document')) . '.' . $ext;
                                ?>
                                <tr>
                                    <td class="align-middle text-center small font-weight-bold text-muted"><?= $i + 1 ?></td>
                                    <td class="align-middle">
                                        <div class="badge badge-info"><?= e($att['attachment_type_name'] ?? 'Document') ?>
                                        </div>
                                        <div>
                                            <a href="<?= e($fileUrl) ?>" target="_blank"
                                                class="font-weight-bold d-inline-flex align-items-center" title="Preview file">
                                                <i class="fas fa-file-<?= $iconClass ?> mr-2 text-primary"></i>
                                                <span>
                                                    <?= !empty($att['description']) ? e($att['description']) : e(basename($att['file_name'])) ?>
                                                </span>
                                            </a>
                                        </div>
                                        <div class="badge badge-light border text-uppercase"><?= e($ext) ?></div>
                                    </td>
                                    <td class="align-middle text-center small text-muted">
                                        <?= toDatetime($att['created_at'], ' ') ?>
                                    </td>
                                    <td class="align-middle text-center">
                                        <div class="dropdown no-arrow">
                                            <?php dropdownEllipsis() ?>
                                            <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in">
                                                <?php
                                                if ($fileExists) {
                                                    previewLinkDropdownItem($fileUrl, 'Preview', 'fa-eye', 'Preview file');
                                                    downloadLinkDropdownItem($fileUrl, 'Download', 'fa-download', 'Download file', $downloadLabel, true);
                                                } else {
                                                    linkDropdownItem($fileUrl, 'View File', 'fa-eye', 'View or download file', true);
                                                }
                                                if ($canEdit) {
                                                    echo '<div class="dropdown-divider"></div>';
                                                    modalDropdownItem(
                                                        uri() . '/modules/call-for-submission/delete-submission-attachment-dialog.php?id=' . cipher($att['id']),
                                                        'Delete',
                                                        'fa-trash-alt',
                                                        'Delete attachment'
                                                    );
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Attached Projects -->
<div class="card border-left-success shadow mb-4">
    <div class="card-header py-3">
        <?php if ($canEdit && !empty($projects)) {
            contentTitleWithModal('Projects (' . count($projects) . ')', uri() . '/modules/call-for-submission/save-submission-project-dialog.php?id=' . cipher($cfsId), 'Add Project', 'fa-plus-circle', 'success');
        } else {
            contentTitle('Projects (' . count($projects) . ')');
        } ?>
    </div>
    <div class="card-body">
        <?php if (empty($projects)): ?>
            <div class="text-center text-muted py-4">
                <i class="fas fa-tasks fa-3x mb-2 text-gray-300 d-block"></i>
                <p class="lead mb-1">No projects attached yet</p>
                <p class="small text-muted">Add strategic school projects and manage their objectives and outcomes.</p>
                <?php if ($canEdit): ?>
                    <?php modalButtonSplit(
                        uri() . '/modules/call-for-submission/save-submission-project-dialog.php?id=' . cipher($cfsId),
                        'Add Project',
                        'fa-plus-circle',
                        'Add a project',
                        'success'
                    ) ?>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th width="5%" class="text-center align-middle">#</th>
                            <th width="<?= $isApproved ? '52%' : '70%' ?>" class="text-center align-middle">Agenda / Project Title / Timeline</th>
                            <th width="10%" class="text-center align-middle">Objectives</th>
                            <th width="<?= $isApproved ? '12%' : '10%' ?>" class="text-center align-middle">Outcomes &amp; Reviews</th>
                            <?php if ($isApproved): ?>
                                <th width="16%" class="text-center align-middle">Progress</th>
                            <?php endif; ?>
                            <th width="5%" class="text-center align-middle">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projects as $idx => $proj):
                            $objCount = countProjectObjectives((int) $proj['id']);
                            $outCount = countProjectOutcomesByProject((int) $proj['id']);
                            $projReviews = projectOutcomeReviewSummary((int) $proj['id']);
                            $projPct = round((float) ($proj['progress_percentage'] ?? 0), 2);
                            $projProgColor = projectProgressColor($projPct);
                            $projLogCount = $isApproved ? countProjectProgressLogs((int) $proj['id']) : 0;
                            $projFbSummary = $isApproved ? projectProgressFeedbackSummary((int) $proj['id']) : null;
                            ?>
                            <tr class="<?= $projReviews['outcomes_needing_attention'] > 0 ? 'table-warning' : '' ?>">
                                <td class="align-middle text-center small font-weight-bold text-muted"><?= $idx + 1 ?></td>
                                <td class="align-middle font-weight-bold">
                                    <div>
                                        <?php statusBadge($proj['agenda_name'] ?? 'Agenda', 'secondary') ?>
                                    </div>
                                    <div>
                                        <a href="<?= customUri('primedx', 'Submission Project Details', $proj['id']) ?>"
                                            title="View project objectives and outcomes">
                                            <?= e($proj['title']) ?>
                                        </a>
                                    </div>
                                    <div class="small text-muted">
                                        <?= e($proj['start_year']) ?> &ndash; <?= e($proj['end_year']) ?>
                                    </div>
                                </td>

                                <td class="align-middle text-center">
                                    <a href="<?= customUri('primedx', 'Submission Project Details', $proj['id']) ?>"
                                        class="badge badge-pill badge-<?= $objCount > 0 ? 'info' : 'secondary' ?> px-2 py-1"
                                        title="View objectives">
                                        <?= $objCount ?>         <?= $objCount === 1 ? 'objective' : 'objectives' ?>
                                    </a>
                                </td>
                                <td class="align-middle text-center">
                                    <a href="<?= customUri('primedx', 'Submission Project Details', $proj['id']) ?>"
                                        class="badge badge-pill badge-<?= $outCount > 0 ? 'success' : 'secondary' ?> px-2 py-1"
                                        title="View outcomes and evaluations">
                                        <?= $outCount ?>         <?= $outCount === 1 ? 'outcome' : 'outcomes' ?>
                                    </a>
                                    <?php if ($projReviews['total_reviews'] > 0): ?>
                                        <div class="mt-1">
                                            <?php if ($projReviews['outcomes_for_revision'] > 0): ?>
                                                <span class="badge badge-danger"><?= $projReviews['outcomes_for_revision'] ?> For
                                                    Revision</span>
                                            <?php endif; ?>
                                            <?php if ($projReviews['outcomes_needs_clarification'] > 0): ?>
                                                <span class="badge badge-warning"><?= $projReviews['outcomes_needs_clarification'] ?>
                                                    Clarification</span>
                                            <?php endif; ?>
                                            <?php if ($projReviews['approved_reviews'] > 0 && $projReviews['outcomes_needing_attention'] === 0): ?>
                                                <span class="badge badge-success"><?= $projReviews['approved_reviews'] ?>
                                                    Approved</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <?php if ($isApproved): ?>
                                    <td class="align-middle text-center">
                                        <div class="d-flex justify-content-between align-items-center small mb-1">
                                            <span class="font-weight-bold text-<?= $projProgColor ?>"><?= e(formatProgressPercent($projPct)) ?></span>
                                            <a href="#" data-toggle="modal" data-target="#modal"
                                                onclick="loadData('<?= uri() ?>/modules/call-for-submission/view-project-progress-history-dialog.php?id=<?= cipher($proj['id']) ?>')"
                                                class="text-muted" title="View progress history">
                                                <i class="fas fa-history mr-1"></i><?= $projLogCount ?>
                                            </a>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-<?= $projProgColor ?>" role="progressbar"
                                                style="width: <?= min(100, max(0, $projPct)) ?>%;"
                                                aria-valuenow="<?= $projPct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                        <?php if ($projFbSummary && $projFbSummary['total_feedback'] > 0):
                                            $fbBadgeColor = progressFeedbackStatusColor($projFbSummary['latest_status'] ?? 'On Track');
                                            ?>
                                            <div class="mt-1">
                                                <a href="#" data-toggle="modal" data-target="#modal"
                                                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/view-project-progress-history-dialog.php?id=<?= cipher($proj['id']) ?>')"
                                                    class="badge badge-<?= $fbBadgeColor ?>"
                                                    title="View CID/SGOD monitoring feedback">
                                                    <i class="fas fa-comments mr-1"></i><?= $projFbSummary['total_feedback'] ?>
                                                    <?= e($projFbSummary['latest_status'] === 'Needs Technical Assistance' ? 'Needs TA' : ($projFbSummary['latest_status'] ?? 'Feedback')) ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($isOwnerSchool): ?>
                                            <div class="mt-1">
                                                <a href="#" data-toggle="modal" data-target="#modal"
                                                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/update-project-progress-dialog.php?id=<?= cipher($proj['id']) ?>')"
                                                    class="small font-weight-bold text-primary">
                                                    <i class="fas fa-chart-line mr-1"></i>Update
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td class="align-middle text-center">
                                    <div class="dropdown no-arrow">
                                        <?php dropdownEllipsis() ?>
                                        <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in">
                                            <?php
                                            linkDropdownItem(
                                                customUri('primedx', 'Submission Project Details', $proj['id']),
                                                'View',
                                                'fa-eye',
                                                'View project details, objectives, and outcomes'
                                            );
                                            if ($isApproved) {
                                                if ($isOwnerSchool) {
                                                    modalDropdownItem(
                                                        uri() . '/modules/call-for-submission/update-project-progress-dialog.php?id=' . cipher($proj['id']),
                                                        'Update Progress',
                                                        'fa-chart-line',
                                                        'Log implementation completion percentage and remarks'
                                                    );
                                                }
                                                modalDropdownItem(
                                                    uri() . '/modules/call-for-submission/view-project-progress-history-dialog.php?id=' . cipher($proj['id']),
                                                    'Progress History',
                                                    'fa-history',
                                                    'View all logged implementation progress updates'
                                                );
                                            }
                                            if ($canEdit) {
                                                modalDropdownItem(
                                                    uri() . '/modules/call-for-submission/save-submission-project-dialog.php?project_id=' . cipher($proj['id']),
                                                    'Edit',
                                                    'fa-pencil-alt',
                                                    'Edit project'
                                                );
                                                echo '<div class="dropdown-divider"></div>';
                                                modalDropdownItem(
                                                    uri() . '/modules/call-for-submission/delete-submission-project-dialog.php?id=' . cipher($proj['id']),
                                                    'Delete',
                                                    'fa-trash-alt',
                                                    'Delete project'
                                                );
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($backups) || !empty($recalRequests)): ?>
<!-- Approved Submission Backups & Recalibration History -->
<div class="card border-left-info shadow mb-4" id="submission-backups">
    <div class="card-header py-3">
        <?php contentTitle('Approved Submission Backups (' . count($backups) . ') & Recalibration History') ?>
    </div>
    <div class="card-body">
        <?php if (!empty($backups)): ?>
            <h6 class="font-weight-bold text-info small text-uppercase mb-2">
                <i class="fas fa-archive mr-1"></i>Archived Approved Snapshots (<?= count($backups) ?>)
            </h6>
            <div class="table-responsive mb-3">
                <table class="table table-sm table-hover mb-0" width="100%" cellspacing="0">
                    <thead>
                        <tr class="small text-muted">
                            <th width="10%" class="text-center">Revision</th>
                            <th width="28%">Backup Label &amp; Approval</th>
                            <th width="34%">Recalibration Reason</th>
                            <th width="16%">Backed Up On</th>
                            <th width="12%" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($backups as $bak): ?>
                            <tr>
                                <td class="align-middle text-center">
                                    <span class="badge badge-info px-2 py-1">Rev. <?= (int) $bak['revision_no'] ?></span>
                                </td>
                                <td class="align-middle small">
                                    <div class="font-weight-bold text-dark"><?= e($bak['label']) ?></div>
                                    <?php if (!empty($bak['approved_at'])): ?>
                                        <div class="text-success">
                                            Approved <?= toDatetime($bak['approved_at'], ' ') ?>
                                            <?= !empty($bak['approved_by_name']) ? 'by ' . e($bak['approved_by_name']) : '' ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle small text-dark" style="white-space: pre-wrap;">
                                    <?= !empty($bak['recalibration_reason']) ? e(toTruncate($bak['recalibration_reason'], 160)) : '<span class="text-muted">—</span>' ?>
                                </td>
                                <td class="align-middle small text-muted">
                                    <?= toDatetime($bak['created_at'], ' ') ?>
                                    <?php if (!empty($bak['backed_up_by_name'])): ?>
                                        <div>by <?= e($bak['backed_up_by_name']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle text-center">
                                    <button type="button" class="btn btn-outline-info btn-sm" data-toggle="modal" data-target="#modal"
                                        onclick="loadData('<?= uri() ?>/modules/call-for-submission/view-submission-backup-dialog.php?id=<?= cipher($bak['id']) ?>')">
                                        <i class="fas fa-eye mr-1"></i>View
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if (!empty($recalRequests)): ?>
            <h6 class="font-weight-bold text-secondary small text-uppercase mb-2">
                <i class="fas fa-history mr-1"></i>Recalibration Requests Log (<?= count($recalRequests) ?>)
            </h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0" width="100%" cellspacing="0">
                    <thead>
                        <tr class="small text-muted">
                            <th width="16%">Date Requested</th>
                            <th width="36%">Justification</th>
                            <th width="14%" class="text-center">Status</th>
                            <th width="34%">ASDS Review &amp; Backup</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recalRequests as $rr):
                            $rrColor = $rr['status'] === 'Approved'
                                ? 'success'
                                : ($rr['status'] === 'Declined'
                                    ? 'danger'
                                    : ($rr['status'] === 'Cancelled' ? 'secondary' : 'warning'));
                            ?>
                            <tr>
                                <td class="align-middle small text-muted">
                                    <?= toDatetime($rr['created_at'], ' ') ?>
                                    <div><?= e($rr['requested_by_name'] ?? 'School Head') ?></div>
                                </td>
                                <td class="align-middle small text-dark" style="white-space: pre-wrap;"><?= e($rr['reason']) ?></td>
                                <td class="align-middle text-center">
                                    <?php statusBadge($rr['status'], $rrColor) ?>
                                </td>
                                <td class="align-middle small">
                                    <?php if (!empty($rr['reviewed_by_name'])): ?>
                                        <div class="font-weight-bold text-dark">
                                            <?= e($rr['reviewed_by_name']) ?>
                                            <?= !empty($rr['reviewed_at']) ? '<span class="text-muted font-weight-normal">(' . toDatetime($rr['reviewed_at'], ' ') . ')</span>' : '' ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($rr['review_remarks'])): ?>
                                        <div class="text-muted" style="white-space: pre-wrap;"><?= e($rr['review_remarks']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($rr['backup_id'])): ?>
                                        <a href="#" data-toggle="modal" data-target="#modal" class="font-weight-bold text-info"
                                            onclick="loadData('<?= uri() ?>/modules/call-for-submission/view-submission-backup-dialog.php?id=<?= cipher($rr['backup_id']) ?>'); return false;">
                                            <i class="fas fa-archive mr-1"></i>View Rev. <?= (int) ($rr['backup_revision_no'] ?? 1) ?> Backup
                                        </a>
                                    <?php elseif ($rr['status'] === 'Pending' && $canRecommend): ?>
                                        <button type="button" class="btn btn-warning btn-sm py-0 px-2" data-toggle="modal" data-target="#modal"
                                            onclick="loadData('<?= uri() ?>/modules/call-for-submission/review-recalibration-dialog.php?id=<?= cipher($rr['id']) ?>')">
                                            Review Request
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>