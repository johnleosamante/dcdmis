<?php
// modules/call-for-submission/details.php
// ASDS section users: View submission details (Submitted, Draft, and Not Submitted schools) for a Call for Submission

if (!$isPrimedx || !canManageCallForSubmissions($userId, $stationId, $code)) {
    require_once(root() . '/modules/error/403.php');
    return;
}

$cfsId = null;
$cfs = null;

if (isset($_GET['id'])) {
    $rawId = sanitize(decipher($_GET['id']));
    if ($rawId) {
        $cfs = callForSubmission((int) $rawId);
        $cfsId = $cfs ? (int) $cfs['id'] : null;
    }
}

messageAlert($showAlert, $message, $success);

if (!$cfs) {
    require_once(root() . '/modules/error/no-results-found.php');
    return;
}

$canRecommend = canRecommendCallSubmissions($userId, $stationId);
$canApprove = canApproveCallSubmissions($userId, $stationId);
$approvedList = callSubmissions($cfsId, 'Approved');
$recommendedList = callSubmissions($cfsId, 'Recommended');
$submittedList = callSubmissions($cfsId, 'Submitted');
$draftList = callSubmissions($cfsId, 'Draft');
$nonSubmittedList = callNonSubmittedSchools($cfsId);
$schoolStats = callSubmissionSchoolStats($cfsId);
$completionPct = $schoolStats['total_schools'] > 0
    ? round(($schoolStats['finalized'] / $schoolStats['total_schools']) * 100, 1)
    : 0;

$allowedTabs = ['submitted', 'recommended', 'approved', 'draft', 'not-submitted'];
$requestedTab = isset($_GET['tab']) ? sanitize($_GET['tab']) : '';
if (in_array($requestedTab, $allowedTabs, true)) {
    $activeTab = $requestedTab;
} elseif ($canApprove && !empty($recommendedList)) {
    $activeTab = 'recommended';
} elseif (!empty($submittedList)) {
    $activeTab = 'submitted';
} elseif (!empty($recommendedList)) {
    $activeTab = 'recommended';
} elseif (!empty($approvedList)) {
    $activeTab = 'approved';
} elseif (!empty($draftList)) {
    $activeTab = 'draft';
} else {
    $activeTab = 'not-submitted';
}

$isClosed = (bool) $cfs['is_closed'];
$requiresDocs = (bool) ($cfs['requires_documents'] ?? true);
$isOverdue = !empty($cfs['due_date']) && strtotime($cfs['due_date']) < strtotime(date('Y-m-d'));
$baseDetailsUrl = customUri('primedx', 'Call for Submission Details', $cfsId);
?>

<div class="d-flex align-items-center justify-content-between flex-row mt-2 mb-3">
    <nav class="d-flex align-items-center flex-row m-0">
        <ol class="breadcrumb m-0 p-0 bg-transparent">
            <li class="breadcrumb-item"><a href="<?= "{$baseUri}/{$activeApp}" ?>">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="<?= customUri('primedx', 'Call for Submissions') ?>">Call for
                    Submissions</a></li>
            <li class="breadcrumb-item active"><?= e($cfs['title']) ?></li>
        </ol>
    </nav>
</div>

<div class="card border-left-primary shadow mb-4">
    <div class="card-header py-3">
        <?php contentTitleWithLink($cfs['title'], customUri($activeApp, 'Call for Submissions'), 'Back', 'fa-arrow-circle-left', 'primary') ?>
    </div>
    <div class="card-body pb-3">
        <div class="row">
            <div class="col-md-3 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Implementation Period</div>
                <div class="font-weight-bold text-dark">
                    <?= (!empty($cfs['start_year']) && !empty($cfs['end_year'])) ? e(callSpanLabel($cfs['start_year'], $cfs['end_year'])) : 'N/A' ?>
                </div>
                <div class="mt-1">
                    <?php if (!$requiresDocs): ?>
                        <?php statusBadge('SIIP', 'primary') ?>
                    <?php endif ?>
                    <?php if ($isClosed): ?>
                        <?php statusBadge('Closed', 'danger') ?>
                    <?php else: ?>
                        <?php statusBadge('Open', 'success') ?>
                    <?php endif ?>
                    <?php if (!$isClosed && $isOverdue): ?>
                        <?php statusBadge('Overdue', 'warning') ?>
                    <?php endif ?>
                </div>
            </div>
            <div class="col-md-2 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Due Date</div>
                <div class="font-weight-bold text-dark">
                    <?= !empty($cfs['due_date']) ? toLongDate($cfs['due_date']) : '<span class="text-muted">No deadline</span>' ?>
                </div>
            </div>
            <div class="col-md-2 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Approved</div>
                <div class="h4 font-weight-bold text-success mb-0">
                    <?= count($approvedList) ?>
                </div>
            </div>
            <div class="col-md-2 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">For Approval</div>
                <div class="h4 font-weight-bold text-info mb-0">
                    <?= count($recommendedList) ?>
                </div>
            </div>
            <div class="col-md-2 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">For Rec. / Draft</div>
                <div class="h4 font-weight-bold text-primary mb-0">
                    <?= count($submittedList) ?>
                    <small class="text-warning font-weight-bold" style="font-size: 0.65em;">/ <?= count($draftList) ?></small>
                </div>
            </div>
            <div class="col-md-1 mb-2">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Pending</div>
                <div class="h4 font-weight-bold text-danger mb-0"><?= count($nonSubmittedList) ?></div>
            </div>
        </div>
        <?php if (!empty($cfs['description'])): ?>
            <div class="small text-dark mt-2">
                <?= nl2br(e($cfs['description'])) ?>
            </div>
        <?php endif ?>
        <hr class="my-2">
        <div class="d-flex justify-content-end flex-wrap">
            <div class="ml-1">
                <?php modalButtonSplit(
                    uri() . '/modules/call-for-submission/save-call-for-submission-dialog.php?id=' . cipher($cfs['id']),
                    'Edit',
                    'fa-pencil-alt',
                    'Edit Call for Submission',
                    'primary'
                ) ?>
            </div>
            <div class="ml-1">
                <?php if (!$isClosed): ?>
                    <?php modalButtonSplit(
                        uri() . '/modules/call-for-submission/close-call-for-submission-dialog.php?id=' . cipher($cfs['id']),
                        'Close',
                        'fa-times-circle',
                        'Close Call for Submission',
                        'warning'
                    ) ?>
                <?php else: ?>
                    <?php modalButtonSplit(
                        uri() . '/modules/call-for-submission/reopen-call-for-submission-dialog.php?id=' . cipher($cfs['id']),
                        'Reopen',
                        'fa-folder-open',
                        'Reopen Call for Submission',
                        'info'
                    ) ?>
                <?php endif; ?>
            </div>
            <div class="ml-1">
                <?php modalButtonSplit(
                    uri() . '/modules/call-for-submission/delete-call-for-submission-dialog.php?id=' . cipher($cfs['id']),
                    'Delete',
                    'fa-trash-alt',
                    'Delete Call for Submission',
                    'danger'
                ) ?>
            </div>
        </div>
    </div>
</div>

<?php $pendingCallRecals = allPendingRecalibrationRequests($cfsId); ?>
<?php if (!empty($pendingCallRecals)): ?>
    <div class="card border-left-warning shadow mb-4" id="pending-recalibrations">
        <div class="card-header py-3">
            <?php contentTitle('Pending Recalibration Requests (' . count($pendingCallRecals) . ')') ?>
        </div>
        <div class="card-body py-2">
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0" width="100%" cellspacing="0">
                    <thead>
                        <tr class="small text-muted">
                            <th width="26%">School / Requested By</th>
                            <th width="46%">Recalibration Justification</th>
                            <th width="16%" class="text-center">Requested On</th>
                            <th width="12%" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingCallRecals as $pr): ?>
                            <tr>
                                <td class="align-middle small">
                                    <div class="font-weight-bold text-uppercase">
                                        <a href="<?= customUri('primedx', 'School Submission Details', $pr['submission_id']) ?>">
                                            <?= e($pr['school_name']) ?>
                                        </a>
                                    </div>
                                    <div class="text-muted"><?= e($pr['requested_by_name'] ?? 'School Head') ?></div>
                                </td>
                                <td class="align-middle small text-dark" style="white-space: pre-wrap;"><?= e(toTruncate($pr['reason'], 200)) ?></td>
                                <td class="align-middle text-center small text-muted"><?= toDatetime($pr['created_at'], ' ') ?></td>
                                <td class="align-middle text-center">
                                    <?php if ($canRecommend): ?>
                                        <button type="button" class="btn btn-warning btn-sm" data-toggle="modal" data-target="#modal"
                                            onclick="loadData('<?= uri() ?>/modules/call-for-submission/review-recalibration-dialog.php?id=<?= cipher($pr['id']) ?>')">
                                            <i class="fas fa-archive mr-1"></i>Review
                                        </button>
                                    <?php else: ?>
                                        <a href="<?= customUri('primedx', 'School Submission Details', $pr['submission_id']) ?>" class="btn btn-outline-secondary btn-sm">
                                            View
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Tabbed School Submissions Card -->
<div
    class="card border-left-<?= $activeTab === 'approved' ? 'success' : ($activeTab === 'recommended' ? 'info' : ($activeTab === 'submitted' ? 'primary' : ($activeTab === 'draft' ? 'warning' : 'danger'))) ?> shadow mb-4">
    <div class="card-header pt-3 pb-n1">
        <div class="d-flex align-items-center justify-content-between flex-wrap mb-2">
            <?php contentTitle('School Submission Compliance') ?>
            <span class="small text-muted">
                <?= number_format($schoolStats['approved']) ?> approved &middot;
                <?= number_format($schoolStats['recommended']) ?> for approval &middot;
                <?= number_format($schoolStats['finalized']) ?> of <?= number_format($schoolStats['total_schools']) ?>
                schools finalized (<?= $completionPct ?>%)
            </span>
        </div>
        <ul class="nav nav-tabs card-header-tabs">
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'submitted' ? 'active font-weight-bold text-primary' : 'text-secondary' ?>"
                    href="<?= e($baseDetailsUrl . '&tab=submitted') ?>">
                    <i class="fas fa-hourglass-half mr-1"></i>For Recommendation
                    <span
                        class="badge badge-pill badge-<?= $activeTab === 'submitted' ? 'primary' : 'secondary' ?> ml-1">
                        <?= count($submittedList) ?>
                    </span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'recommended' ? 'active font-weight-bold text-info' : 'text-secondary' ?>"
                    href="<?= e($baseDetailsUrl . '&tab=recommended') ?>">
                    <i class="fas fa-check-double mr-1"></i>For Approval
                    <span
                        class="badge badge-pill badge-<?= $activeTab === 'recommended' ? 'info' : 'secondary' ?> ml-1">
                        <?= count($recommendedList) ?>
                    </span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'approved' ? 'active font-weight-bold text-success' : 'text-secondary' ?>"
                    href="<?= e($baseDetailsUrl . '&tab=approved') ?>">
                    <i class="fas fa-check-circle mr-1"></i>Approved
                    <span
                        class="badge badge-pill badge-<?= $activeTab === 'approved' ? 'success' : 'secondary' ?> ml-1">
                        <?= count($approvedList) ?>
                    </span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'draft' ? 'active font-weight-bold text-warning' : 'text-secondary' ?>"
                    href="<?= e($baseDetailsUrl . '&tab=draft') ?>">
                    <i class="fas fa-edit mr-1"></i>Draft
                    <span class="badge badge-pill badge-<?= $activeTab === 'draft' ? 'warning' : 'secondary' ?> ml-1">
                        <?= count($draftList) ?>
                    </span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'not-submitted' ? 'active font-weight-bold text-danger' : 'text-secondary' ?>"
                    href="<?= e($baseDetailsUrl . '&tab=not-submitted') ?>">
                    <i class="fas fa-clock mr-1"></i>Not Submitted
                    <span
                        class="badge badge-pill badge-<?= $activeTab === 'not-submitted' ? 'danger' : 'secondary' ?> ml-1">
                        <?= count($nonSubmittedList) ?>
                    </span>
                </a>
            </li>
        </ul>
    </div>
    <div class="card-body">
        <?php if ($activeTab === 'not-submitted'): ?>
            <?php if (empty($nonSubmittedList)): ?>
                <div class="text-center text-muted py-5">
                    <i class="fas fa-check-double fa-3x mb-3 text-success"></i>
                    <p class="lead mb-0">All schools have started or submitted!</p>
                    <p class="small mb-0">There are currently no schools without a submission record for this call.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="data-table" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th class="align-middle" width="12%">School ID</th>
                                <th class="align-middle" width="36%">School</th>
                                <th class="align-middle" width="24%">School Head</th>
                                <th class="align-middle" width="18%">Contact</th>
                                <th class="align-middle text-center" width="10%">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($nonSubmittedList as $sc): ?>
                                <tr>
                                    <td class="align-middle small font-weight-bold text-muted">
                                        <?= e($sc['id']) ?>
                                    </td>
                                    <td class="align-middle">
                                        <div class="font-weight-bold text-uppercase text-dark"><?= e($sc['name']) ?></div>
                                        <?php if (!empty($sc['category'])): ?>
                                            <div class="small text-muted"><?= e($sc['category']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="align-middle small">
                                        <?= !empty($sc['school_head_name']) ? e($sc['school_head_name']) : '<span class="text-muted font-italic">No designated head</span>' ?>
                                    </td>
                                    <td class="align-middle small text-muted">
                                        <?php if (!empty($sc['email'])): ?>
                                            <div><i class="fas fa-envelope fa-fw mr-1"></i><?= e($sc['email']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($sc['telephone'])): ?>
                                            <div><i class="fas fa-phone fa-fw mr-1"></i><?= e($sc['telephone']) ?></div>
                                        <?php endif; ?>
                                        <?php if (empty($sc['email']) && empty($sc['telephone'])): ?>
                                            <span class="font-italic">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="align-middle text-center">
                                        <?php statusBadge('Not Submitted', 'danger') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="small">
                                <th>School ID</th>
                                <th>School</th>
                                <th>School Head</th>
                                <th>Contact</th>
                                <th class="text-center">Status</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        <?php else:
            $activeList = $activeTab === 'approved'
                ? $approvedList
                : ($activeTab === 'recommended'
                    ? $recommendedList
                    : ($activeTab === 'submitted' ? $submittedList : $draftList));
            $isApprovedTab = $activeTab === 'approved';
            $isRecommendedTab = $activeTab === 'recommended';
            $isSubmittedTab = $activeTab === 'submitted';
            $dateColHeader = $isApprovedTab
                ? 'Approved On'
                : ($isRecommendedTab ? 'Recommended On' : ($isSubmittedTab ? 'Submitted On' : 'Last Updated'));
            ?>
            <?php if (empty($activeList)): ?>
                <div class="text-center text-muted py-5">
                    <i class="fas fa-inbox fa-3x mb-3 text-gray-300"></i>
                    <p class="lead mb-0">
                        <?php if ($isApprovedTab): ?>
                            No approved submissions yet
                        <?php elseif ($isRecommendedTab): ?>
                            No recommended submissions awaiting SDS approval
                        <?php elseif ($isSubmittedTab): ?>
                            No finalized submissions awaiting ASDS recommendation
                        <?php else: ?>
                            No draft submissions in progress
                        <?php endif; ?>
                    </p>
                    <p class="small">
                        <?php if ($isApprovedTab): ?>
                            Submissions approved by the Schools Division Superintendent will appear here.
                        <?php elseif ($isRecommendedTab): ?>
                            Submissions recommended by the Assistant Schools Division Superintendent will appear here for SDS approval.
                        <?php elseif ($isSubmittedTab): ?>
                            <?= !$isClosed ? 'Schools will appear here once their school heads finalize their submission for ASDS recommendation.' : 'All submissions for this call have been processed.' ?>
                        <?php else: ?>
                            Schools that have started uploading files or adding projects without finalizing will appear here.
                        <?php endif ?>
                    </p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="data-table" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th class="align-middle" width="<?= $requiresDocs ? '32%' : '46%' ?>">School / School Head</th>
                                <?php if ($requiresDocs): ?>
                                    <th class="align-middle text-center" width="18%">Document Checklist</th>
                                    <th class="align-middle text-center" width="12%">Documents</th>
                                <?php endif; ?>
                                <th class="align-middle text-center" width="<?= $requiresDocs ? '12%' : '14%' ?>">Projects</th>
                                <?php if (!$requiresDocs): ?>
                                    <th class="align-middle text-center" width="14%">Outcomes</th>
                                <?php endif; ?>
                                <th class="align-middle text-center" width="16%">
                                    <?= $dateColHeader ?></th>
                                <th class="align-middle text-center" width="10%">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activeList as $sub):
                                $countA = $requiresDocs ? countCallSubmissionAttachments((int) $sub['id']) : 0;
                                $countP = countCallSubmissionProjects((int) $sub['id']);
                                $comp = $requiresDocs ? submissionAttachmentCompleteness((int) $sub['id']) : null;
                                $allChaptersDone = $comp && $comp['total_types'] > 0 && $comp['completed_types'] === $comp['total_types'];
                                $agComp = $requiresDocs ? submissionProjectAgendaCompleteness((int) $sub['id'], $cfs['start_year'] ?? null, $cfs['end_year'] ?? null) : null;
                                $allAgendasMet = $agComp && $agComp['total_agendas'] > 0 && $agComp['completed_agendas'] === $agComp['total_agendas'];
                                $subOutcomeSummary = !$requiresDocs ? submissionOutcomeReviewSummary((int) $sub['id']) : null;
                                $countO = (int) ($subOutcomeSummary['total_outcomes'] ?? 0);
                                ?>
                                <tr>
                                    <td class="align-middle">
                                        <div class="font-weight-bold text-uppercase">
                                            <a href="<?= customUri('primedx', 'School Submission Details', $sub['id']) ?>">
                                                <?= e($sub['school_name']) ?>
                                            </a>
                                        </div>
                                        <div class="text-muted small">
                                            ID: <?= e($sub['school_id']) ?>
                                            <?php if (!empty($sub['submitted_by_name'])): ?>
                                                &middot; <?= e($sub['submitted_by_name']) ?>
                                            <?php endif ?>
                                        </div>
                                        <?php
                                        $subPendingRecal = $isApprovedTab ? pendingRecalibrationRequest((int) $sub['id']) : null;
                                        $subBackupCnt = countSubmissionBackups((int) $sub['id']);
                                        $subIsRecal = (bool) ($sub['is_recalibrating'] ?? false);
                                        if ($subPendingRecal || $subIsRecal || $subBackupCnt > 0):
                                            ?>
                                            <div class="mt-1">
                                                <?php if ($subPendingRecal): ?>
                                                    <span class="badge badge-warning"><i class="fas fa-sync-alt mr-1"></i>Recalibration Requested</span>
                                                <?php elseif ($subIsRecal): ?>
                                                    <span class="badge badge-info"><i class="fas fa-sync-alt mr-1"></i>Recalibrating</span>
                                                <?php endif; ?>
                                                <?php if ($subBackupCnt > 0): ?>
                                                    <span class="badge badge-secondary"><i class="fas fa-archive mr-1"></i><?= $subBackupCnt ?> <?= $subBackupCnt === 1 ? 'Backup' : 'Backups' ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($requiresDocs): ?>
                                        <td class="align-middle text-center">
                                            <span
                                                class="badge badge-pill badge-<?= $allChaptersDone ? 'success' : ($comp['completed_types'] > 0 ? 'warning' : 'secondary') ?> px-2 py-1"
                                                title="Uploaded document categories">
                                                <?= $comp['completed_types'] ?> / <?= $comp['total_types'] ?> categories
                                            </span>
                                        </td>
                                        <td class="align-middle text-center">
                                            <a href="<?= customUri('primedx', 'School Submission Details', $sub['id']) ?>"
                                                class="badge badge-pill badge-<?= $countA > 0 ? 'primary' : 'secondary' ?> px-3 py-1"
                                                title="View uploaded files">
                                                <?= $countA ?>                 <?= $countA === 1 ? 'file' : 'files' ?>
                                            </a>
                                        </td>
                                    <?php endif; ?>
                                    <td class="align-middle text-center">
                                        <a href="<?= customUri('primedx', 'School Submission Details', $sub['id']) ?>"
                                            class="badge badge-pill badge-<?= $countP > 0 ? 'success' : 'secondary' ?> px-3 py-1"
                                            title="View submitted projects">
                                            <?= $countP ?> <?= $countP === 1 ? 'project' : 'projects' ?>
                                        </a>
                                        <?php if ($requiresDocs && $agComp): ?>
                                            <div class="small mt-1 <?= $allAgendasMet ? 'text-success font-weight-bold' : 'text-muted' ?>"
                                                title="Agendas meeting minimum <?= $agComp['min_per_agenda'] ?> projects each">
                                                <?= $agComp['completed_agendas'] ?>/<?= $agComp['total_agendas'] ?> agendas met
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($isApprovedTab && $countP > 0):
                                            $subAvgPct = submissionAverageProgress((int) $sub['id']);
                                            $subAvgColor = projectProgressColor($subAvgPct);
                                            ?>
                                            <div class="mt-1" title="Average implementation completion across projects">
                                                <div class="small font-weight-bold text-<?= $subAvgColor ?>">
                                                    <?= e(formatProgressPercent($subAvgPct)) ?> avg
                                                </div>
                                                <div class="progress" style="height: 5px;">
                                                    <div class="progress-bar bg-<?= $subAvgColor ?>" role="progressbar"
                                                        style="width: <?= min(100, max(0, $subAvgPct)) ?>%;"
                                                        aria-valuenow="<?= $subAvgPct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <?php if (!$requiresDocs): ?>
                                        <td class="align-middle text-center">
                                            <a href="<?= customUri('primedx', 'School Submission Details', $sub['id']) ?>"
                                                class="badge badge-pill badge-<?= $countO > 0 ? 'info' : 'secondary' ?> px-3 py-1"
                                                title="View submitted outcomes">
                                                <?= $countO ?>                 <?= $countO === 1 ? 'outcome' : 'outcomes' ?>
                                            </a>
                                        </td>
                                    <?php endif; ?>
                                    <td class="align-middle text-center small text-muted">
                                        <?php
                                        $dateVal = $isApprovedTab
                                            ? ($sub['approved_at'] ?: $sub['recommended_at'] ?: $sub['submitted_at'])
                                            : ($isRecommendedTab
                                                ? ($sub['recommended_at'] ?: $sub['submitted_at'] ?: $sub['updated_at'])
                                                : ($isSubmittedTab
                                                    ? ($sub['submitted_at'] ?: $sub['updated_at'] ?: $sub['created_at'])
                                                    : ($sub['updated_at'] ?: $sub['created_at'])));
                                        echo toDatetime($dateVal, ' ');
                                        if ($isApprovedTab && !empty($sub['approved_by_name'])) {
                                            echo '<div class="text-success font-weight-bold">' . e($sub['approved_by_name']) . '</div>';
                                        } elseif ($isRecommendedTab && !empty($sub['recommended_by_name'])) {
                                            echo '<div class="text-info font-weight-bold">' . e($sub['recommended_by_name']) . '</div>';
                                        }
                                        ?>
                                    </td>
                                    <td class="align-middle text-center">
                                        <div class="dropdown no-arrow">
                                            <?php dropdownEllipsis() ?>
                                            <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in">
                                                <?php
                                                linkDropdownItem(
                                                    customUri('primedx', 'School Submission Details', $sub['id']),
                                                    'View Details',
                                                    'fa-eye',
                                                    'View submission details'
                                                );
                                                modalDropdownItem(
                                                    uri() . '/modules/call-for-submission/view-submission-dialog.php?id=' . cipher($sub['id']),
                                                    'Quick Preview',
                                                    'fa-folder-open',
                                                    'Quick preview of submission'
                                                );
                                                if ($canRecommend && $isSubmittedTab) {
                                                    echo '<div class="dropdown-divider"></div>';
                                                    modalDropdownItem(
                                                        uri() . '/modules/call-for-submission/recommend-call-submission-dialog.php?id=' . cipher($sub['id']),
                                                        'Recommend',
                                                        'fa-check-double',
                                                        'Recommend this finalized submission (ASDS)'
                                                    );
                                                    modalDropdownItem(
                                                        uri() . '/modules/call-for-submission/return-call-submission-dialog.php?id=' . cipher($sub['id']),
                                                        'Return to Draft',
                                                        'fa-undo',
                                                        'Return submission for revision'
                                                    );
                                                } elseif ($canRecommend && $isRecommendedTab) {
                                                    echo '<div class="dropdown-divider"></div>';
                                                    modalDropdownItem(
                                                        uri() . '/modules/call-for-submission/return-call-submission-dialog.php?id=' . cipher($sub['id']),
                                                        'Return to Draft',
                                                        'fa-undo',
                                                        'Revoke recommendation and return to Draft'
                                                    );
                                                } elseif ($canRecommend && $isApprovedTab && !empty($subPendingRecal)) {
                                                    echo '<div class="dropdown-divider"></div>';
                                                    modalDropdownItem(
                                                        uri() . '/modules/call-for-submission/review-recalibration-dialog.php?id=' . cipher($subPendingRecal['id']),
                                                        'Review Recalibration',
                                                        'fa-sync-alt',
                                                        'Approve recalibration with backup or decline request (ASDS)'
                                                    );
                                                }
                                                if ($canApprove && $isRecommendedTab) {
                                                    echo '<div class="dropdown-divider"></div>';
                                                    modalDropdownItem(
                                                        uri() . '/modules/call-for-submission/approve-call-submission-dialog.php?id=' . cipher($sub['id']),
                                                        'Approve',
                                                        'fa-check-circle',
                                                        'Approve this recommended submission (SDS)'
                                                    );
                                                    modalDropdownItem(
                                                        uri() . '/modules/call-for-submission/sds-return-call-submission-dialog.php?id=' . cipher($sub['id']),
                                                        'Return to Draft',
                                                        'fa-undo',
                                                        'Return submission for revision (SDS)'
                                                    );
                                                } elseif ($canApprove && $isApprovedTab) {
                                                    echo '<div class="dropdown-divider"></div>';
                                                    modalDropdownItem(
                                                        uri() . '/modules/call-for-submission/sds-return-call-submission-dialog.php?id=' . cipher($sub['id']),
                                                        'Return to Draft',
                                                        'fa-undo',
                                                        'Revoke approval and return to Draft (SDS)'
                                                    );
                                                } ?>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                        <tfoot>
                            <tr class="small">
                                <th class="align-middle">School / School Head</th>
                                <?php if ($requiresDocs): ?>
                                    <th class="align-middle text-center">Document Checklist</th>
                                    <th class="align-middle text-center">Documents</th>
                                <?php endif; ?>
                                <th class="align-middle text-center">Projects</th>
                                <?php if (!$requiresDocs): ?>
                                    <th class="align-middle text-center">Outcomes</th>
                                <?php endif; ?>
                                <th class="align-middle text-center"><?= $dateColHeader ?>
                                </th>
                                <th class="align-middle text-center">Action</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif ?>
        <?php endif; ?>
    </div>
</div>