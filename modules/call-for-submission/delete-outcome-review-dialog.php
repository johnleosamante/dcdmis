<?php
// modules/call-for-submission/delete-outcome-review-dialog.php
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

$reviewId = isset($_GET['id']) ? sanitize(decipher($_GET['id'])) : null;
$review = $reviewId ? projectOutcomeReview((int) $reviewId) : null;

if (!$review || !canReviewProjectOutcomes($userId ?? null, $stationId ?? null, $code ?? null) || (string) $review['reviewer_id'] !== (string) $userId) {
    modalConfirmDelete('Evaluation record not found or access denied.');
    return;
}

if (($review['submission_status'] ?? 'Draft') !== 'Draft') {
    modalConfirmDelete('Outcome evaluations can only be removed during the planning stage while the submission is in Draft status.');
    return;
}

$preview = toTruncate($review['outcome_description'] ?? '', 100);

modalConfirmDelete(
    'Are you sure you want to remove your evaluation (' . e($review['status']) . ') for outcome: "' . e($preview) . '"?',
    'Delete Evaluation',
    'delete-outcome-review',
    cipher($review['id'])
);
