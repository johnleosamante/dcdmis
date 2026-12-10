<?php
// modules/call-for-submission/progress-monitoring.php
// CID & SGOD personnel: Monitor implementation progress of SDS-approved school projects and provide feedback

if (!$isPrimedx || !canMonitorProjectProgress($userId, $stationId, $code)) {
    require_once(root() . '/modules/error/403.php');
    return;
}

$filterCallId = isset($_GET['call']) && $_GET['call'] !== '' ? (int) sanitize($_GET['call']) : null;
$filterSchoolId = isset($_GET['school']) && $_GET['school'] !== '' ? sanitize($_GET['school']) : null;
$filterAgendaId = isset($_GET['agenda']) && $_GET['agenda'] !== '' ? (int) sanitize($_GET['agenda']) : null;
$filterProgress = isset($_GET['progress']) && $_GET['progress'] !== '' ? sanitize($_GET['progress']) : null;
$filterFeedback = isset($_GET['feedback']) && $_GET['feedback'] !== '' ? sanitize($_GET['feedback']) : null;

$monitorDivision = reviewerFunctionalDivision($userId, $code);
$calls = callForSubmissions();
$schoolsList = approvedMonitoringSchools();
$agendas = projectAgendas();
$projects = approvedProjectsForMonitoring($userId, $filterCallId, $filterSchoolId, $filterAgendaId, $filterProgress, $filterFeedback);

$totalProjects = count($projects);
$completedCount = 0;
$inProgressCount = 0;
$notStartedCount = 0;
$attentionCount = 0;
$pctSum = 0.0;

foreach ($projects as $p) {
    $pct = (float) ($p['progress_percentage'] ?? 0);
    $pctSum += $pct;
    if ($pct >= 100) {
        $completedCount++;
    } elseif ($pct > 0) {
        $inProgressCount++;
    } else {
        $notStartedCount++;
    }
    if ((int) ($p['attention_feedback_count'] ?? 0) > 0) {
        $attentionCount++;
    }
}
$avgCompletion = $totalProjects > 0 ? round($pctSum / $totalProjects, 2) : 0.0;
$avgColor = projectProgressColor($avgCompletion);

messageAlert($showAlert, $message, $success);
?>

<div class="d-flex align-items-center justify-content-between flex-row mt-2 mb-3">
    <nav class="d-flex align-items-center flex-row m-0">
        <ol class="breadcrumb m-0 p-0 bg-transparent">
            <li class="breadcrumb-item"><a href="<?= "{$baseUri}/{$activeApp}" ?>">Dashboard</a></li>
            <li class="breadcrumb-item active">Progress Monitoring</li>
        </ol>
    </nav>
</div>

<div class="alert alert-info d-flex align-items-center py-2 mb-3 small">
    <i class="fas fa-chart-line fa-fw mr-2"></i>
    <span>
        Monitoring implementation progress of <strong>SDS-approved</strong> school projects as
        <strong><?= e($monitorDivision) ?> Monitor</strong>.
        Review logged progress history and provide technical assistance feedback per project.
    </span>
</div>

<!-- Summary KPI Row -->
<div class="row mb-3">
    <div class="col-xl-3 col-md-6 mb-2">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body py-2">
                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Approved Projects</div>
                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $totalProjects ?></div>
                <div class="small text-muted"><?= $notStartedCount ?> not started &middot; <?= $inProgressCount ?> ongoing</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-2">
        <div class="card border-left-<?= $avgColor ?> shadow h-100 py-2">
            <div class="card-body py-2">
                <div class="text-xs font-weight-bold text-<?= $avgColor ?> text-uppercase mb-1">Average Completion</div>
                <div class="h5 mb-1 font-weight-bold text-gray-800"><?= e(formatProgressPercent($avgCompletion)) ?></div>
                <div class="progress progress-sm">
                    <div class="progress-bar bg-<?= $avgColor ?>" role="progressbar"
                        style="width: <?= min(100, max(0, $avgCompletion)) ?>%;"></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-2">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body py-2">
                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Completed (100%)</div>
                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $completedCount ?></div>
                <div class="small text-muted">Fully implemented projects</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-2">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body py-2">
                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Needs TA / At Risk</div>
                <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $attentionCount ?></div>
                <div class="small text-muted">Flagged for technical assistance</div>
            </div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card border-left-secondary shadow mb-4">
    <div class="card-body py-3">
        <form method="GET" action="<?= uri() . '/primedx' ?>" class="form-row align-items-end">
            <input type="hidden" name="v" value="<?= e($_GET['v'] ?? cipher('Project Progress Monitoring')) ?>">

            <div class="col-md-3 mb-2">
                <label for="filter-call" class="small font-weight-bold mb-1">Call for Submission</label>
                <select name="call" id="filter-call" class="form-control form-control-sm">
                    <option value="">All Calls</option>
                    <?php foreach ($calls as $c): ?>
                        <option value="<?= e($c['id']) ?>" <?= (string) $c['id'] === (string) $filterCallId ? 'selected' : '' ?>>
                            <?= e($c['title']) ?><?= (!empty($c['start_year']) && !empty($c['end_year'])) ? ' (' . e($c['start_year']) . '–' . e($c['end_year']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 mb-2">
                <label for="filter-school" class="small font-weight-bold mb-1">School</label>
                <select name="school" id="filter-school" class="form-control form-control-sm">
                    <option value="">All Schools</option>
                    <?php foreach ($schoolsList as $sc): ?>
                        <option value="<?= e($sc['id']) ?>" <?= (string) $sc['id'] === (string) $filterSchoolId ? 'selected' : '' ?>>
                            <?= e($sc['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 mb-2">
                <label for="filter-agenda" class="small font-weight-bold mb-1">Agenda</label>
                <select name="agenda" id="filter-agenda" class="form-control form-control-sm">
                    <option value="">All Agendas</option>
                    <?php foreach ($agendas as $ag): ?>
                        <option value="<?= e($ag['id']) ?>" <?= (string) $ag['id'] === (string) $filterAgendaId ? 'selected' : '' ?>>
                            <?= e($ag['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 mb-2">
                <label for="filter-progress" class="small font-weight-bold mb-1">Completion</label>
                <select name="progress" id="filter-progress" class="form-control form-control-sm">
                    <option value="">All Stages</option>
                    <option value="not_started" <?= $filterProgress === 'not_started' ? 'selected' : '' ?>>Not Started (0%)</option>
                    <option value="in_progress" <?= $filterProgress === 'in_progress' ? 'selected' : '' ?>>In Progress (1–99%)</option>
                    <option value="completed" <?= $filterProgress === 'completed' ? 'selected' : '' ?>>Completed (100%)</option>
                </select>
            </div>

            <div class="col-md-2 mb-2">
                <label for="filter-feedback" class="small font-weight-bold mb-1">Feedback Status</label>
                <select name="feedback" id="filter-feedback" class="form-control form-control-sm">
                    <option value="">All Feedback</option>
                    <option value="none" <?= $filterFeedback === 'none' ? 'selected' : '' ?>>No Feedback Yet</option>
                    <option value="mine" <?= $filterFeedback === 'mine' ? 'selected' : '' ?>>With My Feedback</option>
                    <?php foreach (progressFeedbackStatuses() as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filterFeedback === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-1 mb-2 d-flex">
                <button type="submit" class="btn btn-primary btn-sm flex-fill mr-1" title="Apply filters">
                    <i class="fas fa-filter"></i>
                </button>
                <a href="<?= customUri('primedx', 'Project Progress Monitoring') ?>" class="btn btn-light border btn-sm" title="Reset filters">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Approved Projects Progress Monitoring Table -->
<div class="card border-left-primary shadow mb-4">
    <div class="card-header py-3">
        <?php contentTitle('Approved School Projects (' . $totalProjects . ')') ?>
    </div>
    <div class="card-body">
        <?php if (empty($projects)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-chart-line fa-3x mb-3 text-gray-300"></i>
                <p class="lead mb-0">No approved school projects found</p>
                <p class="small mb-0">
                    <?= ($filterCallId || $filterSchoolId || $filterAgendaId || $filterProgress || $filterFeedback)
                        ? 'Try clearing or adjusting your filters above.'
                        : 'Projects from submissions approved by the Schools Division Superintendent will appear here for implementation monitoring.' ?>
                </p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="data-table" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th class="align-middle text-center" width="4%">#</th>
                            <th class="align-middle" width="22%">School / Call</th>
                            <th class="align-middle" width="28%">Agenda / Project Title</th>
                            <th class="align-middle text-center" width="20%">Implementation Progress</th>
                            <th class="align-middle text-center" width="18%">Monitoring Feedback</th>
                            <th class="align-middle text-center" width="8%">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projects as $idx => $proj):
                            $pct = round((float) ($proj['progress_percentage'] ?? 0), 2);
                            $progColor = projectProgressColor($pct);
                            $logCount = (int) ($proj['log_count'] ?? 0);
                            $fbCount = (int) ($proj['feedback_count'] ?? 0);
                            $myFbCount = (int) ($proj['my_feedback_count'] ?? 0);
                            $latestFbStatus = $proj['latest_feedback_status'] ?? null;
                            $rowClass = in_array($latestFbStatus, ['Needs Technical Assistance', 'At Risk'], true) ? 'table-warning' : '';
                            ?>
                            <tr class="<?= $rowClass ?>">
                                <td class="align-middle text-center small font-weight-bold text-muted"><?= $idx + 1 ?></td>
                                <td class="align-middle">
                                    <div class="font-weight-bold text-uppercase small text-dark">
                                        <?= e($proj['school_name']) ?>
                                    </div>
                                    <div class="small text-muted">
                                        ID: <?= e($proj['school_id']) ?> &middot; <?= e($proj['call_title']) ?>
                                    </div>
                                    <?php if (!empty($proj['approved_at'])): ?>
                                        <div class="small text-success">
                                            <i class="fas fa-check-circle mr-1"></i>Approved <?= toDate($proj['approved_at']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle">
                                    <div class="mb-1">
                                        <?php statusBadge($proj['agenda_name'] ?? 'Agenda', 'secondary') ?>
                                        <span class="small text-muted ml-1"><?= e($proj['start_year']) ?>&ndash;<?= e($proj['end_year']) ?></span>
                                    </div>
                                    <a href="<?= customUri('primedx', 'Submission Project Details', $proj['id']) ?>"
                                        class="font-weight-bold text-primary" title="View project details, progress history, and feedback">
                                        <?= e($proj['title']) ?>
                                    </a>
                                </td>
                                <td class="align-middle text-center">
                                    <div class="d-flex justify-content-between align-items-center small mb-1">
                                        <span class="font-weight-bold text-<?= $progColor ?>">
                                            <?= e(formatProgressPercent($pct)) ?>
                                        </span>
                                        <a href="#" data-toggle="modal" data-target="#modal"
                                            onclick="loadData('<?= uri() ?>/modules/call-for-submission/view-project-progress-history-dialog.php?id=<?= cipher($proj['id']) ?>')"
                                            class="text-muted" title="View progress history">
                                            <i class="fas fa-history mr-1"></i><?= $logCount ?> <?= $logCount === 1 ? 'log' : 'logs' ?>
                                        </a>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-<?= $progColor ?>" role="progressbar"
                                            style="width: <?= min(100, max(0, $pct)) ?>%;"
                                            aria-valuenow="<?= $pct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <div class="small text-muted mt-1">
                                        <?= !empty($proj['last_progress_at']) ? 'Updated ' . toDate($proj['last_progress_at']) : 'Not yet updated' ?>
                                    </div>
                                </td>
                                <td class="align-middle text-center">
                                    <?php if ($latestFbStatus): ?>
                                        <div class="mb-1">
                                            <?php statusBadge($latestFbStatus, progressFeedbackStatusColor($latestFbStatus)) ?>
                                        </div>
                                    <?php endif; ?>
                                    <a href="#" data-toggle="modal" data-target="#modal"
                                        onclick="loadData('<?= uri() ?>/modules/call-for-submission/view-project-progress-history-dialog.php?id=<?= cipher($proj['id']) ?>')"
                                        class="badge badge-pill badge-<?= $fbCount > 0 ? 'info' : 'secondary' ?> px-2 py-1"
                                        title="View all progress logs and CID/SGOD feedback">
                                        <i class="fas fa-comments mr-1"></i><?= $fbCount ?> <?= $fbCount === 1 ? 'feedback' : 'feedbacks' ?>
                                    </a>
                                    <?php if ($myFbCount > 0): ?>
                                        <div class="small text-primary mt-1">You: <?= $myFbCount ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle text-center">
                                    <div class="dropdown no-arrow">
                                        <?php dropdownEllipsis() ?>
                                        <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in">
                                            <?php
                                            modalDropdownItem(
                                                uri() . '/modules/call-for-submission/save-progress-feedback-dialog.php?project_id=' . cipher($proj['id']),
                                                'Give Feedback',
                                                'fa-comment-dots',
                                                'Submit monitoring status and technical assistance feedback'
                                            );
                                            modalDropdownItem(
                                                uri() . '/modules/call-for-submission/view-project-progress-history-dialog.php?id=' . cipher($proj['id']),
                                                'Progress & Feedback History',
                                                'fa-history',
                                                'View progress logs and all CID/SGOD feedback'
                                            );
                                            linkDropdownItem(
                                                customUri('primedx', 'Submission Project Details', $proj['id']),
                                                'View Project Details',
                                                'fa-eye',
                                                'Open full project details, progress log, and feedback'
                                            );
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
