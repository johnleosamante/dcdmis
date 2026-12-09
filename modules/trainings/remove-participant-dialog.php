<?php
// modules/trainings/remove-participant-dialog.php
require_once('../../includes/function.php');
require_once(root() . '/includes/auth/modal-guard.php');
requireModalRoles(['hrtdms'], 'Only authorized HRTDMS personnel can manage trainings and participants.');
require_once(root() . '/includes/layout/components.php');

$participantId = isset($_GET['e']) ? $_GET['e'] : null;
$trainingId = isset($_GET['id']) ? $_GET['id'] : null;

modalConfirmDelete('This operation cannot be undone. Are you sure you want to continue and delete this entry?', 'Remove Participant?', 'remove-participant', $participantId, $trainingId);
