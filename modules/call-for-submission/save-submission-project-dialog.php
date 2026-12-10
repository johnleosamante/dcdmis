<?php
// modules/call-for-submission/save-submission-project-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/school.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$schoolInfo = !empty($userId) ? schoolByHead($userId, DIVISION_ID) : null;
$projectId = isset($_GET['project_id']) ? (int) sanitize(decipher($_GET['project_id'])) : 0;
$cfsId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;

$project = ($schoolInfo && $projectId) ? callSubmissionProject($projectId) : null;
$cfs = null;
$title = '';
$agendaId = '';
$startYear = date('Y');
$endYear = (string) ((int) date('Y') + 3);
$callStartYear = 2000;
$callEndYear = 2100;
$hasCallBounds = false;
$modalTitle = 'Add Project';
$isClosed = false;
$isFinalized = false;
$isAuthorized = false;

if ($project) {
    $isAuthorized = $schoolInfo && (string) $project['school_id'] === (string) $schoolInfo['id'];
    if ($isAuthorized) {
        $modalTitle = 'Edit Project';
        $title = $project['title'];
        $agendaId = $project['agenda_id'];
        $startYear = (string) $project['start_year'];
        $endYear = (string) $project['end_year'];
        $isClosed = isSubmissionClosedForEditing($project['call_is_closed'] ?? false, $project['submission_is_recalibrating'] ?? false);
        $isFinalized = isSubmissionLockedStatus($project['submission_status'] ?? 'Draft');
        if (!empty($project['call_start_year']) && !empty($project['call_end_year'])) {
            $callStartYear = (int) $project['call_start_year'];
            $callEndYear = (int) $project['call_end_year'];
            $hasCallBounds = true;
        }
    }
} elseif ($schoolInfo && $cfsId) {
    $cfs = callForSubmission($cfsId);
    if ($cfs) {
        $isAuthorized = true;
        if (!empty($cfs['start_year']) && !empty($cfs['end_year'])) {
            $callStartYear = (int) $cfs['start_year'];
            $callEndYear = (int) $cfs['end_year'];
            $startYear = (string) $callStartYear;
            $endYear = (string) $callEndYear;
            $hasCallBounds = true;
        }
        $existingSub = callSubmissionBySchool((int) $cfs['id'], $schoolInfo['id']);
        $isRecalibratingSub = $existingSub && (bool) ($existingSub['is_recalibrating'] ?? false);
        $isFinalized = $existingSub && isSubmissionLockedStatus($existingSub['status'] ?? 'Draft');
        $isClosed = isSubmissionClosedForEditing($cfs['is_closed'] ?? false, $isRecalibratingSub);
    }
}

$agendas = projectAgendas();
?>

<div class="modal-dialog">
    <div class="modal-content">
        <?php modalHeader($modalTitle) ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$isAuthorized): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized or record not found. Only the designated School Head can manage projects for this school.
                    </div>
                <?php elseif ($isClosed): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-lock mr-1"></i> This call for submission is closed. Projects cannot be modified.
                    </div>
                <?php elseif ($isFinalized): ?>
                    <div class="alert alert-warning small mb-0">
                        <i class="fas fa-check-circle mr-1"></i> Your submission is already finalized. Revert it to <strong>Draft</strong> first to add or edit projects.
                    </div>
                <?php else: ?>
                    <div class="form-group">
                        <label class="small font-weight-bold mb-0" for="agenda_id">Project Agenda
                            <?php showAsterisk() ?></label>
                        <select name="agenda_id" id="agenda_id" class="form-control" title="Select project agenda..."
                            required>
                            <option value="">Select project agenda...</option>
                            <?php foreach ($agendas as $agenda): ?>
                                <option value="<?= e($agenda['id']) ?>" <?= (string) $agenda['id'] === (string) $agendaId ? 'selected' : '' ?>>
                                    <?= e($agenda['name']) ?>
                                    <?= !empty($agenda['description']) ? '— ' . e($agenda['description']) : '' ?>
                                </option>
                            <?php endforeach ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold mb-0" for="title">Project Title
                            <?php showAsterisk() ?></label>
                        <input type="text" name="title" id="title" class="form-control" maxlength="255"
                            placeholder="Project title..." value="<?= e($title) ?>" required>
                    </div>

                    <div class="form-row">
                        <div class="col-6">
                            <div class="form-group">
                                <label class="small font-weight-bold mb-0" for="start_year">Start Year
                                    <?php showAsterisk() ?></label>
                                <input type="number" name="start_year" id="start_year" class="form-control"
                                    min="<?= e($callStartYear) ?>" max="<?= e($callEndYear) ?>" step="1"
                                    value="<?= e($startYear) ?>" required>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-group">
                                <label class="small font-weight-bold mb-0" for="end_year">End Year
                                    <?php showAsterisk() ?></label>
                                <input type="number" name="end_year" id="end_year" class="form-control"
                                    min="<?= e($callStartYear) ?>" max="<?= e($callEndYear) ?>" step="1"
                                    value="<?= e($endYear) ?>" required>
                            </div>
                        </div>
                    </div>
                    <?php if ($hasCallBounds): ?>
                        <small class="form-text text-muted mt-n2 mb-3">
                            Must be within the call for submission span: <strong><?= e(callSpanLabel($callStartYear, $callEndYear)) ?></strong>.
                        </small>
                    <?php endif; ?>

                    <?php requiredLegend(0) ?>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($isAuthorized && !$isClosed && !$isFinalized): ?>
                    <input type="hidden" name="verifier" value="<?= $cfs ? e(cipher($cfs['id'])) : '' ?>">
                    <input type="hidden" name="data-verifier" value="<?= $project ? e(cipher($project['id'])) : '' ?>">
                    <button class="btn btn-primary" type="submit" name="save-submission-project">
                        Continue
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>
