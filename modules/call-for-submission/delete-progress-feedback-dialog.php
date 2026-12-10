<?php
// modules/call-for-submission/delete-progress-feedback-dialog.php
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
$feedbackId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$item = ($canMonitor && $feedbackId > 0) ? projectProgressFeedbackItem($feedbackId) : null;
$isOwner = $item && (string) $item['reviewer_id'] === (string) $userId;
$canAct = $canMonitor && $isOwner;
?>

<div class="modal-dialog modal-md">
    <div class="modal-content">
        <?php modalHeader('Delete Monitoring Feedback') ?>

        <form method="POST" action="">
            <?= csrf_field() ?>
            <div class="modal-body">
                <?php if (!$canMonitor): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized. Only CID and SGOD personnel can manage monitoring feedback.
                    </div>
                <?php elseif (!$item): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-exclamation-circle mr-1"></i> Feedback record not found.
                    </div>
                <?php elseif (!$isOwner): ?>
                    <div class="alert alert-danger small mb-0">
                        <i class="fas fa-ban mr-1"></i> Unauthorized. You can only delete your own monitoring feedback.
                    </div>
                <?php else: ?>
                    <p class="small mb-2">Are you sure you want to remove this progress monitoring feedback?</p>
                    <div class="card bg-light border-0 small">
                        <div class="card-body p-3">
                            <div class="font-weight-bold text-dark mb-1"><?= e($item['project_title']) ?></div>
                            <div class="mb-2">
                                <?php statusBadge($item['functional_division_id'], $item['functional_division_id'] === 'CID' ? 'primary' : 'info') ?>
                                <?php statusBadge($item['status'], progressFeedbackStatusColor($item['status'])) ?>
                                <span class="badge badge-light border ml-1">At <?= e(formatProgressPercent($item['progress_percentage_snapshot'])) ?></span>
                            </div>
                            <div class="bg-white border rounded p-2 text-dark" style="white-space: pre-wrap;"><?= e($item['feedback']) ?></div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="modal-footer">
                <?php if ($canAct): ?>
                    <input type="hidden" name="verifier" value="<?= e(cipher($item['id'])) ?>">
                    <button class="btn btn-danger" type="submit" name="delete-progress-feedback">
                        <i class="fas fa-trash-alt mr-1"></i>Delete Feedback
                    </button>
                <?php endif; ?>
                <?php cancelModalButton() ?>
            </div>
        </form>
    </div>
</div>
