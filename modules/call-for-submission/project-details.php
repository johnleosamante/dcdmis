<?php
// modules/call-for-submission/project-details.php
// Project details page with full CRUD facility for project objectives and outcomes

if (!$isPrimedx) {
    require_once(root() . '/modules/error/403.php');
    return;
}

$projectId = isset($_GET['id']) ? sanitize(decipher($_GET['id'])) : null;
$project = $projectId ? callSubmissionProject((int) $projectId) : null;

if (!$project) {
    require_once(root() . '/modules/error/no-results-found.php');
    return;
}

$canManage = canManageCallForSubmissions($userId, $stationId, $code);
$canRecommend = canRecommendCallSubmissions($userId, $stationId);
$canApprove = canApproveCallSubmissions($userId, $stationId);
$canMonitor = canMonitorProjectProgress($userId, $stationId, $code);
$canViewDivision = $canManage || $canRecommend || $canApprove;
$schoolInfo = schoolByHead($userId, DIVISION_ID);
$isOwnerSchool = $schoolInfo && (string) $schoolInfo['id'] === (string) $project['school_id'];
$subStatus = $project['submission_status'] ?? 'Draft';
$isApproved = $subStatus === 'Approved';
$canMonitorThisProject = $canMonitor && $isApproved;

if (!$canViewDivision && !$isOwnerSchool && !$canMonitorThisProject) {
    require_once(root() . '/modules/error/403.php');
    return;
}

messageAlert($showAlert, $message, $success);

$objectives = projectObjectives((int) $project['id']);
$allProjectOutcomes = projectOutcomesByProject((int) $project['id']);
$totalOutcomes = count($allProjectOutcomes);
$availablePhases = availableOutcomePhases($project['start_year'], $project['end_year']);
$phaseCounts = [];
foreach ($allProjectOutcomes as $po) {
    $pk = $po['phase'] ?? 'Immediate';
    $phaseCounts[$pk] = ($phaseCounts[$pk] ?? 0) + 1;
}
$isClosed = (bool) ($project['call_is_closed'] ?? false);
$isRecalibrating = (bool) ($project['submission_is_recalibrating'] ?? false);
$isClosedForEdit = isSubmissionClosedForEditing($isClosed, $isRecalibrating);
$isRecommended = $subStatus === 'Recommended';
$isFinalized = isSubmissionLockedStatus($subStatus);
$canEdit = !$isClosedForEdit && !$isFinalized && $isOwnerSchool;
$canUpdateProgress = $isApproved && $isOwnerSchool;
$currentPct = round((float) ($project['progress_percentage'] ?? 0), 2);
$progressColor = projectProgressColor($currentPct);
$progressLogs = ($isApproved || $currentPct > 0) ? projectProgressLogs((int) $project['id']) : [];
$feedbackList = ($isApproved || $currentPct > 0) ? projectProgressFeedbackList((int) $project['id']) : [];

$isMonitorOnlyView = !$canViewDivision && !$isOwnerSchool && $canMonitorThisProject;
$backLink = $isMonitorOnlyView
    ? customUri('primedx', 'Project Progress Monitoring')
    : customUri('primedx', 'School Submission Details', $project['submission_id']);
?>

<div class="d-flex align-items-center justify-content-between flex-row mt-2 mb-3">
    <nav class="d-flex align-items-center flex-row m-0">
        <ol class="breadcrumb m-0 p-0 bg-transparent">
            <li class="breadcrumb-item"><a href="<?= "{$baseUri}/{$activeApp}" ?>">Dashboard</a></li>
            <?php if ($canViewDivision): ?>
                <li class="breadcrumb-item">
                    <a href="<?= customUri('primedx', 'Call for Submissions') ?>">Call for Submissions</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="<?= customUri('primedx', 'Call for Submission Details', $project['call_id']) ?>">
                        <?= e($project['call_title']) ?>
                    </a>
                </li>
                <li class="breadcrumb-item">
                    <a href="<?= $backLink ?>"><?= e($project['school_name']) ?></a>
                </li>
            <?php elseif ($isOwnerSchool): ?>
                <li class="breadcrumb-item">
                    <a href="<?= customUri('primedx', 'My Submissions') ?>">My Submissions</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="<?= $backLink ?>"><?= e($project['school_name']) ?></a>
                </li>
            <?php else: ?>
                <li class="breadcrumb-item">
                    <a href="<?= customUri('primedx', 'Project Progress Monitoring') ?>">Progress Monitoring</a>
                </li>
            <?php endif; ?>
            <li class="breadcrumb-item active"><?= e($project['title']) ?></li>
        </ol>
    </nav>
</div>

<!-- Project Overview Card -->
<div class="card border-left-primary shadow mb-4">
    <div class="card-header py-3">
        <?php contentTitleWithActions($project['title'], function () use ($canEdit, $canUpdateProgress, $canMonitorThisProject, $isMonitorOnlyView, $isClosedForEdit, $isOwnerSchool, $subStatus, $project, $backLink) {
            if ($canUpdateProgress) {
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/update-project-progress-dialog.php?id=' . cipher($project['id']),
                    'Update Progress',
                    'fa-chart-line',
                    'Log implementation completion percentage and remarks',
                    'primary'
                );
            }
            if (!$isClosedForEdit && $isOwnerSchool && $subStatus === 'Submitted') {
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/revert-call-submission-dialog.php?id=' . cipher($project['submission_id']),
                    'Revert to Draft',
                    'fa-undo',
                    'Revert finalized submission back to editing state before ASDS recommendation',
                    'warning'
                );
            }
            if ($canMonitorThisProject) {
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/save-progress-feedback-dialog.php?project_id=' . cipher($project['id']),
                    'Give Feedback',
                    'fa-comment-dots',
                    'Submit CID/SGOD monitoring status and technical assistance feedback',
                    'info'
                );
            }
            if ($canEdit) {
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/save-submission-project-dialog.php?project_id=' . cipher($project['id']),
                    'Edit',
                    'fa-pencil-alt',
                    'Edit project',
                    'info'
                );
                modalButtonSplit(
                    uri() . '/modules/call-for-submission/delete-submission-project-dialog.php?id=' . cipher($project['id']),
                    'Delete',
                    'fa-trash-alt',
                    'Delete project',
                    'danger'
                );
            }
            linkButtonSplit($backLink, 'Back', 'fa-arrow-circle-left', $isMonitorOnlyView ? 'Back to Progress Monitoring' : 'Back to submission', 'secondary');
        }); ?>
        <div class="mt-2">
            <?php statusBadge($project['agenda_name'] ?? 'Project Agenda', 'secondary') ?>
            <?php statusBadge($project['start_year'] . ' - ' . $project['end_year'], 'primary') ?>
            <?php statusBadge($isApproved ? 'Approved' : ($isRecommended ? 'Recommended · Pending SDS Approval' : ($isFinalized ? 'Pending ASDS Recommendation' : 'Draft')), $isApproved ? 'success' : ($isRecommended ? 'info' : ($isFinalized ? 'primary' : 'warning'))) ?>
            <?php statusBadge($isClosed ? 'Closed' : 'Open', $isClosed ? 'danger' : 'info') ?>
            <?php if ($isApproved): ?>
                <?php statusBadge('Progress: ' . formatProgressPercent($currentPct), $progressColor) ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Project Agenda</div>
                <div class="font-weight-bold text-dark"><?= e($project['agenda_name'] ?? 'N/A') ?></div>
                <?php if (!empty($project['agenda_description'])): ?>
                    <small class="text-muted"><?= e($project['agenda_description']) ?></small>
                <?php endif; ?>
            </div>
            <div class="col-md-3 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Call for Submission</div>
                <div class="font-weight-bold text-dark"><?= e($project['call_title']) ?></div>
                <?php if (!empty($project['call_start_year']) && !empty($project['call_end_year'])): ?>
                    <small class="text-muted"><?= e(callSpanLabel($project['call_start_year'], $project['call_end_year'])) ?></small>
                <?php endif; ?>
            </div>
            <div class="col-md-3 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Submitting School</div>
                <div class="font-weight-bold text-dark"><?= e($project['school_name']) ?></div>
                <small class="text-muted">School ID: <?= e($project['school_id']) ?></small>
            </div>
            <div class="col-md-3 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Created By &amp; Date</div>
                <div class="small font-weight-bold text-dark"><?= e($project['created_by_name'] ?? 'School Head') ?></div>
                <small class="text-muted d-block"><?= toDatetime($project['created_at'], ' ') ?></small>
            </div>
        </div>
    </div>
</div>

<!-- Project Overview Card End -->
<?php if ($isApproved || !empty($progressLogs)): ?>
<!-- Implementation Progress & History Card -->
<div class="card border-left-<?= $progressColor ?> shadow mb-4" id="implementation-progress">
    <div class="card-header py-3">
        <?php if ($canUpdateProgress) {
            contentTitleWithModal(
                'Implementation Progress & History (' . formatProgressPercent($currentPct) . ')',
                uri() . '/modules/call-for-submission/update-project-progress-dialog.php?id=' . cipher($project['id']),
                'Update Progress',
                'fa-chart-line',
                'primary'
            );
        } else {
            contentTitle('Implementation Progress & History (' . formatProgressPercent($currentPct) . ')');
        } ?>
    </div>
    <div class="card-body">
        <div class="row align-items-center mb-3">
            <div class="col-md-8 mb-2 mb-md-0">
                <div class="d-flex justify-content-between align-items-center small mb-1">
                    <span class="font-weight-bold text-uppercase text-muted">
                        Completion Status:
                        <span class="text-<?= $progressColor ?>"><?= e(projectProgressStatusLabel($currentPct)) ?></span>
                    </span>
                    <span class="font-weight-bold text-<?= $progressColor ?>"><?= e(formatProgressPercent($currentPct)) ?></span>
                </div>
                <div class="progress" style="height: 16px;">
                    <div class="progress-bar bg-<?= $progressColor ?>" role="progressbar"
                        style="width: <?= min(100, max(0, $currentPct)) ?>%;"
                        aria-valuenow="<?= $currentPct ?>" aria-valuemin="0" aria-valuemax="100">
                        <?php if ($currentPct >= 15): ?>
                            <?= e(formatProgressPercent($currentPct)) ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-md-4 text-md-right small text-muted">
                <div>
                    <i class="fas fa-history mr-1"></i>
                    <strong><?= count($progressLogs) ?></strong> <?= count($progressLogs) === 1 ? 'logged update' : 'logged updates' ?>
                </div>
                <?php if (!empty($progressLogs)): ?>
                    <div>Last update: <?= toDatetime($progressLogs[0]['created_at'], ' ') ?></div>
                <?php elseif ($canUpdateProgress): ?>
                    <div>Click <strong>Update Progress</strong> to log initial completion.</div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($progressLogs)): ?>
            <div class="alert alert-light border text-center text-muted small py-3 mb-0">
                <i class="fas fa-clipboard-list mr-1"></i>
                No implementation progress entries recorded yet.
                <?= $canUpdateProgress ? 'Log your first progress percentage and remarks above.' : '' ?>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0" width="100%" cellspacing="0">
                    <thead>
                        <tr class="small text-muted">
                            <th width="5%" class="text-center">#</th>
                            <th width="16%">Date &amp; Time</th>
                            <th width="18%" class="text-center">Progress Change</th>
                            <th width="<?= $canMonitorThisProject ? '37%' : '44%' ?>">Remarks / Accomplishments</th>
                            <th width="16%">Updated By</th>
                            <?php if ($canMonitorThisProject): ?>
                                <th width="8%" class="text-center">Action</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($progressLogs as $logIdx => $log):
                            $prevPct = round((float) ($log['previous_percentage'] ?? 0), 2);
                            $newPct = round((float) ($log['progress_percentage'] ?? 0), 2);
                            $delta = round($newPct - $prevPct, 2);
                            $deltaColor = $delta > 0 ? 'success' : ($delta < 0 ? 'danger' : 'secondary');
                            $deltaText = $delta > 0
                                ? '+' . formatProgressPercent($delta)
                                : ($delta < 0 ? '-' . formatProgressPercent(abs($delta)) : 'No change');
                            ?>
                            <tr>
                                <td class="align-middle text-center small font-weight-bold text-muted"><?= count($progressLogs) - $logIdx ?></td>
                                <td class="align-middle small text-muted">
                                    <?= toDatetime($log['created_at'], ' ') ?>
                                    <?php if ($logIdx === 0): ?>
                                        <div><span class="badge badge-light border text-primary">Latest</span></div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle text-center">
                                    <span class="badge badge-<?= projectProgressColor($newPct) ?> px-2 py-1">
                                        <?= e(formatProgressPercent($prevPct)) ?> &rarr; <?= e(formatProgressPercent($newPct)) ?>
                                    </span>
                                    <div class="mt-1">
                                        <span class="badge badge-pill badge-<?= $deltaColor ?>"><?= e($deltaText) ?></span>
                                    </div>
                                </td>
                                <td class="align-middle small text-dark" style="white-space: pre-wrap;"><?= e($log['remarks']) ?></td>
                                <td class="align-middle small"><?= e($log['updated_by_name'] ?? 'School Head') ?></td>
                                <?php if ($canMonitorThisProject): ?>
                                    <td class="align-middle text-center">
                                        <button type="button" class="btn btn-outline-info btn-sm py-0 px-2"
                                            data-toggle="modal" data-target="#modal"
                                            onclick="loadData('<?= uri() ?>/modules/call-for-submission/save-progress-feedback-dialog.php?project_id=<?= cipher($project['id']) ?>&log_id=<?= cipher($log['id']) ?>')"
                                            title="Give feedback on this progress update">
                                            <i class="fas fa-comment-dots"></i>
                                        </button>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- CID / SGOD Monitoring Feedback Card -->
<div class="card border-left-info shadow mb-4" id="monitoring-feedback">
    <div class="card-header py-3">
        <?php if ($canMonitorThisProject) {
            contentTitleWithModal(
                'CID / SGOD Monitoring Feedback (' . count($feedbackList) . ')',
                uri() . '/modules/call-for-submission/save-progress-feedback-dialog.php?project_id=' . cipher($project['id']),
                'Give Feedback',
                'fa-comment-dots',
                'info'
            );
        } else {
            contentTitle('CID / SGOD Monitoring Feedback (' . count($feedbackList) . ')');
        } ?>
    </div>
    <div class="card-body">
        <?php if (empty($feedbackList)): ?>
            <div class="alert alert-light border text-center text-muted small py-3 mb-0">
                <i class="fas fa-comments mr-1"></i>
                No CID or SGOD monitoring feedback has been posted for this project yet.
                <?= $canMonitorThisProject ? 'Click <strong>Give Feedback</strong> above to post observations or technical assistance notes.' : '' ?>
            </div>
        <?php else: ?>
            <?php foreach ($feedbackList as $fb):
                $fbColor = progressFeedbackStatusColor($fb['status']);
                $divColor = ($fb['functional_division_id'] ?? '') === 'CID' ? 'primary' : 'info';
                $isMyFb = $canMonitorThisProject && (string) $fb['reviewer_id'] === (string) $userId;
                ?>
                <div class="card border-left-<?= $fbColor ?> mb-2">
                    <div class="card-body py-2 px-3 small">
                        <div class="d-flex align-items-center justify-content-between flex-wrap mb-1">
                            <div>
                                <strong class="text-dark"><?= e($fb['reviewer_name'] ?? 'Monitor') ?></strong>
                                <?php if (!empty($fb['reviewer_position'])): ?>
                                    <span class="text-muted">&middot; <?= e($fb['reviewer_position']) ?></span>
                                <?php endif; ?>
                                <span class="ml-1"><?php statusBadge($fb['functional_division_id'], $divColor) ?></span>
                            </div>
                            <div class="mt-1 mt-md-0">
                                <?php statusBadge($fb['status'], $fbColor) ?>
                                <span class="badge badge-light border ml-1">At <?= e(formatProgressPercent($fb['progress_percentage_snapshot'])) ?></span>
                            </div>
                        </div>
                        <div class="bg-light border rounded p-2 text-dark my-1" style="white-space: pre-wrap;"><?= e($fb['feedback']) ?></div>
                        <div class="d-flex align-items-center justify-content-between text-muted">
                            <span>
                                <i class="far fa-clock mr-1"></i><?= toDatetime($fb['updated_at'] ?: $fb['created_at'], ' ') ?>
                                <?php if (!empty($fb['progress_log_id']) && isset($fb['log_progress_percentage'])): ?>
                                    &middot; Re: <?= e(formatProgressPercent($fb['log_previous_percentage'] ?? 0)) ?> &rarr; <?= e(formatProgressPercent($fb['log_progress_percentage'])) ?>
                                <?php endif; ?>
                            </span>
                            <?php if ($isMyFb): ?>
                                <span>
                                    <a href="#" data-toggle="modal" data-target="#modal" class="text-info mr-2"
                                        onclick="loadData('<?= uri() ?>/modules/call-for-submission/save-progress-feedback-dialog.php?feedback_id=<?= cipher($fb['id']) ?>'); return false;">
                                        <i class="fas fa-pencil-alt mr-1"></i>Edit
                                    </a>
                                    <a href="#" data-toggle="modal" data-target="#modal" class="text-danger"
                                        onclick="loadData('<?= uri() ?>/modules/call-for-submission/delete-progress-feedback-dialog.php?id=<?= cipher($fb['id']) ?>'); return false;">
                                        <i class="fas fa-trash-alt mr-1"></i>Delete
                                    </a>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<!-- Project Objectives & Outcomes Card -->
<div class="card border-left-success shadow mb-4">
    <div class="card-header py-3">
        <?php if ($canEdit && !empty($objectives)) {
            contentTitleWithModal('Objectives (' . count($objectives) . ') & Outcomes (' . $totalOutcomes . ')', uri() . '/modules/call-for-submission/save-project-objective-dialog.php?project_id=' . cipher($project['id']), 'Add Objective', 'fa-plus', 'success');
        } else {
            contentTitle('Objectives (' . count($objectives) . ') & Outcomes (' . $totalOutcomes . ')');
        } ?>
    </div>
    <div class="card-body">
        <?php if ($isClosedForEdit): ?>
            <div class="alert alert-light border py-2 small mb-3">
                <i class="fas fa-lock mr-1 text-danger"></i> This call for submission has been closed. Objectives and outcomes are view-only.
            </div>
        <?php elseif ($isRecalibrating && !$isFinalized && $isOwnerSchool): ?>
            <div class="alert alert-info border py-2 small mb-3">
                <i class="fas fa-sync-alt mr-1"></i> <strong>Recalibration Mode Active:</strong> You may update objectives and outcomes for this project, then finalize your recalibrated submission for re-approval.
            </div>
        <?php elseif ($isApproved && $isOwnerSchool): ?>
            <div class="alert alert-success border py-2 small mb-3">
                <i class="fas fa-check-circle mr-1"></i> This submission has been officially approved by the Schools Division Superintendent. Objectives and outcomes are view-only.
            </div>
        <?php elseif ($isRecommended && $isOwnerSchool): ?>
            <div class="alert alert-info border py-2 small mb-3">
                <i class="fas fa-check-double mr-1"></i> This submission has been recommended by the Assistant Schools Division Superintendent and is pending SDS approval. Objectives and outcomes are view-only.
            </div>
        <?php elseif ($isFinalized && $isOwnerSchool): ?>
            <div class="alert alert-light border py-2 small mb-3 d-flex align-items-center justify-content-between flex-wrap">
                <span>
                    <i class="fas fa-hourglass-half mr-1 text-primary"></i> Your school submission is finalized and awaiting ASDS recommendation. Revert to <strong>Draft</strong> to edit objectives or outcomes.
                </span>
                <button type="button" class="btn btn-warning btn-sm mt-1 mt-md-0" data-toggle="modal" data-target="#modal"
                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/revert-call-submission-dialog.php?id=<?= cipher($project['submission_id']) ?>')">
                    <i class="fas fa-undo mr-1"></i>Revert to Draft
                </button>
            </div>
        <?php endif; ?>

        <?php if (!empty($availablePhases)): ?>
            <div class="bg-light border rounded p-2 mb-3 small d-flex align-items-center justify-content-between flex-wrap">
                <div class="font-weight-bold text-muted text-uppercase mr-2 mb-1 mb-md-0">
                    <i class="fas fa-layer-group mr-1"></i>Outcome Horizons (<?= e(callSpanLabel($project['start_year'], $project['end_year'])) ?>):
                </div>
                <div class="d-flex flex-wrap" style="gap: 6px;">
                    <?php foreach ($availablePhases as $pk => $meta):
                        $cnt = $phaseCounts[$pk] ?? 0;
                        ?>
                        <span class="badge badge-<?= $cnt > 0 ? $meta['color'] : 'light border text-muted' ?> px-2 py-1">
                            <?= e($meta['short']) ?> (<?= e($meta['sy_label'] ?? schoolYearLabel($meta['year'])) ?>): <strong><?= $cnt ?></strong>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if (empty($objectives)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-bullseye fa-3x mb-3 text-gray-300"></i>
                <p class="lead mb-1">No objectives added to this project yet.</p>
                <p class="small text-muted mb-3">
                    Add project objectives first, then attach expected outcomes under each objective.
                </p>
                <?php if ($canEdit): ?>
                    <div class="text-center">
                        <?php modalButtonSplit(
                            uri() . '/modules/call-for-submission/save-project-objective-dialog.php?project_id=' . cipher($project['id']),
                            'Add Objective',
                            'fa-plus',
                            'Add project objective',
                            'success'
                        ) ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php foreach ($objectives as $i => $obj):
                $outcomes = projectOutcomesByObjective((int) $obj['id']);
                ?>
                <div class="card border-left-info mb-3">
                    <div class="card-header py-2 bg-light d-flex align-items-center justify-content-between flex-wrap">
                        <div class="mr-2">
                            <span class="badge badge-info mr-1">Objective <?= $i + 1 ?></span>
                            <span class="font-weight-bold text-dark"><?= e($obj['description']) ?></span>
                        </div>
                        <?php if ($canEdit): ?>
                            <div class="d-flex align-items-center mt-1 mt-md-0">
                                <div class="mr-2">
                                    <?php modalButtonSplit(
                                        uri() . '/modules/call-for-submission/save-project-outcome-dialog.php?objective_id=' . cipher($obj['id']),
                                        'Add Outcome',
                                        'fa-plus',
                                        'Add outcome under this objective',
                                        'success'
                                    ) ?>
                                </div>
                                <div class="dropdown no-arrow">
                                    <?php dropdownEllipsis() ?>
                                    <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in">
                                        <?php
                                        modalDropdownItem(
                                            uri() . '/modules/call-for-submission/save-project-objective-dialog.php?id=' . cipher($obj['id']),
                                            'Edit Objective',
                                            'fa-pencil-alt',
                                            'Edit objective'
                                        );
                                        echo '<div class="dropdown-divider"></div>';
                                        modalDropdownItem(
                                            uri() . '/modules/call-for-submission/delete-project-objective-dialog.php?id=' . cipher($obj['id']),
                                            'Delete Objective',
                                            'fa-trash-alt',
                                            'Delete objective and its outcomes'
                                        );
                                        ?>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-body py-2">
                        <?php if (empty($outcomes)): ?>
                            <div class="small text-muted py-2">
                                No outcomes added under this objective yet.
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover mb-0" width="100%" cellspacing="0">
                                    <thead>
                                        <tr class="small text-muted">
                                            <th width="5%" class="text-center">#</th>
                                            <th width="20%">Phase / Year</th>
                                            <th width="36%">Outcome</th>
                                            <th width="13%" class="text-center">Reviews</th>
                                            <th width="12%">Added By</th>
                                            <th width="9%">Date Added</th>
                                            <?php if ($canEdit): ?>
                                                <th width="5%" class="text-center">Action</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($outcomes as $j => $out):
                                            $outReviews = projectOutcomeReviews((int) $out['id']);
                                            $revCount = count($outReviews);
                                            $outPhase = $out['phase'] ?? 'Immediate';
                                            $outYear = $out['target_year'] ?? null;
                                            ?>
                                            <tr>
                                                <td class="align-middle text-center small font-weight-bold text-muted"><?= $j + 1 ?></td>
                                                <td class="align-middle">
                                                    <?php statusBadge(outcomePhaseLabel($outPhase, $outYear), outcomePhaseColor($outPhase)) ?>
                                                </td>
                                                <td class="align-middle">
                                                    <div class="text-dark" style="white-space: pre-wrap;"><?= e($out['description']) ?></div>
                                                </td>
                                                <td class="align-middle text-center">
                                                    <a href="#" data-toggle="modal" data-target="#modal"
                                                        onclick="loadData('<?= uri() ?>/modules/call-for-submission/view-outcome-reviews-dialog.php?id=<?= cipher($out['id']) ?>')"
                                                        class="badge badge-pill badge-<?= $revCount > 0 ? 'info' : 'secondary' ?> px-2 py-1"
                                                        title="View CID/SGOD evaluations">
                                                        <?= $revCount ?> <?= $revCount === 1 ? 'review' : 'reviews' ?>
                                                    </a>
                                                </td>
                                                <td class="align-middle small">
                                                    <?= e($out['created_by_name'] ?? 'School Head') ?>
                                                </td>
                                                <td class="align-middle small text-muted">
                                                    <?= toDate($out['created_at']) ?>
                                                </td>
                                                <?php if ($canEdit): ?>
                                                    <td class="align-middle text-center">
                                                        <div class="dropdown no-arrow">
                                                            <?php dropdownEllipsis() ?>
                                                            <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in">
                                                                <?php
                                                                modalDropdownItem(
                                                                    uri() . '/modules/call-for-submission/save-project-outcome-dialog.php?id=' . cipher($out['id']),
                                                                    'Edit',
                                                                    'fa-pencil-alt',
                                                                    'Edit outcome'
                                                                );
                                                                modalDropdownItem(
                                                                    uri() . '/modules/call-for-submission/delete-project-outcome-dialog.php?id=' . cipher($out['id']),
                                                                    'Delete',
                                                                    'fa-trash-alt',
                                                                    'Delete outcome'
                                                                );
                                                                ?>
                                                            </div>
                                                        </div>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
