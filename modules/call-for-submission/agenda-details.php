<?php
// modules/call-for-submission/agenda-details.php
// Dedicated agenda breakdown page reached from PRIME-DX dashboard bar graphs (default: rolling 3-year window)

if (!$isPrimedx || (!$canManageCfs && !$isSchoolHead && !$canReviewOutcomes && !$canMonitorProgress)) {
    require_once(root() . '/modules/error/403.php');
    return;
}

$agendaId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : null;
$agenda = $agendaId ? projectAgenda($agendaId) : null;

messageAlert($showAlert, $message, $success);

if (!$agenda) {
    require_once(root() . '/modules/error/no-results-found.php');
    return;
}

$allAgendas = projectAgendas();
$allCalls = callForSubmissions();

$defaultWindow = analyticsYearWindow();
$fromYear = isset($_GET['from']) && (int) $_GET['from'] >= 1901 ? (int) sanitize($_GET['from']) : $defaultWindow['start_year'];
$toYear = isset($_GET['to']) && (int) $_GET['to'] >= 1901 ? (int) sanitize($_GET['to']) : $defaultWindow['end_year'];
if ($toYear < $fromYear) {
    $fromYear = $defaultWindow['start_year'];
    $toYear = $defaultWindow['end_year'];
}
$windowYears = range($toYear, $fromYear); // Latest year first, e.g., [2026, 2025, 2024]
$windowYearsLabel = implode(', ', $windowYears);

$selectedCallId = isset($_GET['call']) && $_GET['call'] !== '' ? (int) sanitize($_GET['call']) : null;
$selectedCall = $selectedCallId ? callForSubmission($selectedCallId) : null;
$selectedCallId = $selectedCall ? (int) $selectedCall['id'] : null;
$isWindowMode = !$selectedCallId;

$filterPhase = isset($_GET['phase']) && $_GET['phase'] !== '' ? sanitize($_GET['phase']) : null;
$filterYear = isset($_GET['year']) && $_GET['year'] !== '' ? (int) sanitize($_GET['year']) : null;
$availableCallPhases = ($selectedCall && !empty($selectedCall['start_year']) && !empty($selectedCall['end_year']))
    ? availableOutcomePhases($selectedCall['start_year'], $selectedCall['end_year'])
    : outcomePhases();

// Scope data strictly by role:
// - ASDS/SDS ($canManageCfs): all schools (projects & outcomes)
// - CID & SGOD ($canMonitorProgress only): approved projects for progress monitoring + all schools' outcomes (no attachments)
// - School Head ($isSchoolHead only): own school's projects & outcomes only
$scopedSchoolId = (!$canManageCfs && !$canReviewOutcomes && !$canMonitorProgress && $isSchoolHead && $schoolInfo)
    ? $schoolInfo['id']
    : null;
$isApprovedProjectsOnlyMonitor = !$canManageCfs && !$isSchoolHead && $canMonitorProgress;
$showProjectsSection = $canManageCfs || $isSchoolHead || $canMonitorProgress;

if ($isWindowMode) {
    $projects = $showProjectsSection
        ? projectsByAgendaInYearRange($agendaId, $fromYear, $toYear, $scopedSchoolId)
        : [];
    if ($isApprovedProjectsOnlyMonitor) {
        $projects = array_values(array_filter($projects, static fn($p) => ($p['submission_status'] ?? '') === 'Approved'));
    }
    $outcomes = allSubmittedProjectOutcomes(
        $canReviewOutcomes ? $userId : null,
        null,
        $scopedSchoolId,
        $agendaId,
        null,
        $filterPhase,
        $filterYear,
        ['start_year' => $fromYear, 'end_year' => $toYear]
    );
    $scopeQuerySuffix = '&from=' . $fromYear . '&to=' . $toYear;
} else {
    $projects = $showProjectsSection
        ? callProjectsByAgenda($selectedCallId, $agendaId, $scopedSchoolId)
        : [];
    if ($isApprovedProjectsOnlyMonitor) {
        $projects = array_values(array_filter($projects, static fn($p) => ($p['submission_status'] ?? '') === 'Approved'));
    }
    $outcomes = allSubmittedProjectOutcomes(
        $canReviewOutcomes ? $userId : null,
        $selectedCallId,
        $scopedSchoolId,
        $agendaId,
        null,
        $filterPhase,
        $filterYear
    );
    $scopeQuerySuffix = '&call=' . $selectedCallId;
}

$uniqueSchools = [];
foreach ($projects as $p) {
    if (!empty($p['school_id'])) {
        $uniqueSchools[$p['school_id']] = true;
    }
}
foreach ($outcomes as $o) {
    if (!empty($o['school_id'])) {
        $uniqueSchools[$o['school_id']] = true;
    }
}
?>

<div class="d-flex align-items-center justify-content-between flex-row mt-2 mb-3">
    <nav class="d-flex align-items-center flex-row m-0">
        <ol class="breadcrumb m-0 p-0 bg-transparent">
            <li class="breadcrumb-item"><a href="<?= "{$baseUri}/{$activeApp}" ?>">Dashboard</a></li>
            <li class="breadcrumb-item active"><?= e($agenda['name']) ?></li>
        </ol>
    </nav>
</div>

<!-- Agenda Switcher Pills -->
<div class="mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-start" style="gap: 6px;">
        <?php foreach ($allAgendas as $ag):
            $isActiveAgenda = (int) $ag['id'] === (int) $agenda['id'];
            $agLink = customUri('primedx', 'Agenda Details', $ag['id']) . $scopeQuerySuffix;
            ?>
            <a href="<?= e($agLink) ?>"
                class="btn btn-sm <?= $isActiveAgenda ? 'btn-primary' : 'btn-light border text-secondary' ?>">
                <?= e($ag['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- Agenda Overview Card -->
<div class="card border-left-primary shadow mb-4">
    <div class="card-header py-3">
        <?php contentTitleWithLink(
            'Agenda: ' . $agenda['name'],
            "{$baseUri}/{$activeApp}",
            'Back',
            'fa-arrow-circle-left',
            'secondary'
        ) ?>
        <div class="mt-2 small text-muted">
            <?php if ($isWindowMode): ?>
                <span><strong>3-Year Analytics Window</strong></span>
                <span class="ml-1"><?php statusBadge($windowYearsLabel, 'primary') ?></span>
                <span class="ml-1">All Calls (<?= e($fromYear) ?>&ndash;<?= e($toYear) ?>)</span>
            <?php else: ?>
                <span><strong><?= e($selectedCall['title']) ?></strong></span>
                <?php if (!empty($selectedCall['start_year']) && !empty($selectedCall['end_year'])): ?>
                    <span class="ml-1"><?php statusBadge(callSpanLabel($selectedCall['start_year'], $selectedCall['end_year']), 'info') ?></span>
                <?php endif; ?>
                <span class="ml-1"><?php statusBadge((bool) $selectedCall['is_closed'] ? 'Closed' : 'Open', (bool) $selectedCall['is_closed'] ? 'danger' : 'success') ?></span>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body py-3">
        <div class="row align-items-center">
            <div class="col-md-3 mb-2 mb-md-0">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Schools Participating</div>
                <div class="h4 font-weight-bold text-primary mb-0"><?= count($uniqueSchools) ?></div>
            </div>
            <?php if ($showProjectsSection): ?>
                <div class="col-md-3 mb-2 mb-md-0">
                    <div class="small text-muted font-weight-bold text-uppercase mb-1">Submitted Projects</div>
                    <div class="h4 font-weight-bold text-success mb-0"><?= count($projects) ?></div>
                </div>
            <?php endif; ?>
            <div class="col-md-3 mb-2 mb-md-0">
                <div class="small text-muted font-weight-bold text-uppercase mb-1">Submitted Outcomes</div>
                <div class="h4 font-weight-bold text-info mb-0"><?= count($outcomes) ?></div>
            </div>
            <?php if (!empty($allCalls)): ?>
                <div class="col-md-3">
                    <form method="GET" action="<?= uri() . '/primedx' ?>" class="mb-0">
                        <input type="hidden" name="v" value="<?= e($_GET['v'] ?? cipher('Agenda Details')) ?>">
                        <input type="hidden" name="id" value="<?= e($_GET['id'] ?? cipher($agenda['id'])) ?>">
                        <label for="agenda-call-select" class="small text-muted font-weight-bold text-uppercase mb-1">Data Scope</label>
                        <select name="call" id="agenda-call-select" class="form-control form-control-sm" onchange="this.form.submit()">
                            <option value="" <?= $isWindowMode ? 'selected' : '' ?>>
                                Last 3 Years (<?= e($windowYearsLabel) ?>)
                            </option>
                            <?php foreach ($allCalls as $c): ?>
                                <option value="<?= e($c['id']) ?>" <?= (int) $c['id'] === (int) $selectedCallId ? 'selected' : '' ?>>
                                    <?= e($c['title']) ?><?= (!empty($c['start_year']) && !empty($c['end_year'])) ? ' (' . e($c['start_year']) . '–' . e($c['end_year']) . ')' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
            <?php endif; ?>
        </div>
        <?php if (!empty($agenda['description'])): ?>
            <div class="small text-muted mt-2"><?= e($agenda['description']) ?></div>
        <?php endif; ?>
    </div>
</div>

<?php if ($showProjectsSection): ?>
    <!-- Projects under this Agenda -->
    <div class="card border-left-success shadow mb-4" id="agenda-projects">
        <div class="card-header py-3">
            <?php contentTitle('Projects under ' . $agenda['name'] . ' (' . count($projects) . ')') ?>
        </div>
        <div class="card-body">
            <?php if (empty($projects)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-project-diagram fa-3x mb-2 text-gray-300 d-block"></i>
                    <p class="lead mb-0">No projects submitted under this agenda</p>
                    <p class="small mb-0">
                        Projects aligned with <strong><?= e($agenda['name']) ?></strong>
                        <?= $isWindowMode ? 'within ' . e($windowYearsLabel) : 'for this call' ?> will appear here.
                    </p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th width="5%" class="text-center">#</th>
                                <th width="22%">School</th>
                                <th width="29%">Project Title</th>
                                <th width="10%" class="text-center">Timeline</th>
                                <th width="8%" class="text-center">Objectives</th>
                                <th width="8%" class="text-center">Outcomes</th>
                                <th width="14%" class="text-center">Progress</th>
                                <th width="4%" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($projects as $i => $proj):
                                $objCount = (int) ($proj['objectives_count'] ?? 0);
                                $outCount = (int) ($proj['outcomes_count'] ?? 0);
                                $projSubStatus = $proj['submission_status'] ?? 'Draft';
                                $projIsApproved = $projSubStatus === 'Approved';
                                $projPct = round((float) ($proj['progress_percentage'] ?? 0), 2);
                                $projProgColor = projectProgressColor($projPct);
                                $projIsOwner = $isSchoolHead && $schoolInfo && (string) $schoolInfo['id'] === (string) ($proj['school_id'] ?? '');
                                ?>
                                <tr>
                                    <td class="align-middle text-center small font-weight-bold text-muted"><?= $i + 1 ?></td>
                                    <td class="align-middle">
                                        <div class="font-weight-bold text-uppercase small text-dark"><?= e($proj['school_name']) ?></div>
                                        <div class="small text-muted">ID: <?= e($proj['school_id']) ?></div>
                                    </td>
                                    <td class="align-middle font-weight-bold">
                                        <a href="<?= customUri('primedx', 'Submission Project Details', $proj['id']) ?>">
                                            <?= e($proj['title']) ?>
                                        </a>
                                        <?php if ($isWindowMode && !empty($proj['call_title'])): ?>
                                            <div class="small text-muted font-weight-normal"><?= e($proj['call_title']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="align-middle text-center small text-muted">
                                        <?= e($proj['start_year']) ?>&ndash;<?= e($proj['end_year']) ?>
                                    </td>
                                    <td class="align-middle text-center">
                                        <span class="badge badge-pill badge-<?= $objCount > 0 ? 'info' : 'secondary' ?> px-2 py-1">
                                            <?= $objCount ?>
                                        </span>
                                    </td>
                                    <td class="align-middle text-center">
                                        <span class="badge badge-pill badge-<?= $outCount > 0 ? 'success' : 'secondary' ?> px-2 py-1">
                                            <?= $outCount ?>
                                        </span>
                                    </td>
                                    <td class="align-middle text-center">
                                        <?php if ($projIsApproved): ?>
                                            <a href="#" data-toggle="modal" data-target="#modal"
                                                onclick="loadData('<?= uri() ?>/modules/call-for-submission/view-project-progress-history-dialog.php?id=<?= cipher($proj['id']) ?>')"
                                                class="text-decoration-none d-block" title="View progress history">
                                                <div class="small font-weight-bold text-<?= $projProgColor ?> mb-1">
                                                    <?= e(formatProgressPercent($projPct)) ?>
                                                </div>
                                                <div class="progress" style="height: 6px;">
                                                    <div class="progress-bar bg-<?= $projProgColor ?>" role="progressbar"
                                                        style="width: <?= min(100, max(0, $projPct)) ?>%;"
                                                        aria-valuenow="<?= $projPct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                            </a>
                                        <?php else: ?>
                                            <?php statusBadge(
                                                $projSubStatus === 'Recommended' ? 'Pending SDS' : ($projSubStatus === 'Submitted' ? 'Pending ASDS' : 'Draft'),
                                                $projSubStatus === 'Recommended' ? 'info' : ($projSubStatus === 'Submitted' ? 'primary' : 'warning')
                                            ) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="align-middle text-center">
                                        <div class="dropdown no-arrow">
                                            <?php dropdownEllipsis() ?>
                                            <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in">
                                                <?php
                                                linkDropdownItem(
                                                    customUri('primedx', 'Submission Project Details', $proj['id']),
                                                    'View Project',
                                                    'fa-eye',
                                                    'View project objectives and outcomes'
                                                );
                                                if ($projIsApproved) {
                                                    if ($projIsOwner) {
                                                        modalDropdownItem(
                                                            uri() . '/modules/call-for-submission/update-project-progress-dialog.php?id=' . cipher($proj['id']),
                                                            'Update Progress',
                                                            'fa-chart-line',
                                                            'Log implementation completion percentage and remarks'
                                                        );
                                                    }
                                                    if ($canMonitorProgress) {
                                                        modalDropdownItem(
                                                            uri() . '/modules/call-for-submission/save-progress-feedback-dialog.php?project_id=' . cipher($proj['id']),
                                                            'Give Feedback',
                                                            'fa-comment-dots',
                                                            'Submit CID/SGOD progress monitoring feedback'
                                                        );
                                                    }
                                                    modalDropdownItem(
                                                        uri() . '/modules/call-for-submission/view-project-progress-history-dialog.php?id=' . cipher($proj['id']),
                                                        'Progress & Feedback History',
                                                        'fa-history',
                                                        'View implementation progress history and CID/SGOD feedback'
                                                    );
                                                }
                                                if ($canManageCfs || $isSchoolHead) {
                                                    linkDropdownItem(
                                                        customUri('primedx', 'School Submission Details', $proj['submission_id']),
                                                        'View Submission',
                                                        'fa-folder-open',
                                                        'View full school submission'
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

<!-- Outcomes under this Agenda -->
<div class="card border-left-info shadow mb-4" id="agenda-outcomes">
    <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap">
        <?php contentTitle('Outcomes under ' . $agenda['name'] . ' (' . count($outcomes) . ')') ?>
        <?php $agendaBaseUrl = customUri('primedx', 'Agenda Details', $agenda['id']) . $scopeQuerySuffix; ?>
        <div class="d-flex flex-wrap align-items-center mt-2 mt-md-0" style="gap: 4px;">
            <?php if ($isWindowMode): ?>
                <a href="<?= e($agendaBaseUrl . '#agenda-outcomes') ?>"
                    class="btn btn-sm <?= empty($filterPhase) && empty($filterYear) ? 'btn-info' : 'btn-light border text-secondary' ?>">
                    All Years
                </a>
                <?php foreach ($windowYears as $yr):
                    $isActiveYr = (int) $filterYear === (int) $yr;
                    ?>
                    <a href="<?= e($agendaBaseUrl . '&year=' . (int) $yr . '#agenda-outcomes') ?>"
                        class="btn btn-sm <?= $isActiveYr ? 'btn-primary' : 'btn-light border text-secondary' ?>">
                        <?= e($yr) ?> (<?= e(schoolYearLabel($yr)) ?>)
                    </a>
                <?php endforeach; ?>
            <?php elseif (!empty($availableCallPhases)): ?>
                <a href="<?= e($agendaBaseUrl . '#agenda-outcomes') ?>"
                    class="btn btn-sm <?= empty($filterPhase) && empty($filterYear) ? 'btn-info' : 'btn-light border text-secondary' ?>">
                    All Phases
                </a>
                <?php foreach ($availableCallPhases as $pk => $pm):
                    $isActivePhase = $filterPhase === $pk;
                    $yrParam = !empty($pm['year']) ? '&year=' . (int) $pm['year'] : '';
                    ?>
                    <a href="<?= e($agendaBaseUrl . '&phase=' . urlencode($pk) . $yrParam . '#agenda-outcomes') ?>"
                        class="btn btn-sm <?= $isActivePhase ? 'btn-' . $pm['color'] : 'btn-light border text-secondary' ?>">
                        <?= e($pm['short']) ?><?= !empty($pm['sy_label']) ? ' (' . e($pm['sy_label']) . ')' : '' ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($outcomes)): ?>
            <div class="text-center text-muted py-4">
                <i class="fas fa-bullseye fa-3x mb-2 text-gray-300 d-block"></i>
                <p class="lead mb-0">No outcomes submitted under this agenda</p>
                <p class="small mb-0">
                    Project outcomes aligned with <strong><?= e($agenda['name']) ?></strong>
                    <?= $isWindowMode ? 'within ' . e($windowYearsLabel) : 'for this call' ?> will appear here.
                </p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="data-table" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th class="align-middle" width="24%">School / Project</th>
                            <th class="align-middle" width="<?= $canReviewOutcomes ? '38%' : '50%' ?>">Objective &amp; Project Outcome</th>
                            <?php if ($canReviewOutcomes): ?>
                                <th class="align-middle text-center" width="15%">My Evaluation</th>
                            <?php endif; ?>
                            <th class="align-middle text-center" width="15%">Reviews</th>
                            <th class="align-middle text-center" width="8%">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($outcomes as $row):
                            $myStatus = $row['my_review_status'] ?? null;
                            $myBadgeColor = $myStatus === 'Approved'
                                ? 'success'
                                : ($myStatus === 'For Revision'
                                    ? 'danger'
                                    : ($myStatus === 'Needs Clarification' ? 'warning' : 'secondary'));
                            $reviewCount = (int) ($row['review_count'] ?? 0);
                            ?>
                            <tr>
                                <td class="align-middle">
                                    <div class="font-weight-bold text-uppercase small text-dark">
                                        <?= e($row['school_name']) ?>
                                    </div>
                                    <div class="small text-primary font-weight-bold mt-1">
                                        <?php $canOpenRowProject = $canManageCfs || $isSchoolHead || ($canMonitorProgress && ($row['submission_status'] ?? '') === 'Approved'); ?>
                                        <?php if ($canOpenRowProject): ?>
                                            <a href="<?= customUri('primedx', 'Submission Project Details', $row['project_id']) ?>">
                                                <?= e($row['project_title']) ?>
                                            </a>
                                        <?php else: ?>
                                            <?= e($row['project_title']) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-muted">
                                        <?= e($row['start_year']) ?>&ndash;<?= e($row['end_year']) ?>
                                        <?php if (($row['submission_status'] ?? 'Submitted') === 'Draft'): ?>
                                            <span class="ml-1"><?php statusBadge('Draft', 'warning') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($isWindowMode && !empty($row['call_title'])): ?>
                                        <div class="small text-muted"><?= e($row['call_title']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle">
                                    <div class="mb-1">
                                        <?php statusBadge(outcomePhaseLabel($row['phase'] ?? 'Immediate', $row['target_year'] ?? null), outcomePhaseColor($row['phase'] ?? 'Immediate')) ?>
                                    </div>
                                    <div class="small text-muted mb-1">
                                        <strong>Objective:</strong> <?= e($row['objective_description']) ?>
                                    </div>
                                    <div class="text-dark font-weight-bold" style="white-space: pre-wrap;"><?= e($row['outcome_description']) ?></div>
                                </td>
                                <?php if ($canReviewOutcomes): ?>
                                    <td class="align-middle text-center">
                                        <?php if ($myStatus): ?>
                                            <?php statusBadge($myStatus, $myBadgeColor) ?>
                                            <?php if (!empty($row['my_review_remarks'])): ?>
                                                <div class="small text-muted mt-1 text-left" title="<?= e($row['my_review_remarks']) ?>">
                                                    <?= e(toTruncate($row['my_review_remarks'], 80)) ?>
                                                </div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <?php statusBadge('Pending', 'secondary') ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                                <td class="align-middle text-center">
                                    <a href="#" data-toggle="modal" data-target="#modal"
                                        onclick="loadData('<?= uri() ?>/modules/call-for-submission/view-outcome-reviews-dialog.php?id=<?= cipher($row['id']) ?>')"
                                        class="badge badge-pill badge-<?= $reviewCount > 0 ? 'info' : 'secondary' ?> px-3 py-1"
                                        title="View all evaluations">
                                        <?= $reviewCount ?> <?= $reviewCount === 1 ? 'review' : 'reviews' ?>
                                    </a>
                                    <?php if ($reviewCount > 0): ?>
                                        <div class="small text-muted mt-1">
                                            <span class="text-success" title="Approved"><?= (int) $row['approved_count'] ?>A</span>
                                            &middot;
                                            <span class="text-danger" title="For Revision"><?= (int) $row['revision_count'] ?>R</span>
                                            &middot;
                                            <span class="text-warning" title="Needs Clarification"><?= (int) $row['clarification_count'] ?>C</span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle text-center">
                                    <div class="dropdown no-arrow">
                                        <?php dropdownEllipsis() ?>
                                        <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in">
                                            <?php
                                            $rowIsDraft = ($row['submission_status'] ?? 'Draft') === 'Draft';
                                            if ($canReviewOutcomes && $rowIsDraft) {
                                                modalDropdownItem(
                                                    uri() . '/modules/call-for-submission/save-outcome-review-dialog.php?id=' . cipher($row['id']),
                                                    $myStatus ? 'Update Evaluation' : 'Evaluate',
                                                    'fa-clipboard-check',
                                                    'Review and evaluate this planning-stage outcome'
                                                );
                                            }
                                            modalDropdownItem(
                                                uri() . '/modules/call-for-submission/view-outcome-reviews-dialog.php?id=' . cipher($row['id']),
                                                'View All Reviews',
                                                'fa-comments',
                                                'View evaluations from CID and SGOD reviewers'
                                            );
                                            if ($canOpenRowProject) {
                                                linkDropdownItem(
                                                    customUri('primedx', 'Submission Project Details', $row['project_id']),
                                                    'View Project',
                                                    'fa-eye',
                                                    'Open project details'
                                                );
                                            }
                                            if ($canReviewOutcomes && $rowIsDraft && !empty($row['my_review_id'])) {
                                                echo '<div class="dropdown-divider"></div>';
                                                modalDropdownItem(
                                                    uri() . '/modules/call-for-submission/delete-outcome-review-dialog.php?id=' . cipher($row['my_review_id']),
                                                    'Delete My Review',
                                                    'fa-trash-alt',
                                                    'Remove your evaluation'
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
