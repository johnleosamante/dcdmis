<?php
// modules/call-for-submission/view-project-progress-history-dialog.php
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

$projectId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$project = $projectId ? callSubmissionProject($projectId) : null;

$canManage = canManageCallForSubmissions($userId, $stationId, $code);
$canRecommend = canRecommendCallSubmissions($userId, $stationId);
$canApprove = canApproveCallSubmissions($userId, $stationId);
$canMonitor = canMonitorProjectProgress($userId, $stationId, $code);
$schoolInfo = schoolByHead($userId, DIVISION_ID);
$isOwnerSchool = $project && $schoolInfo && (string) $schoolInfo['id'] === (string) $project['school_id'];
$isApproved = $project && (($project['submission_status'] ?? 'Draft') === 'Approved');

$authorized = $canManage || $canRecommend || $canApprove || $isOwnerSchool || ($canMonitor && $isApproved);

$currentPct = $project ? round((float) ($project['progress_percentage'] ?? 0), 2) : 0.0;
$currentColor = projectProgressColor($currentPct);
$logs = ($project && $authorized) ? projectProgressLogs((int) $project['id']) : [];
$feedbackList = ($project && $authorized) ? projectProgressFeedbackList((int) $project['id']) : [];
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader('Project Implementation Progress & Monitoring Feedback') ?>

        <div class="modal-body">
            <?php if (!$authorized): ?>
                <div class="alert alert-danger small mb-0">
                    <i class="fas fa-ban mr-1"></i> Unauthorized to view progress history for this project.
                </div>
            <?php elseif (!$project): ?>
                <div class="alert alert-danger small mb-0">
                    <i class="fas fa-exclamation-circle mr-1"></i> Project record not found.
                </div>
            <?php else: ?>
                <div class="card bg-light border-0 mb-3">
                    <div class="card-body p-3 small">
                        <div class="mb-1">
                            <?php statusBadge($project['agenda_name'] ?? 'Agenda', 'secondary') ?>
                            <?php statusBadge($project['start_year'] . ' - ' . $project['end_year'], 'primary') ?>
                            <?php statusBadge(projectProgressStatusLabel($currentPct), $currentColor) ?>
                        </div>
                        <div class="font-weight-bold text-dark h6 mb-1"><?= e($project['title']) ?></div>
                        <div class="text-muted mb-2">
                            <strong><?= e($project['school_name']) ?></strong> &middot; <?= e($project['call_title']) ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="font-weight-bold text-uppercase text-muted">Current Completion</span>
                            <strong class="text-<?= $currentColor ?>"><?= e(formatProgressPercent($currentPct)) ?></strong>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar bg-<?= $currentColor ?>" role="progressbar"
                                style="width: <?= min(100, max(0, $currentPct)) ?>%;" aria-valuenow="<?= $currentPct ?>"
                                aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>

                <!-- School Implementation Progress Logs -->
                <h6 class="font-weight-bold text-primary mb-2">
                    <i class="fas fa-history mr-1"></i> Progress Update Logs (<?= count($logs) ?>)
                </h6>

                <?php if (empty($logs)): ?>
                    <div class="alert alert-light border small text-muted text-center py-3 mb-3">
                        <i class="fas fa-tasks mr-1"></i>
                        No implementation progress updates have been logged for this project yet.
                    </div>
                <?php else: ?>
                    <div style="max-height: 260px; overflow-y: auto;" class="mb-3">
                        <?php foreach ($logs as $index => $log):
                            $prevPct = round((float) ($log['previous_percentage'] ?? 0), 2);
                            $newPct = round((float) ($log['progress_percentage'] ?? 0), 2);
                            $delta = round($newPct - $prevPct, 2);
                            $deltaColor = $delta > 0 ? 'success' : ($delta < 0 ? 'danger' : 'secondary');
                            $deltaText = $delta > 0
                                ? '+' . formatProgressPercent($delta)
                                : ($delta < 0 ? '-' . formatProgressPercent(abs($delta)) : 'No change');
                            $borderColor = $newPct >= 100 ? 'success' : ($delta < 0 ? 'danger' : ($delta > 0 ? 'primary' : 'info'));
                            ?>
                            <div class="card border-left-<?= $borderColor ?> mb-2">
                                <div class="card-body py-2 px-3 small">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap mb-1">
                                        <div>
                                            <span class="badge badge-<?= projectProgressColor($newPct) ?> px-2 py-1 mr-1">
                                                <?= e(formatProgressPercent($prevPct)) ?> &rarr;
                                                <?= e(formatProgressPercent($newPct)) ?>
                                            </span>
                                            <span class="badge badge-pill badge-<?= $deltaColor ?>">
                                                <?= e($deltaText) ?>
                                            </span>
                                            <?php if ($index === 0): ?>
                                                <span class="badge badge-light border text-primary ml-1">Latest</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted mt-1 mt-md-0">
                                            <i class="far fa-clock mr-1"></i><?= toDatetime($log['created_at'], ' ') ?>
                                            <?php if ($canMonitor && $isApproved): ?>
                                                <a href="#" class="ml-2 text-primary font-weight-bold"
                                                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/save-progress-feedback-dialog.php?project_id=<?= cipher($project['id']) ?>&log_id=<?= cipher($log['id']) ?>'); return false;"
                                                    title="Give CID/SGOD feedback on this progress entry">
                                                    <i class="fas fa-comment-dots mr-1"></i>Feedback
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="bg-light border rounded p-2 text-dark my-1">
                                        <?= e($log['remarks']) ?>
                                    </div>
                                    <div class="text-muted">
                                        <i class="fas fa-user mr-1"></i>Logged by:
                                        <strong><?= e($log['updated_by_name'] ?? 'School Head') ?></strong>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- CID / SGOD Monitoring Feedback -->
                <h6 class="font-weight-bold text-info mb-2">
                    <i class="fas fa-comments mr-1"></i> CID / SGOD Monitoring Feedback (<?= count($feedbackList) ?>)
                </h6>

                <?php if (empty($feedbackList)): ?>
                    <div class="alert alert-light border small text-muted text-center py-3 mb-0">
                        <i class="fas fa-comment-slash mr-1"></i>
                        No CID or SGOD monitoring feedback has been posted yet.
                    </div>
                <?php else: ?>
                    <div style="max-height: 260px; overflow-y: auto;">
                        <?php foreach ($feedbackList as $fb):
                            $fbColor = progressFeedbackStatusColor($fb['status']);
                            $divColor = ($fb['functional_division_id'] ?? '') === 'CID' ? 'primary' : 'info';
                            $isMyFb = $canMonitor && (string) $fb['reviewer_id'] === (string) $userId;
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
                                            <span class="badge badge-light border ml-1">At
                                                <?= e(formatProgressPercent($fb['progress_percentage_snapshot'])) ?></span>
                                        </div>
                                    </div>
                                    <div class="bg-light border rounded p-2 text-dark my-1" style="white-space: pre-wrap;">
                                        <?= e($fb['feedback']) ?>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between text-muted">
                                        <span>
                                            <i
                                                class="far fa-clock mr-1"></i><?= toDatetime($fb['updated_at'] ?: $fb['created_at'], ' ') ?>
                                            <?php if (!empty($fb['progress_log_id']) && isset($fb['log_progress_percentage'])): ?>
                                                &middot; Re: <?= e(formatProgressPercent($fb['log_previous_percentage'] ?? 0)) ?> &rarr;
                                                <?= e(formatProgressPercent($fb['log_progress_percentage'])) ?>
                                            <?php endif; ?>
                                        </span>
                                        <?php if ($isMyFb && $isApproved): ?>
                                            <span>
                                                <a href="#" class="text-info mr-2"
                                                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/save-progress-feedback-dialog.php?feedback_id=<?= cipher($fb['id']) ?>'); return false;">
                                                    <i class="fas fa-pencil-alt mr-1"></i>Edit
                                                </a>
                                                <a href="#" class="text-danger"
                                                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/delete-progress-feedback-dialog.php?id=<?= cipher($fb['id']) ?>'); return false;">
                                                    <i class="fas fa-trash-alt mr-1"></i>Delete
                                                </a>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="modal-footer">
            <?php if ($canMonitor && $isApproved): ?>
                <button type="button" class="btn btn-info"
                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/save-progress-feedback-dialog.php?project_id=<?= cipher($project['id']) ?>')">
                    <i class="fas fa-comment-dots mr-1"></i>Give Feedback
                </button>
            <?php endif; ?>
            <?php if ($isOwnerSchool && $isApproved): ?>
                <button type="button" class="btn btn-primary"
                    onclick="loadData('<?= uri() ?>/modules/call-for-submission/update-project-progress-dialog.php?id=<?= cipher($project['id']) ?>')">
                    <i class="fas fa-chart-line mr-1"></i>Update Progress
                </button>
            <?php endif; ?>
            <?php cancelModalButton() ?>
        </div>
    </div>
</div>