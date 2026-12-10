<?php
// modules/call-for-submission/save-progress-feedback-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/account.php');
require_once(root() . '/includes/database/position.php');
require_once(root() . '/includes/database/section.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$canMonitor = canMonitorProjectProgress($userId, $stationId, $code);
$feedbackId = isset($_GET['feedback_id']) ? (int) sanitize(decipher($_GET['feedback_id'])) : 0;
$existingFeedback = ($canMonitor && $feedbackId > 0) ? projectProgressFeedbackItem($feedbackId) : null;

$isEditing = false;
$ownershipError = false;
if ($feedbackId > 0) {
    if ($existingFeedback && (string) $existingFeedback['reviewer_id'] === (string) $userId) {
        $isEditing = true;
        $projectId = (int) $existingFeedback['project_id'];
    } elseif ($existingFeedback) {
        $ownershipError = true;
        $projectId = 0;
    } else {
        $projectId = 0;
    }
} else {
    $projectId = isset($_GET['project_id'])
        ? (int) sanitize(decipher($_GET['project_id']))
        : (isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0);
}

$project = ($canMonitor && $projectId > 0) ? callSubmissionProject($projectId) : null;
$subStatus = $project['submission_status'] ?? 'Draft';
$isApproved = $project && $subStatus === 'Approved';
$canAct = $canMonitor && !$ownershipError && $project && $isApproved;

$logs = $canAct ? projectProgressLogs((int) $project['id']) : [];
$requestedLogId = isset($_GET['log_id']) ? (int) sanitize(decipher($_GET['log_id'])) : 0;
$selectedLogId = $isEditing
    ? (int) ($existingFeedback['progress_log_id'] ?? 0)
    : ($requestedLogId > 0 ? $requestedLogId : (!empty($logs) ? (int) $logs[0]['id'] : 0));

$status = $isEditing ? ($existingFeedback['status'] ?? 'On Track') : 'On Track';
$feedbackText = $isEditing ? ($existingFeedback['feedback'] ?? '') : '';
$currentPct = $project ? round((float) ($project['progress_percentage'] ?? 0), 2) : 0.0;
$currentColor = projectProgressColor($currentPct);
$monitorDiv = $canMonitor ? reviewerFunctionalDivision($userId, $code) : '';
$modalTitle = $isEditing ? 'Edit Progress Monitoring Feedback' : 'Give Progress Monitoring Feedback';
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader($modalTitle) ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$canMonitor): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized. Only CID and SGOD personnel can submit project progress monitoring feedback.
                    </div>
                <?php elseif ($ownershipError): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized. You can only edit your own monitoring feedback.
                    </div>
                <?php elseif (!$project): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-exclamation-circle mr-1"></i> Project record not found.
                    </div>
                <?php elseif (!$isApproved): ?>
                    <div class="alert alert-warning small mb-0">
                        <i class="fas fa-hourglass-half mr-1"></i> Progress monitoring feedback can only be submitted for projects under SDS-approved submissions. Current status: <strong><?= e($subStatus) ?></strong>.
                    </div>
                <?php else: ?>
                    <div class="card bg-light border-0 mb-3">
                        <div class="card-body p-3 small">
                            <div class="mb-1">
                                <?php statusBadge($project['agenda_name'] ?? 'Agenda', 'secondary') ?>
                                <?php statusBadge($project['start_year'] . ' - ' . $project['end_year'], 'primary') ?>
                                <?php statusBadge($monitorDiv . ' Monitor', $monitorDiv === 'CID' ? 'primary' : 'info') ?>
                            </div>
                            <div class="font-weight-bold text-dark"><?= e($project['title']) ?></div>
                            <div class="text-muted mt-1">
                                <strong><?= e($project['school_name']) ?></strong> &middot; <?= e($project['call_title']) ?>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted font-weight-bold text-uppercase">Current Completion</span>
                                <strong class="text-<?= $currentColor ?>">
                                    <?= e(formatProgressPercent($currentPct)) ?> (<?= e(projectProgressStatusLabel($currentPct)) ?>)
                                </strong>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-<?= $currentColor ?>" role="progressbar"
                                    style="width: <?= min(100, max(0, $currentPct)) ?>%;"
                                    aria-valuenow="<?= $currentPct ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="feedback-progress-log" class="small font-weight-bold mb-1">
                            Reference Progress Entry <span class="text-muted font-weight-normal">(Optional)</span>
                        </label>
                        <select name="progress_log_id" id="feedback-progress-log" class="form-control form-control-sm">
                            <option value="" <?= $selectedLogId === 0 ? 'selected' : '' ?>>
                                General / Current Progress (<?= e(formatProgressPercent($currentPct)) ?>)
                            </option>
                            <?php foreach ($logs as $log):
                                $logLabel = formatProgressPercent($log['previous_percentage']) . ' → ' . formatProgressPercent($log['progress_percentage'])
                                    . ' (' . toDatetime($log['created_at'], ' ') . ') — ' . toTruncate($log['remarks'], 55);
                                ?>
                                <option value="<?= (int) $log['id'] ?>" <?= (int) $log['id'] === $selectedLogId ? 'selected' : '' ?>>
                                    <?= e($logLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="form-text text-muted">
                            Links your feedback to a specific progress update logged by the school head.
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="feedback-status" class="small font-weight-bold mb-1">
                            Monitoring Status <?php showAsterisk() ?>
                        </label>
                        <select name="status" id="feedback-status" class="form-control" required>
                            <?php foreach (progressFeedbackStatuses() as $st): ?>
                                <option value="<?= e($st) ?>" <?= $status === $st ? 'selected' : '' ?>>
                                    <?= e($st) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group mb-2">
                        <label for="feedback-text" class="small font-weight-bold mb-1">
                            Monitoring Feedback / Technical Assistance <?php showAsterisk() ?>
                        </label>
                        <textarea name="feedback" id="feedback-text" class="form-control" rows="4" required
                            placeholder="Provide monitoring observations, validation notes, technical assistance recommendations, or follow-up actions..."><?= e($feedbackText) ?></textarea>
                    </div>

                    <?php requiredLegend(0) ?>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($canAct): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($project['id'])) ?>">
                    <?php if ($isEditing): ?>
                        <input type="hidden" name="feedback_verifier" value="<?= e(cipher($existingFeedback['id'])) ?>">
                    <?php endif; ?>
                    <button class="btn btn-primary" type="submit" name="save-progress-feedback">
                        <i class="fas fa-comment-dots mr-1"></i><?= $isEditing ? 'Update Feedback' : 'Submit Feedback' ?>
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>
