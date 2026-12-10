<?php
// modules/call-for-submission/delete-project-objective-dialog.php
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
$objective = ($schoolInfo && $objectiveId) ? projectObjective($objectiveId) : null;

if (!$objective || (string) $objective['school_id'] !== (string) $schoolInfo['id']) {
    modalConfirmDelete('Project objective record not found or access denied.');
    return;
}

if (isSubmissionClosedForEditing($objective['call_is_closed'] ?? false, $objective['submission_is_recalibrating'] ?? false)) {
    modalConfirmDelete('This call for submission is closed. Objectives can no longer be deleted.');
    return;
}

if (isSubmissionLockedStatus($objective['submission_status'] ?? 'Draft')) {
    modalConfirmDelete('Your submission is finalized and objectives cannot be deleted.');
    return;
}

$preview = toTruncate($objective['description'] ?? '', 120);

modalConfirmDelete(
    'Are you sure you want to delete this objective: "' . $preview . '"? All outcomes under this objective will also be deleted.',
    'Delete Project Objective',
    'delete-project-objective',
    cipher($objective['id'])
);
