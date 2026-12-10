<?php
// modules/call-for-submission/outcome-review.php
// CID (EPS and PSDS) & SGOD employees: Review and evaluate school-submitted project outcomes ONLY

if (!$isPrimedx || !canReviewProjectOutcomes($userId, $stationId, $code)) {
    require_once(root() . '/modules/error/403.php');
    return;
}

$filterCallId = isset($_GET['call']) && $_GET['call'] !== '' ? (int) sanitize($_GET['call']) : null;
$filterSchoolId = isset($_GET['school']) && $_GET['school'] !== '' ? sanitize($_GET['school']) : null;
$filterAgendaId = isset($_GET['agenda']) && $_GET['agenda'] !== '' ? (int) sanitize($_GET['agenda']) : null;
$filterStatus = isset($_GET['status']) && $_GET['status'] !== '' ? sanitize($_GET['status']) : null;
$filterPhase = isset($_GET['phase']) && $_GET['phase'] !== '' ? sanitize($_GET['phase']) : null;
$filterYear = isset($_GET['year']) && $_GET['year'] !== '' ? (int) sanitize($_GET['year']) : null;

$reviewerDivision = reviewerFunctionalDivision($userId, $code);
$calls = callForSubmissions();
$schoolsList = submittedOutcomeSchools();
$agendas = projectAgendas();
$phases = outcomePhases();
$outcomeYears = submittedOutcomeYears();
$outcomes = allSubmittedProjectOutcomes($userId, $filterCallId, $filterSchoolId, $filterAgendaId, $filterStatus, $filterPhase, $filterYear, null, 'Draft');

messageAlert($showAlert, $message, $success);
?>

<div class="d-flex align-items-center justify-content-between flex-row mt-2 mb-3">
    <nav class="d-flex align-items-center flex-row m-0">
        <ol class="breadcrumb m-0 p-0 bg-transparent">
            <li class="breadcrumb-item"><a href="<?= "{$baseUri}/{$activeApp}" ?>">Dashboard</a></li>
            <li class="breadcrumb-item active">Outcome Evaluation</li>
        </ol>
    </nav>
</div>

<div class="alert alert-info d-flex align-items-center py-2 mb-3 small">
    <i class="fas fa-clipboard-check fa-fw mr-2"></i>
    <span>
        Evaluating planning-stage (<strong>Draft / not yet submitted</strong>) project outcomes as
        <strong><?= e($reviewerDivision) ?> Evaluator</strong>.
        Once a School Head finalizes and submits a plan, outcome evaluations become view-only.
    </span>
</div>

<!-- Filter Bar -->
<div class="card border-left-secondary shadow mb-4">
    <div class="card-body py-3">
        <form method="GET" action="<?= uri() . '/primedx' ?>" class="form-row align-items-end">
            <input type="hidden" name="v" value="<?= e($_GET['v'] ?? cipher('Outcome Evaluation')) ?>">

            <div class="col-md-2 mb-2">
                <label for="filter-call" class="small font-weight-bold mb-1">Call</label>
                <select name="call" id="filter-call" class="form-control form-control-sm">
                    <option value="">All Calls</option>
                    <?php foreach ($calls as $c): ?>
                        <option value="<?= e($c['id']) ?>" <?= (string) $c['id'] === (string) $filterCallId ? 'selected' : '' ?>>
                            <?= e($c['title']) ?><?= (!empty($c['start_year']) && !empty($c['end_year'])) ? ' (' . e($c['start_year']) . '–' . e($c['end_year']) . ')' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 mb-2">
                <label for="filter-school" class="small font-weight-bold mb-1">School</label>
                <select name="school" id="filter-school" class="form-control form-control-sm">
                    <option value="">All Schools</option>
                    <?php foreach ($schoolsList as $sc): ?>
                        <option value="<?= e($sc['id']) ?>" <?= (string) $sc['id'] === (string) $filterSchoolId ? 'selected' : '' ?>>
                            <?= e($sc['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 mb-2">
                <label for="filter-agenda" class="small font-weight-bold mb-1">Agenda</label>
                <select name="agenda" id="filter-agenda" class="form-control form-control-sm">
                    <option value="">All Agendas</option>
                    <?php foreach ($agendas as $ag): ?>
                        <option value="<?= e($ag['id']) ?>" <?= (string) $ag['id'] === (string) $filterAgendaId ? 'selected' : '' ?>>
                            <?= e($ag['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 mb-2">
                <label for="filter-phase" class="small font-weight-bold mb-1">Horizon Phase</label>
                <select name="phase" id="filter-phase" class="form-control form-control-sm">
                    <option value="">All Phases</option>
                    <?php foreach ($phases as $pk => $pm): ?>
                        <option value="<?= e($pk) ?>" <?= $filterPhase === $pk ? 'selected' : '' ?>>
                            <?= e($pm['label']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-1 mb-2">
                <label for="filter-year" class="small font-weight-bold mb-1">School Year</label>
                <select name="year" id="filter-year" class="form-control form-control-sm">
                    <option value="">All</option>
                    <?php foreach ($outcomeYears as $yr): ?>
                        <option value="<?= e($yr) ?>" <?= (string) $filterYear === (string) $yr ? 'selected' : '' ?>>
                            <?= e($yr . '–' . ((int) $yr + 1)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 mb-2">
                <label for="filter-status" class="small font-weight-bold mb-1">My Evaluation</label>
                <select name="status" id="filter-status" class="form-control form-control-sm">
                    <option value="">All Statuses</option>
                    <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : '' ?>>Pending My Review</option>
                    <option value="Approved" <?= $filterStatus === 'Approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="For Revision" <?= $filterStatus === 'For Revision' ? 'selected' : '' ?>>For Revision</option>
                    <option value="Needs Clarification" <?= $filterStatus === 'Needs Clarification' ? 'selected' : '' ?>>Needs Clarification</option>
                </select>
            </div>

            <div class="col-md-1 mb-2 d-flex">
                <button type="submit" class="btn btn-primary btn-sm flex-fill mr-1" title="Apply filters">
                    <i class="fas fa-filter"></i>
                </button>
                <a href="<?= customUri('primedx', 'Outcome Evaluation') ?>" class="btn btn-light border btn-sm" title="Reset filters">
                    <i class="fas fa-undo"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Project Outcomes Evaluation Table -->
<div class="card border-left-primary shadow mb-4">
    <div class="card-header py-3">
        <?php contentTitle('Project Outcomes for Review & Evaluation (' . count($outcomes) . ')') ?>
    </div>
    <div class="card-body">
        <?php if (empty($outcomes)): ?>
            <div class="text-center text-muted py-5">
                <i class="fas fa-bullseye fa-3x mb-3 text-gray-300"></i>
                <p class="lead mb-0">No project outcomes found</p>
                <p class="small mb-0">
                    <?= ($filterCallId || $filterSchoolId || $filterAgendaId || $filterStatus || $filterPhase || $filterYear)
                        ? 'Try clearing or adjusting your filters above.'
                        : 'Project outcomes from Draft (not yet submitted) school plans will appear here during the planning stage.' ?>
                </p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="data-table" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th class="align-middle" width="22%">School / Project</th>
                            <th class="align-middle" width="38%">Objective &amp; Project Outcome</th>
                            <th class="align-middle text-center" width="16%">My Evaluation</th>
                            <th class="align-middle text-center" width="14%">All Reviews</th>
                            <th class="align-middle text-center" width="10%">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($outcomes as $row):
                            $myStatus = $row['my_review_status'] ?? null;
                            $myBadgeColor = $myStatus === 'Approved'
                                ? 'success'
                                : ($myStatus === 'For Revision'
                                    ? 'danger'
                                    : ($myStatus === 'Needs Clarification' ? 'warning' : 'secondary'));
                            $reviewCount = (int) ($row['review_count'] ?? 0);
                            ?>
                            <tr>
                                <td class="align-middle">
                                    <div class="font-weight-bold text-uppercase text-dark">
                                        <?= e($row['school_name']) ?>
                                    </div>
                                    <div class="small text-primary font-weight-bold mt-1">
                                        <?= e($row['project_title']) ?>
                                    </div>
                                    <div class="mt-1">
                                        <?php statusBadge($row['agenda_name'] ?? 'Agenda', 'secondary') ?>
                                        <span class="badge badge-light border small ml-1">
                                            <?= e($row['start_year']) ?>&ndash;<?= e($row['end_year']) ?>
                                        </span>
                                        <?php if (($row['submission_status'] ?? 'Submitted') === 'Draft'): ?>
                                            <span class="ml-1"><?php statusBadge('Draft', 'warning') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-muted mt-1">
                                        <?= e($row['call_title']) ?><?= (!empty($row['call_start_year']) && !empty($row['call_end_year'])) ? ' (' . e($row['call_start_year']) . '–' . e($row['call_end_year']) . ')' : '' ?>
                                    </div>
                                </td>
                                <td class="align-middle">
                                    <div class="mb-1">
                                        <?php statusBadge(outcomePhaseLabel($row['phase'] ?? 'Immediate', $row['target_year'] ?? null), outcomePhaseColor($row['phase'] ?? 'Immediate')) ?>
                                    </div>
                                    <div class="small text-muted mb-1">
                                        <strong>Objective:</strong> <?= e($row['objective_description']) ?>
                                    </div>
                                    <div class="text-dark font-weight-bold" style="white-space: pre-wrap;"><?= e($row['outcome_description']) ?></div>
                                </td>
                                <td class="align-middle text-center">
                                    <?php if ($myStatus): ?>
                                        <?php statusBadge($myStatus, $myBadgeColor) ?>
                                        <?php if (!empty($row['my_review_remarks'])): ?>
                                            <div class="small text-muted mt-1 text-left" title="<?= e($row['my_review_remarks']) ?>">
                                                <?= e(toTruncate($row['my_review_remarks'], 80)) ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <?php statusBadge('Pending', 'secondary') ?>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle text-center">
                                    <a href="#" data-toggle="modal" data-target="#modal"
                                        onclick="loadData('<?= uri() ?>/modules/call-for-submission/view-outcome-reviews-dialog.php?id=<?= cipher($row['id']) ?>')"
                                        class="badge badge-pill badge-<?= $reviewCount > 0 ? 'info' : 'secondary' ?> px-3 py-1"
                                        title="View all evaluations">
                                        <?= $reviewCount ?> <?= $reviewCount === 1 ? 'review' : 'reviews' ?>
                                    </a>
                                    <?php if ($reviewCount > 0): ?>
                                        <div class="small text-muted mt-1">
                                            <span class="text-success" title="Approved"><?= (int) $row['approved_count'] ?>A</span>
                                            &middot;
                                            <span class="text-danger" title="For Revision"><?= (int) $row['revision_count'] ?>R</span>
                                            &middot;
                                            <span class="text-warning" title="Needs Clarification"><?= (int) $row['clarification_count'] ?>C</span>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="align-middle text-center">
                                    <div class="dropdown no-arrow">
                                        <?php dropdownEllipsis() ?>
                                        <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in">
                                            <?php
                                            modalDropdownItem(
                                                uri() . '/modules/call-for-submission/save-outcome-review-dialog.php?id=' . cipher($row['id']),
                                                $myStatus ? 'Update Evaluation' : 'Evaluate',
                                                'fa-clipboard-check',
                                                'Review and evaluate this outcome'
                                            );
                                            modalDropdownItem(
                                                uri() . '/modules/call-for-submission/view-outcome-reviews-dialog.php?id=' . cipher($row['id']),
                                                'View All Reviews',
                                                'fa-comments',
                                                'View evaluations from CID and SGOD reviewers'
                                            );
                                            if (!empty($row['my_review_id'])) {
                                                echo '<div class="dropdown-divider"></div>';
                                                modalDropdownItem(
                                                    uri() . '/modules/call-for-submission/delete-outcome-review-dialog.php?id=' . cipher($row['my_review_id']),
                                                    'Delete My Review',
                                                    'fa-trash-alt',
                                                    'Remove your evaluation'
                                                );
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="small">
                            <th>School / Project</th>
                            <th>Objective &amp; Project Outcome</th>
                            <th class="text-center">My Evaluation</th>
                            <th class="text-center">All Reviews</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
