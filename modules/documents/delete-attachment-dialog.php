<?php
// modules/documents/delete-attachment-dialog.php
require_once '../../includes/function.php';
require_once(root() . '/includes/auth/modal-guard.php');
requireModalRoles(['dts'], 'Only authorized DTS portal users can manage documents.');
require_once root() . '/includes/layout/components.php';

modalConfirmDelete('This operation cannot be undone. Are you sure you want to continue and delete this?', 'Delete Attachment', 'delete-attachment', $_GET['id'] ?? null);