<?php
// modules/call-for-submission/delete-submission-attachment-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalAuth();
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/school.php');
require_once(root() . '/includes/database/call-for-submission.php');
require_once(root() . '/includes/layout/components.php');

$schoolInfo = !empty($userId) ? schoolByHead($userId, DIVISION_ID) : null;
$attId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$att = ($schoolInfo && $attId) ? callSubmissionAttachment($attId) : null;

if (!$att || (string) $att['school_id'] !== (string) $schoolInfo['id']) {
    modalConfirmDelete('Attachment record not found or access denied.');
    return;
}

if (isSubmissionClosedForEditing($att['call_is_closed'] ?? false, $att['submission_is_recalibrating'] ?? false)) {
    modalConfirmDelete('This call for submission is closed. Attachments can no longer be deleted.');
    return;
}

if (isSubmissionLockedStatus($att['submission_status'] ?? 'Draft')) {
    modalConfirmDelete('Your submission is finalized and attachments cannot be deleted.');
    return;
}

$displayLabel = !empty($att['description']) ? $att['description'] : basename($att['file_name']);

modalConfirmDelete(
    'Are you sure you want to delete this attached file (' . strtoupper($att['file_extension']) . ' - ' . $displayLabel . ')? This action cannot be undone.',
    'Delete Attachment',
    'delete-submission-attachment',
    cipher($att['id'])
);
