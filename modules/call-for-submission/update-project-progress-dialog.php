<?php
// modules/call-for-submission/update-project-progress-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/school.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$projectId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$project = $projectId ? callSubmissionProject($projectId) : null;

$schoolInfo = schoolByHead($userId, DIVISION_ID);
$isOwnerSchool = $project && $schoolInfo && (string) $schoolInfo['id'] === (string) $project['school_id'];
$subStatus = $project['submission_status'] ?? 'Draft';
$isApproved = $subStatus === 'Approved';
$canAct = $project && $isOwnerSchool && $isApproved;

$currentPct = $project ? round((float) ($project['progress_percentage'] ?? 0), 2) : 0.0;
$currentColor = projectProgressColor($currentPct);
$logCount = $project ? countProjectProgressLogs((int) $project['id']) : 0;
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader('Update Project Implementation Progress') ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$project): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-exclamation-circle mr-1"></i> Project record not found.
                    </div>
                <?php elseif (!$isOwnerSchool): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized. Only the designated School Head of this school can log
                        implementation progress.
                    </div>
                <?php elseif (!$isApproved): ?>
                    <div class="alert alert-warning small mb-0">
                        <i class="fas fa-hourglass-half mr-1"></i> Implementation progress can only be logged after the
                        submission has been approved by the Schools Division Superintendent. Current status:
                        <strong><?= e($subStatus) ?></strong>.
                    </div>
                <?php else: ?>
                    <div class="card bg-light border-0 mb-3">
                        <div class="card-body p-3 small">
                            <div class="mb-1">
                                <?php statusBadge($project['agenda_name'] ?? 'Agenda', 'secondary') ?>
                                <?php statusBadge($project['start_year'] . ' - ' . $project['end_year'], 'primary') ?>
                            </div>
                            <div class="font-weight-bold text-dark"><?= e($project['title']) ?></div>
                            <div class="text-muted mt-1">
                                <?= e($project['school_name']) ?> &middot; <?= e($project['call_title']) ?>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted font-weight-bold text-uppercase">Current Completion</span>
                                <span>
                                    <strong
                                        class="text-<?= $currentColor ?>"><?= e(formatProgressPercent($currentPct)) ?></strong>
                                    <span class="text-muted ml-1">(<?= e(projectProgressStatusLabel($currentPct)) ?>
                                        &middot; <?= $logCount ?>         <?= $logCount === 1 ? 'log' : 'logs' ?>)</span>
                                </span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-<?= $currentColor ?>" role="progressbar"
                                    style="width: <?= min(100, max(0, $currentPct)) ?>%;" aria-valuenow="<?= $currentPct ?>"
                                    aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label for="progress-percentage-input" class="small font-weight-bold mb-0">
                                New Percentage of Completion <span class="text-danger">*</span>
                            </label>
                            <span id="progress-delta-badge" class="badge badge-secondary">No change</span>
                        </div>

                        <div class="d-flex align-items-center mb-2">
                            <input type="range" id="progress-percentage-range" class="custom-range mr-3" min="0" max="100"
                                step="1" value="<?= (int) round($currentPct) ?>">
                            <div class="input-group input-group-sm" style="width: 120px; flex-shrink: 0;">
                                <input type="number" name="progress_percentage" id="progress-percentage-input"
                                    class="form-control font-weight-bold text-right" min="0" max="100" step="0.01"
                                    value="<?= e(rtrim(rtrim(number_format($currentPct, 2, '.', ''), '0'), '.')) ?>"
                                    required>
                                <div class="input-group-append">
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap mb-2" style="gap: 4px;">
                            <?php foreach ([0, 25, 50, 75, 100] as $preset): ?>
                                <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 progress-preset-btn"
                                    data-value="<?= $preset ?>">
                                    <?= $preset ?>%
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <div class="progress" style="height: 12px;">
                            <div id="progress-preview-bar" class="progress-bar bg-<?= $currentColor ?>" role="progressbar"
                                style="width: <?= min(100, max(0, $currentPct)) ?>%;" aria-valuenow="<?= $currentPct ?>"
                                aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>

                    <div class="form-group mb-2">
                        <label for="progress-remarks" class="small font-weight-bold mb-1">
                            Remarks / Accomplishments <span class="text-danger">*</span>
                        </label>
                        <textarea name="remarks" id="progress-remarks" class="form-control" rows="4" required
                            placeholder="Describe milestones reached, activities completed, challenges encountered, or reasons for progress update..."></textarea>
                    </div>

                    <div class="small text-muted">
                        <i class="fas fa-history mr-1"></i> Every entry or change to project progress is permanently
                        recorded with timestamp and remarks in the project's progress history.
                    </div>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($canAct): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($project['id'])) ?>">
                    <button class="btn btn-primary" type="submit" name="save-project-progress">
                        <i class="fas fa-save mr-1"></i>Save Progress Update
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>

<?php if ($canAct): ?>
    <script>
        (function () {
            var prevVal = <?= json_encode($currentPct) ?>;
            var rangeEl = document.getElementById('progress-percentage-range');
            var inputEl = document.getElementById('progress-percentage-input');
            var barEl = document.getElementById('progress-preview-bar');
            var deltaEl = document.getElementById('progress-delta-badge');
            var presetBtns = document.querySelectorAll('.progress-preset-btn');

            if (!rangeEl || !inputEl || !barEl || !deltaEl) {
                return;
            }

            function formatPct(v) {
                var rounded = Math.round(v * 100) / 100;
                return (rounded % 1 === 0 ? rounded.toFixed(0) : rounded.toString()) + '%';
            }

            function updatePreview(rawVal, syncInput) {
                var val = parseFloat(rawVal);
                if (isNaN(val)) {
                    val = 0;
                }
                if (val < 0) val = 0;
                if (val > 100) val = 100;

                rangeEl.value = Math.round(val);
                if (syncInput) {
                    inputEl.value = (val % 1 === 0) ? val.toFixed(0) : (Math.round(val * 100) / 100);
                }

                var color = val >= 100 ? 'success' : (val >= 50 ? 'info' : (val > 0 ? 'primary' : 'secondary'));
                barEl.className = 'progress-bar bg-' + color;
                barEl.style.width = val + '%';
                barEl.setAttribute('aria-valuenow', val);

                var diff = Math.round((val - prevVal) * 100) / 100;
                if (diff > 0) {
                    deltaEl.className = 'badge badge-success';
                    deltaEl.textContent = '+' + formatPct(diff) + ' from ' + formatPct(prevVal);
                } else if (diff < 0) {
                    deltaEl.className = 'badge badge-danger';
                    deltaEl.textContent = '-' + formatPct(Math.abs(diff)) + ' from ' + formatPct(prevVal);
                } else {
                    deltaEl.className = 'badge badge-secondary';
                    deltaEl.textContent = 'No change (' + formatPct(prevVal) + ')';
                }
            }

            rangeEl.addEventListener('input', function () {
                updatePreview(this.value, true);
            });

            inputEl.addEventListener('input', function () {
                updatePreview(this.value, false);
            });

            presetBtns.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    updatePreview(this.getAttribute('data-value'), true);
                });
            });

            updatePreview(inputEl.value, false);
        })();
    </script>
<?php endif; ?>