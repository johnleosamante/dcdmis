<?php
// modules/call-for-submission/school-page.php
// School Heads: View calls for submission, upload document files, attach projects, and finalize submissions

$schoolInfo = schoolByHead($userId, DIVISION_ID);
if (!$isPrimedx || !$schoolInfo) {
    require_once(root() . '/modules/error/403.php');
    return;
}

$schoolId = $schoolInfo['id'];
$schoolName = $schoolInfo['name'];

messageAlert($showAlert, $message, $success);

$allCalls = callForSubmissions();
$submissionMap = [];

foreach ($allCalls as $c) {
    $sub = callSubmissionBySchool((int) $c['id'], $schoolId);
    if ($sub) {
        $submissionMap[$c['id']] = $sub;
    }
}
?>

<div class="d-flex align-items-center justify-content-between flex-row mt-2 mb-3">
    <nav class="d-flex align-items-center flex-row m-0">
        <ol class="breadcrumb m-0 p-0 bg-transparent">
            <li class="breadcrumb-item"><a href="<?= "{$baseUri}/{$activeApp}" ?>">Dashboard</a></li>
            <li class="breadcrumb-item active">My Submissions</li>
        </ol>
    </nav>
</div>

<div class="alert alert-info d-flex align-items-center py-2 mb-3 small">
    <i class="fas fa-school fa-fw mr-2"></i>
    <span>Submitting for: <strong><?= e($schoolName) ?> (ID: <?= e($schoolId) ?>)</strong></span>
</div>

<?php if (empty($allCalls)): ?>
    <div class="card border-left-secondary shadow mb-4">
        <div class="card-body text-center py-5 text-muted">
            <i class="fas fa-inbox fa-3x mb-3 text-gray-300"></i>
            <p class="lead mb-0">No calls for submission have been posted yet.</p>
            <p class="small">Please check back later.</p>
        </div>
    </div>
<?php else: ?>
    <?php foreach ($allCalls as $cfs):
        $cfsIdCurrent = (int) $cfs['id'];
        $isOverdue = !empty($cfs['due_date']) && strtotime($cfs['due_date']) < strtotime(date('Y-m-d'));
        $isClosed = (bool) $cfs['is_closed'];
        $requiresDocs = (bool) ($cfs['requires_documents'] ?? true);
        $existingSub = $submissionMap[$cfsIdCurrent] ?? null;
        $subId = $existingSub ? (int) $existingSub['id'] : null;
        $isRecalibrating = $existingSub && (bool) ($existingSub['is_recalibrating'] ?? false);
        $isClosedForEdit = isSubmissionClosedForEditing($isClosed, $isRecalibrating);
        $attachments = ($subId && $requiresDocs) ? callSubmissionAttachments($subId) : ($subId ? callSubmissionAttachments($subId) : []);
        $projects = $subId ? callSubmissionProjects($subId) : [];
        $hasContent = !empty($existingSub) && (!empty($attachments) || !empty($projects) || $isRecalibrating);
        $subStatus = $existingSub['status'] ?? 'Draft';
        $isApproved = $hasContent && $subStatus === 'Approved';
        $isRecommended = $hasContent && $subStatus === 'Recommended';
        $isSubmitted = $hasContent && $subStatus === 'Submitted';
        $isFinalized = $hasContent && isSubmissionLockedStatus($subStatus);
        $isDraft = $hasContent && !$isFinalized;
        $canEditCall = !$isClosedForEdit && !$isFinalized;
        $pendingRecal = $subId ? pendingRecalibrationRequest($subId) : null;
        $backupCount = $subId ? countSubmissionBackups($subId) : 0;

        $completeness = ($subId && $requiresDocs) ? submissionAttachmentCompleteness($subId) : null;
        $agendaCompleteness = $subId
            ? submissionProjectAgendaCompleteness($subId, $cfs['start_year'] ?? null, $cfs['end_year'] ?? null)
            : null;
        $reviewGate = $subId ? submissionFinalizationReviewCheck($subId) : null;
        $reviewSummary = $reviewGate ? $reviewGate['summary'] : null;
        $needsAttention = (int) ($reviewSummary['outcomes_needing_attention'] ?? 0);
        $avgProgress = ($isApproved && !empty($projects)) ? submissionAverageProgress($subId) : 0.0;
        $avgProgressColor = projectProgressColor($avgProgress);

        $cardBorderColor = $isApproved
            ? 'success'
            : ($isRecommended
                ? 'info'
                : ($isSubmitted
                    ? ($needsAttention > 0 ? 'warning' : 'primary')
                    : ($isDraft ? 'info' : ($isClosed ? 'secondary' : ($isOverdue ? 'warning' : 'primary')))));
        ?>
        <div class="card border-left-<?= $cardBorderColor ?> shadow mb-4">
            <div class="card-header py-3">
                <?php contentTitleWithActions($cfs['title'], function () use ($isClosedForEdit, $requiresDocs, $cfs, $existingSub, $hasContent, $isSubmitted, $isApproved, $isFinalized, $isDraft, $pendingRecal) {
                    if (!$isClosedForEdit && $hasContent && !$isFinalized) {
                        if ($requiresDocs) {
                            modalButtonSplit(
                                uri() . '/modules/call-for-submission/save-document-file-dialog.php?id=' . cipher($cfs['id']),
                                'Upload File',
                                'fa-upload',
                                'Upload a document file',
                                'primary'
                            );
                        }
                        modalButtonSplit(
                            uri() . '/modules/call-for-submission/save-submission-project-dialog.php?id=' . cipher($cfs['id']),
                            'Add Project',
                            'fa-plus-circle',
                            'Add a project',
                            'success'
                        );
                    }
                    if (!$isClosedForEdit && $isDraft && $existingSub) {
                        modalButtonSplit(
                            uri() . '/modules/call-for-submission/submit-call-submission-dialog.php?id=' . cipher($existingSub['id']),
                            'Finalize & Submit',
                            'fa-paper-plane',
                            'Finalize and submit for ASDS recommendation',
                            'warning'
                        );
                    }
                    if (!$isClosedForEdit && $isSubmitted && $existingSub) {
                        modalButtonSplit(
                            uri() . '/modules/call-for-submission/revert-call-submission-dialog.php?id=' . cipher($existingSub['id']),
                            'Revert to Draft',
                            'fa-undo',
                            'Unlock submission to make edits or revisions',
                            'warning'
                        );
                    }
                    if ($isApproved && $existingSub) {
                        modalButtonSplit(
                            uri() . '/modules/call-for-submission/request-recalibration-dialog.php?id=' . cipher($existingSub['id']),
                            $pendingRecal ? 'Recalibration Pending' : 'Request Recalibration',
                            'fa-sync-alt',
                            $pendingRecal ? 'View or cancel pending recalibration request' : 'Request recalibration from ASDS with backup of approved submission',
                            $pendingRecal ? 'secondary' : 'warning'
                        );
                    }
                    if ($existingSub) {
                        linkButtonSplit(
                            customUri('primedx', 'School Submission Details', $existingSub['id']),
                            'View Details',
                            'fa-eye',
                            'View full submission details',
                            'info'
                        );
                    }
                }); ?>
                <div class="mt-2">
                    <?php if (!empty($cfs['start_year']) && !empty($cfs['end_year'])): ?>
                        <?php statusBadge(callSpanLabel($cfs['start_year'], $cfs['end_year']), 'info'); ?>
                    <?php endif; ?>
                    <?php if (!$requiresDocs): ?>
                        <?php statusBadge('SIIP', 'primary'); ?>
                    <?php endif; ?>
                    <?php if ($isClosed): ?>
                        <?php statusBadge('Closed', 'danger'); ?>
                    <?php endif; ?>
                    <?php if ($isApproved): ?>
                        <?php statusBadge('Approved', 'success'); ?>
                        <?php if (!empty($projects)): ?>
                            <?php statusBadge('Progress: ' . formatProgressPercent($avgProgress), $avgProgressColor); ?>
                        <?php endif; ?>
                    <?php elseif ($isRecommended): ?>
                        <?php statusBadge('Recommended · Pending SDS Approval', 'info'); ?>
                    <?php elseif ($isSubmitted): ?>
                        <?php statusBadge('Pending ASDS Recommendation', 'primary'); ?>
                    <?php elseif ($isDraft): ?>
                        <?php statusBadge('Draft', 'warning'); ?>
                    <?php elseif (!$isClosed): ?>
                        <?php statusBadge('Pending', 'info'); ?>
                    <?php endif; ?>
                    <?php if (!$isClosed && $isOverdue && !$isFinalized): ?>
                        <?php statusBadge('Overdue', 'warning'); ?>
                    <?php endif; ?>
                    <?php if ($needsAttention > 0): ?>
                        <?php statusBadge($needsAttention . ' ' . ($needsAttention === 1 ? 'Outcome Needs Attention' : 'Outcomes Need Attention'), 'danger'); ?>
                    <?php endif; ?>
                    <?php if ($isRecalibrating): ?>
                        <?php statusBadge('Recalibrating', 'warning'); ?>
                    <?php endif; ?>
                    <?php if ($pendingRecal): ?>
                        <?php statusBadge('Recalibration Requested', 'warning'); ?>
                    <?php endif; ?>
                    <?php if ($backupCount > 0): ?>
                        <?php statusBadge($backupCount . ' ' . ($backupCount === 1 ? 'Backup' : 'Backups'), 'secondary'); ?>
                    <?php endif; ?>
                </div>
                <small class="text-muted d-block mt-1">
                    Due: <?= !empty($cfs['due_date']) ? toLongDate($cfs['due_date']) : 'No deadline' ?>
                    <?php if ($isApproved && !empty($existingSub['approved_at'])): ?>
                        &middot; <span class="text-success font-weight-bold">Approved:
                            <?= toDatetime($existingSub['approved_at'], ' ') ?></span>
                    <?php elseif ($isRecommended && !empty($existingSub['recommended_at'])): ?>
                        &middot; <span class="text-info font-weight-bold">Recommended:
                            <?= toDatetime($existingSub['recommended_at'], ' ') ?></span>
                    <?php elseif ($isSubmitted && !empty($existingSub['submitted_at'])): ?>
                        &middot; <span class="text-primary font-weight-bold">Submitted:
                            <?= toDatetime($existingSub['submitted_at'], ' ') ?></span>
                    <?php endif; ?>
                </small>
                <?php if (!empty($cfs['description'])): ?>
                    <div class="small text-muted mt-1">
                        <?= nl2br(e($cfs['description'])) ?>
                    </div>
                <?php endif ?>
            </div>

            <div class="card-body">
                <?php if ($isClosedForEdit): ?>
                    <div class="alert alert-light border text-center py-2 mb-<?= !$hasContent ? '0' : '3' ?> small">
                        <i class="fas fa-lock text-danger mr-1"></i>
                        <strong>This call for submission has been closed.</strong>
                        <?= $isApproved
                            ? 'New submissions and plan edits are disabled; implementation progress updates and recalibration requests remain active below.'
                            : 'Further uploads or modifications are disabled.' ?>
                    </div>
                <?php endif; ?>

                <?php if ($pendingRecal): ?>
                    <div class="alert alert-warning border py-2 mb-3 small">
                        <i class="fas fa-sync-alt mr-1"></i>
                        <strong>Recalibration Request Pending ASDS Review</strong> (submitted
                        <?= toDatetime($pendingRecal['created_at'], ' ') ?>).
                        Your current approved submission will be automatically backed up once approved by ASDS.
                    </div>
                <?php elseif ($isRecalibrating && $isDraft): ?>
                    <div class="alert alert-info border py-2 mb-3 small">
                        <i class="fas fa-sync-alt mr-1"></i>
                        <strong>Recalibration Mode Active.</strong> Your previous approved submission has been backed up. Revise
                        your targets below and click <strong>Finalize &amp; Submit</strong> when ready for ASDS recommendation and
                        SDS approval.
                    </div>
                <?php endif; ?>

                <?php if ($isApproved): ?>
                    <div class="alert alert-success border py-2 mb-3 small">
                        <i class="fas fa-check-circle mr-1"></i>
                        <strong>Approved by Schools Division Superintendent</strong>
                        <?php if (!empty($existingSub['approved_by_name'])): ?>
                            (<?= e($existingSub['approved_by_name']) ?>)
                        <?php endif; ?>
                        <?php if (!empty($existingSub['approved_at'])): ?>
                            on <?= toDatetime($existingSub['approved_at'], ' ') ?>
                        <?php endif; ?>.
                        <?php if (!empty($existingSub['approval_remarks'])): ?>
                            <div class="mt-1 text-dark" style="white-space: pre-wrap;"><strong>SDS Remarks:</strong>
                                <?= e($existingSub['approval_remarks']) ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($projects)): ?>
                            <div class="mt-1 text-dark">
                                <i class="fas fa-chart-line mr-1 text-primary"></i>
                                Implementation phase active (overall average: <strong
                                    class="text-<?= $avgProgressColor ?>"><?= e(formatProgressPercent($avgProgress)) ?></strong>).
                                Update each project's completion percentage and remarks below.
                            </div>
                        <?php endif; ?>
                    </div>
                <?php elseif ($isRecommended): ?>
                    <div class="alert alert-info border py-2 mb-3 small">
                        <i class="fas fa-check-double mr-1"></i>
                        <strong>Recommended by ASDS &mdash; Pending SDS Approval</strong>
                        <?php if (!empty($existingSub['recommended_by_name'])): ?>
                            (<?= e($existingSub['recommended_by_name']) ?>)
                        <?php endif; ?>
                        <?php if (!empty($existingSub['recommended_at'])): ?>
                            on <?= toDatetime($existingSub['recommended_at'], ' ') ?>
                        <?php endif; ?>.
                        <?php if (!empty($existingSub['recommendation_remarks'])): ?>
                            <div class="mt-1 text-dark" style="white-space: pre-wrap;"><strong>ASDS Remarks:</strong>
                                <?= e($existingSub['recommendation_remarks']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php elseif ($isSubmitted && !$isClosedForEdit): ?>
                    <div
                        class="alert alert-primary border py-2 mb-3 small d-flex align-items-center justify-content-between flex-wrap">
                        <span class="mr-2">
                            <i class="fas fa-hourglass-half mr-1"></i>
                            <strong>Submission Finalized &mdash; Pending ASDS Recommendation.</strong> Files and projects are locked
                            while awaiting recommendation from the Assistant Schools Division Superintendent. Need a quick fix?
                            Revert back to Draft before ASDS recommends it.
                        </span>
                        <button type="button" class="btn btn-warning btn-sm mt-1 mt-md-0 flex-shrink-0" data-toggle="modal"
                            data-target="#modal"
                            onclick="loadData('<?= uri() ?>/modules/call-for-submission/revert-call-submission-dialog.php?id=<?= cipher($existingSub['id']) ?>')">
                            <i class="fas fa-undo mr-1"></i>Revert to Draft
                        </button>
                    </div>
                <?php elseif ($isDraft && !$isClosedForEdit): ?>
                    <?php if (!empty($existingSub['approval_remarks'])): ?>
                        <div class="alert alert-warning border py-2 mb-3 small">
                            <i class="fas fa-undo mr-1"></i>
                            <strong>Returned to Draft by SDS</strong>
                            <?php if (!empty($existingSub['approved_by_name'])): ?>
                                (<?= e($existingSub['approved_by_name']) ?>)
                            <?php endif; ?>:
                            <div class="mt-1 text-dark" style="white-space: pre-wrap;"><?= e($existingSub['approval_remarks']) ?></div>
                        </div>
                    <?php elseif (!empty($existingSub['recommendation_remarks'])): ?>
                        <div class="alert alert-warning border py-2 mb-3 small">
                            <i class="fas fa-undo mr-1"></i>
                            <strong>Returned to Draft by ASDS</strong>
                            <?php if (!empty($existingSub['recommended_by_name'])): ?>
                                (<?= e($existingSub['recommended_by_name']) ?>)
                            <?php endif; ?>:
                            <div class="mt-1 text-dark" style="white-space: pre-wrap;"><?= e($existingSub['recommendation_remarks']) ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning border py-2 px-3 mb-3 small d-flex align-items-start">
                            <i class="fas fa-edit mr-2 mt-2"></i>
                            <div>
                                <strong>Draft in Progress.</strong> Your submission is not finalized yet. Once all
                                <?= $requiresDocs ? 'chapters, projects, objectives, and outcomes' : 'programs, projects, objectives, and outcomes' ?>
                                are ready and all CID/SGOD reviews are taken action and approved, click <strong>Finalize &amp;
                                    Submit</strong> for ASDS recommendation.
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($needsAttention > 0): ?>
                    <div
                        class="alert alert-danger border py-2 mb-3 small d-flex align-items-center justify-content-between flex-wrap">
                        <div>
                            <i class="fas fa-exclamation-triangle mr-1"></i>
                            <strong>Evaluator Feedback Requires Attention:</strong>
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
                            ?>
                            by CID/SGOD evaluators. Open the highlighted project(s) below to view remarks.
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($hasContent && (($completeness && $completeness['total_types'] > 0) || ($agendaCompleteness && $agendaCompleteness['total_agendas'] > 0))): ?>
                    <div class="bg-light border rounded p-2 mb-4 small">
                        <?php if ($completeness && $completeness['total_types'] > 0): ?>
                            <div class="d-flex align-items-center justify-content-between flex-wrap">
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
                                            <?= e($ct['name']) ?>                     <?= $done ? ' (' . $ct['uploaded_count'] . ')' : '' ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($completeness && $completeness['total_types'] > 0 && $agendaCompleteness && $agendaCompleteness['total_agendas'] > 0): ?>
                            <hr class="my-2">
                        <?php endif; ?>

                        <?php if ($agendaCompleteness && $agendaCompleteness['total_agendas'] > 0): ?>
                            <div class="d-flex align-items-center justify-content-between flex-wrap">
                                <div class="font-weight-bold text-muted text-uppercase mr-2 mb-1 mb-md-0">
                                    <i class="fas fa-project-diagram mr-1"></i>Projects per Agenda
                                    <?php if ($requiresDocs): ?>
                                        (<?= $agendaCompleteness['completed_agendas'] ?>/<?= $agendaCompleteness['total_agendas'] ?> met
                                        &middot; min <?= $agendaCompleteness['min_per_agenda'] ?>/agenda):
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

                        <?php if ($isDraft && $reviewGate && $reviewGate['total_projects'] > 0):
                            $appProjCnt = (int) $reviewGate['approved_projects'];
                            $totProjCnt = (int) $reviewGate['total_projects'];
                            $allProjApp = (bool) $reviewGate['allowed'];
                            ?>
                            <hr class="my-2">
                            <div class="d-flex align-items-center justify-content-between flex-wrap">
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
                <?php endif; ?>

                <?php if ($hasContent): ?>
                    <?php if ($requiresDocs || !empty($attachments)): ?>
                        <div class="mb-4">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <h6 class="font-weight-bold text-primary mb-0">
                                    Documents (<?= count($attachments) ?>)
                                </h6>
                                <?php if (!$isClosedForEdit && $hasContent && !$isFinalized) { ?>
                                    <div>
                                        <?php
                                        modalButtonSplit(
                                            uri() . '/modules/call-for-submission/save-document-file-dialog.php?id=' . cipher($cfs['id']),
                                            'Upload File',
                                            'fa-upload',
                                            'Upload a document file',
                                            'primary'
                                        );
                                        ?>
                                    </div>
                                <?php } ?>
                            </div>

                            <?php if (empty($attachments)): ?>
                                <div class="alert alert-light border small text-muted text-center py-3 mb-0">
                                    No uploaded documents for this call yet.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0" width="100%" cellspacing="0">
                                        <thead>
                                            <tr>
                                                <th width="5%" class="text-center">#</th>
                                                <th width="90%">Document Type / Description</th>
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
                                                    <td class="align-middle text-center small font-weight-bold text-muted">
                                                        <?= $i + 1 ?>
                                                    </td>
                                                    <td class="align-middle">
                                                        <div>
                                                            <span class="badge badge-info">
                                                                <?= e($att['attachment_type_name'] ?? 'Document') ?>
                                                            </span>
                                                        </div>
                                                        <div>
                                                            <a href="<?= e($fileUrl) ?>" target="_blank"
                                                                class="font-weight-bold d-inline-flex align-items-center" title="Preview file">
                                                                <i class="fas fa-file-<?= $iconClass ?> mr-2 text-primary"></i>
                                                                <span>
                                                                    <?= !empty($att['description']) ? e($att['description']) : e(basename($att['file_name'])) ?>
                                                                </span>
                                                            </a>
                                                            <span class="badge badge-light border text-uppercase ml-1">
                                                                <?= e($ext) ?>
                                                            </span>
                                                            <div class="small text-muted">
                                                                <?= toDatetime($att['created_at'], ' ') ?>
                                                            </div>
                                                        </div>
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
                                                                    linkDropdownItem($fileUrl, 'View', 'fa-eye', 'View file', true);
                                                                }
                                                                if ($canEditCall) {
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
                    <?php endif; ?>

                    <div>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="font-weight-bold text-success mb-0">
                                <?= $requiresDocs ? 'Projects' : 'Programs &amp; Projects' ?> (<?= count($projects) ?>)
                            </h6>
                            <?php if (!$isClosedForEdit && $hasContent && !$isFinalized) { ?>
                                <div>
                                    <?php
                                    modalButtonSplit(
                                        uri() . '/modules/call-for-submission/save-submission-project-dialog.php?id=' . cipher($cfs['id']),
                                        'Add Project',
                                        'fa-plus-circle',
                                        'Add a project',
                                        'success'
                                    );
                                    ?>
                                </div>
                            <?php } ?>
                        </div>

                        <?php if (empty($projects)): ?>
                            <div class="alert alert-light border small text-muted text-center py-3 mb-0">
                                No projects attached to this submission yet.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th width="5%">#</th>
                                            <th width="<?= $isApproved ? '55%' : '70%' ?>">Agenda / Project Title / Timeline</th>
                                            <th width="10%" class="text-center">Objectives</th>
                                            <th width="10%" class="text-center">Outcomes &amp; Reviews
                                            </th>
                                            <?php if ($isApproved): ?>
                                                <th width="15%" class="text-center">Progress</th>
                                            <?php endif; ?>
                                            <th width="5%" class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($projects as $proj):
                                            $projCount = 0;
                                            $objCount = countProjectObjectives((int) $proj['id']);
                                            $outCount = countProjectOutcomesByProject((int) $proj['id']);
                                            $projReviews = projectOutcomeReviewSummary((int) $proj['id']);
                                            $projPct = round((float) ($proj['progress_percentage'] ?? 0), 2);
                                            $projProgColor = projectProgressColor($projPct);
                                            $projLogCount = $isApproved ? countProjectProgressLogs((int) $proj['id']) : 0;
                                            $projFbSummary = $isApproved ? projectProgressFeedbackSummary((int) $proj['id']) : null;
                                            ?>
                                            <tr class="<?= $projReviews['outcomes_needing_attention'] > 0 ? 'table-warning' : '' ?>">
                                                <td class="align-middle text-center">
                                                    <?= ++$projCount ?>
                                                </td>
                                                <td class="align-middle">
                                                    <div>
                                                        <?php statusBadge($proj['agenda_name'] ?? 'Agenda', 'secondary') ?>
                                                    </div>
                                                    <div class="font-weight-bold">
                                                        <a href="<?= customUri('primedx', 'Submission Project Details', $proj['id']) ?>"
                                                            title="View project objectives and outcomes">
                                                            <?= e($proj['title']) ?>
                                                        </a>
                                                    </div>
                                                    <div class="small text-muted">
                                                        <?= e($proj['start_year']) ?>&ndash;<?= e($proj['end_year']) ?>
                                                    </div>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <a href="<?= customUri('primedx', 'Submission Project Details', $proj['id']) ?>"
                                                        class="badge badge-pill badge-<?= $objCount > 0 ? 'info' : 'secondary' ?> px-2 py-1"
                                                        title="Manage objectives">
                                                        <?= $objCount ?>                     <?= $objCount === 1 ? 'objective' : 'objectives' ?>
                                                    </a>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <a href="<?= customUri('primedx', 'Submission Project Details', $proj['id']) ?>"
                                                        class="badge badge-pill badge-<?= $outCount > 0 ? 'success' : 'secondary' ?> px-2 py-1"
                                                        title="Manage outcomes and view reviews">
                                                        <?= $outCount ?>                     <?= $outCount === 1 ? 'outcome' : 'outcomes' ?>
                                                    </a>
                                                    <?php if ($projReviews['total_reviews'] > 0): ?>
                                                        <div class="mt-1">
                                                            <?php if ($projReviews['outcomes_for_revision'] > 0): ?>
                                                                <span class="badge badge-danger" title="Outcomes marked For Revision">
                                                                    <?= $projReviews['outcomes_for_revision'] ?> For Revision
                                                                </span>
                                                            <?php endif; ?>
                                                            <?php if ($projReviews['outcomes_needs_clarification'] > 0): ?>
                                                                <span class="badge badge-warning" title="Outcomes needing clarification">
                                                                    <?= $projReviews['outcomes_needs_clarification'] ?> Clarification
                                                                </span>
                                                            <?php endif; ?>
                                                            <?php if ($projReviews['approved_reviews'] > 0 && $projReviews['outcomes_needing_attention'] === 0): ?>
                                                                <span class="badge badge-success" title="Approved outcome evaluations">
                                                                    <?= $projReviews['approved_reviews'] ?> Approved
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </td>
                                                <?php if ($isApproved): ?>
                                                    <td class="align-middle text-center">
                                                        <div class="d-flex justify-content-between align-items-center small mb-1">
                                                            <span
                                                                class="font-weight-bold text-<?= $projProgColor ?>"><?= e(formatProgressPercent($projPct)) ?></span>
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
                                                        <div class="mt-1">
                                                            <a href="#" data-toggle="modal" data-target="#modal"
                                                                onclick="loadData('<?= uri() ?>/modules/call-for-submission/update-project-progress-dialog.php?id=<?= cipher($proj['id']) ?>')"
                                                                class="small font-weight-bold text-primary">
                                                                <i class="fas fa-chart-line mr-1"></i>Update
                                                            </a>
                                                        </div>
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
                                                                'View project objectives, outcomes, and reviews'
                                                            );
                                                            if ($isApproved) {
                                                                modalDropdownItem(
                                                                    uri() . '/modules/call-for-submission/update-project-progress-dialog.php?id=' . cipher($proj['id']),
                                                                    'Update Progress',
                                                                    'fa-chart-line',
                                                                    'Log implementation completion percentage and remarks'
                                                                );
                                                                modalDropdownItem(
                                                                    uri() . '/modules/call-for-submission/view-project-progress-history-dialog.php?id=' . cipher($proj['id']),
                                                                    'Progress History',
                                                                    'fa-history',
                                                                    'View all logged implementation progress updates'
                                                                );
                                                            }
                                                            if ($canEditCall) {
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
                <?php elseif (!$isClosed): ?>
                    <div class="text-center text-muted py-3">
                        <i
                            class="fas fa-<?= $requiresDocs ? 'cloud-upload-alt' : 'project-diagram' ?> fa-2x mb-2 text-gray-300 d-block"></i>
                        <p class="lead mb-1">Your school has not started a submission for this call yet</p>
                        <p class="small text-muted mb-3">
                            <?php if ($requiresDocs): ?>
                                Upload a document file or add a project to begin a draft. Once all projects are approved by CID/SGOD, click <strong>Finalize &amp; Submit</strong>.
                            <?php else: ?>
                                No document upload is required. Add your additional programs or projects to begin a draft. Once all projects are approved by CID/SGOD, click <strong>Finalize &amp; Submit</strong>.
                            <?php endif; ?>
                        </p>
                        <div class="d-flex justify-content-center flex-wrap">
                            <?php if ($requiresDocs): ?>
                                <div class="mr-2">
                                    <?php modalButtonSplit(
                                        uri() . '/modules/call-for-submission/save-document-file-dialog.php?id=' . cipher($cfs['id']),
                                        'Upload File',
                                        'fa-upload',
                                        'Upload a document file',
                                        'primary'
                                    ) ?>
                                </div>
                            <?php endif; ?>
                            <div>
                                <?php modalButtonSplit(
                                    uri() . '/modules/call-for-submission/save-submission-project-dialog.php?id=' . cipher($cfs['id']),
                                    'Add Project',
                                    'fa-plus-circle',
                                    'Add a project',
                                    'success'
                                ) ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>