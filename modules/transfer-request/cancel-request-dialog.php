<?php
// modules/transfer-request/cancel-request-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
require_once(root() . '/includes/string.php');
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/transfer-request.php');
require_once(root() . '/includes/layout/components.php');

requireModalAuth();

$requestId = isset($_GET['id']) ? (int) sanitize(decipher($_GET['id'])) : 0;
$request = $requestId ? getTransferRequest($requestId) : null;

if (!$request) {
    modalConfirmDelete('Transfer request record not found.');
    return;
}

requireModalEmployeeAccess(
    $request['employee_id'] ?? null,
    ['hrmis'],
    'You can only cancel your own pending transfer request.'
);

modalConfirmDelete(
    'Are you sure you want to cancel and delete this pending transfer request? This will permanently delete the uploaded document as well.',
    'Cancel Transfer Request?',
    'cancel-transfer-request',
    null,
    cipher($request['id'])
);
