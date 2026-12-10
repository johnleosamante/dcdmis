<?php
// modules/vacancies/delete-publication-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalRoles(['hrmis'], 'Only authorized HRMIS personnel can manage vacancies and applications.');
require_once(root() . '/includes/layout/components.php');

modalConfirmDelete('This operation cannot be undone. Are you sure you want to continue and delete this entry?', 'Delete Call for Application?', 'delete-publication', $_GET['id'] ?? null);