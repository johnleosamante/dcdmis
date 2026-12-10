<?php
// modules/call-for-submission/save-project-objective-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/school.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$schoolInfo = !empty($userId) ? schoolByHead($userId, DIVISION_ID) : null;
$objectiveId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$projectId = isset($_GET['project_id']) ? (int) sanitize(decipher($_GET['project_id'])) : 0;

$objective = ($schoolInfo && $objectiveId) ? projectObjective($objectiveId) : null;
$description = '';
$modalTitle = 'Add Project Objective';
$isClosed = false;
$isFinalized = false;
$isAuthorized = false;
$projectTitle = '';
$agendaName = '';

if ($objective) {
    $isAuthorized = $schoolInfo && (string) $objective['school_id'] === (string) $schoolInfo['id'];
    if ($isAuthorized) {
        $modalTitle = 'Edit Project Objective';
        $description = $objective['description'];
        $projectId = (int) $objective['project_id'];
        $projectTitle = $objective['project_title'] ?? '';
        $agendaName = $objective['agenda_name'] ?? '';
        $isClosed = isSubmissionClosedForEditing($objective['call_is_closed'] ?? false, $objective['submission_is_recalibrating'] ?? false);
        $isFinalized = isSubmissionLockedStatus($objective['submission_status'] ?? 'Draft');
    }
} elseif ($schoolInfo && $projectId) {
    $project = callSubmissionProject($projectId);
    if ($project && (string) $project['school_id'] === (string) $schoolInfo['id']) {
        $isAuthorized = true;
        $projectTitle = $project['title'];
        $agendaName = $project['agenda_name'] ?? '';
        $isClosed = isSubmissionClosedForEditing($project['call_is_closed'] ?? false, $project['submission_is_recalibrating'] ?? false);
        $isFinalized = isSubmissionLockedStatus($project['submission_status'] ?? 'Draft');
    }
}
?>

<div class="modal-dialog">
    <div class="modal-content">
        <?php modalHeader($modalTitle) ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$isAuthorized): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized or record not found. Only the designated School Head can manage project objectives.
                    </div>
                <?php elseif ($isClosed): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-lock mr-1"></i> The call for submission for this project is closed. Objectives cannot be modified.
                    </div>
                <?php elseif ($isFinalized): ?>
                    <div class="alert alert-warning small mb-0">
                        <i class="fas fa-check-circle mr-1"></i> Your submission is already finalized. Revert it to <strong>Draft</strong> first to add or edit objectives.
                    </div>
                <?php else: ?>
                    <?php if (!empty($projectTitle)): ?>
                        <div class="alert alert-light border py-2 mb-3 small">
                            <div><strong class="text-dark">Project:</strong> <?= e($projectTitle) ?></div>
                            <?php if (!empty($agendaName)): ?>
                                <div><strong class="text-dark">Agenda:</strong> <?= e($agendaName) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label class="small font-weight-bold mb-0" for="description">Objective
                            <?php showAsterisk() ?></label>
                        <textarea name="description" id="description" class="form-control" rows="4" maxlength="255"
                            placeholder="Describe the project objective..." required><?= e($description) ?></textarea>
                    </div>

                    <?php requiredLegend(0) ?>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($isAuthorized && !$isClosed && !$isFinalized): ?>
                    <input type="hidden" name="verifier" value="<?= $projectId ? e(cipher($projectId)) : '' ?>">
                    <input type="hidden" name="data-verifier" value="<?= $objectiveId ? e(cipher($objectiveId)) : '' ?>">
                    <button class="btn btn-primary" type="submit" name="save-project-objective">
                        Continue
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>
