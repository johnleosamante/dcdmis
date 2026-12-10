<?php
// modules/call-for-submission/delete-submission-project-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/school.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$schoolInfo = !empty($userId) ? schoolByHead($userId, DIVISION_ID) : null;
$projectId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$project = ($schoolInfo && $projectId) ? callSubmissionProject($projectId) : null;

if (!$project || (string) $project['school_id'] !== (string) $schoolInfo['id']) {
    modalConfirmDelete('Project record not found or access denied.');
    return;
}

if (isSubmissionClosedForEditing($project['call_is_closed'] ?? false, $project['submission_is_recalibrating'] ?? false)) {
    modalConfirmDelete('This call for submission is closed. Projects can no longer be deleted.');
    return;
}

if (isSubmissionLockedStatus($project['submission_status'] ?? 'Draft')) {
    modalConfirmDelete('Your submission is finalized and projects cannot be deleted.');
    return;
}

modalConfirmDelete(
    'Are you sure you want to remove the project "' . strtoupper($project['title']) . '" from this submission? All associated objectives and outcomes will also be deleted.',
    'Delete Submission Project',
    'delete-submission-project',
    cipher($project['id'])
);
