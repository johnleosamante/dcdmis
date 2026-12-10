<?php
// modules/call-for-submission/save-project-outcome-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/school.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$schoolInfo = !empty($userId) ? schoolByHead($userId, DIVISION_ID) : null;
$outcomeId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$objectiveId = isset($_GET['objective_id']) ? (int) sanitize(decipher($_GET['objective_id'])) : 0;

$outcome = ($schoolInfo && $outcomeId) ? projectOutcome($outcomeId) : null;
$description = '';
$phase = 'Immediate';
$targetYear = (int) date('Y');
$projStartYear = (int) date('Y');
$projEndYear = $projStartYear + 3;
$modalTitle = 'Add Project Outcome';
$isClosed = false;
$isFinalized = false;
$isAuthorized = false;
$projectTitle = '';
$objectiveDesc = '';

if ($outcome) {
    $isAuthorized = $schoolInfo && (string) $outcome['school_id'] === (string) $schoolInfo['id'];
    if ($isAuthorized) {
        $modalTitle = 'Edit Project Outcome';
        $description = $outcome['description'];
        $phase = $outcome['phase'] ?? 'Immediate';
        $objectiveId = (int) $outcome['objective_id'];
        $projectTitle = $outcome['project_title'] ?? '';
        $objectiveDesc = $outcome['objective_description'] ?? '';
        $projStartYear = (int) ($outcome['project_start_year'] ?: $outcome['call_start_year'] ?: date('Y'));
        $projEndYear = (int) ($outcome['project_end_year'] ?: $outcome['call_end_year'] ?: $projStartYear);
        $targetYear = !empty($outcome['target_year']) ? (int) $outcome['target_year'] : $projStartYear;
        $isClosed = isSubmissionClosedForEditing($outcome['call_is_closed'] ?? false, $outcome['submission_is_recalibrating'] ?? false);
        $isFinalized = isSubmissionLockedStatus($outcome['submission_status'] ?? 'Draft');
    }
} elseif ($schoolInfo && $objectiveId) {
    $objective = projectObjective($objectiveId);
    if ($objective && (string) $objective['school_id'] === (string) $schoolInfo['id']) {
        $isAuthorized = true;
        $projectTitle = $objective['project_title'] ?? '';
        $objectiveDesc = $objective['description'] ?? '';
        $projStartYear = (int) ($objective['project_start_year'] ?: $objective['call_start_year'] ?: date('Y'));
        $projEndYear = (int) ($objective['project_end_year'] ?: $objective['call_end_year'] ?: $projStartYear);
        $targetYear = $projStartYear;
        $isClosed = isSubmissionClosedForEditing($objective['call_is_closed'] ?? false, $objective['submission_is_recalibrating'] ?? false);
        $isFinalized = isSubmissionLockedStatus($objective['submission_status'] ?? 'Draft');
    }
}

$availablePhases = availableOutcomePhases($projStartYear, $projEndYear);
$availableYears = callSpanYears($projStartYear, $projEndYear);
$phaseToYear = [];
$yearToPhase = [];
foreach ($availablePhases as $pk => $meta) {
    $phaseToYear[$pk] = (int) $meta['year'];
    $yearToPhase[(int) $meta['year']] = $pk;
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
                        <i class="fas fa-ban mr-1"></i> Unauthorized or record not found. Only the designated School Head can manage project outcomes.
                    </div>
                <?php elseif ($isClosed): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-lock mr-1"></i> The call for submission for this project is closed. Outcomes cannot be modified.
                    </div>
                <?php elseif ($isFinalized): ?>
                    <div class="alert alert-warning small mb-0">
                        <i class="fas fa-check-circle mr-1"></i> Your submission is already finalized. Revert it to <strong>Draft</strong> first to add or edit outcomes.
                    </div>
                <?php else: ?>
                    <?php if (!empty($projectTitle) || !empty($objectiveDesc)): ?>
                        <div class="alert alert-light border py-2 mb-3 small">
                            <?php if (!empty($projectTitle)): ?>
                                <div>
                                    <strong class="text-dark">Project:</strong> <?= e($projectTitle) ?>
                                    <span class="badge badge-light border ml-1"><?= e($projStartYear) ?>&ndash;<?= e($projEndYear) ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($objectiveDesc)): ?>
                                <div><strong class="text-dark">Objective:</strong> <?= e($objectiveDesc) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="form-row">
                        <div class="col-7">
                            <div class="form-group">
                                <label class="small font-weight-bold mb-0" for="outcome-phase">Outcome Horizon Phase
                                    <?php showAsterisk() ?></label>
                                <select name="phase" id="outcome-phase" class="form-control" required>
                                    <?php foreach ($availablePhases as $pk => $meta): ?>
                                        <option value="<?= e($pk) ?>" <?= $phase === $pk ? 'selected' : '' ?>>
                                            <?= e($meta['label']) ?> (<?= e($meta['sy_label'] ?? schoolYearLabel($meta['year'])) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-5">
                            <div class="form-group">
                                <label class="small font-weight-bold mb-0" for="outcome-target-year">Target School Year
                                    <?php showAsterisk() ?></label>
                                <select name="target_year" id="outcome-target-year" class="form-control" required>
                                    <?php foreach ($availableYears as $yr): ?>
                                        <option value="<?= e($yr) ?>" <?= (int) $targetYear === (int) $yr ? 'selected' : '' ?>>
                                            <?= e(schoolYearLabel($yr)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold mb-0" for="description">Outcome
                            <?php showAsterisk() ?></label>
                        <textarea name="description" id="description" class="form-control" rows="4" maxlength="255"
                            placeholder="Provide a description of the expected outcome for this phase/year..."
                            required><?= e($description) ?></textarea>
                    </div>

                    <?php requiredLegend(0) ?>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($isAuthorized && !$isClosed && !$isFinalized): ?>
                    <input type="hidden" name="verifier" value="<?= $objectiveId ? e(cipher($objectiveId)) : '' ?>">
                    <input type="hidden" name="data-verifier" value="<?= $outcomeId ? e(cipher($outcomeId)) : '' ?>">
                    <button class="btn btn-primary" type="submit" name="save-project-outcome">
                        Continue
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>
<script>
    (function () {
        var phaseToYear = <?= json_encode($phaseToYear) ?>;
        var yearToPhase = <?= json_encode($yearToPhase) ?>;
        var phaseEl = document.getElementById('outcome-phase');
        var yearEl = document.getElementById('outcome-target-year');

        if (phaseEl && yearEl) {
            phaseEl.addEventListener('change', function () {
                if (phaseToYear[this.value]) {
                    yearEl.value = String(phaseToYear[this.value]);
                }
            });
            yearEl.addEventListener('change', function () {
                if (yearToPhase[this.value]) {
                    phaseEl.value = yearToPhase[this.value];
                }
            });
        }
    })();
</script>
