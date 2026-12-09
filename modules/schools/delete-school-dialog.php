<?php
// modules/districts/delete-district-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalRoles(['dmis', 'hrmis', 'hrtdms'], 'Only authorized Division administrators can manage schools.');
require_once(root() . '/includes/layout/components.php');

$schoolId = $_GET['id'] ?? null;

modalConfirmDelete('This operation cannot be undone. Are you sure you want to continue and delete this entry?', 'Delete School?', 'delete-school', $schoolId);
