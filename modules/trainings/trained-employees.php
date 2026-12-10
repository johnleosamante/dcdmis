<?php
// modules/trainings/trained-employees.php
$userPositionId = null;
if ($isHrmSuite) {
    if (!function_exists('position')) {
        require_once(root() . '/includes/database/position.php');
    }
    $userPosition = position($userId);
    $userPositionId = $userPosition['position_id'] ?? null;
}
$isAllowedHigherPosition = $isHrmSuite && (in_array($userPositionId, $allowedMonitoringPositions, true) || $isICT);

if (!$isHrtdms && !$isAllowedHigherPosition) {
    require_once(root() . '/modules/error/403.php');
    return;
}

if (!function_exists('trainedEmployeesForYear')) {
    require_once(root() . '/includes/database/learning-development.php');
}
if (!function_exists('positions')) {
    require_once(root() . '/includes/database/position.php');
}
if (!function_exists('schoolById')) {
    require_once(root() . '/includes/database/school.php');
}

$availableYears = trainedEmployeesByYear();
$availableYears = is_array($availableYears) ? $availableYears : [];
$selectedYear = isset($_GET['year']) && ctype_digit((string) $_GET['year']) ? (int) $_GET['year'] : null;

$employees = trainedEmployeesForYear($selectedYear);
$pageHeading = $selectedYear ? "Trained Employees ({$selectedYear})" : 'Trained Employees (All Years)';

messageAlert($showAlert, $message, $success);
?>

<div class="d-flex align-items-center justify-content-between flex-row mt-2 mb-3">
    <nav class="d-flex align-items-center flex-row m-0">
        <ol class="breadcrumb m-0 p-0 bg-transparent">
            <li class="breadcrumb-item"><a href="<?= uri() . '/' . $activeApp ?>">Dashboard</a></li>
            <?php if ($isHrmSuite): ?>
                <li class="breadcrumb-item"><a
                        href="<?= customUri('hrmsuite', 'Learning and Development') ?>">Learning and Development</a></li>
            <?php endif ?>
            <li class="breadcrumb-item active"><?= e($pageHeading) ?></li>
        </ol>
    </nav>
</div>

<div class="card border-left-primary shadow mb-4">
    <div class="card-header py-3">
        <?php
        $backLink = $isHrmSuite
            ? customUri('hrmsuite', 'Learning and Development')
            : uri() . '/' . $activeApp;
        contentTitleWithLink($pageHeading, $backLink);
        ?>
    </div>

    <div class="card-body">
        <form method="GET" action="<?= uri() . '/' . $activeApp ?>" class="form-inline mb-3">
            <input type="hidden" name="v" value="<?= e(cipher('Trained Employees')) ?>">
            <label for="trained-year-filter" class="font-weight-bold mr-2 small text-uppercase text-gray-700">Year:</label>
            <select id="trained-year-filter" name="year" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                <option value="">All Years</option>
                <?php foreach ($availableYears as $yr): ?>
                    <option value="<?= e($yr['name']) ?>" <?= ($selectedYear !== null && (int) $yr['name'] === $selectedYear) ? 'selected' : '' ?>>
                        <?= e($yr['name']) ?> (<?= e($yr['count']) ?>)
                    </option>
                <?php endforeach ?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm">
                <i class="fas fa-filter fa-sm mr-1"></i> Filter
            </button>
        </form>

        <div class="table-responsive">
            <table class="table table-hover mb-0 text-center" id="data-table" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th class="align-middle" width="8%">Photo</th>
                        <th class="align-middle" width="28%">Employee Name</th>
                        <th class="align-middle" width="24%">Position</th>
                        <th class="align-middle" width="25%">Station</th>
                        <th class="align-middle" width="15%">Trainings Attended</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($employees as $row):
                        $employeeName = toName($row['last_name'], $row['first_name'], $row['middle_name'], $row['name_extension']);
                        $photo = (!empty($row['profile_picture']) && file_exists(root() . '/' . $row['profile_picture']))
                            ? uri() . '/' . $row['profile_picture']
                            : uri() . '/assets/img/user.png';
                        $pos = !empty($row['position_id']) ? positions($row['position_id']) : null;
                        $school = !empty($row['station_id']) ? schoolById($row['station_id']) : null;
                        $trainingsUrl = customUri($activeApp, 'Trainings', $row['id'])
                            . ($selectedYear !== null ? '&year=' . $selectedYear : '');
                        $countVal = (int) ($row['training_count'] ?? 0);
                        $countLabel = $countVal . ' ' . ($countVal === 1 ? 'Training' : 'Trainings');
                    ?>
                        <tr class="text-uppercase">
                            <td class="align-middle">
                                <div class="image-container">
                                    <span class="d-flex justify-content-center align-middle employee-photo rounded-circle overflow-hidden">
                                        <img height="100%" src="<?= e($photo) ?>" alt="<?= e($employeeName) ?>">
                                    </span>
                                    <div class="sex-sign"><?php sex($row['sex']) ?></div>
                                </div>
                            </td>
                            <td class="align-middle text-left font-weight-bold">
                                <?php linkItem($trainingsUrl, $employeeName) ?>
                            </td>
                            <td class="align-middle"><?= e($pos['official_title'] ?? 'N/A') ?></td>
                            <td class="align-middle">
                                <?php if ($school): ?>
                                    <?php linkItem(customUri($activeApp, 'School Information', $row['station_id']), $school['name']) ?>
                                <?php else: ?>
                                    N/A
                                <?php endif ?>
                            </td>
                            <td class="align-middle">
                                <a href="<?= e($trainingsUrl) ?>" title="View trainings attended<?= $selectedYear ? ' in ' . $selectedYear : '' ?>">
                                    <?php statusBadge($countLabel, 'primary') ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>

                <tfoot>
                    <tr>
                        <th class="align-middle" width="8%">Photo</th>
                        <th class="align-middle" width="28%">Employee Name</th>
                        <th class="align-middle" width="24%">Position</th>
                        <th class="align-middle" width="25%">Station</th>
                        <th class="align-middle" width="15%">Trainings Attended</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
