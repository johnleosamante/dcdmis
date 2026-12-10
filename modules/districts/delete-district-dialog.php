<?php
// modules/districts/delete-district-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalRoles(['dmis', 'hrmis', 'hrtdms'], 'Only authorized Division administrators can manage districts.');
require_once(root() . '/includes/layout/components.php');

$districtCode = $_GET['id'] ?? null;

modalConfirmDelete('This operation cannot be undone. Are you sure you want to continue and delete this entry?', 'Delete District?', 'delete-district', $districtCode);
