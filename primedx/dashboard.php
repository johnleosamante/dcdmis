<?php
// primedx/dashboard.php
messageAlert($showAlert, $message, $success);
contentTitle('Dashboard');

$allCalls = ($canManageCfs || $isSchoolHead) ? callForSubmissions() : [];
$openCalls = array_filter($allCalls, static fn($c) => !(bool) $c['is_closed']);
$latestCall = latestCallForSubmission();

$isSchoolOnlyDashboard = !$canManageCfs && !$canReviewOutcomes && !$canMonitorProgress && $isSchoolHead && $schoolInfo;

if ($isSchoolOnlyDashboard) {
    $mySchoolId = $schoolInfo['id'];
    $mySchoolName = $schoolInfo['name'];
    $myCallRows = [];
    $approvedSubCount = 0;
    $pendingActionSubCount = 0;
    $draftSubCount = 0;

    foreach ($allCalls as $cfs) {
        $cfsIdCur = (int) $cfs['id'];
        $sub = callSubmissionBySchool($cfsIdCur, $mySchoolId);
        $subIdCur = $sub ? (int) $sub['id'] : null;
        $requiresDocs = (bool) ($cfs['requires_documents'] ?? true);
        $isClosed = (bool) ($cfs['is_closed'] ?? false);
        $isRecal = $sub && (bool) ($sub['is_recalibrating'] ?? false);
        $subStatus = $sub ? ($sub['status'] ?? 'Draft') : null;

        $attCount = $subIdCur ? countCallSubmissionAttachments($subIdCur) : 0;
        $projCount = $subIdCur ? countCallSubmissionProjects($subIdCur) : 0;
        $hasContent = $sub && ($attCount > 0 || $projCount > 0 || $isRecal);

        $docComp = ($subIdCur && $requiresDocs) ? submissionAttachmentCompleteness($subIdCur) : null;
        $agComp = $subIdCur ? submissionProjectAgendaCompleteness($subIdCur, $cfs['start_year'] ?? null, $cfs['end_year'] ?? null) : null;
        $revGate = $subIdCur ? submissionFinalizationReviewCheck($subIdCur) : null;
        $revSum = $revGate ? $revGate['summary'] : null;
        $avgPct = ($subIdCur && $subStatus === 'Approved' && $projCount > 0) ? submissionAverageProgress($subIdCur) : 0.0;
        $pendingRecal = ($subIdCur && $subStatus === 'Approved') ? pendingRecalibrationRequest($subIdCur) : null;
        $backupCnt = $subIdCur ? countSubmissionBackups($subIdCur) : 0;

        if ($hasContent && $subStatus === 'Approved') {
            $approvedSubCount++;
        } elseif ($hasContent && in_array($subStatus, ['Submitted', 'Recommended'], true)) {
            $pendingActionSubCount++;
        } elseif ($hasContent && $subStatus === 'Draft') {
            $draftSubCount++;
        }

        $myCallRows[] = [
            'cfs' => $cfs,
            'sub' => $sub,
            'sub_id' => $subIdCur,
            'requires_docs' => $requiresDocs,
            'is_closed' => $isClosed,
            'is_recalibrating' => $isRecal,
            'status' => $hasContent ? $subStatus : 'Not Started',
            'att_count' => $attCount,
            'proj_count' => $projCount,
            'doc_comp' => $docComp,
            'ag_comp' => $agComp,
            'approved_projects' => $revGate ? (int) ($revGate['approved_projects'] ?? 0) : 0,
            'total_checked_projects' => $revGate ? (int) ($revGate['total_projects'] ?? 0) : 0,
            'review_gate_allowed' => $revGate ? (bool) ($revGate['allowed'] ?? false) : false,
            'needs_attention' => (int) ($revSum['outcomes_needing_attention'] ?? 0),
            'avg_progress' => $avgPct,
            'pending_recal' => $pendingRecal,
            'backup_count' => $backupCnt,
        ];
    }

    $approvedProjects = approvedProjectsForMonitoring(null, null, $mySchoolId);
    $totalApprovedProjects = count($approvedProjects);
    $completedProjects = 0;
    $inProgressProjects = 0;
    $notStartedProjects = 0;
    $pctTotal = 0.0;
    $feedbackAttentionCount = 0;

    foreach ($approvedProjects as $ap) {
        $p = (float) ($ap['progress_percentage'] ?? 0);
        $pctTotal += $p;
        if ($p >= 100) {
            $completedProjects++;
        } elseif ($p > 0) {
            $inProgressProjects++;
        } else {
            $notStartedProjects++;
        }
        if ((int) ($ap['attention_feedback_count'] ?? 0) > 0) {
            $feedbackAttentionCount++;
        }
    }

    $overallAvgProgress = $totalApprovedProjects > 0 ? round($pctTotal / $totalApprovedProjects, 2) : 0.0;
    $overallProgressColor = projectProgressColor($overallAvgProgress);
    ?>

    <div class="alert alert-info d-flex align-items-center justify-content-between flex-wrap py-2 mt-3 mb-3 small">
        <div>
            <i class="fas fa-school fa-fw mr-2"></i>
            <strong><?= e($mySchoolName) ?></strong>
            <span class="text-muted ml-1">(School ID: <?= e($mySchoolId) ?>)</span>
        </div>
        <a href="<?= customUri('primedx', 'My Submissions') ?>" class="btn btn-primary btn-sm mt-1 mt-md-0">
            <i class="fas fa-paper-plane mr-1"></i>Go to My Submissions
        </a>
    </div>

    <div class="row">
        <?php
        card('Open Calls', customUri('primedx', 'My Submissions'), 'fa-folder-open', 'primary', count($openCalls));
        card('Approved Submissions', customUri('primedx', 'My Submissions'), 'fa-check-circle', 'success', $approvedSubCount . ' / ' . count($allCalls));
        card('Overall Progress', '#school-progress-tracking', 'fa-chart-line', $overallProgressColor, formatProgressPercent($overallAvgProgress));
        card('Projects Completed', '#school-progress-tracking', 'fa-tasks', $completedProjects > 0 ? 'success' : 'secondary', $completedProjects . ' / ' . $totalApprovedProjects);
        ?>
    </div>

    <!-- Section 1: School Submissions & Completion Status -->
    <div class="card border-left-primary shadow mb-4" id="school-submissions-overview">
        <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap">
            <?php contentTitle('My School Submissions & Completion (' . count($myCallRows) . ')') ?>
            <div class="small text-muted mt-1 mt-md-0">
                <span class="text-success font-weight-bold"><?= $approvedSubCount ?> Approved</span>
                &middot;
                <span class="text-primary font-weight-bold"><?= $pendingActionSubCount ?> Under Review</span>
                &middot;
                <span class="text-warning font-weight-bold"><?= $draftSubCount ?> Draft</span>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($myCallRows)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-inbox fa-3x mb-2 text-gray-300 d-block"></i>
                    <p class="lead mb-0">No calls for submission posted yet</p>
                    <p class="small mb-0">Calls for SIP and SIIP submissions will appear here once opened by the Division Office.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" width="100%" cellspacing="0">
                        <thead>
                            <tr class="small text-muted">
                                <th width="34%">Call for Submission</th>
                                <th width="14%" class="text-center">Due Date</th>
                                <th width="18%" class="text-center">Submission Status</th>
                                <th width="24%">Completion &amp; Readiness</th>
                                <th width="10%" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($myCallRows as $row):
                                $c = $row['cfs'];
                                $st = $row['status'];
                                $stBadge = $st === 'Approved'
                                    ? ['Approved', 'success']
                                    : ($st === 'Recommended'
                                        ? ['Pending SDS Approval', 'info']
                                        : ($st === 'Submitted'
                                            ? ['Pending ASDS Rec.', 'primary']
                                            : ($st === 'Draft' ? ['Draft', 'warning'] : ['Not Started', 'secondary'])));
                                $targetHref = $row['sub_id']
                                    ? customUri('primedx', 'School Submission Details', $row['sub_id'])
                                    : customUri('primedx', 'My Submissions');
                                ?>
                                <tr>
                                    <td class="align-middle">
                                        <div class="font-weight-bold text-dark">
                                            <a href="<?= e($targetHref) ?>"><?= e($c['title']) ?></a>
                                        </div>
                                        <div class="mt-1">
                                            <?php if (!empty($c['start_year']) && !empty($c['end_year'])): ?>
                                                <?php statusBadge(callSpanLabel($c['start_year'], $c['end_year']), 'info') ?>
                                            <?php endif; ?>
                                            <?php statusBadge($row['requires_docs'] ? 'SIP' : 'SIIP', $row['requires_docs'] ? 'secondary' : 'primary') ?>
                                            <?php statusBadge($row['is_closed'] ? 'Closed' : 'Open', $row['is_closed'] ? 'danger' : 'success') ?>
                                        </div>
                                    </td>
                                    <td class="align-middle text-center small text-muted">
                                        <?= !empty($c['due_date']) ? toDate($c['due_date']) : 'No deadline' ?>
                                    </td>
                                    <td class="align-middle text-center">
                                        <?php statusBadge($stBadge[0], $stBadge[1]) ?>
                                        <?php if ($row['is_recalibrating']): ?>
                                            <div class="mt-1"><?php statusBadge('Recalibrating', 'warning') ?></div>
                                        <?php elseif ($row['pending_recal']): ?>
                                            <div class="mt-1"><?php statusBadge('Recalibration Pending', 'warning') ?></div>
                                        <?php endif; ?>
                                        <?php if ($row['backup_count'] > 0): ?>
                                            <div class="small text-muted mt-1">
                                                <i class="fas fa-archive mr-1"></i><?= $row['backup_count'] ?> <?= $row['backup_count'] === 1 ? 'backup' : 'backups' ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="align-middle small">
                                        <?php if ($st === 'Not Started'): ?>
                                            <span class="text-muted font-italic">No files or projects encoded yet</span>
                                        <?php else: ?>
                                            <?php if ($row['requires_docs'] && $row['doc_comp'] && $row['doc_comp']['total_types'] > 0):
                                                $docDone = $row['doc_comp']['completed_types'];
                                                $docTotal = $row['doc_comp']['total_types'];
                                                ?>
                                                <div>
                                                    <i class="fas fa-file-alt text-primary mr-1"></i>
                                                    Documents: <strong class="<?= $docDone === $docTotal ? 'text-success' : 'text-warning' ?>"><?= $docDone ?>/<?= $docTotal ?></strong> categories
                                                    <span class="text-muted">(<?= $row['att_count'] ?> <?= $row['att_count'] === 1 ? 'file' : 'files' ?>)</span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($row['ag_comp'] && $row['ag_comp']['total_agendas'] > 0): ?>
                                                <div>
                                                    <i class="fas fa-project-diagram text-success mr-1"></i>
                                                    <?php if ($row['requires_docs']):
                                                        $agDone = $row['ag_comp']['completed_agendas'];
                                                        $agTotal = $row['ag_comp']['total_agendas'];
                                                        ?>
                                                        Agendas: <strong class="<?= $agDone === $agTotal ? 'text-success' : 'text-warning' ?>"><?= $agDone ?>/<?= $agTotal ?></strong> met
                                                        <span class="text-muted">(<?= $row['proj_count'] ?> <?= $row['proj_count'] === 1 ? 'project' : 'projects' ?>)</span>
                                                    <?php else: ?>
                                                        Projects: <strong><?= $row['proj_count'] ?></strong> encoded
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($st === 'Draft' && $row['total_checked_projects'] > 0): ?>
                                                <div>
                                                    <i class="fas fa-clipboard-check text-info mr-1"></i>
                                                    CID/SGOD Approval:
                                                    <strong class="<?= $row['review_gate_allowed'] ? 'text-success' : 'text-warning' ?>">
                                                        <?= $row['approved_projects'] ?>/<?= $row['total_checked_projects'] ?>
                                                    </strong> projects approved
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($row['needs_attention'] > 0): ?>
                                                <div class="mt-1">
                                                    <span class="badge badge-danger">
                                                        <i class="fas fa-exclamation-triangle mr-1"></i><?= $row['needs_attention'] ?> <?= $row['needs_attention'] === 1 ? 'outcome needs attention' : 'outcomes need attention' ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($st === 'Approved' && $row['proj_count'] > 0):
                                                $apColor = projectProgressColor($row['avg_progress']);
                                                ?>
                                                <div class="mt-1">
                                                    <div class="d-flex justify-content-between">
                                                        <span class="text-muted">Implementation:</span>
                                                        <strong class="text-<?= $apColor ?>"><?= e(formatProgressPercent($row['avg_progress'])) ?></strong>
                                                    </div>
                                                    <div class="progress" style="height: 6px;">
                                                        <div class="progress-bar bg-<?= $apColor ?>" role="progressbar"
                                                            style="width: <?= min(100, max(0, $row['avg_progress'])) ?>%;"></div>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="align-middle text-center">
                                        <a href="<?= e($targetHref) ?>" class="btn btn-outline-primary btn-sm">
                                            <?= $row['sub_id'] ? 'Open' : 'Start' ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Section 2: Implementation Progress Tracking for Approved Projects -->
    <div class="card border-left-<?= $overallProgressColor ?> shadow mb-4" id="school-progress-tracking">
        <div class="card-header py-3 d-flex align-items-center justify-content-between flex-wrap">
            <?php contentTitle('Approved Projects Progress Tracking (' . $totalApprovedProjects . ')') ?>
            <?php if ($totalApprovedProjects > 0): ?>
                <div class="small mt-1 mt-md-0">
                    <span class="badge badge-success px-2 py-1"><?= $completedProjects ?> Completed</span>
                    <span class="badge badge-primary px-2 py-1 ml-1"><?= $inProgressProjects ?> In Progress</span>
                    <span class="badge badge-secondary px-2 py-1 ml-1"><?= $notStartedProjects ?> Not Started</span>
                    <?php if ($feedbackAttentionCount > 0): ?>
                        <span class="badge badge-warning px-2 py-1 ml-1">
                            <i class="fas fa-comments mr-1"></i><?= $feedbackAttentionCount ?> Needs TA / At Risk
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (empty($approvedProjects)): ?>
                <div class="text-center text-muted py-4">
                    <i class="fas fa-chart-line fa-3x mb-2 text-gray-300 d-block"></i>
                    <p class="lead mb-1">No approved projects for progress tracking yet</p>
                    <p class="small mb-0">
                        Once your school submission is approved by the Schools Division Superintendent, your projects will appear here so you can update completion percentages and view CID/SGOD monitoring feedback.
                    </p>
                </div>
            <?php else: ?>
                <div class="bg-light border rounded p-3 mb-3">
                    <div class="d-flex justify-content-between align-items-center small mb-1">
                        <span class="font-weight-bold text-uppercase text-muted">Overall School Implementation Completion</span>
                        <strong class="text-<?= $overallProgressColor ?>"><?= e(formatProgressPercent($overallAvgProgress)) ?></strong>
                    </div>
                    <div class="progress" style="height: 14px;">
                        <div class="progress-bar bg-<?= $overallProgressColor ?>" role="progressbar"
                            style="width: <?= min(100, max(0, $overallAvgProgress)) ?>%;"
                            aria-valuenow="<?= $overallAvgProgress ?>" aria-valuemin="0" aria-valuemax="100">
                            <?php if ($overallAvgProgress >= 12): ?>
                                <?= e(formatProgressPercent($overallAvgProgress)) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="data-table" width="100%" cellspacing="0">
                        <thead>
                            <tr class="small text-muted">
                                <th width="5%" class="text-center">#</th>
                                <th width="36%">Agenda / Project / Call</th>
                                <th width="11%" class="text-center">Timeline</th>
                                <th width="22%" class="text-center">Completion Progress</th>
                                <th width="14%" class="text-center">Logs &amp; Feedback</th>
                                <th width="12%" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($approvedProjects as $pIdx => $proj):
                                $pPct = round((float) ($proj['progress_percentage'] ?? 0), 2);
                                $pColor = projectProgressColor($pPct);
                                $logCnt = (int) ($proj['log_count'] ?? 0);
                                $fbCnt = (int) ($proj['feedback_count'] ?? 0);
                                $latestFb = $proj['latest_feedback_status'] ?? null;
                                $rowWarn = in_array($latestFb, ['Needs Technical Assistance', 'At Risk'], true) ? 'table-warning' : '';
                                ?>
                                <tr class="<?= $rowWarn ?>">
                                    <td class="align-middle text-center small font-weight-bold text-muted"><?= $pIdx + 1 ?></td>
                                    <td class="align-middle">
                                        <div class="mb-1">
                                            <?php statusBadge($proj['agenda_name'] ?? 'Agenda', 'secondary') ?>
                                        </div>
                                        <div class="font-weight-bold">
                                            <a href="<?= customUri('primedx', 'Submission Project Details', $proj['id']) ?>">
                                                <?= e($proj['title']) ?>
                                            </a>
                                        </div>
                                        <div class="small text-muted"><?= e($proj['call_title']) ?></div>
                                    </td>
                                    <td class="align-middle text-center small text-muted">
                                        <?= e($proj['start_year']) ?>&ndash;<?= e($proj['end_year']) ?>
                                    </td>
                                    <td class="align-middle text-center">
                                        <div class="d-flex justify-content-between align-items-center small mb-1">
                                            <span class="font-weight-bold text-<?= $pColor ?>"><?= e(formatProgressPercent($pPct)) ?></span>
                                            <span class="text-muted"><?= e(projectProgressStatusLabel($pPct)) ?></span>
                                        </div>
                                        <div class="progress" style="height: 8px;">
                                            <div class="progress-bar bg-<?= $pColor ?>" role="progressbar"
                                                style="width: <?= min(100, max(0, $pPct)) ?>%;"
                                                aria-valuenow="<?= $pPct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                        </div>
                                        <div class="small text-muted mt-1">
                                            <?= !empty($proj['last_progress_at']) ? 'Updated ' . toDate($proj['last_progress_at']) : 'Not yet updated' ?>
                                        </div>
                                    </td>
                                    <td class="align-middle text-center small">
                                        <a href="#" data-toggle="modal" data-target="#modal"
                                            onclick="loadData('<?= uri() ?>/modules/call-for-submission/view-project-progress-history-dialog.php?id=<?= cipher($proj['id']) ?>')"
                                            class="badge badge-pill badge-<?= $logCnt > 0 ? 'info' : 'secondary' ?> px-2 py-1"
                                            title="View progress history and CID/SGOD feedback">
                                            <i class="fas fa-history mr-1"></i><?= $logCnt ?> <?= $logCnt === 1 ? 'log' : 'logs' ?>
                                        </a>
                                        <?php if ($fbCnt > 0):
                                            $fbCol = progressFeedbackStatusColor($latestFb ?? 'On Track');
                                            ?>
                                            <div class="mt-1">
                                                <a href="#" data-toggle="modal" data-target="#modal"
                                                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/view-project-progress-history-dialog.php?id=<?= cipher($proj['id']) ?>')"
                                                    class="badge badge-<?= $fbCol ?>"
                                                    title="View CID/SGOD monitoring feedback">
                                                    <i class="fas fa-comments mr-1"></i><?= $fbCnt ?>
                                                    <?= e($latestFb === 'Needs Technical Assistance' ? 'Needs TA' : ($latestFb ?? 'Feedback')) ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="align-middle text-center">
                                        <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modal"
                                            onclick="loadData('<?= uri() ?>/modules/call-for-submission/update-project-progress-dialog.php?id=<?= cipher($proj['id']) ?>')"
                                            title="Log completion percentage and remarks">
                                            <i class="fas fa-chart-line mr-1"></i>Update
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php
    return;
}

$yearWindow = analyticsYearWindow();
$windowStart = $yearWindow['start_year'];
$windowEnd = $yearWindow['end_year'];
$windowYearsLabel = implode(', ', $yearWindow['years']); // e.g., 2026, 2025, 2024
?>

<div class="row mt-4">
    <?php
    if ($canManageCfs) {
        card('Call for Submissions', customUri('primedx', 'Call for Submissions'), 'fa-inbox', 'primary', count($allCalls));
        card('Open Calls', customUri('primedx', 'Call for Submissions'), 'fa-folder-open', 'success', count($openCalls));
    }

    if ($canRecommend) {
        $pendingRecCount = countPendingRecommendationSubmissions();
        $recTargetUrl = $latestCall
            ? customUri('primedx', 'Call for Submission Details', $latestCall['id']) . '&tab=submitted'
            : customUri('primedx', 'Call for Submissions');
        card('For Recommendation', $recTargetUrl, 'fa-check-double', 'warning', $pendingRecCount);

        $pendingRecalCount = countPendingRecalibrationRequests();
        $pendingRecals = $pendingRecalCount > 0 ? allPendingRecalibrationRequests() : [];
        $recalTargetUrl = !empty($pendingRecals)
            ? customUri('primedx', 'Call for Submission Details', $pendingRecals[0]['call_id']) . '#pending-recalibrations'
            : customUri('primedx', 'Call for Submissions');
        card('Recalibration Requests', $recalTargetUrl, 'fa-sync-alt', $pendingRecalCount > 0 ? 'danger' : 'secondary', $pendingRecalCount);
    }

    if ($canApprove) {
        $pendingAppCount = countPendingApprovalSubmissions();
        $appTargetUrl = $latestCall
            ? customUri('primedx', 'Call for Submission Details', $latestCall['id']) . '&tab=recommended'
            : customUri('primedx', 'Call for Submissions');
        card('For Approval', $appTargetUrl, 'fa-check-circle', 'info', $pendingAppCount);
    }

    if ($isSchoolHead) {
        card('My Submissions', customUri('primedx', 'My Submissions'), 'fa-paper-plane', 'primary', count($openCalls));
    }

    if ($canReviewOutcomes) {
        $totalOutcomes = countAllSubmittedProjectOutcomes();
        $myReviewedCount = countReviewedOutcomesByReviewer($userId);
        $pendingMyReview = max(0, $totalOutcomes - $myReviewedCount);

        card('Planning Outcomes', customUri('primedx', 'Outcome Evaluation'), 'fa-bullseye', 'primary', $totalOutcomes);
        card('Pending My Review', customUri('primedx', 'Outcome Evaluation') . '&status=pending', 'fa-hourglass-half', 'warning', $pendingMyReview);
        card('Reviewed by Me', customUri('primedx', 'Outcome Evaluation'), 'fa-clipboard-check', 'success', $myReviewedCount);
    }

    if ($canMonitorProgress) {
        $approvedProjectsCount = countApprovedProjects();
        $myProgressFeedbackCount = countProgressFeedbackByReviewer($userId);

        card('Approved Projects', customUri('primedx', 'Project Progress Monitoring'), 'fa-chart-line', 'info', $approvedProjectsCount);
        card('My Progress Feedback', customUri('primedx', 'Project Progress Monitoring') . '&feedback=mine', 'fa-comment-dots', 'secondary', $myProgressFeedbackCount);
    }
    ?>
</div>

<?php
$agendaStats = projectCountsByAgendaInYearRange($windowStart, $windowEnd);
$outcomeStats = outcomeCountsByAgendaInYearRange($windowStart, $windowEnd);
$outcomeYearStats = outcomeCountsByYearRange($windowStart, $windowEnd);
$outcomePhaseStats = outcomeCountsByPhaseInYearRange($windowStart, $windowEnd);
$totalAgendaProjects = array_sum(array_column($agendaStats, 'count'));
$totalWindowOutcomes = array_sum(array_column($outcomeStats, 'count'));

$agendaChartData = array_map(static function ($item) use ($windowStart, $windowEnd) {
    return [
        'name' => $item['name'],
        'count' => $item['count'],
        'link' => customUri('primedx', 'Agenda Details', $item['id']) . '&from=' . $windowStart . '&to=' . $windowEnd,
    ];
}, $agendaStats);

$outcomeChartData = array_map(static function ($item) use ($windowStart, $windowEnd) {
    return [
        'name' => $item['name'],
        'count' => $item['count'],
        'link' => customUri('primedx', 'Agenda Details', $item['id']) . '&from=' . $windowStart . '&to=' . $windowEnd . '#agenda-outcomes',
    ];
}, $outcomeStats);

$maxAgendaCount = !empty($agendaStats) ? max(array_column($agendaStats, 'count')) : 0;
$suggestedAgendaMax = max(5, $maxAgendaCount + (int) ceil(max(1, $maxAgendaCount) * 0.25));

$maxOutcomeCount = !empty($outcomeStats) ? max(array_column($outcomeStats, 'count')) : 0;
$suggestedOutcomeMax = max(5, $maxOutcomeCount + (int) ceil(max(1, $maxOutcomeCount) * 0.25));

$schoolStats = null;
$submissionChartData = [];
$submissionChartColors = [];
if ($latestCall) {
    $latestCallId = (int) $latestCall['id'];
    $schoolStats = callSubmissionSchoolStats($latestCallId);

    $submissionChartData = [];
    $submissionChartColors = [];

    if ($schoolStats['approved'] > 0) {
        $submissionChartData[] = [
            'name' => 'Approved (' . $schoolStats['approved'] . ')',
            'count' => $schoolStats['approved'],
            'link' => $canManageCfs ? customUri('primedx', 'Call for Submission Details', $latestCallId) . '&tab=approved' : null,
        ];
        $submissionChartColors[] = '#1cc88a';
    }

    if ($schoolStats['recommended'] > 0) {
        $submissionChartData[] = [
            'name' => 'For Approval (' . $schoolStats['recommended'] . ')',
            'count' => $schoolStats['recommended'],
            'link' => $canManageCfs ? customUri('primedx', 'Call for Submission Details', $latestCallId) . '&tab=recommended' : null,
        ];
        $submissionChartColors[] = '#36b9cc';
    }

    $submissionChartData[] = [
        'name' => 'For Recommendation (' . $schoolStats['submitted'] . ')',
        'count' => $schoolStats['submitted'],
        'link' => $canManageCfs ? customUri('primedx', 'Call for Submission Details', $latestCallId) . '&tab=submitted' : null,
    ];
    $submissionChartColors[] = '#4e73df';

    if ($schoolStats['draft'] > 0) {
        $submissionChartData[] = [
            'name' => 'Draft (' . $schoolStats['draft'] . ')',
            'count' => $schoolStats['draft'],
            'link' => $canManageCfs ? customUri('primedx', 'Call for Submission Details', $latestCallId) . '&tab=draft' : null,
        ];
        $submissionChartColors[] = '#f6c23e';
    }

    $submissionChartData[] = [
        'name' => 'Not Submitted (' . $schoolStats['not_submitted'] . ')',
        'count' => $schoolStats['not_submitted'],
        'link' => $canManageCfs ? customUri('primedx', 'Call for Submission Details', $latestCallId) . '&tab=not-submitted' : null,
    ];
    $submissionChartColors[] = '#e74a3b';
}
?>

<hr class="mt-0">

<div class="d-flex align-items-center justify-content-between flex-wrap mb-3">
    <div>
        <span class="small text-muted font-weight-bold text-uppercase">3-Year Analytics Window:</span>
        <span class="ml-1"><?php statusBadge($windowYearsLabel, 'primary') ?></span>
        <small class="text-muted ml-1">Showing projects &amp; outcomes within the last 3 years (<?= e($windowStart) ?>&ndash;<?= e($windowEnd) ?>)</small>
    </div>
    <?php if ($latestCall): ?>
        <div class="small text-muted mt-1 mt-md-0">
            <span class="font-weight-bold text-uppercase">Latest Call:</span>
            <span class="text-dark font-weight-bold"><?= e($latestCall['title']) ?></span>
            <?php if (!empty($latestCall['start_year']) && !empty($latestCall['end_year'])): ?>
                <span class="ml-1"><?php statusBadge(callSpanLabel($latestCall['start_year'], $latestCall['end_year']), 'info') ?></span>
            <?php endif; ?>
            <?php if (!(bool) ($latestCall['requires_documents'] ?? true)): ?>
                <span class="ml-1"><?php statusBadge('SIIP', 'primary') ?></span>
            <?php endif; ?>
            <span class="ml-1"><?php statusBadge((bool) $latestCall['is_closed'] ? 'Closed' : 'Open', (bool) $latestCall['is_closed'] ? 'danger' : 'success') ?></span>
        </div>
    <?php endif; ?>
</div>

<script src="<?= uri() ?>/assets/vendor/chart.js/Chart.min.js"></script>
<script src="<?= uri() ?>/assets/vendor/chart.js/chartjs-plugin-datalabels.min.js"></script>
<script src="<?= uri() ?>/assets/js/chart-custom.js?v=<?= VERSION ?>"></script>

<div class="row">
    <?php if ($latestCall && $schoolStats): ?>
        <div class="col-xl-6 col-lg-6 col-md-12 col-sm-12 mb-4">
            <div class="card border-left-primary shadow h-100">
                <div class="card-header py-3 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="m-0 font-weight-bold text-primary text-uppercase">School Submissions Status</h6>
                        <small class="text-muted">Latest Call: <?= e($latestCall['title']) ?></small>
                    </div>
                    <span class="small text-muted">
                        <?= number_format($schoolStats['finalized']) ?> / <?= number_format($schoolStats['total_schools']) ?> schools
                    </span>
                </div>
                <div class="card-body">
                    <div class="chart-pie h-auto">
                        <canvas id="primedx-school-submissions-doughnut"></canvas>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="<?= ($latestCall && $schoolStats) ? 'col-xl-6 col-lg-6' : 'col-12' ?> col-md-12 col-sm-12 mb-4">
        <div class="card border-left-success shadow h-100">
            <div class="card-header py-3 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="m-0 font-weight-bold text-success text-uppercase">Submitted Projects by Agenda</h6>
                    <small class="text-muted">3-Year Window: <?= e($windowYearsLabel) ?></small>
                </div>
                <span class="small text-muted">
                    <?= number_format($totalAgendaProjects) ?> <?= $totalAgendaProjects === 1 ? 'project' : 'projects' ?>
                </span>
            </div>
            <div class="card-body">
                <div class="chart-bar h-auto">
                    <canvas id="primedx-agendas-bar"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12 mb-4">
        <div class="card border-left-info shadow h-100">
            <div class="card-header py-3 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="m-0 font-weight-bold text-info text-uppercase">Submitted Outcomes by Agenda</h6>
                    <small class="text-muted">3-Year Window: <?= e($windowYearsLabel) ?></small>
                </div>
                <span class="small text-muted">
                    <?= number_format($totalWindowOutcomes) ?> <?= $totalWindowOutcomes === 1 ? 'outcome' : 'outcomes' ?>
                </span>
            </div>
            <div class="card-body">
                <div class="bg-light border rounded p-2 mb-3 small">
                    <div class="d-flex align-items-center justify-content-between flex-wrap">
                        <span class="font-weight-bold text-muted text-uppercase mr-2 mb-1 mb-md-0">
                            <i class="fas fa-calendar-alt mr-1"></i>By Year (<?= e($windowYearsLabel) ?>):
                        </span>
                        <div class="d-flex flex-wrap" style="gap: 6px;">
                            <?php foreach ($outcomeYearStats as $ys):
                                $yrHref = $canReviewOutcomes
                                    ? customUri('primedx', 'Outcome Evaluation') . '&year=' . (int) $ys['year']
                                    : null;
                                $yrBadgeColor = $ys['count'] > 0 ? 'primary' : 'secondary';
                                ?>
                                <?php if ($yrHref): ?>
                                    <a href="<?= e($yrHref) ?>" class="badge badge-<?= $yrBadgeColor ?> px-2 py-1"
                                        title="Filter outcomes for <?= e($ys['sy_label']) ?>">
                                        <?= e($ys['name']) ?> (<?= e($ys['sy_label']) ?>): <strong><?= number_format($ys['count']) ?></strong>
                                    </a>
                                <?php else: ?>
                                    <span class="badge badge-<?= $yrBadgeColor ?> px-2 py-1">
                                        <?= e($ys['name']) ?> (<?= e($ys['sy_label']) ?>): <strong><?= number_format($ys['count']) ?></strong>
                                    </span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if (!empty($outcomePhaseStats)): ?>
                        <hr class="my-2">
                        <div class="d-flex align-items-center justify-content-between flex-wrap">
                            <span class="font-weight-bold text-muted text-uppercase mr-2 mb-1 mb-md-0">
                                <i class="fas fa-layer-group mr-1"></i>By Horizon Phase:
                            </span>
                            <div class="d-flex flex-wrap" style="gap: 6px;">
                                <?php foreach ($outcomePhaseStats as $ps):
                                    $phaseHref = $canReviewOutcomes
                                        ? customUri('primedx', 'Outcome Evaluation') . '&phase=' . urlencode($ps['phase'])
                                        : null;
                                    ?>
                                    <?php if ($phaseHref): ?>
                                        <a href="<?= e($phaseHref) ?>" class="badge badge-<?= e($ps['color']) ?> px-2 py-1"
                                            title="Filter outcomes for <?= e($ps['name']) ?>">
                                            <?= e($ps['name']) ?>: <strong><?= number_format($ps['count']) ?></strong>
                                        </a>
                                    <?php else: ?>
                                        <span class="badge badge-<?= e($ps['color']) ?> px-2 py-1">
                                            <?= e($ps['name']) ?>: <strong><?= number_format($ps['count']) ?></strong>
                                        </span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="chart-bar h-auto">
                    <canvas id="primedx-outcomes-bar"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        var palette = ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#858796', '#5a5c69'];

        function configureBarChart(chart, suggestedMax, heightPx) {
            var scales = JSON.parse(JSON.stringify(chart.options.scales));
            scales.yAxes[0].ticks.precision = 0;
            scales.yAxes[0].ticks.suggestedMax = suggestedMax;
            chart.options.scales = scales;
            chart.options.maintainAspectRatio = false;
            chart.canvas.parentNode.style.minHeight = heightPx + 'px';
            chart.update();
        }

        <?php if ($latestCall && $schoolStats): ?>
            var submissionData = <?= json_encode($submissionChartData) ?>;
            var submissionColors = <?= json_encode($submissionChartColors) ?>;
            generateDoughnutChart(
                submissionData,
                submissionColors,
                'primedx-school-submissions-doughnut'
            );
        <?php endif; ?>

        var agendaData = <?= json_encode($agendaChartData) ?>;
        var agendaColors = agendaData.map(function (_, idx) {
            return palette[idx % palette.length];
        });
        var agendaChart = generateBarChart(
            agendaData,
            agendaColors,
            'primedx-agendas-bar'
        );
        configureBarChart(agendaChart, <?= (int) $suggestedAgendaMax ?>, 400);

        var outcomeData = <?= json_encode($outcomeChartData) ?>;
        var outcomeColors = outcomeData.map(function (_, idx) {
            return palette[idx % palette.length];
        });
        var outcomeChart = generateBarChart(
            outcomeData,
            outcomeColors,
            'primedx-outcomes-bar'
        );
        configureBarChart(outcomeChart, <?= (int) $suggestedOutcomeMax ?>, 340);
    })();
</script>
