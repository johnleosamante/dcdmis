<?php
// modules/call-for-submission/page.php

if (!$isPrimedx || !canManageCallForSubmissions($userId, $stationId, $code)) {
    require_once(root() . '/modules/error/403.php');
    return;
}

$cfsList = callForSubmissions();

messageAlert($showAlert, $message, $success);
?>

<div class="d-flex align-items-center justify-content-between flex-row mt-2 mb-3">
    <nav class="d-flex align-items-center flex-row m-0">
        <ol class="breadcrumb m-0 p-0 bg-transparent">
            <li class="breadcrumb-item"><a href="<?= "{$baseUri}/{$activeApp}" ?>">Dashboard</a></li>
            <li class="breadcrumb-item active">Call for Submissions</li>
        </ol>
    </nav>
</div>

<div class="card border-left-primary shadow mb-4">
    <div class="card-header py-3">
        <?php if (empty($cfsList)) {
            contentTitle('Call for Submissions');
        } else {
            contentTitleWithActions('Call for Submissions', function () { ?>
                <div class="dropdown no-arrow">
                    <?php dropdownEllipsis('fa-plus', 'Create') ?>
                    <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in">
                        <?php
                        modalDropdownItem(
                            uri() . '/modules/call-for-submission/save-call-for-submission-dialog.php',
                            'Call for SIP',
                            'fa-bullhorn',
                            'Create Call for Submission of SIP'
                        );
                        modalDropdownItem(
                            uri() . '/modules/call-for-submission/save-call-for-submission-dialog.php?mode=projects_only',
                            'Call for SIIP',
                            'fa-project-diagram',
                            'Create Call for Submission of SIIP'
                        ); ?>
                    </div>
                </div>
            <?php }); ?>
        <?php } ?>
    </div>
    <div class="card-body">
        <?php if (empty($cfsList)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-inbox fa-3x mb-3 text-gray-300"></i>
                <p class="lead mb-0">No call for submissions yet</p>
                <p class="small m-0">Create a Call for SIP (with document uploads) or a Call for SIIP for additional
                    programs &amp; projects.</p>
                <div class="d-flex justify-content-center flex-wrap mt-3" style="gap: 8px;">
                    <?php modalButtonSplit(uri() . '/modules/call-for-submission/save-call-for-submission-dialog.php', 'Call for SIP', 'fa-bullhorn', 'Create Call for Submission of SIP', 'primary') ?>
                    <?php modalButtonSplit(uri() . '/modules/call-for-submission/save-call-for-submission-dialog.php?mode=projects_only', 'Call for SIIP', 'fa-project-diagram', 'Create Call for Submission of SIIP', 'success') ?>
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0 text-center" id="data-table" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th class="align-middle text-left" width="55%">Title / Period / Description</th>
                            <th class="align-middle" width="15%">Due Date</th>
                            <th class="align-middle" width="20%">Submissions</th>
                            <th class="align-middle" width="10%">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cfsList as $row):
                            $approvedCount = countCallSubmissions((int) $row['id'], 'Approved');
                            $recommendedCount = countCallSubmissions((int) $row['id'], 'Recommended');
                            $submittedCount = countCallSubmissions((int) $row['id'], 'Submitted');
                            $draftCount = countCallSubmissions((int) $row['id'], 'Draft');
                            $fileCount = countCallAttachments((int) $row['id']);
                            $projCount = countCallProjects((int) $row['id']);
                            $isOverdue = !empty($row['due_date']) && strtotime($row['due_date']) < strtotime(date('Y-m-d'));
                            $isClosed = (bool) $row['is_closed'];
                            $requiresDocs = (bool) ($row['requires_documents'] ?? true);
                            ?>
                            <tr>
                                <td class="align-middle text-left">
                                    <div class="font-weight-bold">
                                        <a href="<?= customUri('primedx', 'Call for Submission Details', $row['id']) ?>">
                                            <?= e($row['title']) ?>
                                        </a>
                                    </div>
                                    <div class="mt-1">
                                        <?php if (!empty($row['start_year']) && !empty($row['end_year'])): ?>
                                            <?php statusBadge(callSpanLabel($row['start_year'], $row['end_year']), 'info') ?>
                                        <?php endif; ?>
                                        <?php if (!$requiresDocs): ?>
                                            <?php statusBadge('SIIP', 'primary') ?>
                                        <?php endif; ?>
                                        <?php statusBadge($isClosed ? 'Closed' : 'Open', $isClosed ? 'danger' : 'success') ?>
                                        <?php if (!$isClosed && $isOverdue): ?>
                                            <?php statusBadge('Overdue', 'warning') ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($row['description'])): ?>
                                        <div class="small text-muted mt-1"><?= e($row['description']) ?></div>
                                    <?php endif ?>
                                </td>
                                <td class="align-middle small">
                                    <?= !empty($row['due_date']) ? toDate($row['due_date']) : '<span class="text-muted">No deadline</span>' ?>
                                </td>
                                <td class="align-middle">
                                    <?php if ($approvedCount > 0): ?>
                                        <a href="<?= customUri('primedx', 'Call for Submission Details', $row['id']) . '&tab=approved' ?>"
                                            class="badge badge-pill badge-success px-2 py-1 font-weight-bold"
                                            title="View SDS-approved submissions">
                                            <?= $approvedCount ?> approved
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($recommendedCount > 0): ?>
                                        <a href="<?= customUri('primedx', 'Call for Submission Details', $row['id']) . '&tab=recommended' ?>"
                                            class="badge badge-pill badge-info px-2 py-1 font-weight-bold <?= $approvedCount > 0 ? 'ml-1' : '' ?>"
                                            title="View ASDS-recommended submissions awaiting SDS approval">
                                            <?= $recommendedCount ?> for approval
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= customUri('primedx', 'Call for Submission Details', $row['id']) . '&tab=submitted' ?>"
                                        class="badge badge-pill badge-<?= $submittedCount > 0 ? 'primary' : 'secondary' ?> px-2 py-1 font-weight-bold <?= ($approvedCount > 0 || $recommendedCount > 0) ? 'ml-1' : '' ?>"
                                        title="View finalized submissions awaiting ASDS recommendation">
                                        <?= $submittedCount ?> for rec.
                                    </a>
                                    <?php if ($draftCount > 0): ?>
                                        <a href="<?= customUri('primedx', 'Call for Submission Details', $row['id']) . '&tab=draft' ?>"
                                            class="badge badge-pill badge-warning px-2 py-1 font-weight-bold ml-1"
                                            title="View draft submissions">
                                            <?= $draftCount ?> <?= $draftCount === 1 ? 'draft' : 'drafts' ?>
                                        </a>
                                    <?php endif; ?>
                                    <div class="small text-muted mt-1">
                                        <?php if ($requiresDocs): ?>
                                            <?= $fileCount ?>             <?= $fileCount === 1 ? 'file' : 'files' ?>
                                            &middot;
                                        <?php endif; ?>
                                        <?= $projCount ?>         <?= $projCount === 1 ? 'project' : 'projects' ?>
                                    </div>
                                </td>
                                <td class="align-middle">
                                    <div class="dropdown no-arrow">
                                        <?php dropdownEllipsis() ?>
                                        <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in">
                                            <?php
                                            linkDropdownItem(
                                                customUri('primedx', 'Call for Submission Details', $row['id']),
                                                'View',
                                                'fa-eye',
                                                'View submissions'
                                            );
                                            modalDropdownItem(
                                                uri() . '/modules/call-for-submission/save-call-for-submission-dialog.php?id=' . cipher($row['id']),
                                                'Edit',
                                                'fa-pencil-alt',
                                                'Edit Call for Submission'
                                            ); ?>
                                            <div class="dropdown-divider"></div>
                                            <?php
                                            if (!$isClosed) {
                                                modalDropdownItem(
                                                    uri() . '/modules/call-for-submission/close-call-for-submission-dialog.php?id=' . cipher($row['id']),
                                                    'Close',
                                                    'fa-times-circle',
                                                    'Close Call for Submission'
                                                );
                                            } else {
                                                modalDropdownItem(
                                                    uri() . '/modules/call-for-submission/reopen-call-for-submission-dialog.php?id=' . cipher($row['id']),
                                                    'Reopen',
                                                    'fa-folder-open',
                                                    'Reopen Call for Submission'
                                                );
                                            }
                                            modalDropdownItem(
                                                uri() . '/modules/call-for-submission/delete-call-for-submission-dialog.php?id=' . cipher($row['id']),
                                                'Delete',
                                                'fa-trash-alt',
                                                'Delete Call for Submission'
                                            ); ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                    <tfoot>
                        <tr class="small">
                            <th class="align-middle text-left">Title / Period / Description</th>
                            <th class="align-middle">Due Date</th>
                            <th class="align-middle">Submissions</th>
                            <th class="align-middle">Action</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif ?>
    </div>
</div>