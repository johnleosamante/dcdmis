<?php
// primedx/sidebar-menu.php
sidebarDivider();

if ($canManageCfs || $isSchoolHead) {
    sidebarHeading('Submissions');

    if ($canManageCfs) {
        sidebarMenuItem(
            customUri('primedx', 'Call for Submissions'),
            'Call for Submissions',
            'fa-inbox',
            isset($url) && (str_contains($url, 'Call for Submission') || str_contains($url, 'School Submission'))
        );
    }

    if ($isSchoolHead) {
        sidebarMenuItem(
            customUri('primedx', 'My Submissions'),
            'My Submissions',
            'fa-paper-plane',
            isset($url) && (str_contains($url, 'My Submissions') || (!$canManageCfs && str_contains($url, 'School Submission')))
        );
    }
}

if ($canReviewOutcomes || $canMonitorProgress) {
    if ($canManageCfs || $isSchoolHead) {
        sidebarDivider();
    }
    sidebarHeading('Monitoring & Evaluation');
    if ($canReviewOutcomes) {
        sidebarMenuItem(
            customUri('primedx', 'Outcome Evaluation'),
            'Outcome Evaluation',
            'fa-clipboard-check',
            isset($url) && str_contains($url, 'Outcome Evaluation')
        );
    }
    if ($canMonitorProgress) {
        sidebarMenuItem(
            customUri('primedx', 'Project Progress Monitoring'),
            'Progress Monitoring',
            'fa-chart-line',
            isset($url) && str_contains($url, 'Progress Monitoring')
        );
    }
}
