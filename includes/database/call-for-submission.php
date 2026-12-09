<?php
// includes/database/call-for-submission.php

function canManageCallForSubmissions($userId, $stationId, $code = null): bool
{
    if (empty($userId) || (string) $stationId !== (string) DIVISION_ID) {
        return false;
    }

    if ($code === 'ADS') {
        return true;
    }

    if (function_exists('employeeSection')) {
        $sec = employeeSection($userId);
        if (($sec['id'] ?? null) === 'ADS') {
            return true;
        }
    }

    if (function_exists('userRole') && userRole($userId, 'ADS')) {
        return true;
    }

    if (function_exists('position')) {
        $posId = position($userId)['position_id'] ?? null;
        if (in_array($posId, ['ASDS', 'SDS'], true)) {
            return true;
        }
    }

    return false;
}

function canRecommendCallSubmissions($userId, $stationId): bool
{
    if (empty($userId) || (string) $stationId !== (string) DIVISION_ID) {
        return false;
    }

    if (function_exists('position')) {
        $posId = position($userId)['position_id'] ?? null;
        if ($posId === 'ASDS') {
            return true;
        }
    }

    return false;
}

function canApproveCallSubmissions($userId, $stationId): bool
{
    if (empty($userId) || (string) $stationId !== (string) DIVISION_ID) {
        return false;
    }

    if (function_exists('position')) {
        $posId = position($userId)['position_id'] ?? null;
        if ($posId === 'SDS') {
            return true;
        }
    }

    return false;
}

function isSubmissionLockedStatus($status): bool
{
    return in_array((string) $status, ['Submitted', 'Recommended', 'Approved'], true);
}

function isSubmissionClosedForEditing($callIsClosed, $isRecalibrating = false): bool
{
    return (bool) $callIsClosed && !(bool) $isRecalibrating;
}

function canReviewProjectOutcomes($userId, $stationId, $code = null): bool
{
    if (empty($userId) || (string) $stationId !== (string) DIVISION_ID) {
        return false;
    }

    // CID (EPS and PSDS) by position (EPSVR = Education Program Supervisor, PSDS = Public Schools District Supervisor)
    if (function_exists('position')) {
        $posId = position($userId)['position_id'] ?? null;
        if (in_array($posId, ['EPSVR', 'EPS', 'PSDS'], true)) {
            return true;
        }
    }

    // CID (EPS and PDS sections) by session code
    if (in_array($code, ['EPS', 'PDS'], true)) {
        return true;
    }

    // CID (EPS/PDS) or any SGOD section employee
    if (function_exists('employeeSection')) {
        $sec = employeeSection($userId);
        if ($sec) {
            if (($sec['functional_division_id'] ?? null) === 'SGOD') {
                return true;
            }
            if (in_array($sec['id'] ?? null, ['EPS', 'PDS'], true)) {
                return true;
            }
        }
    }

    // Fallback check across all user_permissions rows for SGOD or EPS/PDS sections
    $sectionRow = find(
        "SELECT s.`id`, s.`functional_division_id`
         FROM `user_permissions` u
         INNER JOIN `sections` s ON u.`access` = s.`id`
         WHERE u.`employee_id` = ?
           AND (s.`functional_division_id` = 'SGOD' OR s.`id` IN ('EPS', 'PDS'))
         LIMIT 1",
        [$userId]
    );

    return (bool) $sectionRow;
}

function canMonitorProjectProgress($userId, $stationId, $code = null): bool
{
    if (empty($userId) || (string) $stationId !== (string) DIVISION_ID) {
        return false;
    }

    if (canReviewProjectOutcomes($userId, $stationId, $code)) {
        return true;
    }

    if (!empty($code)) {
        $codeSection = find(
            "SELECT `id` FROM `sections` WHERE `id` = ? AND `functional_division_id` IN ('CID', 'SGOD') LIMIT 1",
            [$code]
        );
        if ($codeSection) {
            return true;
        }
    }

    if (function_exists('employeeSection')) {
        $sec = employeeSection($userId);
        if ($sec && in_array($sec['functional_division_id'] ?? null, ['CID', 'SGOD'], true)) {
            return true;
        }
    }

    $sectionRow = find(
        "SELECT s.`id`
         FROM `user_permissions` u
         INNER JOIN `sections` s ON u.`access` = s.`id`
         WHERE u.`employee_id` = ?
           AND s.`functional_division_id` IN ('CID', 'SGOD')
         LIMIT 1",
        [$userId]
    );

    return (bool) $sectionRow;
}

function reviewerFunctionalDivision($userId, $code = null): string
{
    if (function_exists('employeeSection')) {
        $sec = employeeSection($userId);
        if (!empty($sec['functional_division_id']) && in_array($sec['functional_division_id'], ['CID', 'SGOD'], true)) {
            return $sec['functional_division_id'];
        }
    }

    $sectionRow = find(
        "SELECT s.`functional_division_id`
         FROM `user_permissions` u
         INNER JOIN `sections` s ON u.`access` = s.`id`
         WHERE u.`employee_id` = ?
           AND s.`functional_division_id` IN ('CID', 'SGOD')
         LIMIT 1",
        [$userId]
    );

    if (!empty($sectionRow['functional_division_id'])) {
        return $sectionRow['functional_division_id'];
    }

    if (in_array($code, ['CID', 'EPS', 'LRM', 'PDS'], true)) {
        return 'CID';
    }

    if (function_exists('position')) {
        $posId = position($userId)['position_id'] ?? null;
        if (in_array($posId, ['EPSVR', 'EPS', 'PSDS'], true)) {
            return 'CID';
        }
    }

    return 'SGOD';
}

// ========== Outcome Horizon Phases & Multi-Year Span Helpers ==========

function outcomePhases(): array
{
    return [
        'Immediate' => [
            'year_num' => 1,
            'short' => 'Year 1 · Immediate',
            'label' => 'Year 1 — Immediate',
            'color' => 'primary',
        ],
        'Intermediate' => [
            'year_num' => 2,
            'short' => 'Year 2 · Intermediate',
            'label' => 'Year 2 — Intermediate',
            'color' => 'info',
        ],
        'Long-Term' => [
            'year_num' => 3,
            'short' => 'Year 3 · Long-Term',
            'label' => 'Year 3 — Long-Term',
            'color' => 'success',
        ],
    ];
}

function schoolYearLabel($startYear): string
{
    $y = (int) $startYear;
    if ($y <= 0) {
        return '';
    }
    return 'SY ' . $y . '–' . ($y + 1);
}

function outcomePhaseLabel($phase, $targetYear = null): string
{
    $phases = outcomePhases();
    $base = $phases[$phase]['short'] ?? (string) $phase;
    if (!empty($targetYear)) {
        return "{$base} (" . schoolYearLabel($targetYear) . ')';
    }
    return $base;
}

function outcomePhaseColor($phase): string
{
    $phases = outcomePhases();
    return $phases[$phase]['color'] ?? 'secondary';
}

function callSpanYears($startYear, $endYear): array
{
    $sy = (int) $startYear;
    $ey = (int) $endYear;
    if ($sy <= 0) {
        return [];
    }
    // School-year range: e.g. 2025 to 2028 = 3 school years (SY 2025-2026, SY 2026-2027, SY 2027-2028)
    $count = $ey > $sy ? min(3, $ey - $sy) : 1;
    return range($sy, $sy + $count - 1);
}

function callSpanLabel($startYear, $endYear): string
{
    $years = callSpanYears($startYear, $endYear);
    if (empty($years)) {
        return '';
    }
    $count = count($years);
    $displayEnd = $years[0] + $count;
    return 'SY ' . $years[0] . '–' . $displayEnd . ' (' . $count . ' ' . ($count === 1 ? 'Year' : 'Years') . ')';
}

function availableOutcomePhases($startYear, $endYear): array
{
    $years = callSpanYears($startYear, $endYear);
    $allPhases = outcomePhases();
    $keys = array_keys($allPhases);
    $available = [];

    foreach ($years as $idx => $yr) {
        if (!isset($keys[$idx])) {
            break;
        }
        $key = $keys[$idx];
        $available[$key] = array_merge($allPhases[$key], [
            'year' => $yr,
            'sy_label' => schoolYearLabel($yr),
        ]);
    }

    return $available;
}

function callOutcomeCountsByPhase($callId): array
{
    $rows = query(
        "SELECT po.`phase`, COUNT(po.`id`) AS `count`
         FROM `project_outcomes` po
         INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         INNER JOIN `call_submission_projects` csp ON obj.`project_id` = csp.`id`
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         WHERE cs.`call_id` = ?
         GROUP BY po.`phase`",
        [$callId]
    );

    $map = [];
    if (is_array($rows)) {
        foreach ($rows as $r) {
            $map[$r['phase']] = (int) $r['count'];
        }
    }

    $call = callForSubmission($callId);
    $available = ($call && !empty($call['start_year']) && !empty($call['end_year']))
        ? availableOutcomePhases($call['start_year'], $call['end_year'])
        : outcomePhases();

    $result = [];
    foreach ($available as $phaseKey => $meta) {
        $year = $meta['year'] ?? null;
        $syLabel = $meta['sy_label'] ?? ($year ? schoolYearLabel($year) : null);
        $result[] = [
            'phase' => $phaseKey,
            'year' => $year,
            'name' => $syLabel ? ($meta['short'] . ' (' . $syLabel . ')') : $meta['short'],
            'color' => $meta['color'],
            'count' => $map[$phaseKey] ?? 0,
        ];
    }

    return $result;
}

function callOutcomeCountsByYear($callId): array
{
    $rows = query(
        "SELECT po.`target_year`, COUNT(po.`id`) AS `count`
         FROM `project_outcomes` po
         INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         INNER JOIN `call_submission_projects` csp ON obj.`project_id` = csp.`id`
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         WHERE cs.`call_id` = ?
         GROUP BY po.`target_year`
         ORDER BY po.`target_year` ASC",
        [$callId]
    );

    $map = [];
    if (is_array($rows)) {
        foreach ($rows as $r) {
            $map[(int) $r['target_year']] = (int) $r['count'];
        }
    }

    $call = callForSubmission($callId);
    $years = ($call && !empty($call['start_year']) && !empty($call['end_year']))
        ? callSpanYears($call['start_year'], $call['end_year'])
        : array_keys($map);

    $result = [];
    foreach ($years as $yr) {
        $result[] = [
            'year' => (int) $yr,
            'name' => schoolYearLabel($yr),
            'count' => $map[(int) $yr] ?? 0,
        ];
    }

    return $result;
}

function submittedOutcomeYears(): array
{
    $rows = query(
        "SELECT DISTINCT `target_year`
         FROM `project_outcomes`
         WHERE `target_year` IS NOT NULL
         ORDER BY `target_year` ASC"
    );

    return is_array($rows) ? array_map(static fn($r) => (int) $r['target_year'], $rows) : [];
}

function analyticsYearWindow($latestYear = null, $span = 3): array
{
    $endYear = !empty($latestYear) ? (int) $latestYear : (int) date('Y');
    $span = max(1, (int) $span);
    $startYear = $endYear - $span + 1;

    return [
        'start_year' => $startYear,
        'end_year' => $endYear,
        'years' => range($endYear, $startYear), // Latest year first, e.g. [2026, 2025, 2024]
        'label' => "{$startYear}–{$endYear}",
    ];
}

function projectCountsByAgendaInYearRange($startYear, $endYear, $schoolId = null): array
{
    $schoolClause = '';
    $params = [(int) $endYear, (int) $startYear];
    if (!empty($schoolId)) {
        $schoolClause = ' AND cs.`school_id` = ?';
        $params[] = $schoolId;
    }

    $rows = query(
        "SELECT pa.`id`,
                pa.`name`,
                COUNT(csp.`id`) AS `count`
         FROM `project_agendas` pa
         LEFT JOIN (
             SELECT p.`id`, p.`agenda_id`
             FROM `call_submission_projects` p
             INNER JOIN `call_submissions` cs ON p.`submission_id` = cs.`id`
             WHERE p.`start_year` <= ?
               AND GREATEST(p.`start_year`, p.`end_year` - 1) >= ?{$schoolClause}
         ) csp ON pa.`id` = csp.`agenda_id`
         GROUP BY pa.`id`, pa.`name`
         ORDER BY pa.`id` ASC",
        $params
    );

    if (!is_array($rows)) {
        return [];
    }

    return array_map(static function ($row) {
        return [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'count' => (int) $row['count'],
        ];
    }, $rows);
}

function outcomeCountsByAgendaInYearRange($startYear, $endYear, $schoolId = null): array
{
    $schoolClause = '';
    $params = [(int) $startYear, (int) $endYear];
    if (!empty($schoolId)) {
        $schoolClause = ' AND cs.`school_id` = ?';
        $params[] = $schoolId;
    }

    $rows = query(
        "SELECT pa.`id`,
                pa.`name`,
                COUNT(po.`id`) AS `count`
         FROM `project_agendas` pa
         LEFT JOIN (
             SELECT o.`id`, p.`agenda_id`
             FROM `project_outcomes` o
             INNER JOIN `project_objectives` obj ON o.`objective_id` = obj.`id`
             INNER JOIN `call_submission_projects` p ON obj.`project_id` = p.`id`
             INNER JOIN `call_submissions` cs ON p.`submission_id` = cs.`id`
             WHERE o.`target_year` BETWEEN ? AND ?{$schoolClause}
         ) po ON pa.`id` = po.`agenda_id`
         GROUP BY pa.`id`, pa.`name`
         ORDER BY pa.`id` ASC",
        $params
    );

    if (!is_array($rows)) {
        return [];
    }

    return array_map(static function ($row) {
        return [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'count' => (int) $row['count'],
        ];
    }, $rows);
}

function outcomeCountsByYearRange($startYear, $endYear, $schoolId = null): array
{
    $schoolClause = '';
    $params = [(int) $startYear, (int) $endYear];
    if (!empty($schoolId)) {
        $schoolClause = ' AND cs.`school_id` = ?';
        $params[] = $schoolId;
    }

    $rows = query(
        "SELECT po.`target_year`, COUNT(po.`id`) AS `count`
         FROM `project_outcomes` po
         INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         INNER JOIN `call_submission_projects` csp ON obj.`project_id` = csp.`id`
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         WHERE po.`target_year` BETWEEN ? AND ?{$schoolClause}
         GROUP BY po.`target_year`",
        $params
    );

    $map = [];
    if (is_array($rows)) {
        foreach ($rows as $r) {
            $map[(int) $r['target_year']] = (int) $r['count'];
        }
    }

    $result = [];
    foreach (range((int) $endYear, (int) $startYear) as $yr) {
        $result[] = [
            'year' => $yr,
            'name' => (string) $yr,
            'sy_label' => schoolYearLabel($yr),
            'count' => $map[$yr] ?? 0,
        ];
    }

    return $result;
}

function outcomeCountsByPhaseInYearRange($startYear, $endYear, $schoolId = null): array
{
    $schoolClause = '';
    $params = [(int) $startYear, (int) $endYear];
    if (!empty($schoolId)) {
        $schoolClause = ' AND cs.`school_id` = ?';
        $params[] = $schoolId;
    }

    $rows = query(
        "SELECT po.`phase`, COUNT(po.`id`) AS `count`
         FROM `project_outcomes` po
         INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         INNER JOIN `call_submission_projects` csp ON obj.`project_id` = csp.`id`
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         WHERE po.`target_year` BETWEEN ? AND ?{$schoolClause}
         GROUP BY po.`phase`",
        $params
    );

    $map = [];
    if (is_array($rows)) {
        foreach ($rows as $r) {
            $map[$r['phase']] = (int) $r['count'];
        }
    }

    $result = [];
    foreach (outcomePhases() as $phaseKey => $meta) {
        $result[] = [
            'phase' => $phaseKey,
            'name' => $meta['short'],
            'color' => $meta['color'],
            'count' => $map[$phaseKey] ?? 0,
        ];
    }

    return $result;
}

function projectsByAgendaInYearRange($agendaId, $startYear, $endYear, $schoolId = null): array
{
    $params = [(int) $startYear, (int) $endYear, (int) $agendaId, (int) $endYear, (int) $startYear];
    $schoolFilter = "";
    if (!empty($schoolId)) {
        $schoolFilter = " AND cs.`school_id` = ? ";
        $params[] = $schoolId;
    }

    $rows = query(
        "SELECT csp.*,
                pa.`name` AS `agenda_name`,
                cs.`call_id`,
                cs.`school_id`,
                cs.`status` AS `submission_status`,
                cs.`is_recalibrating` AS `submission_is_recalibrating`,
                sc.`name` AS `school_name`,
                cfs.`title` AS `call_title`,
                cfs.`start_year` AS `call_start_year`,
                cfs.`end_year` AS `call_end_year`,
                cfs.`is_closed` AS `call_is_closed`,
                (SELECT COUNT(*) FROM `project_objectives` obj WHERE obj.`project_id` = csp.`id`) AS `objectives_count`,
                (
                    SELECT COUNT(po.`id`)
                    FROM `project_outcomes` po
                    INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
                    WHERE obj.`project_id` = csp.`id`
                      AND po.`target_year` BETWEEN ? AND ?
                ) AS `outcomes_count`,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `created_by_name`
         FROM `call_submission_projects` csp
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         INNER JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
         LEFT JOIN `schools` sc ON cs.`school_id` = sc.`id`
         LEFT JOIN `project_agendas` pa ON csp.`agenda_id` = pa.`id`
         LEFT JOIN `employees` e ON csp.`created_by` = e.`id`
         WHERE csp.`agenda_id` = ?
           AND csp.`start_year` <= ?
           AND GREATEST(csp.`start_year`, csp.`end_year` - 1) >= ?
           {$schoolFilter}
         ORDER BY csp.`start_year` DESC, sc.`name` ASC, csp.`title` ASC",
        $params
    );

    return is_array($rows) ? $rows : [];
}

// ========== Call for Submissions (`call_for_submissions`) ==========

function callForSubmissions(): array
{
    $rows = query(
        "SELECT cfs.*, CONCAT(
                e.`last_name`,
                ', ',
                e.`first_name`,
                IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
            ) AS `created_by_name`
         FROM `call_for_submissions` cfs
         LEFT JOIN `employees` e ON cfs.`created_by` = e.`id`
         ORDER BY cfs.`created_at` DESC"
    );

    return is_array($rows) ? $rows : [];
}

function callForSubmission($id)
{
    if (empty($id)) {
        return false;
    }

    return find(
        "SELECT cfs.*, CONCAT(
                e.`last_name`,
                ', ',
                e.`first_name`,
                IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
            ) AS `created_by_name`
         FROM `call_for_submissions` cfs
         LEFT JOIN `employees` e ON cfs.`created_by` = e.`id`
         WHERE cfs.`id` = ? LIMIT 1",
        [$id]
    );
}

function activeCallForSubmissions(): array
{
    $rows = query(
        "SELECT cfs.*, CONCAT(
                e.`last_name`,
                ', ',
                e.`first_name`,
                IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
            ) AS `created_by_name`
         FROM `call_for_submissions` cfs
         LEFT JOIN `employees` e ON cfs.`created_by` = e.`id`
         WHERE (cfs.`due_date` >= CURDATE() OR cfs.`due_date` IS NULL) AND cfs.`is_closed` = 0
         ORDER BY cfs.`due_date` ASC, cfs.`created_at` DESC"
    );

    return is_array($rows) ? $rows : [];
}

function latestCallForSubmission()
{
    return find(
        "SELECT cfs.*, CONCAT(
                e.`last_name`,
                ', ',
                e.`first_name`,
                IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
            ) AS `created_by_name`
         FROM `call_for_submissions` cfs
         LEFT JOIN `employees` e ON cfs.`created_by` = e.`id`
         ORDER BY cfs.`created_at` DESC, cfs.`id` DESC
         LIMIT 1"
    );
}

function callSubmissionSchoolStats($callId): array
{
    $totalRow = find(
        "SELECT COUNT(*) AS `count` FROM `schools` WHERE `id` <> '143' AND `alias` <> 'SDO'"
    );
    $totalSchools = (int) ($totalRow['count'] ?? 0);

    $approvedRow = find(
        "SELECT COUNT(DISTINCT cs.`school_id`) AS `count`
         FROM `call_submissions` cs
         INNER JOIN `schools` sc ON cs.`school_id` = sc.`id`
         WHERE cs.`call_id` = ? AND cs.`status` = 'Approved' AND sc.`id` <> '143' AND sc.`alias` <> 'SDO'",
        [$callId]
    );
    $approved = (int) ($approvedRow['count'] ?? 0);

    $recommendedRow = find(
        "SELECT COUNT(DISTINCT cs.`school_id`) AS `count`
         FROM `call_submissions` cs
         INNER JOIN `schools` sc ON cs.`school_id` = sc.`id`
         WHERE cs.`call_id` = ? AND cs.`status` = 'Recommended' AND sc.`id` <> '143' AND sc.`alias` <> 'SDO'",
        [$callId]
    );
    $recommended = (int) ($recommendedRow['count'] ?? 0);

    $submittedRow = find(
        "SELECT COUNT(DISTINCT cs.`school_id`) AS `count`
         FROM `call_submissions` cs
         INNER JOIN `schools` sc ON cs.`school_id` = sc.`id`
         WHERE cs.`call_id` = ? AND cs.`status` = 'Submitted' AND sc.`id` <> '143' AND sc.`alias` <> 'SDO'",
        [$callId]
    );
    $submitted = (int) ($submittedRow['count'] ?? 0);

    $draftRow = find(
        "SELECT COUNT(DISTINCT cs.`school_id`) AS `count`
         FROM `call_submissions` cs
         INNER JOIN `schools` sc ON cs.`school_id` = sc.`id`
         WHERE cs.`call_id` = ? AND cs.`status` = 'Draft' AND sc.`id` <> '143' AND sc.`alias` <> 'SDO'",
        [$callId]
    );
    $draft = (int) ($draftRow['count'] ?? 0);

    return [
        'total_schools' => $totalSchools,
        'approved' => $approved,
        'recommended' => $recommended,
        'submitted' => $submitted,
        'finalized' => $approved + $recommended + $submitted,
        'draft' => $draft,
        'not_submitted' => max(0, $totalSchools - $approved - $recommended - $submitted - $draft),
    ];
}

function callNonSubmittedSchools($callId): array
{
    $rows = query(
        "SELECT sc.`id`,
                sc.`name`,
                sc.`alias`,
                sc.`category`,
                sc.`district_id`,
                sc.`head_id`,
                sc.`email`,
                sc.`telephone`,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `school_head_name`
         FROM `schools` sc
         LEFT JOIN `employees` e ON sc.`head_id` = e.`id`
         LEFT JOIN `call_submissions` cs ON cs.`school_id` = sc.`id` AND cs.`call_id` = ?
         WHERE sc.`id` <> '143'
           AND sc.`alias` <> 'SDO'
           AND cs.`id` IS NULL
         ORDER BY sc.`name` ASC",
        [$callId]
    );

    return is_array($rows) ? $rows : [];
}

function callProjectCountsByAgenda($callId): array
{
    $rows = query(
        "SELECT pa.`id`,
                pa.`name`,
                COUNT(csp.`id`) AS `count`
         FROM `project_agendas` pa
         LEFT JOIN (
             SELECT p.`id`, p.`agenda_id`
             FROM `call_submission_projects` p
             INNER JOIN `call_submissions` cs ON p.`submission_id` = cs.`id`
             WHERE cs.`call_id` = ?
         ) csp ON pa.`id` = csp.`agenda_id`
         GROUP BY pa.`id`, pa.`name`
         ORDER BY pa.`id` ASC",
        [$callId]
    );

    if (!is_array($rows)) {
        return [];
    }

    return array_map(static function ($row) {
        return [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'count' => (int) $row['count'],
        ];
    }, $rows);
}

function callOutcomeCountsByAgenda($callId): array
{
    $rows = query(
        "SELECT pa.`id`,
                pa.`name`,
                COUNT(po.`id`) AS `count`
         FROM `project_agendas` pa
         LEFT JOIN (
             SELECT o.`id`, p.`agenda_id`
             FROM `project_outcomes` o
             INNER JOIN `project_objectives` obj ON o.`objective_id` = obj.`id`
             INNER JOIN `call_submission_projects` p ON obj.`project_id` = p.`id`
             INNER JOIN `call_submissions` cs ON p.`submission_id` = cs.`id`
             WHERE cs.`call_id` = ?
         ) po ON pa.`id` = po.`agenda_id`
         GROUP BY pa.`id`, pa.`name`
         ORDER BY pa.`id` ASC",
        [$callId]
    );

    if (!is_array($rows)) {
        return [];
    }

    return array_map(static function ($row) {
        return [
            'id' => (int) $row['id'],
            'name' => $row['name'],
            'count' => (int) $row['count'],
        ];
    }, $rows);
}

function callProjectsByAgenda($callId, $agendaId, $schoolId = null): array
{
    $params = [$callId, $agendaId];
    $schoolFilter = "";
    if (!empty($schoolId)) {
        $schoolFilter = " AND cs.`school_id` = ? ";
        $params[] = $schoolId;
    }

    $rows = query(
        "SELECT csp.*,
                pa.`name` AS `agenda_name`,
                cs.`call_id`,
                cs.`school_id`,
                cs.`status` AS `submission_status`,
                cs.`is_recalibrating` AS `submission_is_recalibrating`,
                sc.`name` AS `school_name`,
                cfs.`title` AS `call_title`,
                cfs.`start_year` AS `call_start_year`,
                cfs.`end_year` AS `call_end_year`,
                cfs.`is_closed` AS `call_is_closed`,
                (SELECT COUNT(*) FROM `project_objectives` obj WHERE obj.`project_id` = csp.`id`) AS `objectives_count`,
                (
                    SELECT COUNT(po.`id`)
                    FROM `project_outcomes` po
                    INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
                    WHERE obj.`project_id` = csp.`id`
                ) AS `outcomes_count`,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `created_by_name`
         FROM `call_submission_projects` csp
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         INNER JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
         LEFT JOIN `schools` sc ON cs.`school_id` = sc.`id`
         LEFT JOIN `project_agendas` pa ON csp.`agenda_id` = pa.`id`
         LEFT JOIN `employees` e ON csp.`created_by` = e.`id`
         WHERE cs.`call_id` = ? AND csp.`agenda_id` = ? {$schoolFilter}
         ORDER BY sc.`name` ASC, csp.`title` ASC",
        $params
    );

    return is_array($rows) ? $rows : [];
}

function createCallForSubmission($title, $description, $startYear, $endYear, $dueDate, $createdBy, $requiresDocuments = 1)
{
    return insert('call_for_submissions', [
        'title' => $title,
        'description' => $description !== '' ? $description : null,
        'start_year' => (int) $startYear,
        'end_year' => (int) $endYear,
        'requires_documents' => $requiresDocuments ? 1 : 0,
        'due_date' => !empty($dueDate) ? $dueDate : null,
        'is_closed' => 0,
        'created_by' => $createdBy,
        'updated_by' => $createdBy,
    ]);
}

function updateCallForSubmission($id, $title, $description, $startYear, $endYear, $dueDate, $updatedBy, $requiresDocuments = 1)
{
    return update('call_for_submissions', [
        'title' => $title,
        'description' => $description !== '' ? $description : null,
        'start_year' => (int) $startYear,
        'end_year' => (int) $endYear,
        'requires_documents' => $requiresDocuments ? 1 : 0,
        'due_date' => !empty($dueDate) ? $dueDate : null,
        'updated_by' => $updatedBy,
    ], '`id` = ?', [$id]);
}

function deleteCallForSubmission($id)
{
    return delete('call_for_submissions', '`id` = ?', [$id]);
}

function closeCallForSubmission($id, $updatedBy)
{
    return update('call_for_submissions', [
        'is_closed' => 1,
        'updated_by' => $updatedBy,
    ], '`id` = ?', [$id]);
}

function reopenCallForSubmission($id, $updatedBy)
{
    return update('call_for_submissions', [
        'is_closed' => 0,
        'updated_by' => $updatedBy,
    ], '`id` = ?', [$id]);
}

// ========== Call Submissions (`call_submissions`) ==========

function callSubmissions($callId, $status = null): array
{
    $params = [$callId];
    $statusFilter = "";
    if (!empty($status)) {
        if ($status === 'Finalized') {
            $statusFilter = " AND cs.`status` IN ('Submitted', 'Recommended', 'Approved') ";
        } elseif (in_array($status, ['Draft', 'Submitted', 'Recommended', 'Approved'], true)) {
            $statusFilter = " AND cs.`status` = ? ";
            $params[] = $status;
        }
    }

    $rows = query(
        "SELECT cs.*,
                cs.`call_id` AS `call_for_submission_id`,
                sc.`name` AS `school_name`,
                sc.`alias` AS `school_alias`,
                sc.`head_id` AS `school_head_id`,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `submitted_by_name`,
                CONCAT(
                    rec.`last_name`,
                    ', ',
                    rec.`first_name`,
                    IF(rec.`middle_name` IS NOT NULL AND TRIM(rec.`middle_name`) != '', CONCAT(' ', LEFT(rec.`middle_name`, 1), '.'), '')
                ) AS `recommended_by_name`,
                CONCAT(
                    app.`last_name`,
                    ', ',
                    app.`first_name`,
                    IF(app.`middle_name` IS NOT NULL AND TRIM(app.`middle_name`) != '', CONCAT(' ', LEFT(app.`middle_name`, 1), '.'), '')
                ) AS `approved_by_name`
         FROM `call_submissions` cs
         LEFT JOIN `schools` sc ON cs.`school_id` = sc.`id`
         LEFT JOIN `employees` e ON sc.`head_id` = e.`id`
         LEFT JOIN `employees` rec ON cs.`recommended_by` = rec.`id`
         LEFT JOIN `employees` app ON cs.`approved_by` = app.`id`
         WHERE cs.`call_id` = ? {$statusFilter}
         ORDER BY FIELD(cs.`status`, 'Approved', 'Recommended', 'Submitted', 'Draft') ASC, cs.`approved_at` DESC, cs.`recommended_at` DESC, cs.`submitted_at` DESC, cs.`updated_at` DESC",
        $params
    );

    return is_array($rows) ? $rows : [];
}

function programSubmissions($callId): array
{
    return callSubmissions($callId);
}

function callSubmission($id)
{
    if (empty($id)) {
        return false;
    }

    return find(
        "SELECT cs.*,
                cs.`call_id` AS `call_for_submission_id`,
                sc.`name` AS `school_name`,
                sc.`alias` AS `school_alias`,
                sc.`head_id` AS `school_head_id`,
                cfs.`title` AS `call_title`,
                cfs.`start_year` AS `call_start_year`,
                cfs.`end_year` AS `call_end_year`,
                cfs.`requires_documents` AS `call_requires_documents`,
                cfs.`due_date` AS `call_due_date`,
                cfs.`is_closed` AS `call_is_closed`,
                cfs.`description` AS `call_description`,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `submitted_by_name`,
                CONCAT(
                    rec.`last_name`,
                    ', ',
                    rec.`first_name`,
                    IF(rec.`middle_name` IS NOT NULL AND TRIM(rec.`middle_name`) != '', CONCAT(' ', LEFT(rec.`middle_name`, 1), '.'), '')
                ) AS `recommended_by_name`,
                CONCAT(
                    app.`last_name`,
                    ', ',
                    app.`first_name`,
                    IF(app.`middle_name` IS NOT NULL AND TRIM(app.`middle_name`) != '', CONCAT(' ', LEFT(app.`middle_name`, 1), '.'), '')
                ) AS `approved_by_name`
         FROM `call_submissions` cs
         LEFT JOIN `schools` sc ON cs.`school_id` = sc.`id`
         LEFT JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
         LEFT JOIN `employees` e ON sc.`head_id` = e.`id`
         LEFT JOIN `employees` rec ON cs.`recommended_by` = rec.`id`
         LEFT JOIN `employees` app ON cs.`approved_by` = app.`id`
         WHERE cs.`id` = ? LIMIT 1",
        [$id]
    );
}

function programSubmission($id)
{
    return callSubmission($id);
}

function callSubmissionBySchool($callId, $schoolId)
{
    return find(
        "SELECT cs.*,
                cs.`call_id` AS `call_for_submission_id`,
                sc.`name` AS `school_name`,
                sc.`alias` AS `school_alias`,
                sc.`head_id` AS `school_head_id`,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `submitted_by_name`,
                CONCAT(
                    rec.`last_name`,
                    ', ',
                    rec.`first_name`,
                    IF(rec.`middle_name` IS NOT NULL AND TRIM(rec.`middle_name`) != '', CONCAT(' ', LEFT(rec.`middle_name`, 1), '.'), '')
                ) AS `recommended_by_name`,
                CONCAT(
                    app.`last_name`,
                    ', ',
                    app.`first_name`,
                    IF(app.`middle_name` IS NOT NULL AND TRIM(app.`middle_name`) != '', CONCAT(' ', LEFT(app.`middle_name`, 1), '.'), '')
                ) AS `approved_by_name`
         FROM `call_submissions` cs
         LEFT JOIN `schools` sc ON cs.`school_id` = sc.`id`
         LEFT JOIN `employees` e ON sc.`head_id` = e.`id`
         LEFT JOIN `employees` rec ON cs.`recommended_by` = rec.`id`
         LEFT JOIN `employees` app ON cs.`approved_by` = app.`id`
         WHERE cs.`call_id` = ? AND cs.`school_id` = ? LIMIT 1",
        [$callId, $schoolId]
    );
}

function programSubmissionBySchool($callId, $schoolId)
{
    return callSubmissionBySchool($callId, $schoolId);
}

function createCallSubmission($callId, $schoolId)
{
    return insert('call_submissions', [
        'call_id' => $callId,
        'school_id' => $schoolId,
        'status' => 'Draft',
        'submitted_at' => null,
    ]);
}

function submitCallSubmission($id)
{
    return query(
        "UPDATE `call_submissions`
         SET `status` = 'Submitted',
             `submitted_at` = CURRENT_TIMESTAMP,
             `recommended_by` = NULL,
             `recommended_at` = NULL,
             `recommendation_remarks` = NULL,
             `approved_by` = NULL,
             `approved_at` = NULL,
             `approval_remarks` = NULL,
             `updated_at` = CURRENT_TIMESTAMP
         WHERE `id` = ? AND `status` = 'Draft'",
        [$id]
    );
}

function revertCallSubmissionToDraft($id)
{
    return query(
        "UPDATE `call_submissions`
         SET `status` = 'Draft',
             `submitted_at` = NULL,
             `updated_at` = CURRENT_TIMESTAMP
         WHERE `id` = ? AND `status` = 'Submitted'",
        [$id]
    );
}

function recommendCallSubmission($id, $recommendedBy, $remarks = '')
{
    return query(
        "UPDATE `call_submissions`
         SET `status` = 'Recommended',
             `recommended_by` = ?,
             `recommended_at` = CURRENT_TIMESTAMP,
             `recommendation_remarks` = ?,
             `approved_by` = NULL,
             `approved_at` = NULL,
             `approval_remarks` = NULL,
             `updated_at` = CURRENT_TIMESTAMP
         WHERE `id` = ? AND `status` = 'Submitted'",
        [$recommendedBy, $remarks !== '' ? $remarks : null, $id]
    );
}

function returnCallSubmissionByAsds($id, $asdsId, $remarks, $unlockClosedCall = false)
{
    $recalSql = $unlockClosedCall ? ', `is_recalibrating` = 1' : '';
    return query(
        "UPDATE `call_submissions`
         SET `status` = 'Draft',
             `submitted_at` = NULL,
             `recommended_by` = ?,
             `recommended_at` = NULL,
             `recommendation_remarks` = ?,
             `approved_by` = NULL,
             `approved_at` = NULL,
             `approval_remarks` = NULL{$recalSql},
             `updated_at` = CURRENT_TIMESTAMP
         WHERE `id` = ? AND `status` IN ('Submitted', 'Recommended')",
        [$asdsId, $remarks !== '' ? $remarks : null, $id]
    );
}

function approveCallSubmission($id, $approvedBy, $remarks = '')
{
    return query(
        "UPDATE `call_submissions`
         SET `status` = 'Approved',
             `approved_by` = ?,
             `approved_at` = CURRENT_TIMESTAMP,
             `approval_remarks` = ?,
             `is_recalibrating` = 0,
             `updated_at` = CURRENT_TIMESTAMP
         WHERE `id` = ? AND `status` = 'Recommended'",
        [$approvedBy, $remarks !== '' ? $remarks : null, $id]
    );
}

function returnCallSubmissionBySds($id, $sdsId, $remarks, $unlockClosedCall = false)
{
    $recalSql = $unlockClosedCall ? ', `is_recalibrating` = 1' : '';
    return query(
        "UPDATE `call_submissions`
         SET `status` = 'Draft',
             `submitted_at` = NULL,
             `recommended_at` = NULL,
             `approved_by` = ?,
             `approved_at` = NULL,
             `approval_remarks` = ?{$recalSql},
             `updated_at` = CURRENT_TIMESTAMP
         WHERE `id` = ? AND `status` IN ('Recommended', 'Approved')",
        [$sdsId, $remarks !== '' ? $remarks : null, $id]
    );
}

function callProjectsOutsideYearRange($callId, $startYear, $endYear): int
{
    $row = find(
        "SELECT COUNT(csp.`id`) AS `count`
         FROM `call_submission_projects` csp
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         WHERE cs.`call_id` = ?
           AND (csp.`start_year` < ? OR csp.`end_year` > ?)",
        [(int) $callId, (int) $startYear, (int) $endYear]
    );
    return (int) ($row['count'] ?? 0);
}

function projectOutcomesOutsideYearRange($projectId, $startYear, $endYear): int
{
    $validYears = callSpanYears((int) $startYear, (int) $endYear);
    $validPhases = array_keys(availableOutcomePhases((int) $startYear, (int) $endYear));
    if (empty($validYears) || empty($validPhases)) {
        return 0;
    }

    $yrPlaceholders = implode(',', array_fill(0, count($validYears), '?'));
    $phPlaceholders = implode(',', array_fill(0, count($validPhases), '?'));
    $params = array_merge([(int) $projectId], $validYears, $validPhases);

    $row = find(
        "SELECT COUNT(po.`id`) AS `count`
         FROM `project_outcomes` po
         INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         WHERE obj.`project_id` = ?
           AND (
               po.`target_year` IS NULL
               OR po.`target_year` NOT IN ({$yrPlaceholders})
               OR po.`phase` NOT IN ({$phPlaceholders})
           )",
        $params
    );
    return (int) ($row['count'] ?? 0);
}

function countPendingRecommendationSubmissions(): int
{
    $result = find("SELECT COUNT(*) AS `count` FROM `call_submissions` WHERE `status` = 'Submitted'");
    return (int) ($result['count'] ?? 0);
}

function countPendingApprovalSubmissions(): int
{
    $result = find("SELECT COUNT(*) AS `count` FROM `call_submissions` WHERE `status` = 'Recommended'");
    return (int) ($result['count'] ?? 0);
}

function touchCallSubmission($id)
{
    return query(
        "UPDATE `call_submissions` SET `updated_at` = CURRENT_TIMESTAMP WHERE `id` = ?",
        [$id]
    );
}

function deleteCallSubmission($id)
{
    return delete('call_submissions', '`id` = ?', [$id]);
}

function deleteProgramSubmission($id)
{
    return deleteCallSubmission($id);
}

function countCallSubmissions($callId, $status = null): int
{
    if (!empty($status) && $status === 'Finalized') {
        $result = find(
            "SELECT COUNT(*) AS `count` FROM `call_submissions` WHERE `call_id` = ? AND `status` IN ('Submitted', 'Recommended', 'Approved')",
            [$callId]
        );
    } elseif (!empty($status) && in_array($status, ['Draft', 'Submitted', 'Recommended', 'Approved'], true)) {
        $result = find(
            "SELECT COUNT(*) AS `count` FROM `call_submissions` WHERE `call_id` = ? AND `status` = ?",
            [$callId, $status]
        );
    } else {
        $result = find(
            "SELECT COUNT(*) AS `count` FROM `call_submissions` WHERE `call_id` = ?",
            [$callId]
        );
    }
    return (int) ($result['count'] ?? 0);
}

function submissionAttachmentCompleteness($submissionId): array
{
    $rows = query(
        "SELECT sat.`id`,
                sat.`name`,
                sat.`description`,
                COUNT(csa.`id`) AS `uploaded_count`
         FROM `submission_attachment_types` sat
         LEFT JOIN `call_submission_attachments` csa
           ON sat.`id` = csa.`attachment_type_id`
          AND csa.`submission_id` = ?
         GROUP BY sat.`id`, sat.`name`, sat.`description`
         ORDER BY sat.`id` ASC",
        [$submissionId]
    );

    $types = is_array($rows) ? $rows : [];
    $completed = 0;
    foreach ($types as &$t) {
        $t['uploaded_count'] = (int) ($t['uploaded_count'] ?? 0);
        if ($t['uploaded_count'] > 0) {
            $completed++;
        }
    }
    unset($t);

    return [
        'types' => $types,
        'completed_types' => $completed,
        'total_types' => count($types),
    ];
}

function submissionProjectAgendaCompleteness($submissionId, $startYear = null, $endYear = null): array
{
    if (empty($startYear) || empty($endYear)) {
        $spanRow = find(
            "SELECT cfs.`start_year`, cfs.`end_year`
             FROM `call_submissions` cs
             INNER JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
             WHERE cs.`id` = ? LIMIT 1",
            [$submissionId]
        );
        if ($spanRow) {
            $startYear = $spanRow['start_year'] ?? null;
            $endYear = $spanRow['end_year'] ?? null;
        }
    }

    $spanYears = (!empty($startYear) && !empty($endYear)) ? callSpanYears($startYear, $endYear) : [];
    $minPerAgenda = !empty($spanYears) ? max(1, count($spanYears)) : 3;

    $rows = query(
        "SELECT pa.`id`,
                pa.`name`,
                pa.`description`,
                COUNT(csp.`id`) AS `project_count`
         FROM `project_agendas` pa
         LEFT JOIN `call_submission_projects` csp
           ON pa.`id` = csp.`agenda_id`
          AND csp.`submission_id` = ?
         GROUP BY pa.`id`, pa.`name`, pa.`description`
         ORDER BY pa.`id` ASC",
        [$submissionId]
    );

    $agendas = is_array($rows) ? $rows : [];
    $completed = 0;
    $totalProjects = 0;
    foreach ($agendas as &$ag) {
        $cnt = (int) ($ag['project_count'] ?? 0);
        $ag['project_count'] = $cnt;
        $ag['min_required'] = $minPerAgenda;
        $ag['is_complete'] = $cnt >= $minPerAgenda;
        if ($ag['is_complete']) {
            $completed++;
        }
        $totalProjects += $cnt;
    }
    unset($ag);

    return [
        'agendas' => $agendas,
        'completed_agendas' => $completed,
        'total_agendas' => count($agendas),
        'min_per_agenda' => $minPerAgenda,
        'total_projects' => $totalProjects,
        'total_min_required' => count($agendas) * $minPerAgenda,
    ];
}

function countProgramSubmissions($callId): int
{
    return countCallSubmissions($callId);
}

function countCallAttachments($callId): int
{
    $result = find(
        "SELECT COUNT(csa.`id`) AS `count`
         FROM `call_submission_attachments` csa
         INNER JOIN `call_submissions` cs ON csa.`submission_id` = cs.`id`
         WHERE cs.`call_id` = ?",
        [$callId]
    );
    return (int) ($result['count'] ?? 0);
}

function countCallProjects($callId): int
{
    $result = find(
        "SELECT COUNT(csp.`id`) AS `count`
         FROM `call_submission_projects` csp
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         WHERE cs.`call_id` = ?",
        [$callId]
    );
    return (int) ($result['count'] ?? 0);
}

// ========== Call Submission Attachments (`call_submission_attachments`) ==========

function callSubmissionAttachments($submissionId): array
{
    $rows = query(
        "SELECT csa.*,
                sat.`name` AS `attachment_type_name`,
                sat.`description` AS `attachment_type_description`
         FROM `call_submission_attachments` csa
         LEFT JOIN `submission_attachment_types` sat ON csa.`attachment_type_id` = sat.`id`
         WHERE csa.`submission_id` = ?
         ORDER BY csa.`attachment_type_id` ASC, csa.`created_at` ASC",
        [$submissionId]
    );

    return is_array($rows) ? $rows : [];
}

function programSubmissionAttachments($submissionId): array
{
    return callSubmissionAttachments($submissionId);
}

function callSubmissionAttachment($id)
{
    if (empty($id)) {
        return false;
    }

    return find(
        "SELECT csa.*,
                sat.`name` AS `attachment_type_name`,
                cs.`call_id`,
                cs.`school_id`,
                cs.`status` AS `submission_status`,
                cs.`is_recalibrating` AS `submission_is_recalibrating`,
                cfs.`is_closed` AS `call_is_closed`,
                cfs.`title` AS `call_title`
         FROM `call_submission_attachments` csa
         LEFT JOIN `submission_attachment_types` sat ON csa.`attachment_type_id` = sat.`id`
         LEFT JOIN `call_submissions` cs ON csa.`submission_id` = cs.`id`
         LEFT JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
         WHERE csa.`id` = ? LIMIT 1",
        [$id]
    );
}

function programSubmissionAttachment($id)
{
    return callSubmissionAttachment($id);
}

function createCallSubmissionAttachment($submissionId, $attachmentTypeId, $description, $fileName, $fileExtension)
{
    return insert('call_submission_attachments', [
        'submission_id' => $submissionId,
        'attachment_type_id' => $attachmentTypeId,
        'description' => mb_substr((string) ($description ?? ''), 0, 255),
        'file_name' => $fileName,
        'file_extension' => mb_substr(ltrim((string) $fileExtension, '.'), 0, 5),
    ]);
}

function createProgramSubmissionAttachment($submissionId, $attachmentTypeId, $description, $fileName = null, $fileExtension = null)
{
    return createCallSubmissionAttachment($submissionId, $attachmentTypeId, $description, $fileName, $fileExtension);
}

function deleteCallSubmissionAttachment($id)
{
    return delete('call_submission_attachments', '`id` = ?', [$id]);
}

function deleteProgramSubmissionAttachment($id)
{
    return deleteCallSubmissionAttachment($id);
}

function deleteAllCallSubmissionAttachments($submissionId)
{
    return delete('call_submission_attachments', '`submission_id` = ?', [$submissionId]);
}

function deleteAllProgramSubmissionAttachments($submissionId)
{
    return deleteAllCallSubmissionAttachments($submissionId);
}

function countCallSubmissionAttachments($submissionId): int
{
    $result = find(
        "SELECT COUNT(*) AS `count` FROM `call_submission_attachments` WHERE `submission_id` = ?",
        [$submissionId]
    );
    return (int) ($result['count'] ?? 0);
}

function countProgramSubmissionAttachments($submissionId): int
{
    return countCallSubmissionAttachments($submissionId);
}

// ========== Attachment Types (`submission_attachment_types`) ==========

function submissionAttachmentTypes(): array
{
    $rows = query("SELECT `id`, `name`, `description` FROM `submission_attachment_types` ORDER BY `id` ASC");
    return is_array($rows) ? $rows : [];
}

function submissionAttachmentType($id)
{
    return find("SELECT `id`, `name`, `description` FROM `submission_attachment_types` WHERE `id` = ? LIMIT 1", [$id]);
}

// ========== Project Agendas (`project_agendas`) ==========

function projectAgendas(): array
{
    $rows = query("SELECT `id`, `name`, `description` FROM `project_agendas` ORDER BY `id` ASC");
    return is_array($rows) ? $rows : [];
}

function projectAgenda($id)
{
    return find("SELECT `id`, `name`, `description` FROM `project_agendas` WHERE `id` = ? LIMIT 1", [$id]);
}

// ========== Call Submission Projects (`call_submission_projects`) ==========

function callSubmissionProjects($submissionId): array
{
    $rows = query(
        "SELECT csp.*,
                pa.`name` AS `agenda_name`,
                pa.`description` AS `agenda_description`,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `created_by_name`
         FROM `call_submission_projects` csp
         LEFT JOIN `project_agendas` pa ON csp.`agenda_id` = pa.`id`
         LEFT JOIN `employees` e ON csp.`created_by` = e.`id`
         WHERE csp.`submission_id` = ?
         ORDER BY csp.`created_at` ASC",
        [$submissionId]
    );

    return is_array($rows) ? $rows : [];
}

function submissionProjects($submissionId): array
{
    return callSubmissionProjects($submissionId);
}

function callSubmissionProject($id)
{
    if (empty($id)) {
        return false;
    }

    return find(
        "SELECT csp.*,
                pa.`name` AS `agenda_name`,
                pa.`description` AS `agenda_description`,
                cs.`call_id`,
                cs.`call_id` AS `call_for_submission_id`,
                cs.`school_id`,
                cs.`status` AS `submission_status`,
                cs.`is_recalibrating` AS `submission_is_recalibrating`,
                sc.`name` AS `school_name`,
                cfs.`title` AS `call_title`,
                cfs.`start_year` AS `call_start_year`,
                cfs.`end_year` AS `call_end_year`,
                cfs.`requires_documents` AS `call_requires_documents`,
                cfs.`due_date` AS `call_due_date`,
                cfs.`is_closed` AS `call_is_closed`,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `created_by_name`
         FROM `call_submission_projects` csp
         LEFT JOIN `project_agendas` pa ON csp.`agenda_id` = pa.`id`
         LEFT JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         LEFT JOIN `schools` sc ON cs.`school_id` = sc.`id`
         LEFT JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
         LEFT JOIN `employees` e ON csp.`created_by` = e.`id`
         WHERE csp.`id` = ? LIMIT 1",
        [$id]
    );
}

function submissionProject($id)
{
    return callSubmissionProject($id);
}

function createCallSubmissionProject($submissionId, $agendaId, $title, $startYear, $endYear, $createdBy)
{
    return insert('call_submission_projects', [
        'submission_id' => $submissionId,
        'agenda_id' => $agendaId,
        'title' => mb_substr((string) $title, 0, 255),
        'start_year' => (int) $startYear,
        'end_year' => (int) $endYear,
        'created_by' => $createdBy,
        'updated_by' => $createdBy,
    ]);
}

function updateCallSubmissionProject($id, $agendaId, $title, $startYear, $endYear, $updatedBy)
{
    return update('call_submission_projects', [
        'agenda_id' => $agendaId,
        'title' => mb_substr((string) $title, 0, 255),
        'start_year' => (int) $startYear,
        'end_year' => (int) $endYear,
        'updated_by' => $updatedBy,
    ], '`id` = ?', [$id]);
}

function deleteCallSubmissionProject($id)
{
    deleteAllProjectObjectives($id);
    return delete('call_submission_projects', '`id` = ?', [$id]);
}

function deleteAllCallSubmissionProjects($submissionId)
{
    $projects = query("SELECT `id` FROM `call_submission_projects` WHERE `submission_id` = ?", [$submissionId]);
    if (is_array($projects)) {
        foreach ($projects as $p) {
            deleteAllProjectObjectives((int) $p['id']);
        }
    }
    return delete('call_submission_projects', '`submission_id` = ?', [$submissionId]);
}

function countCallSubmissionProjects($submissionId): int
{
    $result = find(
        "SELECT COUNT(*) AS `count` FROM `call_submission_projects` WHERE `submission_id` = ?",
        [$submissionId]
    );
    return (int) ($result['count'] ?? 0);
}

function countSubmissionProjects($submissionId): int
{
    return countCallSubmissionProjects($submissionId);
}

// ========== Project Objectives (`project_objectives`) ==========

function projectObjectives($projectId): array
{
    $rows = query(
        "SELECT `id`, `project_id`, `description`, `created_at`, `updated_at`
         FROM `project_objectives`
         WHERE `project_id` = ?
         ORDER BY `id` ASC",
        [$projectId]
    );

    return is_array($rows) ? $rows : [];
}

function projectObjective($id)
{
    if (empty($id)) {
        return false;
    }

    return find(
        "SELECT obj.*,
                csp.`title` AS `project_title`,
                csp.`submission_id`,
                csp.`start_year` AS `project_start_year`,
                csp.`end_year` AS `project_end_year`,
                pa.`name` AS `agenda_name`,
                cs.`call_id`,
                cs.`school_id`,
                cs.`status` AS `submission_status`,
                cs.`is_recalibrating` AS `submission_is_recalibrating`,
                cfs.`title` AS `call_title`,
                cfs.`start_year` AS `call_start_year`,
                cfs.`end_year` AS `call_end_year`,
                cfs.`is_closed` AS `call_is_closed`
         FROM `project_objectives` obj
         LEFT JOIN `call_submission_projects` csp ON obj.`project_id` = csp.`id`
         LEFT JOIN `project_agendas` pa ON csp.`agenda_id` = pa.`id`
         LEFT JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         LEFT JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
         WHERE obj.`id` = ? LIMIT 1",
        [$id]
    );
}

function createProjectObjective($projectId, $description)
{
    return insert('project_objectives', [
        'project_id' => $projectId,
        'description' => mb_substr((string) $description, 0, 255),
    ]);
}

function updateProjectObjective($id, $description)
{
    return update('project_objectives', [
        'description' => mb_substr((string) $description, 0, 255),
    ], '`id` = ?', [$id]);
}

function deleteProjectObjective($id)
{
    deleteProjectOutcomesByObjective($id);
    return delete('project_objectives', '`id` = ?', [$id]);
}

function deleteAllProjectObjectives($projectId)
{
    $objectives = query("SELECT `id` FROM `project_objectives` WHERE `project_id` = ?", [$projectId]);
    if (is_array($objectives)) {
        foreach ($objectives as $obj) {
            deleteProjectOutcomesByObjective((int) $obj['id']);
        }
    }
    return delete('project_objectives', '`project_id` = ?', [$projectId]);
}

function countProjectObjectives($projectId): int
{
    $result = find(
        "SELECT COUNT(*) AS `count` FROM `project_objectives` WHERE `project_id` = ?",
        [$projectId]
    );
    return (int) ($result['count'] ?? 0);
}

// ========== Project Outcomes (`project_outcomes`) ==========

function projectOutcomesByObjective($objectiveId): array
{
    $rows = query(
        "SELECT po.*,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `created_by_name`
         FROM `project_outcomes` po
         LEFT JOIN `employees` e ON po.`created_by` = e.`id`
         WHERE po.`objective_id` = ?
         ORDER BY po.`target_year` ASC, FIELD(po.`phase`, 'Immediate', 'Intermediate', 'Long-Term') ASC, po.`id` ASC",
        [$objectiveId]
    );

    return is_array($rows) ? $rows : [];
}

function projectOutcomesByProject($projectId): array
{
    $rows = query(
        "SELECT po.*,
                obj.`project_id`,
                obj.`description` AS `objective_description`,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `created_by_name`
         FROM `project_outcomes` po
         INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         LEFT JOIN `employees` e ON po.`created_by` = e.`id`
         WHERE obj.`project_id` = ?
         ORDER BY obj.`id` ASC, po.`target_year` ASC, FIELD(po.`phase`, 'Immediate', 'Intermediate', 'Long-Term') ASC, po.`id` ASC",
        [$projectId]
    );

    return is_array($rows) ? $rows : [];
}

function projectOutcomes($projectId): array
{
    return projectOutcomesByProject($projectId);
}

function projectOutcome($id)
{
    if (empty($id)) {
        return false;
    }

    return find(
        "SELECT po.*,
                obj.`project_id`,
                obj.`description` AS `objective_description`,
                csp.`title` AS `project_title`,
                csp.`submission_id`,
                csp.`start_year` AS `project_start_year`,
                csp.`end_year` AS `project_end_year`,
                pa.`name` AS `agenda_name`,
                cs.`call_id`,
                cs.`school_id`,
                cs.`status` AS `submission_status`,
                cs.`is_recalibrating` AS `submission_is_recalibrating`,
                cfs.`title` AS `call_title`,
                cfs.`start_year` AS `call_start_year`,
                cfs.`end_year` AS `call_end_year`,
                cfs.`is_closed` AS `call_is_closed`,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `created_by_name`
         FROM `project_outcomes` po
         LEFT JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         LEFT JOIN `call_submission_projects` csp ON obj.`project_id` = csp.`id`
         LEFT JOIN `project_agendas` pa ON csp.`agenda_id` = pa.`id`
         LEFT JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         LEFT JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
         LEFT JOIN `employees` e ON po.`created_by` = e.`id`
         WHERE po.`id` = ? LIMIT 1",
        [$id]
    );
}

function createProjectOutcome($objectiveId, $phase, $targetYear, $description, $createdBy)
{
    return insert('project_outcomes', [
        'objective_id' => $objectiveId,
        'phase' => $phase,
        'target_year' => (int) $targetYear,
        'description' => mb_substr((string) $description, 0, 255),
        'created_by' => $createdBy,
        'updated_by' => $createdBy,
    ]);
}

function updateProjectOutcome($id, $phase, $targetYear, $description, $updatedBy)
{
    return update('project_outcomes', [
        'phase' => $phase,
        'target_year' => (int) $targetYear,
        'description' => mb_substr((string) $description, 0, 255),
        'updated_by' => $updatedBy,
    ], '`id` = ?', [$id]);
}

function deleteProjectOutcome($id)
{
    deleteProjectOutcomeReviewsByOutcome($id);
    return delete('project_outcomes', '`id` = ?', [$id]);
}

function deleteProjectOutcomesByObjective($objectiveId)
{
    $outcomes = query("SELECT `id` FROM `project_outcomes` WHERE `objective_id` = ?", [$objectiveId]);
    if (is_array($outcomes)) {
        foreach ($outcomes as $out) {
            deleteProjectOutcomeReviewsByOutcome((int) $out['id']);
        }
    }
    return delete('project_outcomes', '`objective_id` = ?', [$objectiveId]);
}

function countProjectOutcomesByProject($projectId): int
{
    $result = find(
        "SELECT COUNT(po.`id`) AS `count`
         FROM `project_outcomes` po
         INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         WHERE obj.`project_id` = ?",
        [$projectId]
    );
    return (int) ($result['count'] ?? 0);
}

// ========== Project Outcome Reviews (`project_outcome_reviews`) ==========

function allSubmittedProjectOutcomes($reviewerId = null, $callId = null, $schoolId = null, $agendaId = null, $reviewFilter = null, $phaseFilter = null, $yearFilter = null, $yearRange = null, $submissionStatusFilter = null): array
{
    $params = [];
    $reviewerJoin = "";
    $reviewerSelect = ", NULL AS `my_review_id`, NULL AS `my_review_status`, NULL AS `my_review_remarks`, NULL AS `my_review_updated_at`";

    if (!empty($reviewerId)) {
        $reviewerJoin = " LEFT JOIN `project_outcome_reviews` myr ON po.`id` = myr.`outcome_id` AND myr.`reviewer_id` = ? ";
        $params[] = $reviewerId;
        $reviewerSelect = ", myr.`id` AS `my_review_id`, myr.`status` AS `my_review_status`, myr.`remarks` AS `my_review_remarks`, myr.`updated_at` AS `my_review_updated_at`";
    }

    $where = ["1 = 1"];

    if (!empty($submissionStatusFilter)) {
        $where[] = "cs.`status` = ?";
        $params[] = $submissionStatusFilter;
    }

    if (!empty($callId)) {
        $where[] = "cfs.`id` = ?";
        $params[] = $callId;
    }

    if (!empty($schoolId)) {
        $where[] = "cs.`school_id` = ?";
        $params[] = $schoolId;
    }

    if (!empty($agendaId)) {
        $where[] = "csp.`agenda_id` = ?";
        $params[] = $agendaId;
    }

    if (!empty($phaseFilter) && in_array($phaseFilter, ['Immediate', 'Intermediate', 'Long-Term'], true)) {
        $where[] = "po.`phase` = ?";
        $params[] = $phaseFilter;
    }

    if (!empty($yearFilter) && (int) $yearFilter > 0) {
        $where[] = "po.`target_year` = ?";
        $params[] = (int) $yearFilter;
    } elseif (is_array($yearRange) && !empty($yearRange['start_year']) && !empty($yearRange['end_year'])) {
        $where[] = "po.`target_year` BETWEEN ? AND ?";
        $params[] = (int) $yearRange['start_year'];
        $params[] = (int) $yearRange['end_year'];
    }

    if (!empty($reviewerId) && !empty($reviewFilter)) {
        if ($reviewFilter === 'pending') {
            $where[] = "myr.`id` IS NULL";
        } elseif (in_array($reviewFilter, ['Approved', 'For Revision', 'Needs Clarification'], true)) {
            $where[] = "myr.`status` = ?";
            $params[] = $reviewFilter;
        }
    }

    $whereSql = implode(' AND ', $where);

    $rows = query(
        "SELECT po.`id`,
                po.`objective_id`,
                po.`phase`,
                po.`target_year`,
                po.`description` AS `outcome_description`,
                po.`created_at` AS `outcome_created_at`,
                obj.`description` AS `objective_description`,
                csp.`id` AS `project_id`,
                csp.`title` AS `project_title`,
                csp.`start_year`,
                csp.`end_year`,
                pa.`id` AS `agenda_id`,
                pa.`name` AS `agenda_name`,
                cs.`id` AS `submission_id`,
                cs.`school_id`,
                cs.`status` AS `submission_status`,
                cs.`is_recalibrating` AS `submission_is_recalibrating`,
                sc.`name` AS `school_name`,
                cfs.`id` AS `call_id`,
                cfs.`title` AS `call_title`,
                cfs.`start_year` AS `call_start_year`,
                cfs.`end_year` AS `call_end_year`,
                cfs.`is_closed` AS `call_is_closed`,
                (SELECT COUNT(*) FROM `project_outcome_reviews` r WHERE r.`outcome_id` = po.`id`) AS `review_count`,
                (SELECT COUNT(*) FROM `project_outcome_reviews` r WHERE r.`outcome_id` = po.`id` AND r.`status` = 'Approved') AS `approved_count`,
                (SELECT COUNT(*) FROM `project_outcome_reviews` r WHERE r.`outcome_id` = po.`id` AND r.`status` = 'For Revision') AS `revision_count`,
                (SELECT COUNT(*) FROM `project_outcome_reviews` r WHERE r.`outcome_id` = po.`id` AND r.`status` = 'Needs Clarification') AS `clarification_count`
                {$reviewerSelect}
         FROM `project_outcomes` po
         INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         INNER JOIN `call_submission_projects` csp ON obj.`project_id` = csp.`id`
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         INNER JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
         LEFT JOIN `schools` sc ON cs.`school_id` = sc.`id`
         LEFT JOIN `project_agendas` pa ON csp.`agenda_id` = pa.`id`
         {$reviewerJoin}
         WHERE {$whereSql}
         ORDER BY cfs.`created_at` DESC, sc.`name` ASC, csp.`title` ASC, obj.`id` ASC, po.`target_year` ASC, FIELD(po.`phase`, 'Immediate', 'Intermediate', 'Long-Term') ASC, po.`id` ASC",
        $params
    );

    return is_array($rows) ? $rows : [];
}

function countAllSubmittedProjectOutcomes($draftOnly = true): int
{
    $where = $draftOnly ? "WHERE cs.`status` = 'Draft'" : '';
    $result = find(
        "SELECT COUNT(po.`id`) AS `count`
         FROM `project_outcomes` po
         INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         INNER JOIN `call_submission_projects` csp ON obj.`project_id` = csp.`id`
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         {$where}"
    );
    return (int) ($result['count'] ?? 0);
}

function countReviewedOutcomesByReviewer($reviewerId, $draftOnly = true): int
{
    if ($draftOnly) {
        $result = find(
            "SELECT COUNT(por.`id`) AS `count`
             FROM `project_outcome_reviews` por
             INNER JOIN `project_outcomes` po ON por.`outcome_id` = po.`id`
             INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
             INNER JOIN `call_submission_projects` csp ON obj.`project_id` = csp.`id`
             INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
             WHERE por.`reviewer_id` = ? AND cs.`status` = 'Draft'",
            [$reviewerId]
        );
    } else {
        $result = find(
            "SELECT COUNT(*) AS `count` FROM `project_outcome_reviews` WHERE `reviewer_id` = ?",
            [$reviewerId]
        );
    }
    return (int) ($result['count'] ?? 0);
}

function projectOutcomeReviews($outcomeId): array
{
    $rows = query(
        "SELECT por.*,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `reviewer_name`,
                (
                    SELECT pos.`official_title`
                    FROM `station_assignments` sa
                    INNER JOIN `positions` pos ON sa.`position_id` = pos.`id`
                    WHERE sa.`employee_id` = por.`reviewer_id`
                    ORDER BY sa.`assignment_date` DESC
                    LIMIT 1
                ) AS `reviewer_position`
         FROM `project_outcome_reviews` por
         LEFT JOIN `employees` e ON por.`reviewer_id` = e.`id`
         WHERE por.`outcome_id` = ?
         ORDER BY por.`updated_at` DESC, por.`created_at` DESC",
        [$outcomeId]
    );

    return is_array($rows) ? $rows : [];
}

function projectOutcomeReview($id)
{
    if (empty($id)) {
        return false;
    }

    return find(
        "SELECT por.*,
                po.`description` AS `outcome_description`,
                obj.`description` AS `objective_description`,
                csp.`title` AS `project_title`,
                cs.`status` AS `submission_status`,
                sc.`name` AS `school_name`
         FROM `project_outcome_reviews` por
         LEFT JOIN `project_outcomes` po ON por.`outcome_id` = po.`id`
         LEFT JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         LEFT JOIN `call_submission_projects` csp ON obj.`project_id` = csp.`id`
         LEFT JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         LEFT JOIN `schools` sc ON cs.`school_id` = sc.`id`
         WHERE por.`id` = ? LIMIT 1",
        [$id]
    );
}

function projectOutcomeReviewByReviewer($outcomeId, $reviewerId)
{
    return find(
        "SELECT * FROM `project_outcome_reviews` WHERE `outcome_id` = ? AND `reviewer_id` = ? LIMIT 1",
        [$outcomeId, $reviewerId]
    );
}

function saveProjectOutcomeReview($outcomeId, $reviewerId, $functionalDivisionId, $status, $remarks)
{
    $existing = projectOutcomeReviewByReviewer($outcomeId, $reviewerId);
    if ($existing) {
        return update('project_outcome_reviews', [
            'functional_division_id' => $functionalDivisionId,
            'status' => $status,
            'remarks' => $remarks !== '' ? $remarks : null,
        ], '`id` = ?', [$existing['id']]);
    }

    return insert('project_outcome_reviews', [
        'outcome_id' => $outcomeId,
        'reviewer_id' => $reviewerId,
        'functional_division_id' => $functionalDivisionId,
        'status' => $status,
        'remarks' => $remarks !== '' ? $remarks : null,
    ]);
}

function deleteProjectOutcomeReview($id)
{
    return delete('project_outcome_reviews', '`id` = ?', [$id]);
}

function deleteProjectOutcomeReviewsByOutcome($outcomeId)
{
    return delete('project_outcome_reviews', '`outcome_id` = ?', [$outcomeId]);
}

function submittedOutcomeSchools(): array
{
    $rows = query(
        "SELECT DISTINCT sc.`id`, sc.`name`
         FROM `project_outcomes` po
         INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         INNER JOIN `call_submission_projects` csp ON obj.`project_id` = csp.`id`
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         INNER JOIN `schools` sc ON cs.`school_id` = sc.`id`
         ORDER BY sc.`name` ASC"
    );

    return is_array($rows) ? $rows : [];
}

function submissionOutcomeReviewSummary($submissionId): array
{
    $row = find(
        "SELECT COUNT(DISTINCT po.`id`) AS `total_outcomes`,
                COUNT(por.`id`) AS `total_reviews`,
                SUM(CASE WHEN por.`status` = 'Approved' THEN 1 ELSE 0 END) AS `approved_reviews`,
                SUM(CASE WHEN por.`status` = 'For Revision' THEN 1 ELSE 0 END) AS `revision_reviews`,
                SUM(CASE WHEN por.`status` = 'Needs Clarification' THEN 1 ELSE 0 END) AS `clarification_reviews`,
                COUNT(DISTINCT CASE WHEN por.`status` = 'For Revision' THEN po.`id` ELSE NULL END) AS `outcomes_for_revision`,
                COUNT(DISTINCT CASE WHEN por.`status` = 'Needs Clarification' THEN po.`id` ELSE NULL END) AS `outcomes_needs_clarification`,
                COUNT(DISTINCT CASE WHEN por.`status` IN ('For Revision', 'Needs Clarification') THEN po.`id` ELSE NULL END) AS `outcomes_needing_attention`
         FROM `project_outcomes` po
         INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         INNER JOIN `call_submission_projects` csp ON obj.`project_id` = csp.`id`
         LEFT JOIN `project_outcome_reviews` por ON po.`id` = por.`outcome_id`
         WHERE csp.`submission_id` = ?",
        [$submissionId]
    );

    return [
        'total_outcomes' => (int) ($row['total_outcomes'] ?? 0),
        'total_reviews' => (int) ($row['total_reviews'] ?? 0),
        'approved_reviews' => (int) ($row['approved_reviews'] ?? 0),
        'revision_reviews' => (int) ($row['revision_reviews'] ?? 0),
        'clarification_reviews' => (int) ($row['clarification_reviews'] ?? 0),
        'outcomes_for_revision' => (int) ($row['outcomes_for_revision'] ?? 0),
        'outcomes_needs_clarification' => (int) ($row['outcomes_needs_clarification'] ?? 0),
        'outcomes_needing_attention' => (int) ($row['outcomes_needing_attention'] ?? 0),
    ];
}

function submissionFinalizationReviewCheck($submissionId): array
{
    $summary = submissionOutcomeReviewSummary($submissionId);
    $projects = callSubmissionProjects((int) $submissionId);
    $totalProjects = count($projects);
    $approvedProjects = 0;
    $unapprovedProjects = [];

    foreach ($projects as $proj) {
        $pSummary = projectOutcomeReviewSummary((int) $proj['id']);
        $projApproved = ((int) ($pSummary['approved_reviews'] ?? 0) > 0)
            && ((int) ($pSummary['revision_reviews'] ?? 0) === 0)
            && ((int) ($pSummary['clarification_reviews'] ?? 0) === 0);

        if ($projApproved) {
            $approvedProjects++;
        } else {
            $unapprovedProjects[] = [
                'id' => (int) $proj['id'],
                'title' => $proj['title'] ?? 'Untitled Project',
                'approved_reviews' => (int) ($pSummary['approved_reviews'] ?? 0),
                'revision_reviews' => (int) ($pSummary['revision_reviews'] ?? 0),
                'clarification_reviews' => (int) ($pSummary['clarification_reviews'] ?? 0),
                'total_outcomes' => (int) ($pSummary['total_outcomes'] ?? 0),
            ];
        }
    }

    $approvedReviews = (int) ($summary['approved_reviews'] ?? 0);
    $revisionReviews = (int) ($summary['revision_reviews'] ?? 0);
    $clarificationReviews = (int) ($summary['clarification_reviews'] ?? 0);

    $blockers = [];
    if ($totalProjects === 0) {
        $blockers[] = 'At least one project with approved CID/SGOD outcome reviews is required before finalizing.';
    }

    if ($revisionReviews > 0 || $clarificationReviews > 0) {
        $parts = [];
        if ($revisionReviews > 0) {
            $parts[] = "{$revisionReviews} " . ($revisionReviews === 1 ? 'review' : 'reviews') . ' marked For Revision';
        }
        if ($clarificationReviews > 0) {
            $parts[] = "{$clarificationReviews} " . ($clarificationReviews === 1 ? 'review' : 'reviews') . ' marked Needs Clarification';
        }
        $blockers[] = 'Finalization is not possible while this submission has ' . implode(' and ', $parts) . '. Resolve evaluator feedback and have those reviews updated to Approved first.';
    }

    if ($totalProjects > 0 && $approvedProjects < $totalProjects) {
        $pendingCount = $totalProjects - $approvedProjects;
        $blockers[] = "All submitted projects must be approved by CID/SGOD first ({$approvedProjects} of {$totalProjects} " . ($totalProjects === 1 ? 'project' : 'projects') . " approved; {$pendingCount} still pending approval).";
    } elseif ($totalProjects > 0 && $approvedReviews === 0) {
        $blockers[] = 'Finalization cannot proceed because there are no approved CID/SGOD outcome reviews yet.';
    }

    return [
        'allowed' => empty($blockers),
        'blockers' => $blockers,
        'summary' => $summary,
        'total_projects' => $totalProjects,
        'approved_projects' => $approvedProjects,
        'unapproved_projects' => $unapprovedProjects,
    ];
}

function projectOutcomeReviewSummary($projectId): array
{
    $row = find(
        "SELECT COUNT(DISTINCT po.`id`) AS `total_outcomes`,
                COUNT(por.`id`) AS `total_reviews`,
                SUM(CASE WHEN por.`status` = 'Approved' THEN 1 ELSE 0 END) AS `approved_reviews`,
                SUM(CASE WHEN por.`status` = 'For Revision' THEN 1 ELSE 0 END) AS `revision_reviews`,
                SUM(CASE WHEN por.`status` = 'Needs Clarification' THEN 1 ELSE 0 END) AS `clarification_reviews`,
                COUNT(DISTINCT CASE WHEN por.`status` = 'For Revision' THEN po.`id` ELSE NULL END) AS `outcomes_for_revision`,
                COUNT(DISTINCT CASE WHEN por.`status` = 'Needs Clarification' THEN po.`id` ELSE NULL END) AS `outcomes_needs_clarification`,
                COUNT(DISTINCT CASE WHEN por.`status` IN ('For Revision', 'Needs Clarification') THEN po.`id` ELSE NULL END) AS `outcomes_needing_attention`
         FROM `project_outcomes` po
         INNER JOIN `project_objectives` obj ON po.`objective_id` = obj.`id`
         LEFT JOIN `project_outcome_reviews` por ON po.`id` = por.`outcome_id`
         WHERE obj.`project_id` = ?",
        [$projectId]
    );

    return [
        'total_outcomes' => (int) ($row['total_outcomes'] ?? 0),
        'total_reviews' => (int) ($row['total_reviews'] ?? 0),
        'approved_reviews' => (int) ($row['approved_reviews'] ?? 0),
        'revision_reviews' => (int) ($row['revision_reviews'] ?? 0),
        'clarification_reviews' => (int) ($row['clarification_reviews'] ?? 0),
        'outcomes_for_revision' => (int) ($row['outcomes_for_revision'] ?? 0),
        'outcomes_needs_clarification' => (int) ($row['outcomes_needs_clarification'] ?? 0),
        'outcomes_needing_attention' => (int) ($row['outcomes_needing_attention'] ?? 0),
    ];
}

// ========== Project Implementation Progress Logs (`project_progress_logs`) ==========

function formatProgressPercent($pct): string
{
    $val = round((float) $pct, 2);
    if ((float) ((int) $val) === $val) {
        return (int) $val . '%';
    }
    return rtrim(rtrim(number_format($val, 2, '.', ''), '0'), '.') . '%';
}

function projectProgressColor($pct): string
{
    $val = (float) $pct;
    if ($val >= 100) {
        return 'success';
    }
    if ($val >= 50) {
        return 'info';
    }
    if ($val > 0) {
        return 'primary';
    }
    return 'secondary';
}

function projectProgressStatusLabel($pct): string
{
    $val = (float) $pct;
    if ($val >= 100) {
        return 'Completed';
    }
    if ($val > 0) {
        return 'In Progress';
    }
    return 'Not Started';
}

function projectProgressLogs($projectId): array
{
    $rows = query(
        "SELECT ppl.*,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `updated_by_name`
         FROM `project_progress_logs` ppl
         LEFT JOIN `employees` e ON ppl.`updated_by` = e.`id`
         WHERE ppl.`project_id` = ?
         ORDER BY ppl.`created_at` DESC, ppl.`id` DESC",
        [$projectId]
    );

    return is_array($rows) ? $rows : [];
}

function countProjectProgressLogs($projectId): int
{
    $row = find(
        "SELECT COUNT(*) AS `count` FROM `project_progress_logs` WHERE `project_id` = ?",
        [$projectId]
    );
    return (int) ($row['count'] ?? 0);
}

function logProjectProgress($projectId, $previousPercentage, $newPercentage, $remarks, $updatedBy)
{
    $logId = insert('project_progress_logs', [
        'project_id' => $projectId,
        'previous_percentage' => round((float) $previousPercentage, 2),
        'progress_percentage' => round((float) $newPercentage, 2),
        'remarks' => $remarks,
        'updated_by' => $updatedBy,
    ]);

    if (!$logId) {
        return false;
    }

    $updated = update('call_submission_projects', [
        'progress_percentage' => round((float) $newPercentage, 2),
        'updated_by' => $updatedBy,
    ], '`id` = ?', [$projectId]);

    if ($updated === false) {
        return false;
    }

    return $logId;
}

function submissionAverageProgress($submissionId): float
{
    $row = find(
        "SELECT AVG(`progress_percentage`) AS `avg_progress`
         FROM `call_submission_projects`
         WHERE `submission_id` = ?",
        [$submissionId]
    );
    return round((float) ($row['avg_progress'] ?? 0), 2);
}

// ========== CID / SGOD Project Progress Monitoring & Feedback (`project_progress_feedback`) ==========

function progressFeedbackStatuses(): array
{
    return ['On Track', 'Needs Technical Assistance', 'At Risk', 'Verified'];
}

function progressFeedbackStatusColor($status): string
{
    switch ((string) $status) {
        case 'Verified':
            return 'info';
        case 'Needs Technical Assistance':
            return 'warning';
        case 'At Risk':
            return 'danger';
        case 'On Track':
        default:
            return 'success';
    }
}

function projectProgressFeedbackItem($id)
{
    if (empty($id)) {
        return false;
    }

    return find(
        "SELECT ppf.*,
                csp.`title` AS `project_title`,
                csp.`progress_percentage` AS `project_progress_percentage`,
                csp.`submission_id`,
                cs.`status` AS `submission_status`,
                cs.`school_id`,
                sc.`name` AS `school_name`,
                cfs.`title` AS `call_title`,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `reviewer_name`
         FROM `project_progress_feedback` ppf
         INNER JOIN `call_submission_projects` csp ON ppf.`project_id` = csp.`id`
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         INNER JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
         LEFT JOIN `schools` sc ON cs.`school_id` = sc.`id`
         LEFT JOIN `employees` e ON ppf.`reviewer_id` = e.`id`
         WHERE ppf.`id` = ?
         LIMIT 1",
        [$id]
    );
}

function projectProgressFeedbackList($projectId): array
{
    $rows = query(
        "SELECT ppf.*,
                ppl.`previous_percentage` AS `log_previous_percentage`,
                ppl.`progress_percentage` AS `log_progress_percentage`,
                ppl.`created_at` AS `log_created_at`,
                CONCAT(
                    e.`last_name`,
                    ', ',
                    e.`first_name`,
                    IF(e.`middle_name` IS NOT NULL AND TRIM(e.`middle_name`) != '', CONCAT(' ', LEFT(e.`middle_name`, 1), '.'), '')
                ) AS `reviewer_name`,
                (
                    SELECT pos.`official_title`
                    FROM `station_assignments` sa
                    INNER JOIN `positions` pos ON sa.`position_id` = pos.`id`
                    WHERE sa.`employee_id` = ppf.`reviewer_id`
                    ORDER BY sa.`assignment_date` DESC
                    LIMIT 1
                ) AS `reviewer_position`
         FROM `project_progress_feedback` ppf
         LEFT JOIN `project_progress_logs` ppl ON ppf.`progress_log_id` = ppl.`id`
         LEFT JOIN `employees` e ON ppf.`reviewer_id` = e.`id`
         WHERE ppf.`project_id` = ?
         ORDER BY ppf.`created_at` DESC, ppf.`id` DESC",
        [$projectId]
    );

    return is_array($rows) ? $rows : [];
}

function projectProgressFeedbackSummary($projectId): array
{
    $row = find(
        "SELECT COUNT(*) AS `total_feedback`,
                SUM(CASE WHEN `status` = 'On Track' THEN 1 ELSE 0 END) AS `on_track`,
                SUM(CASE WHEN `status` = 'Needs Technical Assistance' THEN 1 ELSE 0 END) AS `needs_ta`,
                SUM(CASE WHEN `status` = 'At Risk' THEN 1 ELSE 0 END) AS `at_risk`,
                SUM(CASE WHEN `status` = 'Verified' THEN 1 ELSE 0 END) AS `verified`,
                (
                    SELECT f2.`status`
                    FROM `project_progress_feedback` f2
                    WHERE f2.`project_id` = ?
                    ORDER BY f2.`created_at` DESC, f2.`id` DESC
                    LIMIT 1
                ) AS `latest_status`
         FROM `project_progress_feedback`
         WHERE `project_id` = ?",
        [$projectId, $projectId]
    );

    $needsTa = (int) ($row['needs_ta'] ?? 0);
    $atRisk = (int) ($row['at_risk'] ?? 0);

    return [
        'total_feedback' => (int) ($row['total_feedback'] ?? 0),
        'on_track' => (int) ($row['on_track'] ?? 0),
        'needs_ta' => $needsTa,
        'at_risk' => $atRisk,
        'verified' => (int) ($row['verified'] ?? 0),
        'needs_attention' => $needsTa + $atRisk,
        'latest_status' => $row['latest_status'] ?? null,
    ];
}

function createProjectProgressFeedback($projectId, $progressLogId, $snapshotPct, $reviewerId, $functionalDivisionId, $status, $feedback)
{
    return insert('project_progress_feedback', [
        'project_id' => $projectId,
        'progress_log_id' => $progressLogId ?: null,
        'progress_percentage_snapshot' => round((float) $snapshotPct, 2),
        'reviewer_id' => $reviewerId,
        'functional_division_id' => $functionalDivisionId,
        'status' => $status,
        'feedback' => $feedback,
    ]);
}

function updateProjectProgressFeedback($id, $progressLogId, $snapshotPct, $status, $feedback)
{
    return update('project_progress_feedback', [
        'progress_log_id' => $progressLogId ?: null,
        'progress_percentage_snapshot' => round((float) $snapshotPct, 2),
        'status' => $status,
        'feedback' => $feedback,
    ], '`id` = ?', [$id]);
}

function deleteProjectProgressFeedback($id)
{
    return delete('project_progress_feedback', '`id` = ?', [$id]);
}

function approvedProjectsForMonitoring(
    $reviewerId = null,
    $callId = null,
    $schoolId = null,
    $agendaId = null,
    $progressFilter = null,
    $feedbackFilter = null
): array {
    $where = ["cs.`status` = 'Approved'"];
    $params = [];

    if (!empty($callId)) {
        $where[] = 'cs.`call_id` = ?';
        $params[] = (int) $callId;
    }

    if (!empty($schoolId)) {
        $where[] = 'cs.`school_id` = ?';
        $params[] = $schoolId;
    }

    if (!empty($agendaId)) {
        $where[] = 'csp.`agenda_id` = ?';
        $params[] = (int) $agendaId;
    }

    if ($progressFilter === 'not_started') {
        $where[] = 'csp.`progress_percentage` <= 0';
    } elseif ($progressFilter === 'in_progress') {
        $where[] = 'csp.`progress_percentage` > 0 AND csp.`progress_percentage` < 100';
    } elseif ($progressFilter === 'completed') {
        $where[] = 'csp.`progress_percentage` >= 100';
    }

    if ($feedbackFilter === 'none') {
        $where[] = 'NOT EXISTS (SELECT 1 FROM `project_progress_feedback` f WHERE f.`project_id` = csp.`id`)';
    } elseif ($feedbackFilter === 'mine' && !empty($reviewerId)) {
        $where[] = 'EXISTS (SELECT 1 FROM `project_progress_feedback` f WHERE f.`project_id` = csp.`id` AND f.`reviewer_id` = ?)';
        $params[] = $reviewerId;
    } elseif (in_array($feedbackFilter, progressFeedbackStatuses(), true)) {
        $where[] = "(SELECT f.`status` FROM `project_progress_feedback` f WHERE f.`project_id` = csp.`id` ORDER BY f.`created_at` DESC, f.`id` DESC LIMIT 1) = ?";
        $params[] = $feedbackFilter;
    }

    $myFeedbackSelect = !empty($reviewerId)
        ? ", (SELECT COUNT(*) FROM `project_progress_feedback` mf WHERE mf.`project_id` = csp.`id` AND mf.`reviewer_id` = ?) AS `my_feedback_count`"
        : ', 0 AS `my_feedback_count`';

    $selectParams = !empty($reviewerId) ? [$reviewerId] : [];
    $allParams = array_merge($selectParams, $params);
    $whereSql = implode(' AND ', $where);

    $rows = query(
        "SELECT csp.*,
                pa.`name` AS `agenda_name`,
                cs.`school_id`,
                cs.`status` AS `submission_status`,
                cs.`approved_at`,
                sc.`name` AS `school_name`,
                cfs.`id` AS `call_id`,
                cfs.`title` AS `call_title`,
                cfs.`start_year` AS `call_start_year`,
                cfs.`end_year` AS `call_end_year`,
                (SELECT COUNT(*) FROM `project_progress_logs` l WHERE l.`project_id` = csp.`id`) AS `log_count`,
                (SELECT MAX(l.`created_at`) FROM `project_progress_logs` l WHERE l.`project_id` = csp.`id`) AS `last_progress_at`,
                (SELECT COUNT(*) FROM `project_progress_feedback` f WHERE f.`project_id` = csp.`id`) AS `feedback_count`,
                (SELECT f.`status` FROM `project_progress_feedback` f WHERE f.`project_id` = csp.`id` ORDER BY f.`created_at` DESC, f.`id` DESC LIMIT 1) AS `latest_feedback_status`,
                (SELECT COUNT(*) FROM `project_progress_feedback` f WHERE f.`project_id` = csp.`id` AND f.`status` IN ('Needs Technical Assistance', 'At Risk')) AS `attention_feedback_count`
                {$myFeedbackSelect}
         FROM `call_submission_projects` csp
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         INNER JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
         LEFT JOIN `schools` sc ON cs.`school_id` = sc.`id`
         LEFT JOIN `project_agendas` pa ON csp.`agenda_id` = pa.`id`
         WHERE {$whereSql}
         ORDER BY cs.`approved_at` DESC, sc.`name` ASC, csp.`title` ASC",
        $allParams
    );

    return is_array($rows) ? $rows : [];
}

function approvedMonitoringSchools(): array
{
    $rows = query(
        "SELECT DISTINCT sc.`id`, sc.`name`
         FROM `call_submissions` cs
         INNER JOIN `schools` sc ON cs.`school_id` = sc.`id`
         WHERE cs.`status` = 'Approved'
         ORDER BY sc.`name` ASC"
    );

    return is_array($rows) ? $rows : [];
}

function countApprovedProjects(): int
{
    $row = find(
        "SELECT COUNT(csp.`id`) AS `count`
         FROM `call_submission_projects` csp
         INNER JOIN `call_submissions` cs ON csp.`submission_id` = cs.`id`
         WHERE cs.`status` = 'Approved'"
    );
    return (int) ($row['count'] ?? 0);
}

function countProgressFeedbackByReviewer($reviewerId): int
{
    $row = find(
        "SELECT COUNT(*) AS `count`
         FROM `project_progress_feedback`
         WHERE `reviewer_id` = ?",
        [$reviewerId]
    );
    return (int) ($row['count'] ?? 0);
}

// ========== Submission Recalibration Requests & Approved Backups ==========

function pendingRecalibrationRequest($submissionId)
{
    if (empty($submissionId)) {
        return false;
    }

    return find(
        "SELECT r.*,
                CONCAT(
                    req.`last_name`,
                    ', ',
                    req.`first_name`,
                    IF(req.`middle_name` IS NOT NULL AND TRIM(req.`middle_name`) != '', CONCAT(' ', LEFT(req.`middle_name`, 1), '.'), '')
                ) AS `requested_by_name`
         FROM `submission_recalibration_requests` r
         LEFT JOIN `employees` req ON r.`requested_by` = req.`id`
         WHERE r.`submission_id` = ? AND r.`status` = 'Pending'
         ORDER BY r.`created_at` DESC, r.`id` DESC
         LIMIT 1",
        [$submissionId]
    );
}

function recalibrationRequestById($requestId)
{
    if (empty($requestId)) {
        return false;
    }

    return find(
        "SELECT r.*,
                cs.`call_id`,
                cs.`school_id`,
                cs.`status` AS `submission_status`,
                cs.`is_recalibrating`,
                cs.`recalibration_count`,
                cs.`approved_at` AS `submission_approved_at`,
                sc.`name` AS `school_name`,
                cfs.`title` AS `call_title`,
                cfs.`start_year` AS `call_start_year`,
                cfs.`end_year` AS `call_end_year`,
                CONCAT(
                    req.`last_name`,
                    ', ',
                    req.`first_name`,
                    IF(req.`middle_name` IS NOT NULL AND TRIM(req.`middle_name`) != '', CONCAT(' ', LEFT(req.`middle_name`, 1), '.'), '')
                ) AS `requested_by_name`,
                CONCAT(
                    rev.`last_name`,
                    ', ',
                    rev.`first_name`,
                    IF(rev.`middle_name` IS NOT NULL AND TRIM(rev.`middle_name`) != '', CONCAT(' ', LEFT(rev.`middle_name`, 1), '.'), '')
                ) AS `reviewed_by_name`
         FROM `submission_recalibration_requests` r
         INNER JOIN `call_submissions` cs ON r.`submission_id` = cs.`id`
         INNER JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
         LEFT JOIN `schools` sc ON cs.`school_id` = sc.`id`
         LEFT JOIN `employees` req ON r.`requested_by` = req.`id`
         LEFT JOIN `employees` rev ON r.`reviewed_by` = rev.`id`
         WHERE r.`id` = ?
         LIMIT 1",
        [$requestId]
    );
}

function submissionRecalibrationRequests($submissionId): array
{
    $rows = query(
        "SELECT r.*,
                sb.`revision_no` AS `backup_revision_no`,
                sb.`label` AS `backup_label`,
                CONCAT(
                    req.`last_name`,
                    ', ',
                    req.`first_name`,
                    IF(req.`middle_name` IS NOT NULL AND TRIM(req.`middle_name`) != '', CONCAT(' ', LEFT(req.`middle_name`, 1), '.'), '')
                ) AS `requested_by_name`,
                CONCAT(
                    rev.`last_name`,
                    ', ',
                    rev.`first_name`,
                    IF(rev.`middle_name` IS NOT NULL AND TRIM(rev.`middle_name`) != '', CONCAT(' ', LEFT(rev.`middle_name`, 1), '.'), '')
                ) AS `reviewed_by_name`
         FROM `submission_recalibration_requests` r
         LEFT JOIN `submission_backups` sb ON r.`backup_id` = sb.`id`
         LEFT JOIN `employees` req ON r.`requested_by` = req.`id`
         LEFT JOIN `employees` rev ON r.`reviewed_by` = rev.`id`
         WHERE r.`submission_id` = ?
         ORDER BY r.`created_at` DESC, r.`id` DESC",
        [$submissionId]
    );

    return is_array($rows) ? $rows : [];
}

function countPendingRecalibrationRequests($callId = null): int
{
    if (!empty($callId)) {
        $row = find(
            "SELECT COUNT(r.`id`) AS `count`
             FROM `submission_recalibration_requests` r
             INNER JOIN `call_submissions` cs ON r.`submission_id` = cs.`id`
             WHERE r.`status` = 'Pending' AND cs.`call_id` = ?",
            [(int) $callId]
        );
    } else {
        $row = find(
            "SELECT COUNT(*) AS `count`
             FROM `submission_recalibration_requests`
             WHERE `status` = 'Pending'"
        );
    }

    return (int) ($row['count'] ?? 0);
}

function allPendingRecalibrationRequests($callId = null): array
{
    $where = "r.`status` = 'Pending'";
    $params = [];
    if (!empty($callId)) {
        $where .= " AND cs.`call_id` = ?";
        $params[] = (int) $callId;
    }

    $rows = query(
        "SELECT r.*,
                cs.`call_id`,
                cs.`school_id`,
                cs.`status` AS `submission_status`,
                sc.`name` AS `school_name`,
                cfs.`title` AS `call_title`,
                CONCAT(
                    req.`last_name`,
                    ', ',
                    req.`first_name`,
                    IF(req.`middle_name` IS NOT NULL AND TRIM(req.`middle_name`) != '', CONCAT(' ', LEFT(req.`middle_name`, 1), '.'), '')
                ) AS `requested_by_name`
         FROM `submission_recalibration_requests` r
         INNER JOIN `call_submissions` cs ON r.`submission_id` = cs.`id`
         INNER JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
         LEFT JOIN `schools` sc ON cs.`school_id` = sc.`id`
         LEFT JOIN `employees` req ON r.`requested_by` = req.`id`
         WHERE {$where}
         ORDER BY r.`created_at` ASC",
        $params
    );

    return is_array($rows) ? $rows : [];
}

function createRecalibrationRequest($submissionId, $requestedBy, $reason)
{
    return insert('submission_recalibration_requests', [
        'submission_id' => $submissionId,
        'requested_by' => $requestedBy,
        'reason' => $reason,
        'status' => 'Pending',
    ]);
}

function declineRecalibrationRequest($requestId, $reviewedBy, $remarks)
{
    return query(
        "UPDATE `submission_recalibration_requests`
         SET `status` = 'Declined',
             `reviewed_by` = ?,
             `reviewed_at` = CURRENT_TIMESTAMP,
             `review_remarks` = ?,
             `updated_at` = CURRENT_TIMESTAMP
         WHERE `id` = ? AND `status` = 'Pending'",
        [$reviewedBy, $remarks, $requestId]
    );
}

function cancelRecalibrationRequest($requestId)
{
    return query(
        "UPDATE `submission_recalibration_requests`
         SET `status` = 'Cancelled',
             `updated_at` = CURRENT_TIMESTAMP
         WHERE `id` = ? AND `status` = 'Pending'",
        [$requestId]
    );
}

function cancelPendingRecalibrationsForSubmission($submissionId)
{
    return query(
        "UPDATE `submission_recalibration_requests`
         SET `status` = 'Cancelled',
             `review_remarks` = COALESCE(`review_remarks`, 'Automatically cancelled when submission approval was revoked.'),
             `updated_at` = CURRENT_TIMESTAMP
         WHERE `submission_id` = ? AND `status` = 'Pending'",
        [$submissionId]
    );
}

function buildApprovedSubmissionSnapshot($submissionId): array
{
    $submission = callSubmission((int) $submissionId);
    if (!$submission) {
        return [];
    }

    $attachments = callSubmissionAttachments((int) $submissionId);
    $projects = callSubmissionProjects((int) $submissionId);

    $snapshotAttachments = [];
    foreach ($attachments as $att) {
        $snapshotAttachments[] = [
            'id' => (int) $att['id'],
            'attachment_type_id' => (int) $att['attachment_type_id'],
            'attachment_type_name' => $att['attachment_type_name'] ?? 'Document',
            'description' => $att['description'] ?? '',
            'file_name' => $att['file_name'] ?? '',
            'file_extension' => $att['file_extension'] ?? '',
            'created_at' => $att['created_at'] ?? null,
        ];
    }

    $snapshotProjects = [];
    foreach ($projects as $proj) {
        $projId = (int) $proj['id'];
        $objectives = projectObjectives($projId);
        $snapObjectives = [];

        foreach ($objectives as $obj) {
            $outcomes = projectOutcomesByObjective((int) $obj['id']);
            $snapOutcomes = [];
            foreach ($outcomes as $out) {
                $reviews = projectOutcomeReviews((int) $out['id']);
                $snapReviews = [];
                foreach ($reviews as $rev) {
                    $snapReviews[] = [
                        'reviewer_name' => $rev['reviewer_name'] ?? 'Evaluator',
                        'reviewer_position' => $rev['reviewer_position'] ?? null,
                        'functional_division_id' => $rev['functional_division_id'] ?? '',
                        'status' => $rev['status'] ?? '',
                        'remarks' => $rev['remarks'] ?? '',
                        'updated_at' => $rev['updated_at'] ?: ($rev['created_at'] ?? null),
                    ];
                }
                $snapOutcomes[] = [
                    'id' => (int) $out['id'],
                    'phase' => $out['phase'] ?? 'Immediate',
                    'target_year' => $out['target_year'] ?? null,
                    'description' => $out['description'] ?? '',
                    'reviews' => $snapReviews,
                ];
            }
            $snapObjectives[] = [
                'id' => (int) $obj['id'],
                'description' => $obj['description'] ?? '',
                'outcomes' => $snapOutcomes,
            ];
        }

        $logs = projectProgressLogs($projId);
        $snapLogs = [];
        foreach ($logs as $log) {
            $snapLogs[] = [
                'previous_percentage' => round((float) ($log['previous_percentage'] ?? 0), 2),
                'progress_percentage' => round((float) ($log['progress_percentage'] ?? 0), 2),
                'remarks' => $log['remarks'] ?? '',
                'updated_by_name' => $log['updated_by_name'] ?? 'School Head',
                'created_at' => $log['created_at'] ?? null,
            ];
        }

        $feedback = projectProgressFeedbackList($projId);
        $snapFeedback = [];
        foreach ($feedback as $fb) {
            $snapFeedback[] = [
                'reviewer_name' => $fb['reviewer_name'] ?? 'Monitor',
                'reviewer_position' => $fb['reviewer_position'] ?? null,
                'functional_division_id' => $fb['functional_division_id'] ?? '',
                'status' => $fb['status'] ?? '',
                'progress_percentage_snapshot' => round((float) ($fb['progress_percentage_snapshot'] ?? 0), 2),
                'feedback' => $fb['feedback'] ?? '',
                'created_at' => $fb['updated_at'] ?: ($fb['created_at'] ?? null),
            ];
        }

        $snapshotProjects[] = [
            'id' => $projId,
            'agenda_id' => (int) $proj['agenda_id'],
            'agenda_name' => $proj['agenda_name'] ?? 'Agenda',
            'title' => $proj['title'] ?? '',
            'start_year' => $proj['start_year'] ?? null,
            'end_year' => $proj['end_year'] ?? null,
            'progress_percentage' => round((float) ($proj['progress_percentage'] ?? 0), 2),
            'created_at' => $proj['created_at'] ?? null,
            'objectives' => $snapObjectives,
            'progress_logs' => $snapLogs,
            'progress_feedback' => $snapFeedback,
        ];
    }

    return [
        'backed_up_at' => date('Y-m-d H:i:s'),
        'submission' => [
            'id' => (int) $submission['id'],
            'call_id' => (int) $submission['call_id'],
            'call_title' => $submission['call_title'] ?? '',
            'call_start_year' => $submission['call_start_year'] ?? null,
            'call_end_year' => $submission['call_end_year'] ?? null,
            'call_requires_documents' => (bool) ($submission['call_requires_documents'] ?? true),
            'school_id' => $submission['school_id'] ?? '',
            'school_name' => $submission['school_name'] ?? '',
            'status' => $submission['status'] ?? 'Approved',
            'submitted_by_name' => $submission['submitted_by_name'] ?? 'School Head',
            'submitted_at' => $submission['submitted_at'] ?? null,
            'recommended_by_name' => $submission['recommended_by_name'] ?? null,
            'recommended_at' => $submission['recommended_at'] ?? null,
            'recommendation_remarks' => $submission['recommendation_remarks'] ?? null,
            'approved_by_name' => $submission['approved_by_name'] ?? null,
            'approved_at' => $submission['approved_at'] ?? null,
            'approval_remarks' => $submission['approval_remarks'] ?? null,
            'average_progress' => submissionAverageProgress((int) $submissionId),
        ],
        'attachments' => $snapshotAttachments,
        'projects' => $snapshotProjects,
    ];
}

function createApprovedSubmissionBackup($submissionId, $recalibrationRequestId, $backedUpBy)
{
    $submission = callSubmission((int) $submissionId);
    if (!$submission) {
        return false;
    }

    $revRow = find(
        "SELECT COALESCE(MAX(`revision_no`), 0) AS `max_rev`
         FROM `submission_backups`
         WHERE `submission_id` = ?",
        [$submissionId]
    );
    $nextRev = ((int) ($revRow['max_rev'] ?? 0)) + 1;
    $label = $nextRev === 1
        ? 'Original Approved Submission (Rev. 1)'
        : 'Approved Submission Backup (Rev. ' . $nextRev . ')';

    $snapshot = buildApprovedSubmissionSnapshot((int) $submissionId);
    $snapshotJson = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($snapshotJson === false) {
        return false;
    }

    $backupId = insert('submission_backups', [
        'submission_id' => $submissionId,
        'recalibration_request_id' => $recalibrationRequestId ?: null,
        'revision_no' => $nextRev,
        'label' => $label,
        'approved_by' => $submission['approved_by'] ?? null,
        'approved_at' => $submission['approved_at'] ?? null,
        'approval_remarks' => $submission['approval_remarks'] ?? null,
        'recommended_by' => $submission['recommended_by'] ?? null,
        'recommended_at' => $submission['recommended_at'] ?? null,
        'recommendation_remarks' => $submission['recommendation_remarks'] ?? null,
        'backed_up_by' => $backedUpBy,
        'snapshot_json' => $snapshotJson,
    ]);

    if (!$backupId) {
        return false;
    }

    return [
        'id' => (int) $backupId,
        'revision_no' => $nextRev,
        'label' => $label,
    ];
}

function approveRecalibrationWithBackup($requestId, $asdsId, $reviewRemarks = '')
{
    $req = recalibrationRequestById($requestId);
    if (!$req || ($req['status'] ?? '') !== 'Pending' || ($req['submission_status'] ?? '') !== 'Approved') {
        return false;
    }

    $submissionId = (int) $req['submission_id'];

    // Atomically claim the Pending request first to prevent concurrent duplicate backups
    $claimed = query(
        "UPDATE `submission_recalibration_requests`
         SET `status` = 'Approved',
             `reviewed_by` = ?,
             `reviewed_at` = CURRENT_TIMESTAMP,
             `review_remarks` = ?,
             `updated_at` = CURRENT_TIMESTAMP
         WHERE `id` = ? AND `status` = 'Pending'",
        [$asdsId, $reviewRemarks !== '' ? $reviewRemarks : null, $requestId]
    );

    if ($claimed === false || (int) $claimed === 0) {
        return false;
    }

    $backup = createApprovedSubmissionBackup($submissionId, (int) $requestId, $asdsId);
    if (!$backup) {
        return false;
    }

    $linked = query(
        "UPDATE `submission_recalibration_requests`
         SET `backup_id` = ?
         WHERE `id` = ?",
        [$backup['id'], $requestId]
    );

    if ($linked === false) {
        return false;
    }

    $unlocked = query(
        "UPDATE `call_submissions`
         SET `status` = 'Draft',
             `submitted_at` = NULL,
             `recommended_by` = NULL,
             `recommended_at` = NULL,
             `recommendation_remarks` = NULL,
             `approved_by` = NULL,
             `approved_at` = NULL,
             `approval_remarks` = NULL,
             `is_recalibrating` = 1,
             `recalibration_count` = `recalibration_count` + 1,
             `updated_at` = CURRENT_TIMESTAMP
         WHERE `id` = ? AND `status` = 'Approved'",
        [$submissionId]
    );

    if ($unlocked === false || (int) $unlocked === 0) {
        return false;
    }

    return $backup;
}

function submissionBackups($submissionId): array
{
    $rows = query(
        "SELECT sb.`id`,
                sb.`submission_id`,
                sb.`recalibration_request_id`,
                sb.`revision_no`,
                sb.`label`,
                sb.`approved_by`,
                sb.`approved_at`,
                sb.`approval_remarks`,
                sb.`recommended_by`,
                sb.`recommended_at`,
                sb.`recommendation_remarks`,
                sb.`backed_up_by`,
                sb.`created_at`,
                r.`reason` AS `recalibration_reason`,
                r.`review_remarks` AS `recalibration_review_remarks`,
                CONCAT(
                    app.`last_name`,
                    ', ',
                    app.`first_name`,
                    IF(app.`middle_name` IS NOT NULL AND TRIM(app.`middle_name`) != '', CONCAT(' ', LEFT(app.`middle_name`, 1), '.'), '')
                ) AS `approved_by_name`,
                CONCAT(
                    bak.`last_name`,
                    ', ',
                    bak.`first_name`,
                    IF(bak.`middle_name` IS NOT NULL AND TRIM(bak.`middle_name`) != '', CONCAT(' ', LEFT(bak.`middle_name`, 1), '.'), '')
                ) AS `backed_up_by_name`
         FROM `submission_backups` sb
         LEFT JOIN `submission_recalibration_requests` r ON sb.`recalibration_request_id` = r.`id`
         LEFT JOIN `employees` app ON sb.`approved_by` = app.`id`
         LEFT JOIN `employees` bak ON sb.`backed_up_by` = bak.`id`
         WHERE sb.`submission_id` = ?
         ORDER BY sb.`revision_no` DESC",
        [$submissionId]
    );

    return is_array($rows) ? $rows : [];
}

function submissionBackup($backupId)
{
    if (empty($backupId)) {
        return false;
    }

    return find(
        "SELECT sb.*,
                cs.`call_id`,
                cs.`school_id`,
                sc.`name` AS `school_name`,
                cfs.`title` AS `call_title`,
                r.`reason` AS `recalibration_reason`,
                r.`review_remarks` AS `recalibration_review_remarks`,
                CONCAT(
                    app.`last_name`,
                    ', ',
                    app.`first_name`,
                    IF(app.`middle_name` IS NOT NULL AND TRIM(app.`middle_name`) != '', CONCAT(' ', LEFT(app.`middle_name`, 1), '.'), '')
                ) AS `approved_by_name`,
                CONCAT(
                    rec.`last_name`,
                    ', ',
                    rec.`first_name`,
                    IF(rec.`middle_name` IS NOT NULL AND TRIM(rec.`middle_name`) != '', CONCAT(' ', LEFT(rec.`middle_name`, 1), '.'), '')
                ) AS `recommended_by_name`,
                CONCAT(
                    bak.`last_name`,
                    ', ',
                    bak.`first_name`,
                    IF(bak.`middle_name` IS NOT NULL AND TRIM(bak.`middle_name`) != '', CONCAT(' ', LEFT(bak.`middle_name`, 1), '.'), '')
                ) AS `backed_up_by_name`
         FROM `submission_backups` sb
         INNER JOIN `call_submissions` cs ON sb.`submission_id` = cs.`id`
         INNER JOIN `call_for_submissions` cfs ON cs.`call_id` = cfs.`id`
         LEFT JOIN `schools` sc ON cs.`school_id` = sc.`id`
         LEFT JOIN `submission_recalibration_requests` r ON sb.`recalibration_request_id` = r.`id`
         LEFT JOIN `employees` app ON sb.`approved_by` = app.`id`
         LEFT JOIN `employees` rec ON sb.`recommended_by` = rec.`id`
         LEFT JOIN `employees` bak ON sb.`backed_up_by` = bak.`id`
         WHERE sb.`id` = ?
         LIMIT 1",
        [$backupId]
    );
}

function countSubmissionBackups($submissionId): int
{
    $row = find(
        "SELECT COUNT(*) AS `count` FROM `submission_backups` WHERE `submission_id` = ?",
        [$submissionId]
    );
    return (int) ($row['count'] ?? 0);
}

function isAttachmentFileReferencedInBackups($submissionId, $fileName): bool
{
    if (empty($fileName)) {
        return false;
    }

    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $fileName);
    $row = find(
        "SELECT `id` FROM `submission_backups`
         WHERE `submission_id` = ? AND `snapshot_json` LIKE ?
         LIMIT 1",
        [$submissionId, '%' . $escaped . '%']
    );

    return (bool) $row;
}

function backupAttachmentFilesForCall($callId): array
{
    $rows = query(
        "SELECT sb.`snapshot_json`
         FROM `submission_backups` sb
         INNER JOIN `call_submissions` cs ON sb.`submission_id` = cs.`id`
         WHERE cs.`call_id` = ?",
        [(int) $callId]
    );

    $files = [];
    if (is_array($rows)) {
        foreach ($rows as $row) {
            $snap = json_decode($row['snapshot_json'] ?? '', true);
            if (!is_array($snap) || empty($snap['attachments'])) {
                continue;
            }
            foreach ($snap['attachments'] as $att) {
                if (!empty($att['file_name'])) {
                    $files[] = $att['file_name'];
                }
            }
        }
    }

    return array_values(array_unique($files));
}