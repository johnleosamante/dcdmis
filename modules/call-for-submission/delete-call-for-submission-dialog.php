<?php
// modules/call-for-submission/delete-call-for-submission-dialog.php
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
    modalConfirmDelete('Unauthorized. Only authorized Division office personnel can delete calls for submission.');
    return;
}

$cfsId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$cfs = $cfsId ? callForSubmission($cfsId) : null;

if (!$cfs) {
    modalConfirmDelete('Record not found.');
    return;
}

$subCount = countCallSubmissions((int) $cfs['id']);
$approvedCount = countCallSubmissions((int) $cfs['id'], 'Approved');
$backupRow = find(
    "SELECT COUNT(sb.`id`) AS `cnt`
     FROM `submission_backups` sb
     INNER JOIN `call_submissions` cs ON sb.`submission_id` = cs.`id`
     WHERE cs.`call_id` = ?",
    [(int) $cfs['id']]
);
$backupCount = (int) ($backupRow['cnt'] ?? 0);

$extraDetails = [];
if ($subCount > 0) {
    $extraDetails[] = "{$subCount} school submission(s) and attached files";
}
if ($approvedCount > 0) {
    $extraDetails[] = "{$approvedCount} SDS-approved submission(s) with implementation progress logs";
}
if ($backupCount > 0) {
    $extraDetails[] = "{$backupCount} archived approved backup(s)";
}

modalConfirmDelete(
    'This action will permanently delete this call for submission: ' . strtoupper($cfs['title']) . '.'
    . (!empty($extraDetails) ? ' This will also permanently delete ' . implode(', ', $extraDetails) . '.' : '')
    . ' Are you sure you want to continue?',
    'Delete Call for Submission',
    'delete-call-for-submission',
    cipher($cfs['id'])
);
