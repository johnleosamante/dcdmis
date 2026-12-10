<?php
// modules/call-for-submission/save-call-for-submission-dialog.php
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

$canManage = canManageCallForSubmissions($userId ?? null, $stationId ?? null, $code ?? null);
if (!$canManage) {
    modalConfirmDelete('Unauthorized. Only authorized Division office personnel can manage calls for submission.');
    return;
}

$callSubmissionId = isset($_GET['id']) ? sanitize(decipher($_GET['id'])) : null;
$copiedId = isset($_GET['c']) ? sanitize(decipher($_GET['c'])) : null;
$mode = isset($_GET['mode']) ? sanitize($_GET['mode']) : '';
$callSubmission = $callSubmissionId ? callForSubmission((int) $callSubmissionId) : null;
$title = $description = null;
$start_year = (int) date('Y');
$end_year = $start_year + 3;
$requires_documents = ($mode === 'projects_only') ? 0 : 1;
$due_date = date('Y-m-d');
$modalTitle = $requires_documents ? 'New Call for SIP Submission' : 'New Call for SIIP Submission';

if ($callSubmission) {
    $modalTitle = ($copiedId && $callSubmissionId === $copiedId) ? 'Copy Call for Submission' : 'Edit Call for Submission';
    $title = $callSubmission['title'];
    $description = $callSubmission['description'];
    $start_year = !empty($callSubmission['start_year']) ? (int) $callSubmission['start_year'] : (int) date('Y');
    $end_year = !empty($callSubmission['end_year']) ? (int) $callSubmission['end_year'] : ($start_year + 3);
    $requires_documents = isset($callSubmission['requires_documents']) ? ((int) $callSubmission['requires_documents'] ? 1 : 0) : 1;
    $due_date = !empty($callSubmission['due_date']) ? toDate($callSubmission['due_date'], 'Y-m-d') : '';
}

$submissionTypeLabel = $requires_documents === 1
    ? 'School Improvement Plan'
    : 'School-Initiated Improvement Plan';
?>

<div class="modal-dialog">
    <div class="modal-content">
        <?php modalHeader($modalTitle); ?>

        <form action="" method="POST">
            <?= csrf_field(); ?>
            <div class="modal-body">
                <div class="form-group">
                    <label for="cfs-submission-type" class="small font-weight-bold mb-0">Submission Type</label>
                    <input type="text" id="cfs-submission-type" class="form-control"
                        value="<?= e($submissionTypeLabel) ?>" readonly>
                </div>

                <?php if ($requires_documents === 0): ?>
                    <div class="alert alert-info py-2 px-2 mb-3 small d-flex justify-content-between">
                        <i class="fas fa-project-diagram flex-shrink-0 mt-1 mr-2"></i>
                        <span><strong>No document uploading required.</strong> Schools will only encode additional
                            programs/projects, objectives, and horizon outcomes for this call.</span>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="title" class="small font-weight-bold mb-0">Title <?php showAsterisk() ?></label>
                    <input type="text" id="title" name="title" class="form-control" maxlength="255"
                        placeholder="<?= $requires_documents === 0 ? 'e.g., Call for Additional Programs & Projects 2026–2029' : 'e.g., Call for Submission 2026–2029' ?>"
                        value="<?= e($title) ?>" required>
                </div>

                <div class="form-group">
                    <label for="description" class="small font-weight-bold mb-0">Description</label>
                    <textarea id="description" name="description" class="form-control" maxlength="255"
                        rows="3"><?= e($description) ?></textarea>
                </div>

                <div class="form-row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="start_year" class="small font-weight-bold mb-0">Start Year
                                <?php showAsterisk() ?></label>
                            <input type="number" name="start_year" id="start_year" class="form-control" min="2000"
                                max="2100" step="1" value="<?= e($start_year) ?>" required>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="end_year" class="small font-weight-bold mb-0">End Year
                                <?php showAsterisk() ?></label>
                            <input type="number" name="end_year" id="end_year" class="form-control" min="2001"
                                max="2103" step="1" value="<?= e($end_year) ?>" required>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="due_date" class="small font-weight-bold mb-0">Due Date
                        <?php showAsterisk() ?></label>
                    <input type="date" name="due_date" id="due_date" class="form-control" value="<?= e($due_date) ?>"
                        required>
                </div>

                <?php requiredLegend(0) ?>
            </div>

            <div class="modal-footer">
                <input type="hidden" name="verifier"
                    value="<?= ($callSubmission && (!$copiedId || $callSubmissionId !== $copiedId)) ? e($_GET['id'] ?? '') : '' ?>">
                <input type="hidden" name="type-verifier" value="<?= e(cipher((string) $requires_documents)) ?>">
                <button class="btn btn-primary" name="save-call-for-submission" type="submit">Continue</button>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>