<?php
// modules/call-for-submission/view-submission-backup-dialog.php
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

$backupId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$backup = $backupId ? submissionBackup($backupId) : null;

$canManage = canManageCallForSubmissions($userId, $stationId, $code);
$canRecommend = canRecommendCallSubmissions($userId, $stationId);
$canApprove = canApproveCallSubmissions($userId, $stationId);
$schoolInfo = schoolByHead($userId, DIVISION_ID);
$isOwnerSchool = $backup && $schoolInfo && (string) $schoolInfo['id'] === (string) $backup['school_id'];
$authorized = $canManage || $canRecommend || $canApprove || $isOwnerSchool;

$snapshot = ($backup && $authorized) ? json_decode($backup['snapshot_json'] ?? '', true) : null;
$snapSub = is_array($snapshot['submission'] ?? null) ? $snapshot['submission'] : [];
$snapAttachments = is_array($snapshot['attachments'] ?? null) ? $snapshot['attachments'] : [];
$snapProjects = is_array($snapshot['projects'] ?? null) ? $snapshot['projects'] : [];
?>

<div class="modal-dialog modal-xl">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">
                <i class="fas fa-archive text-info mr-2"></i>
                <?= $backup ? e($backup['label']) : 'Approved Submission Backup' ?>
            </h5>
            <button id="close-modal-button" type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
        </div>

        <div class="modal-body">
            <?php if (!$authorized): ?>
                <div class="alert alert-danger small mb-0">
                    <i class="fas fa-ban mr-1"></i> Unauthorized to view this archived submission backup.
                </div>
            <?php elseif (!$backup || !is_array($snapshot)): ?>
                <div class="alert alert-danger small mb-0">
                    <i class="fas fa-exclamation-circle mr-1"></i> Backup snapshot not found or unreadable.
                </div>
            <?php else: ?>
                <div class="card bg-light border-0 mb-3 small">
                    <div class="card-body p-3">
                        <div class="row">
                            <div class="col-md-6 mb-2">
                                <div class="text-muted font-weight-bold text-uppercase">Archived Baseline Details</div>
                                <div class="font-weight-bold text-dark h6 mb-1"><?= e($backup['school_name']) ?></div>
                                <div class="text-muted">
                                    <?= e($backup['call_title']) ?>
                                    <span class="badge badge-info ml-1">Rev. <?= (int) $backup['revision_no'] ?></span>
                                    <span class="badge badge-success ml-1">Approved Snapshot</span>
                                </div>
                                <?php if (!empty($backup['approved_at'])): ?>
                                    <div class="text-success mt-1">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        Originally Approved: <?= toDatetime($backup['approved_at'], ' ') ?>
                                        <?= !empty($backup['approved_by_name']) ? 'by ' . e($backup['approved_by_name']) : '' ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($backup['recommended_at'])): ?>
                                    <div class="text-muted">
                                        Recommended: <?= toDatetime($backup['recommended_at'], ' ') ?>
                                        <?= !empty($backup['recommended_by_name']) ? 'by ' . e($backup['recommended_by_name']) : '' ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6 mb-2">
                                <div class="text-muted font-weight-bold text-uppercase">Backup &amp; Recalibration Metadata</div>
                                <div>
                                    Backed up on: <strong><?= toDatetime($backup['created_at'], ' ') ?></strong>
                                    <?= !empty($backup['backed_up_by_name']) ? 'by <strong>' . e($backup['backed_up_by_name']) . '</strong>' : '' ?>
                                </div>
                                <div>
                                    Avg. Implementation Progress at Backup:
                                    <?php $snapAvg = round((float) ($snapSub['average_progress'] ?? 0), 2); ?>
                                    <strong class="text-<?= projectProgressColor($snapAvg) ?>"><?= e(formatProgressPercent($snapAvg)) ?></strong>
                                </div>
                                <?php if (!empty($backup['recalibration_reason'])): ?>
                                    <div class="mt-1">
                                        <strong>Recalibration Reason:</strong>
                                        <span class="text-dark" style="white-space: pre-wrap;"><?= e($backup['recalibration_reason']) ?></span>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($backup['recalibration_review_remarks'])): ?>
                                    <div class="mt-1">
                                        <strong>ASDS Remarks:</strong>
                                        <span class="text-dark" style="white-space: pre-wrap;"><?= e($backup['recalibration_review_remarks']) ?></span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (!empty($snapAttachments) || !empty($snapSub['call_requires_documents'])): ?>
                    <h6 class="font-weight-bold text-primary mb-2">
                        <i class="fas fa-paperclip mr-1"></i> Backed-Up Documents (<?= count($snapAttachments) ?>)
                    </h6>
                    <?php if (empty($snapAttachments)): ?>
                        <div class="alert alert-light border small text-muted text-center py-2 mb-3">
                            No attached documents in this backup snapshot.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive mb-3">
                            <table class="table table-bordered table-sm mb-0 small">
                                <thead class="thead-light">
                                    <tr>
                                        <th width="28%">Document Type</th>
                                        <th width="50%">Description / File</th>
                                        <th width="22%">Uploaded On</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($snapAttachments as $att):
                                        $fileUrl = uri() . '/' . ltrim($att['file_name'] ?? '', '/');
                                        $fullPath = root() . '/' . ltrim($att['file_name'] ?? '', '/\\');
                                        $fileExists = !empty($att['file_name']) && file_exists($fullPath);
                                        ?>
                                        <tr>
                                            <td class="align-middle">
                                                <span class="badge badge-info"><?= e($att['attachment_type_name'] ?? 'Document') ?></span>
                                            </td>
                                            <td class="align-middle">
                                                <?php if ($fileExists): ?>
                                                    <a href="<?= e($fileUrl) ?>" target="_blank" class="font-weight-bold">
                                                        <i class="fas fa-file-alt mr-1 text-primary"></i>
                                                        <?= !empty($att['description']) ? e($att['description']) : e(basename($att['file_name'])) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted">
                                                        <i class="fas fa-file-alt mr-1"></i>
                                                        <?= !empty($att['description']) ? e($att['description']) : e(basename($att['file_name'] ?? 'file')) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($att['file_extension'])): ?>
                                                    <span class="badge badge-light border text-uppercase ml-1"><?= e($att['file_extension']) ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="align-middle text-muted">
                                                <?= !empty($att['created_at']) ? toDatetime($att['created_at'], ' ') : '—' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <h6 class="font-weight-bold text-success mb-2">
                    <i class="fas fa-project-diagram mr-1"></i> Backed-Up Projects, Objectives, Outcomes &amp; Progress (<?= count($snapProjects) ?>)
                </h6>
                <?php if (empty($snapProjects)): ?>
                    <div class="alert alert-light border small text-muted text-center py-3 mb-0">
                        No projects in this backup snapshot.
                    </div>
                <?php else: ?>
                    <?php foreach ($snapProjects as $pIdx => $proj):
                        $pPct = round((float) ($proj['progress_percentage'] ?? 0), 2);
                        $pColor = projectProgressColor($pPct);
                        $pObjectives = is_array($proj['objectives'] ?? null) ? $proj['objectives'] : [];
                        $pLogs = is_array($proj['progress_logs'] ?? null) ? $proj['progress_logs'] : [];
                        $pFeedback = is_array($proj['progress_feedback'] ?? null) ? $proj['progress_feedback'] : [];
                        ?>
                        <div class="card border-left-<?= $pColor ?> mb-3 small">
                            <div class="card-header py-2 bg-white d-flex align-items-center justify-content-between flex-wrap">
                                <div>
                                    <span class="badge badge-light border text-muted mr-1">#<?= $pIdx + 1 ?></span>
                                    <?php statusBadge($proj['agenda_name'] ?? 'Agenda', 'secondary') ?>
                                    <strong class="text-dark ml-1"><?= e($proj['title'] ?? '') ?></strong>
                                    <span class="text-muted ml-1">(<?= e($proj['start_year'] ?? '') ?>&ndash;<?= e($proj['end_year'] ?? '') ?>)</span>
                                </div>
                                <div class="mt-1 mt-md-0">
                                    <span class="badge badge-<?= $pColor ?> px-2 py-1">
                                        Progress at Backup: <?= e(formatProgressPercent($pPct)) ?>
                                    </span>
                                </div>
                            </div>
                            <div class="card-body py-2 px-3">
                                <?php if (!empty($pObjectives)): ?>
                                    <div class="font-weight-bold text-muted text-uppercase mb-1">Objectives &amp; Outcomes</div>
                                    <ul class="pl-3 mb-2">
                                        <?php foreach ($pObjectives as $obj): ?>
                                            <li class="mb-1">
                                                <strong class="text-dark"><?= e($obj['description'] ?? '') ?></strong>
                                                <?php if (!empty($obj['outcomes'])): ?>
                                                    <ul class="pl-3 mt-1 text-muted">
                                                        <?php foreach ($obj['outcomes'] as $out): ?>
                                                            <li>
                                                                <span class="badge badge-<?= outcomePhaseColor($out['phase'] ?? 'Immediate') ?> mr-1">
                                                                    <?= e(outcomePhaseLabel($out['phase'] ?? 'Immediate', $out['target_year'] ?? null)) ?>
                                                                </span>
                                                                <?= e($out['description'] ?? '') ?>
                                                            </li>
                                                        <?php endforeach; ?>
                                                    </ul>
                                                <?php endif; ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <div class="text-muted mb-2">No objectives recorded.</div>
                                <?php endif; ?>

                                <?php if (!empty($pLogs)): ?>
                                    <div class="font-weight-bold text-muted text-uppercase mb-1">Progress Logs at Backup (<?= count($pLogs) ?>)</div>
                                    <div class="bg-light border rounded p-2 mb-2">
                                        <?php foreach ($pLogs as $l): ?>
                                            <div class="mb-1">
                                                <span class="badge badge-<?= projectProgressColor($l['progress_percentage'] ?? 0) ?> mr-1">
                                                    <?= e(formatProgressPercent($l['previous_percentage'] ?? 0)) ?> &rarr; <?= e(formatProgressPercent($l['progress_percentage'] ?? 0)) ?>
                                                </span>
                                                <span class="text-dark"><?= e($l['remarks'] ?? '') ?></span>
                                                <span class="text-muted ml-1">
                                                    (<?= e($l['updated_by_name'] ?? 'School Head') ?>, <?= !empty($l['created_at']) ? toDatetime($l['created_at'], ' ') : '' ?>)
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($pFeedback)): ?>
                                    <div class="font-weight-bold text-muted text-uppercase mb-1">CID / SGOD Feedback at Backup (<?= count($pFeedback) ?>)</div>
                                    <div class="bg-light border rounded p-2">
                                        <?php foreach ($pFeedback as $fb): ?>
                                            <div class="mb-1">
                                                <span class="badge badge-<?= ($fb['functional_division_id'] ?? '') === 'CID' ? 'primary' : 'info' ?> mr-1">
                                                    <?= e($fb['functional_division_id'] ?? '') ?>
                                                </span>
                                                <span class="badge badge-<?= progressFeedbackStatusColor($fb['status'] ?? 'On Track') ?> mr-1">
                                                    <?= e($fb['status'] ?? '') ?>
                                                </span>
                                                <span class="text-dark"><?= e($fb['feedback'] ?? '') ?></span>
                                                <span class="text-muted ml-1">
                                                    (<?= e($fb['reviewer_name'] ?? 'Monitor') ?>)
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <div class="modal-footer">
            <?php cancelModalButton('Close') ?>
        </div>
    </div>
</div>
