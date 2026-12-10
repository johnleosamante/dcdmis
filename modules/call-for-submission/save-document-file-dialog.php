<?php
// modules/call-for-submission/save-document-file-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/school.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$schoolInfo = !empty($userId) ? schoolByHead($userId, DIVISION_ID) : null;
$cfsId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$cfs = ($schoolInfo && $cfsId) ? callForSubmission($cfsId) : null;
$existingSub = ($cfs && $schoolInfo) ? callSubmissionBySchool((int) $cfs['id'], $schoolInfo['id']) : null;
$isRecalibrating = $existingSub && (bool) ($existingSub['is_recalibrating'] ?? false);
$isClosedForEdit = $cfs && isSubmissionClosedForEditing($cfs['is_closed'], $isRecalibrating);
$isFinalized = $existingSub && isSubmissionLockedStatus($existingSub['status'] ?? 'Draft');
$requiresDocs = !$cfs || (bool) ($cfs['requires_documents'] ?? true);
$modalTitle = 'Upload Document File';
$types = submissionAttachmentTypes();
?>

<div class="modal-dialog">
    <div class="modal-content">
        <?php modalHeader($modalTitle) ?>

        <form method="POST" action="" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$schoolInfo): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized. Only designated school heads can upload submission documents.
                    </div>
                <?php elseif (!$cfs): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-exclamation-circle mr-1"></i> Call for submission not found. Please refresh and try again.
                    </div>
                <?php elseif ($isClosedForEdit): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-lock mr-1"></i> This call for submission is closed. Files cannot be uploaded.
                    </div>
                <?php elseif (!$requiresDocs): ?>
                    <div class="alert alert-info small mb-0">
                        <i class="fas fa-project-diagram mr-1"></i> This call is an <strong>SIIP</strong> (School-Initiated Improvement Plan) and does not require document uploads.
                    </div>
                <?php elseif ($isFinalized): ?>
                    <div class="alert alert-warning small mb-0">
                        <i class="fas fa-check-circle mr-1"></i> Your submission is already finalized. Revert it to <strong>Draft</strong> first to upload additional files.
                    </div>
                <?php else: ?>
                    <div class="alert alert-light border py-2 mb-3 small">
                        <div class="font-weight-bold text-dark"><?= e($cfs['title']) ?></div>
                        <?php if (!empty($cfs['start_year']) && !empty($cfs['end_year'])): ?>
                            <span class="badge badge-info"><?= e(callSpanLabel($cfs['start_year'], $cfs['end_year'])) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($cfs['due_date'])): ?>
                            <span class="text-muted ml-1">Due: <?= toLongDate($cfs['due_date']) ?></span>
                        <?php endif ?>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold mb-0" for="document-type">Document Type
                            <?php showAsterisk() ?></label>
                        <select name="document-type" id="document-type" class="form-control" title="Select document type..."
                            required>
                            <option value="">Select document type...</option>
                            <?php foreach ($types as $type): ?>
                                <option value="<?= e($type['id']) ?>"><?= e($type['name']) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label class="small font-weight-bold mb-0" for="description">Description / Label</label>
                        <textarea name="description" class="form-control" rows="2" id="description" maxlength="255"
                            placeholder="Optional description (defaults to file name if left blank)..."></textarea>
                    </div>

                    <div class="form-group">
                        <label class="font-weight-bold mb-0 small" for="submission-file">Attach File
                            <?php showAsterisk() ?>
                        </label>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input" id="submission-file" name="submission_file"
                                accept=".doc,.docx,.pdf" required>
                            <label class="custom-file-label text-truncate" for="submission-file">
                                Choose file...
                            </label>
                        </div>
                        <small class="form-text text-muted">
                            Upload one file at a time. Accepted formats: DOC, DOCX, PDF. Max
                            <?= defined('UPLOAD_MAX_FILESIZE') ? UPLOAD_MAX_FILESIZE . 'B' : 'system limit' ?>.
                        </small>
                        <div id="selected-file-info" class="small text-muted mt-2 d-none"></div>
                    </div>

                    <?php requiredLegend(0) ?>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($schoolInfo && $cfs && !$isClosedForEdit && $requiresDocs && !$isFinalized): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($cfs['id'])) ?>">
                    <button class="btn btn-primary" type="submit" name="save-document-file">
                        <i class="fas fa-upload mr-1"></i>Upload
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>
<script>
    (function () {
        var input = document.getElementById('submission-file');
        if (!input) return;
        input.addEventListener('change', function () {
            var file = this.files && this.files.length > 0 ? this.files[0] : null;
            var label = this.nextElementSibling;
            var info = document.getElementById('selected-file-info');

            if (!file) {
                if (label) label.textContent = 'Choose file...';
                if (info) {
                    info.textContent = '';
                    info.classList.add('d-none');
                }
                return;
            }

            if (label) {
                label.textContent = file.name;
            }

            if (info) {
                var sizeKb = Math.max(1, Math.round(file.size / 1024));
                var sizeLabel = sizeKb >= 1024 ? (sizeKb / 1024).toFixed(2) + ' MB' : sizeKb + ' KB';
                info.textContent = 'Selected: ' + file.name + ' (' + sizeLabel + ')';
                info.classList.remove('d-none');
            }
        });
    })();
</script>
