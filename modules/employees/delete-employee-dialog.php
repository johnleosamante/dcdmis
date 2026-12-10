<?php
// modules/employees/delete-employee-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalRoles(['hrmis'], 'Only authorized HRMIS personnel can manage employee lifecycle records.');
require_once(root() . '/includes/layout/components.php');

$employeeId = $_GET['id'] ?? null;

modalConfirmDelete('This operation cannot be undone. Are you sure you want to continue and delete this entry?', 'Delete Employee?', 'delete-employee', $employeeId);
