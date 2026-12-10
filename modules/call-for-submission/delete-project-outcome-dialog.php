<?php
// modules/call-for-submission/delete-project-outcome-dialog.php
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
$outcome = ($schoolInfo && $outcomeId) ? projectOutcome($outcomeId) : null;

if (!$outcome || (string) $outcome['school_id'] !== (string) $schoolInfo['id']) {
    modalConfirmDelete('Project outcome record not found or access denied.');
    return;
}

if (isSubmissionClosedForEditing($outcome['call_is_closed'] ?? false, $outcome['submission_is_recalibrating'] ?? false)) {
    modalConfirmDelete('This call for submission is closed. Outcomes can no longer be deleted.');
    return;
}

if (isSubmissionLockedStatus($outcome['submission_status'] ?? 'Draft')) {
    modalConfirmDelete('Your submission is finalized and outcomes cannot be deleted.');
    return;
}

$preview = toTruncate($outcome['description'] ?? '', 120);

modalConfirmDelete(
    'Are you sure you want to delete this outcome: "' . $preview . '"? This action cannot be undone.',
    'Delete Project Outcome',
    'delete-project-outcome',
    cipher($outcome['id'])
);
