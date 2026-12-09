<?php
// includes/auth/modal-guard.php
// Centralized authentication and authorization guard for all AJAX-loaded modal endpoints

if (!function_exists('renderModalAuthError')) {
    function renderModalAuthError(int $httpCode, string $title, string $message, bool $showLogin = false): void
    {
        if (!headers_sent()) {
            http_response_code($httpCode);
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }

        $isUnauth = $httpCode === 401;
        $headerClass = $isUnauth ? 'bg-warning text-dark' : 'bg-danger text-white';
        $closeBtnClass = $isUnauth ? 'close text-dark' : 'close text-white';
        $iconClass = $isUnauth ? 'fa-lock text-warning' : 'fa-ban text-danger';
        $loginUrl = function_exists('uri') ? uri() . '/login' : '/login';
        $escTitle = function_exists('e') ? e($title) : htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $escMsg = function_exists('e') ? e($message) : htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
        $escLogin = function_exists('e') ? e($loginUrl) : htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8');

        echo '<div class="modal-dialog modal-md">';
        echo '<div class="modal-content">';
        echo '<div class="modal-header ' . $headerClass . '">';
        echo '<h5 class="modal-title"><i class="fas ' . ($isUnauth ? 'fa-lock' : 'fa-ban') . ' mr-2"></i>' . $escTitle . '</h5>';
        echo '<button id="close-modal-button" type="button" class="' . $closeBtnClass . '" data-dismiss="modal" aria-label="Close">&times;</button>';
        echo '</div>';
        echo '<div class="modal-body text-center py-4">';
        echo '<div class="mb-3" style="font-size:2.5rem;"><i class="fas ' . $iconClass . '"></i></div>';
        echo '<p class="mb-0 text-dark">' . $escMsg . '</p>';
        echo '</div>';
        echo '<div class="modal-footer">';
        if ($showLogin) {
            echo '<a href="' . $escLogin . '" class="btn btn-primary"><i class="fas fa-sign-in-alt mr-1"></i>Log In</a>';
        }
        echo '<button id="cancel-modal-button" type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        exit;
    }
}

if (!function_exists('requireModalAuth')) {
    function requireModalAuth(array $options = []): void
    {
        global $userId, $prefix;

        if (!headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
            header('Pragma: no-cache');
        }

        if (empty($userId)) {
            renderModalAuthError(
                401,
                'Authentication Required',
                'Your session has expired or you are not signed in. Please log in to continue.',
                true
            );
        }

        if (empty($options['allow_change_password']) && !empty($_SESSION["{$prefix}change_password"])) {
            renderModalAuthError(
                403,
                'Password Change Required',
                'Please complete your required password change before accessing this feature.',
                false
            );
        }

        if (!function_exists('find')) {
            require_once(root() . '/includes/database/database.php');
        }

        $activeUser = find(
            "SELECT `id` FROM `employees` WHERE `id` = ? AND `status` = 'Active' LIMIT 1",
            [$userId]
        );

        if (!$activeUser) {
            renderModalAuthError(
                401,
                'Session Revoked',
                'Your account is no longer active. Please contact the system administrator.',
                true
            );
        }
    }
}

if (!function_exists('modalUserHasRole')) {
    function modalUserHasRole(string $role): bool
    {
        global $userId, $portal, $isICT, $isRecordsPortal, $isAdminPortal, $isPersonnel;

        if (empty($userId)) {
            return false;
        }

        if (!function_exists('userRole')) {
            require_once(root() . '/includes/database/account.php');
        }

        switch ($role) {
            case 'dts':
                return !empty($portal);
            case 'dts_admin':
                return !empty($portal) && (!empty($isICT) || !empty($isRecordsPortal) || !empty($isAdminPortal));
            case 'hrmis_personnel':
                return (bool) userRole($userId, 'hrmis') && (!empty($isPersonnel) || !empty($isICT));
            default:
                return (bool) userRole($userId, $role);
        }
    }
}

if (!function_exists('requireModalRoles')) {
    function requireModalRoles(array $roles, string $deniedMessage = 'You do not have permission to access this dialog.'): void
    {
        requireModalAuth();

        foreach ($roles as $role) {
            if (modalUserHasRole((string) $role)) {
                return;
            }
        }

        renderModalAuthError(403, 'Access Denied', $deniedMessage, false);
    }
}

if (!function_exists('requireModalEmployeeAccess')) {
    function requireModalEmployeeAccess($targetEmployeeId, array $allowedRoles = ['hrmis'], string $deniedMessage = 'You do not have permission to access this employee record.'): void
    {
        global $userId;

        requireModalAuth();

        if (!empty($targetEmployeeId) && (string) $targetEmployeeId === (string) $userId) {
            return;
        }

        foreach ($allowedRoles as $role) {
            if (modalUserHasRole((string) $role)) {
                return;
            }
        }

        renderModalAuthError(403, 'Access Denied', $deniedMessage, false);
    }
}
