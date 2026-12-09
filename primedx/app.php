<?php
// primedx/app.php
$activeApp = $_SESSION["{$prefix}activeApp"] = 'primedx';
$page = $appTitle = 'PRIME-DX';
$showAlert = false;
$message = '';
$success = false;

if (!isset($userId)) {
    redirect("{$baseUri}/login");
}

if (isset($_SESSION["{$prefix}change_password"])) {
    redirect("{$baseUri}/login/change");
}

$canManageCfs = canManageCallForSubmissions($userId, $stationId, $code);
$canRecommend = canRecommendCallSubmissions($userId, $stationId);
$canApprove = canApproveCallSubmissions($userId, $stationId);
$schoolInfo = schoolByHead($userId, DIVISION_ID);
$isSchoolHead = (bool) $schoolInfo;
$canReviewOutcomes = canReviewProjectOutcomes($userId, $stationId, $code);
$canMonitorProgress = canMonitorProjectProgress($userId, $stationId, $code);

if (!$canManageCfs && !$canRecommend && !$canApprove && !$isSchoolHead && !$canReviewOutcomes && !$canMonitorProgress) {
    redirect("{$baseUri}/" . HOME);
}

// ========== CALL FOR SUBMISSIONS ==========

if (isset($_POST['save-call-for-submission'])) {
    $cfsId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $startYear = (int) sanitize($_POST['start_year'] ?? 0);
    $endYear = (int) sanitize($_POST['end_year'] ?? 0);
    $rawType = isset($_POST['type-verifier']) ? sanitize(decipher($_POST['type-verifier'])) : null;
    $requiresDocuments = ($rawType === '0') ? 0 : 1;
    $dueDate = sanitize($_POST['due_date'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$canManageCfs) {
            throw new Exception('Unauthorized. Only authorized Division office (ADS/ASDS/SDS) personnel can manage calls for submission.');
        }

        if (empty($title)) {
            throw new Exception('Title is required.');
        }

        if (mb_strlen($title) > 255) {
            throw new Exception('Title must not exceed 255 characters.');
        }

        if ($startYear < 2000 || $startYear > 2100 || $endYear < 2001 || $endYear > 2103) {
            throw new Exception('Please enter valid 4-digit start (2000–2100) and end (2001–2103) years.');
        }

        if ($endYear <= $startYear) {
            throw new Exception('End year must be greater than start year (e.g., ' . $startYear . '–' . ($startYear + 1) . ' for 1 school year).');
        }

        if (($endYear - $startYear) > 3) {
            throw new Exception('A call for submission can span at most 3 school years (e.g., ' . $startYear . '–' . ($startYear + 3) . ').');
        }

        if ($description !== null && mb_strlen($description) > 255) {
            throw new Exception('Description must not exceed 255 characters.');
        }

        if (empty($dueDate)) {
            throw new Exception('Due date is required.');
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
            throw new Exception('Invalid due date format.');
        }

        $existing = $cfsId > 0 ? callForSubmission($cfsId) : false;

        if ($existing) {
            $outOfRangeProjects = callProjectsOutsideYearRange($cfsId, $startYear, $endYear);
            if ($outOfRangeProjects > 0) {
                throw new Exception("Cannot narrow the call year span to {$startYear}–{$endYear}: {$outOfRangeProjects} existing school " . ($outOfRangeProjects === 1 ? 'project falls' : 'projects fall') . " outside this range.");
            }
            $persistedRequiresDocs = isset($existing['requires_documents']) ? ((int) $existing['requires_documents'] ? 1 : 0) : 1;
            $result = updateCallForSubmission($cfsId, $title, $description ?? '', $startYear, $endYear, $dueDate, $userId, $persistedRequiresDocs);
            if ($result === false) {
                throw new Exception('We encountered an error updating the call for submission. Please try again later.');
            }
            $success = true;
            $message = 'Call for submission has been updated successfully.';
            createSystemLog($stationId, $userId, 'Updated call for submission', $cfsId, clientIp());
        } else {
            $newId = createCallForSubmission($title, $description ?? '', $startYear, $endYear, $dueDate, $userId, $requiresDocuments);
            if (!$newId) {
                throw new Exception('We encountered an error creating the call for submission. Please try again later.');
            }
            $success = true;
            $message = $requiresDocuments
                ? 'Call for SIP submission has been created successfully.'
                : 'Call for SIIP submission has been created successfully.';
            createSystemLog($stationId, $userId, $requiresDocuments ? 'Created call for SIP submission' : 'Created call for SIIP submission', $newId, clientIp());
        }
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['close-call-for-submission'])) {
    $cfsId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $showAlert = true;
    $success = false;

    try {
        if (!$canManageCfs) {
            throw new Exception('Unauthorized. Only authorized Division office (ADS/ASDS/SDS) personnel can close calls for submission.');
        }

        $cfs = callForSubmission($cfsId);
        if (!$cfs) {
            throw new Exception('Call for submission not found.');
        }

        $result = closeCallForSubmission($cfsId, $userId);
        if ($result === false) {
            throw new Exception('Failed to close call for submission. Please try again later.');
        }

        $success = true;
        $message = 'Call for submission has been closed successfully.';
        createSystemLog($stationId, $userId, 'Closed call for submission', $cfsId, clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['reopen-call-for-submission'])) {
    $cfsId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $showAlert = true;
    $success = false;

    try {
        if (!$canManageCfs) {
            throw new Exception('Unauthorized. Only authorized Division office (ADS/ASDS/SDS) personnel can reopen calls for submission.');
        }

        $cfs = callForSubmission($cfsId);
        if (!$cfs) {
            throw new Exception('Call for submission not found.');
        }

        $result = reopenCallForSubmission($cfsId, $userId);
        if ($result === false) {
            throw new Exception('Failed to reopen call for submission. Please try again later.');
        }

        $success = true;
        $message = 'Call for submission has been reopened successfully.';
        createSystemLog($stationId, $userId, 'Reopened call for submission', $cfsId, clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['delete-call-for-submission'])) {
    $cfsId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $showAlert = true;
    $success = false;

    try {
        if (!$canManageCfs) {
            throw new Exception('Unauthorized. Only authorized Division office (ADS/ASDS/SDS) personnel can delete calls for submission.');
        }

        $cfs = callForSubmission($cfsId);
        if (!$cfs) {
            throw new Exception('Call for submission not found.');
        }

        $filesToDelete = [];
        foreach (backupAttachmentFilesForCall($cfsId) as $bakFile) {
            $filesToDelete[] = root() . '/' . ltrim($bakFile, '/\\');
        }
        $submissions = callSubmissions($cfsId);

        beginTransaction();

        foreach ($submissions as $sub) {
            $subId = (int) $sub['id'];
            $attachments = callSubmissionAttachments($subId);
            foreach ($attachments as $att) {
                if (!empty($att['file_name'])) {
                    $filesToDelete[] = root() . '/' . ltrim($att['file_name'], '/\\');
                }
            }
            deleteAllCallSubmissionAttachments($subId);
            deleteAllCallSubmissionProjects($subId);
            deleteCallSubmission($subId);
        }

        $deleted = deleteCallForSubmission($cfsId);
        if ($deleted === false) {
            throw new Exception('Failed to delete call for submission. Please try again later.');
        }

        commit();

        foreach (array_unique($filesToDelete) as $filePath) {
            if (file_exists($filePath) && is_file($filePath)) {
                unlink($filePath);
            }
        }

        $success = true;
        $message = 'Call for submission and all associated submissions have been deleted successfully.';
        createSystemLog($stationId, $userId, 'Deleted call for submission', $cfsId, clientIp());
    } catch (Exception $e) {
        rollBack();
        $success = false;
        $message = $e->getMessage();
    }
}

// ========== SCHOOL SUBMISSION STATUS (DRAFT / FINALIZE) ==========

if (isset($_POST['submit-call-submission'])) {
    $subId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $showAlert = true;
    $success = false;

    try {
        if (!$schoolInfo) {
            throw new Exception('Unauthorized. Only designated school heads can finalize submissions.');
        }

        $submission = callSubmission($subId);
        if (!$submission) {
            throw new Exception('Submission record not found.');
        }

        if ((string) $submission['school_id'] !== (string) $schoolInfo['id']) {
            throw new Exception('Unauthorized. You can only finalize submissions belonging to your school.');
        }

        if (isSubmissionClosedForEditing($submission['call_is_closed'], $submission['is_recalibrating'] ?? false)) {
            throw new Exception('This call for submission is closed. Submissions can no longer be finalized.');
        }

        if (isSubmissionLockedStatus($submission['status'] ?? 'Draft')) {
            throw new Exception('This submission is already finalized.');
        }

        $attCount = countCallSubmissionAttachments($subId);
        $projCount = countCallSubmissionProjects($subId);
        $callRequiresDocs = (bool) ($submission['call_requires_documents'] ?? true);
        if (!$callRequiresDocs && $projCount === 0) {
            throw new Exception('Please add at least one program or project before finalizing your submission.');
        }
        if ($callRequiresDocs && $attCount === 0 && $projCount === 0) {
            throw new Exception('Please upload at least one document or add at least one project before finalizing your submission.');
        }

        $reviewCheck = submissionFinalizationReviewCheck($subId);
        if (!$reviewCheck['allowed']) {
            throw new Exception(implode(' ', $reviewCheck['blockers']));
        }

        $result = submitCallSubmission($subId);
        if ($result === false || (int) $result === 0) {
            throw new Exception('Unable to finalize submission. It may have already been submitted.');
        }

        $success = true;
        $message = 'Your submission for ' . e($submission['call_title']) . ' has been finalized and routed to the Assistant Schools Division Superintendent for recommendation.';
        createSystemLog($stationId, $userId, 'Finalized call for submission', $subId, clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['revert-call-submission'])) {
    $subId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $reason = sanitize($_POST['reason'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$schoolInfo) {
            throw new Exception('Unauthorized. Only designated school heads can revert submissions to draft.');
        }

        $submission = callSubmission($subId);
        if (!$submission) {
            throw new Exception('Submission record not found.');
        }

        if ((string) $submission['school_id'] !== (string) $schoolInfo['id']) {
            throw new Exception('Unauthorized. You can only modify submissions belonging to your school.');
        }

        if (isSubmissionClosedForEditing($submission['call_is_closed'], $submission['is_recalibrating'] ?? false)) {
            throw new Exception('This call for submission is closed. Submissions can no longer be reverted to draft.');
        }

        $curStatus = $submission['status'] ?? 'Draft';
        if ($curStatus === 'Approved') {
            throw new Exception('This submission has already been approved by the Schools Division Superintendent and can no longer be reverted to draft.');
        }

        if ($curStatus === 'Recommended') {
            throw new Exception('This submission has already been recommended by the Assistant Schools Division Superintendent and can no longer be reverted to draft.');
        }

        if ($curStatus === 'Draft') {
            throw new Exception('This submission is already in Draft status.');
        }

        $result = revertCallSubmissionToDraft($subId);
        if ($result === false || (int) $result === 0) {
            throw new Exception('Unable to revert submission to draft. It may have already been recommended by the Assistant Schools Division Superintendent.');
        }

        $success = true;
        $message = 'Your submission for ' . e($submission['call_title']) . ' has been reverted to Draft. You may now edit files, projects, objectives, and outcomes.';
        $logAction = !empty($reason)
            ? 'Reverted call for submission to draft: ' . mb_substr($reason, 0, 180)
            : 'Reverted call for submission to draft';
        createSystemLog($stationId, $userId, $logAction, $subId, clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['recommend-call-submission'])) {
    $subId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $remarks = sanitize($_POST['remarks'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$canRecommend) {
            throw new Exception('Unauthorized. Only the Assistant Schools Division Superintendent can recommend school submissions.');
        }

        $submission = callSubmission($subId);
        if (!$submission) {
            throw new Exception('Submission record not found.');
        }

        $curStatus = $submission['status'] ?? 'Draft';
        if ($curStatus === 'Draft') {
            throw new Exception('Only finalized (Submitted) school submissions can be recommended.');
        }

        if ($curStatus === 'Approved') {
            throw new Exception('This school submission has already been approved by the Schools Division Superintendent.');
        }

        if ($curStatus === 'Recommended') {
            throw new Exception('This school submission has already been recommended.');
        }

        $result = recommendCallSubmission($subId, $userId, $remarks ?? '');
        if ($result === false || (int) $result === 0) {
            throw new Exception('Unable to record recommendation. The submission status may have changed.');
        }

        $success = true;
        $message = 'Submission for ' . e($submission['school_name']) . ' has been recommended and routed to the Schools Division Superintendent for approval.';
        createSystemLog($stationId, $userId, 'Recommended school submission (ASDS)', $subId, clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['return-call-submission'])) {
    $subId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $remarks = sanitize($_POST['remarks'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$canRecommend) {
            throw new Exception('Unauthorized. Only the Assistant Schools Division Superintendent can return school submissions for revision.');
        }

        $submission = callSubmission($subId);
        if (!$submission) {
            throw new Exception('Submission record not found.');
        }

        $curStatus = $submission['status'] ?? 'Draft';
        if ($curStatus === 'Draft') {
            throw new Exception('This submission is already in Draft status.');
        }

        if ($curStatus === 'Approved') {
            throw new Exception('This submission has already been approved by the Schools Division Superintendent and cannot be returned by the ASDS.');
        }

        if (empty($remarks)) {
            throw new Exception('Please provide remarks explaining the required revisions before returning this submission.');
        }

        $unlockClosed = (bool) ($submission['call_is_closed'] ?? false);
        $result = returnCallSubmissionByAsds($subId, $userId, $remarks, $unlockClosed);
        if ($result === false || (int) $result === 0) {
            throw new Exception('Unable to return submission to draft. Its status may have already changed.');
        }

        $success = true;
        $message = 'Submission for ' . e($submission['school_name']) . ' has been returned to Draft with your remarks.';
        createSystemLog($stationId, $userId, 'Returned school submission to draft (ASDS)', $subId, clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['approve-call-submission'])) {
    $subId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $remarks = sanitize($_POST['remarks'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$canApprove) {
            throw new Exception('Unauthorized. Only the Schools Division Superintendent can approve school submissions.');
        }

        $submission = callSubmission($subId);
        if (!$submission) {
            throw new Exception('Submission record not found.');
        }

        $curStatus = $submission['status'] ?? 'Draft';
        if ($curStatus === 'Approved') {
            throw new Exception('This school submission has already been approved.');
        }

        if ($curStatus !== 'Recommended') {
            throw new Exception('Only submissions recommended by the Assistant Schools Division Superintendent can be approved.');
        }

        $result = approveCallSubmission($subId, $userId, $remarks ?? '');
        if ($result === false || (int) $result === 0) {
            throw new Exception('Unable to approve submission. Its status may have changed.');
        }

        $success = true;
        $message = 'Submission for ' . e($submission['school_name']) . ' has been officially approved.';
        createSystemLog($stationId, $userId, 'Approved school submission (SDS)', $subId, clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['sds-return-call-submission'])) {
    $subId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $remarks = sanitize($_POST['remarks'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$canApprove) {
            throw new Exception('Unauthorized. Only the Schools Division Superintendent can return recommended or approved submissions.');
        }

        $submission = callSubmission($subId);
        if (!$submission) {
            throw new Exception('Submission record not found.');
        }

        $curStatus = $submission['status'] ?? 'Draft';
        if (!in_array($curStatus, ['Recommended', 'Approved'], true)) {
            throw new Exception('Only Recommended or Approved submissions can be returned by the Schools Division Superintendent.');
        }

        if (empty($remarks)) {
            throw new Exception('Please provide remarks explaining the required revisions before returning this submission.');
        }

        $unlockClosed = (bool) ($submission['call_is_closed'] ?? false);
        $backupInfo = null;

        beginTransaction();

        if ($curStatus === 'Approved') {
            $backupInfo = createApprovedSubmissionBackup($subId, null, $userId);
            if (!$backupInfo) {
                throw new Exception('Failed to archive a backup of the approved submission before revoking approval.');
            }
            cancelPendingRecalibrationsForSubmission($subId);
        }

        $result = returnCallSubmissionBySds($subId, $userId, $remarks, $unlockClosed);
        if ($result === false || (int) $result === 0) {
            throw new Exception('Unable to return submission to draft. Its status may have already changed.');
        }

        commit();

        $success = true;
        $message = $backupInfo
            ? 'Approved submission for ' . e($submission['school_name']) . ' has been archived (' . e($backupInfo['label']) . ') and returned to Draft with your remarks.'
            : 'Submission for ' . e($submission['school_name']) . ' has been returned to Draft with your remarks.';
        createSystemLog($stationId, $userId, 'Returned school submission to draft (SDS)', $subId, clientIp());
    } catch (Exception $e) {
        rollBack();
        $success = false;
        $message = $e->getMessage();
    }
}

// ========== DOCUMENT ATTACHMENTS ==========

if (isset($_POST['save-document-file'])) {
    $cfsId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $attachmentTypeId = (int) sanitize($_POST['document-type'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    $showAlert = true;
    $success = false;
    $committedFilePaths = [];

    try {
        if (!$schoolInfo) {
            throw new Exception('Unauthorized. Only designated school heads can upload files.');
        }

        $cfs = callForSubmission($cfsId);
        if (!$cfs) {
            throw new Exception('Call for submission not found.');
        }

        $schoolId = $schoolInfo['id'];
        $existingSubmission = callSubmissionBySchool($cfsId, $schoolId);
        $isRecalibratingSub = $existingSubmission && (bool) ($existingSubmission['is_recalibrating'] ?? false);

        if (isSubmissionClosedForEditing($cfs['is_closed'], $isRecalibratingSub)) {
            throw new Exception('This call for submission is already closed. File uploads are no longer allowed.');
        }

        if (!(bool) ($cfs['requires_documents'] ?? true)) {
            throw new Exception('This call for submission is for programs and projects only and does not require document uploads.');
        }

        if ($existingSubmission && isSubmissionLockedStatus($existingSubmission['status'] ?? 'Draft')) {
            throw new Exception('Your submission is already finalized or recommended and cannot be modified.');
        }

        $attachmentType = submissionAttachmentType($attachmentTypeId);
        if (!$attachmentType) {
            throw new Exception('Please select a valid document type.');
        }

        if ($description !== null && mb_strlen($description) > 255) {
            throw new Exception('Description must not exceed 255 characters.');
        }

        // Enforce single-file upload (`submission_file`)
        $fileEntry = null;
        if (isset($_FILES['submission_file'])) {
            if (is_array($_FILES['submission_file']['name'])) {
                throw new Exception('Only one file can be uploaded at a time.');
            }
            if (($_FILES['submission_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $fileEntry = $_FILES['submission_file'];
            }
        } elseif (isset($_FILES['submission_files']) && is_array($_FILES['submission_files']['name'])) {
            $nonEmpty = [];
            $count = count($_FILES['submission_files']['name']);
            for ($i = 0; $i < $count; $i++) {
                $err = $_FILES['submission_files']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
                if ($err === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $nonEmpty[] = [
                    'name' => $_FILES['submission_files']['name'][$i],
                    'type' => $_FILES['submission_files']['type'][$i] ?? '',
                    'tmp_name' => $_FILES['submission_files']['tmp_name'][$i] ?? '',
                    'error' => $err,
                    'size' => $_FILES['submission_files']['size'][$i] ?? 0,
                ];
            }
            if (count($nonEmpty) > 1) {
                throw new Exception('Only one file can be uploaded at a time.');
            }
            if (count($nonEmpty) === 1) {
                $fileEntry = $nonEmpty[0];
            }
        }

        if (!$fileEntry) {
            throw new Exception('Please select a file to upload.');
        }

        $allowedMimeMap = [
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
        ];

        $relativeDir = "uploads/call_submissions/{$cfsId}/{$schoolId}";
        $fullDir = root() . "/{$relativeDir}";

        $originalName = sanitize(pathinfo($fileEntry['name'] ?? 'file', PATHINFO_FILENAME)) ?? 'file';
        try {
            $staged = stageUploadedFile($fileEntry, $allowedMimeMap, $fullDir, "CFS_{$schoolId}");
        } catch (Exception $fileErr) {
            throw new Exception("File \"{$fileEntry['name']}\": " . $fileErr->getMessage());
        }

        $fileDescription = ($description !== null && $description !== '')
            ? $description
            : mb_substr($originalName, 0, 255);
        $relativePath = "{$relativeDir}/{$staged['secure_name']}";

        beginTransaction();

        if ($existingSubmission) {
            $submissionId = (int) $existingSubmission['id'];
            touchCallSubmission($submissionId);
        } else {
            $submissionId = (int) createCallSubmission($cfsId, $schoolId);
            if (!$submissionId) {
                throw new Exception('Failed to initialize submission record.');
            }
        }

        $attId = createCallSubmissionAttachment(
            $submissionId,
            $attachmentTypeId,
            $fileDescription,
            $relativePath,
            $staged['extension']
        );

        if (!$attId) {
            throw new Exception("Failed to save record for file: {$originalName}.");
        }

        commitStagedFile($staged);
        $committedFilePaths[] = $staged['full_path'];

        commit();

        $success = true;
        $message = 'File has been uploaded successfully for ' . e($cfs['title']) . '.';
        createSystemLog($stationId, $userId, 'Uploaded call for submission file', $submissionId, clientIp());
    } catch (Exception $e) {
        rollBack();
        foreach ($committedFilePaths as $path) {
            if ($path && file_exists($path) && is_file($path)) {
                unlink($path);
            }
        }
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['delete-submission-attachment'])) {
    $attId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $showAlert = true;
    $success = false;

    try {
        if (!$schoolInfo) {
            throw new Exception('Unauthorized. Only designated school heads can delete uploaded files.');
        }

        $att = callSubmissionAttachment($attId);
        if (!$att) {
            throw new Exception('Attachment record not found.');
        }

        if ((string) $att['school_id'] !== (string) $schoolInfo['id']) {
            throw new Exception('Unauthorized. You can only delete files belonging to your school.');
        }

        if (isSubmissionClosedForEditing($att['call_is_closed'], $att['submission_is_recalibrating'] ?? false)) {
            throw new Exception('This call for submission is closed. Attachments can no longer be deleted.');
        }

        if (isSubmissionLockedStatus($att['submission_status'] ?? 'Draft')) {
            throw new Exception('Your submission is already finalized or recommended and attachments cannot be deleted.');
        }

        $submissionId = (int) $att['submission_id'];
        $filePath = !empty($att['file_name']) ? root() . '/' . ltrim($att['file_name'], '/\\') : null;
        $isBackedUpFile = isAttachmentFileReferencedInBackups($submissionId, $att['file_name'] ?? '');

        beginTransaction();

        $deleted = deleteCallSubmissionAttachment($attId);
        if ($deleted === false) {
            throw new Exception('Failed to delete attachment record. Please try again later.');
        }

        if (
            !(bool) ($att['submission_is_recalibrating'] ?? false)
            && countSubmissionBackups($submissionId) === 0
            && countCallSubmissionAttachments($submissionId) === 0
            && countCallSubmissionProjects($submissionId) === 0
        ) {
            deleteCallSubmission($submissionId);
        } else {
            touchCallSubmission($submissionId);
        }

        commit();

        if (!$isBackedUpFile && $filePath && file_exists($filePath) && is_file($filePath)) {
            unlink($filePath);
        }

        $success = true;
        $message = 'Attached file has been deleted successfully.';
        createSystemLog($stationId, $userId, 'Deleted call for submission attachment', $attId, clientIp());
    } catch (Exception $e) {
        rollBack();
        $success = false;
        $message = $e->getMessage();
    }
}

// ========== SUBMISSION PROJECTS (`call_submission_projects`) ==========

if (isset($_POST['save-submission-project'])) {
    $cfsId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $projectId = (int) sanitize(decipher($_POST['data-verifier'] ?? null));
    $agendaId = (int) sanitize($_POST['agenda_id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $startYear = (int) sanitize($_POST['start_year'] ?? 0);
    $endYear = (int) sanitize($_POST['end_year'] ?? 0);
    $showAlert = true;
    $success = false;

    try {
        if (!$schoolInfo) {
            throw new Exception('Unauthorized. Only designated school heads can manage submission projects.');
        }

        $agenda = projectAgenda($agendaId);
        if (!$agenda) {
            throw new Exception('Please select a valid project agenda.');
        }

        if (empty($title)) {
            throw new Exception('Project title is required.');
        }

        if (mb_strlen($title) > 255) {
            throw new Exception('Project title must not exceed 255 characters.');
        }

        if ($startYear < 1901 || $startYear > 2155 || $endYear < 1901 || $endYear > 2155) {
            throw new Exception('Please enter valid 4-digit start and end years.');
        }

        if ($endYear <= $startYear) {
            throw new Exception('End year must be greater than start year (e.g., ' . $startYear . '–' . ($startYear + 1) . ' for 1 school year).');
        }

        if (($endYear - $startYear) > 3) {
            throw new Exception('A project timeline can span at most 3 school years (e.g., ' . $startYear . '–' . ($startYear + 3) . ').');
        }

        $schoolId = $schoolInfo['id'];

        if ($projectId > 0) {
            $existingProject = callSubmissionProject($projectId);
            if (!$existingProject) {
                throw new Exception('Project record not found.');
            }

            if ((string) $existingProject['school_id'] !== (string) $schoolId) {
                throw new Exception('Unauthorized. You can only edit projects belonging to your school.');
            }

            if (isSubmissionClosedForEditing($existingProject['call_is_closed'], $existingProject['submission_is_recalibrating'] ?? false)) {
                throw new Exception('This call for submission is closed. Projects can no longer be modified.');
            }

            if (isSubmissionLockedStatus($existingProject['submission_status'] ?? 'Draft')) {
                throw new Exception('Your submission is already finalized or recommended and projects cannot be edited.');
            }

            $callStart = (int) ($existingProject['call_start_year'] ?? 0);
            $callEnd = (int) ($existingProject['call_end_year'] ?? 0);
            if ($callStart > 0 && $callEnd > 0 && ($startYear < $callStart || $endYear > $callEnd)) {
                throw new Exception("Project years must fall within the call for submission span ({$callStart}–{$callEnd}).");
            }

            $outOfRangeOutcomes = projectOutcomesOutsideYearRange($projectId, $startYear, $endYear);
            if ($outOfRangeOutcomes > 0) {
                throw new Exception("Cannot change project years to {$startYear}–{$endYear}: {$outOfRangeOutcomes} existing " . ($outOfRangeOutcomes === 1 ? 'outcome falls' : 'outcomes fall') . " outside this timeline. Update or remove those outcomes first.");
            }

            beginTransaction();
            $result = updateCallSubmissionProject($projectId, $agendaId, $title, $startYear, $endYear, $userId);
            if ($result === false) {
                throw new Exception('Failed to update project. Please try again later.');
            }
            touchCallSubmission((int) $existingProject['submission_id']);
            commit();

            $success = true;
            $message = 'Project has been updated successfully.';
            createSystemLog($stationId, $userId, 'Updated submission project', $projectId, clientIp());
        } else {
            $cfs = callForSubmission($cfsId);
            if (!$cfs) {
                throw new Exception('Call for submission not found.');
            }

            $existingSubCheck = callSubmissionBySchool($cfsId, $schoolId);
            $isRecalibratingSub = $existingSubCheck && (bool) ($existingSubCheck['is_recalibrating'] ?? false);

            if (isSubmissionClosedForEditing($cfs['is_closed'], $isRecalibratingSub)) {
                throw new Exception('This call for submission is already closed. Projects cannot be added.');
            }

            $callStart = (int) ($cfs['start_year'] ?? 0);
            $callEnd = (int) ($cfs['end_year'] ?? 0);
            if ($callStart > 0 && $callEnd > 0 && ($startYear < $callStart || $endYear > $callEnd)) {
                throw new Exception("Project years must fall within the call for submission span ({$callStart}–{$callEnd}).");
            }

            if ($existingSubCheck && isSubmissionLockedStatus($existingSubCheck['status'] ?? 'Draft')) {
                throw new Exception('Your submission is already finalized or recommended and projects cannot be added.');
            }

            beginTransaction();

            $submission = callSubmissionBySchool($cfsId, $schoolId);
            if ($submission) {
                $submissionId = (int) $submission['id'];
                touchCallSubmission($submissionId);
            } else {
                $submissionId = (int) createCallSubmission($cfsId, $schoolId);
                if (!$submissionId) {
                    throw new Exception('Failed to initialize submission record.');
                }
            }

            $newProjectId = createCallSubmissionProject($submissionId, $agendaId, $title, $startYear, $endYear, $userId);
            if (!$newProjectId) {
                throw new Exception('Failed to save project. Please try again later.');
            }

            commit();

            $success = true;
            $message = 'Project has been added to your submission successfully.';
            createSystemLog($stationId, $userId, 'Added submission project', $newProjectId, clientIp());
        }
    } catch (Exception $e) {
        rollBack();
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['delete-submission-project'])) {
    $projectId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $showAlert = true;
    $success = false;

    try {
        if (!$schoolInfo) {
            throw new Exception('Unauthorized. Only designated school heads can delete submission projects.');
        }

        $project = callSubmissionProject($projectId);
        if (!$project) {
            throw new Exception('Project record not found.');
        }

        if ((string) $project['school_id'] !== (string) $schoolInfo['id']) {
            throw new Exception('Unauthorized. You can only delete projects belonging to your school.');
        }

        if (isSubmissionClosedForEditing($project['call_is_closed'], $project['submission_is_recalibrating'] ?? false)) {
            throw new Exception('This call for submission is closed. Projects can no longer be deleted.');
        }

        if (isSubmissionLockedStatus($project['submission_status'] ?? 'Draft')) {
            throw new Exception('Your submission is already finalized or recommended and projects cannot be deleted.');
        }

        $submissionId = (int) $project['submission_id'];

        beginTransaction();

        $deleted = deleteCallSubmissionProject($projectId);
        if ($deleted === false) {
            throw new Exception('Failed to delete project. Please try again later.');
        }

        if (
            !(bool) ($project['submission_is_recalibrating'] ?? false)
            && countSubmissionBackups($submissionId) === 0
            && countCallSubmissionAttachments($submissionId) === 0
            && countCallSubmissionProjects($submissionId) === 0
        ) {
            deleteCallSubmission($submissionId);
        } else {
            touchCallSubmission($submissionId);
        }

        commit();

        $success = true;
        $message = 'Project and all its objectives and outcomes have been deleted successfully.';
        createSystemLog($stationId, $userId, 'Deleted submission project', $projectId, clientIp());
    } catch (Exception $e) {
        rollBack();
        $success = false;
        $message = $e->getMessage();
    }
}

// ========== PROJECT OBJECTIVES (`project_objectives`) ==========

if (isset($_POST['save-project-objective'])) {
    $projectId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $objectiveId = (int) sanitize(decipher($_POST['data-verifier'] ?? null));
    $description = sanitize($_POST['description'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$schoolInfo) {
            throw new Exception('Unauthorized. Only designated school heads can manage project objectives.');
        }

        if (empty($description)) {
            throw new Exception('Objective description is required.');
        }

        if (mb_strlen($description) > 255) {
            throw new Exception('Objective description must not exceed 255 characters.');
        }

        if ($objectiveId > 0) {
            $existingObj = projectObjective($objectiveId);
            if (!$existingObj) {
                throw new Exception('Project objective record not found.');
            }

            if ((string) $existingObj['school_id'] !== (string) $schoolInfo['id']) {
                throw new Exception('Unauthorized. You can only edit objectives belonging to your school.');
            }

            if (isSubmissionClosedForEditing($existingObj['call_is_closed'], $existingObj['submission_is_recalibrating'] ?? false)) {
                throw new Exception('This call for submission is closed. Objectives can no longer be modified.');
            }

            if (isSubmissionLockedStatus($existingObj['submission_status'] ?? 'Draft')) {
                throw new Exception('Your submission is already finalized or recommended and objectives cannot be edited.');
            }

            $result = updateProjectObjective($objectiveId, $description);
            if ($result === false) {
                throw new Exception('Failed to update project objective. Please try again later.');
            }

            touchCallSubmission((int) $existingObj['submission_id']);
            $success = true;
            $message = 'Project objective has been updated successfully.';
            createSystemLog($stationId, $userId, 'Updated project objective', $objectiveId, clientIp());
        } else {
            $project = callSubmissionProject($projectId);
            if (!$project) {
                throw new Exception('Project record not found.');
            }

            if ((string) $project['school_id'] !== (string) $schoolInfo['id']) {
                throw new Exception('Unauthorized. You can only add objectives to projects belonging to your school.');
            }

            if (isSubmissionClosedForEditing($project['call_is_closed'], $project['submission_is_recalibrating'] ?? false)) {
                throw new Exception('This call for submission is closed. Objectives cannot be added.');
            }

            if (isSubmissionLockedStatus($project['submission_status'] ?? 'Draft')) {
                throw new Exception('Your submission is already finalized or recommended and objectives cannot be added.');
            }

            $newObjId = createProjectObjective($projectId, $description);
            if (!$newObjId) {
                throw new Exception('Failed to save project objective. Please try again later.');
            }

            touchCallSubmission((int) $project['submission_id']);
            $success = true;
            $message = 'Project objective has been added successfully.';
            createSystemLog($stationId, $userId, 'Added project objective', $newObjId, clientIp());
        }
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['delete-project-objective'])) {
    $objectiveId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $showAlert = true;
    $success = false;

    try {
        if (!$schoolInfo) {
            throw new Exception('Unauthorized. Only designated school heads can delete project objectives.');
        }

        $objective = projectObjective($objectiveId);
        if (!$objective) {
            throw new Exception('Project objective record not found.');
        }

        if ((string) $objective['school_id'] !== (string) $schoolInfo['id']) {
            throw new Exception('Unauthorized. You can only delete objectives belonging to your school.');
        }

        if (isSubmissionClosedForEditing($objective['call_is_closed'], $objective['submission_is_recalibrating'] ?? false)) {
            throw new Exception('This call for submission is closed. Objectives can no longer be deleted.');
        }

        if (isSubmissionLockedStatus($objective['submission_status'] ?? 'Draft')) {
            throw new Exception('Your submission is already finalized or recommended and objectives cannot be deleted.');
        }

        beginTransaction();
        $deleted = deleteProjectObjective($objectiveId);
        if ($deleted === false) {
            throw new Exception('Failed to delete project objective. Please try again later.');
        }
        touchCallSubmission((int) $objective['submission_id']);
        commit();

        $success = true;
        $message = 'Project objective and all its associated outcomes have been deleted successfully.';
        createSystemLog($stationId, $userId, 'Deleted project objective', $objectiveId, clientIp());
    } catch (Exception $e) {
        rollBack();
        $success = false;
        $message = $e->getMessage();
    }
}

// ========== PROJECT OUTCOMES (`project_outcomes`) ==========

if (isset($_POST['save-project-outcome'])) {
    $objectiveId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $outcomeId = (int) sanitize(decipher($_POST['data-verifier'] ?? null));
    $phase = sanitize($_POST['phase'] ?? '');
    $targetYear = (int) sanitize($_POST['target_year'] ?? 0);
    $description = sanitize($_POST['description'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$schoolInfo) {
            throw new Exception('Unauthorized. Only designated school heads can manage project outcomes.');
        }

        if (!array_key_exists($phase, outcomePhases())) {
            throw new Exception('Please select a valid outcome horizon phase (Year 1, Year 2, or Year 3).');
        }

        if (empty($description)) {
            throw new Exception('Outcome description is required.');
        }

        if (mb_strlen($description) > 255) {
            throw new Exception('Outcome description must not exceed 255 characters.');
        }

        if ($outcomeId > 0) {
            $existingOutcome = projectOutcome($outcomeId);
            if (!$existingOutcome) {
                throw new Exception('Project outcome record not found.');
            }

            if ((string) $existingOutcome['school_id'] !== (string) $schoolInfo['id']) {
                throw new Exception('Unauthorized. You can only edit outcomes belonging to your school.');
            }

            if (isSubmissionClosedForEditing($existingOutcome['call_is_closed'], $existingOutcome['submission_is_recalibrating'] ?? false)) {
                throw new Exception('This call for submission is closed. Outcomes can no longer be modified.');
            }

            if (isSubmissionLockedStatus($existingOutcome['submission_status'] ?? 'Draft')) {
                throw new Exception('Your submission is already finalized or recommended and outcomes cannot be edited.');
            }

            $projStart = (int) ($existingOutcome['project_start_year'] ?: $existingOutcome['call_start_year'] ?: date('Y'));
            $projEnd = (int) ($existingOutcome['project_end_year'] ?: $existingOutcome['call_end_year'] ?: ($projStart + 1));
            $validPhases = availableOutcomePhases($projStart, $projEnd);
            $validYears = callSpanYears($projStart, $projEnd);
            if (!array_key_exists($phase, $validPhases)) {
                throw new Exception("The selected horizon phase is outside this project's school year span (SY {$projStart}–{$projEnd}).");
            }
            if (!in_array($targetYear, $validYears, true)) {
                throw new Exception("Target school year must be within the project timeline (SY {$projStart}–{$projEnd}).");
            }

            $result = updateProjectOutcome($outcomeId, $phase, $targetYear, $description, $userId);
            if ($result === false) {
                throw new Exception('Failed to update project outcome. Please try again later.');
            }

            touchCallSubmission((int) $existingOutcome['submission_id']);
            $success = true;
            $message = 'Project outcome has been updated successfully.';
            createSystemLog($stationId, $userId, 'Updated project outcome', $outcomeId, clientIp());
        } else {
            $objective = projectObjective($objectiveId);
            if (!$objective) {
                throw new Exception('Project objective record not found.');
            }

            if ((string) $objective['school_id'] !== (string) $schoolInfo['id']) {
                throw new Exception('Unauthorized. You can only add outcomes to objectives belonging to your school.');
            }

            if (isSubmissionClosedForEditing($objective['call_is_closed'], $objective['submission_is_recalibrating'] ?? false)) {
                throw new Exception('This call for submission is closed. Outcomes cannot be added.');
            }

            if (isSubmissionLockedStatus($objective['submission_status'] ?? 'Draft')) {
                throw new Exception('Your submission is already finalized or recommended and outcomes cannot be added.');
            }

            $projStart = (int) ($objective['project_start_year'] ?: $objective['call_start_year'] ?: date('Y'));
            $projEnd = (int) ($objective['project_end_year'] ?: $objective['call_end_year'] ?: ($projStart + 1));
            $validPhases = availableOutcomePhases($projStart, $projEnd);
            $validYears = callSpanYears($projStart, $projEnd);
            if (!array_key_exists($phase, $validPhases)) {
                throw new Exception("The selected horizon phase is outside this project's school year span (SY {$projStart}–{$projEnd}).");
            }
            if (!in_array($targetYear, $validYears, true)) {
                throw new Exception("Target school year must be within the project timeline (SY {$projStart}–{$projEnd}).");
            }

            $newOutcomeId = createProjectOutcome($objectiveId, $phase, $targetYear, $description, $userId);
            if (!$newOutcomeId) {
                throw new Exception('Failed to save project outcome. Please try again later.');
            }

            touchCallSubmission((int) $objective['submission_id']);
            $success = true;
            $message = 'Project outcome has been added successfully.';
            createSystemLog($stationId, $userId, 'Added project outcome', $newOutcomeId, clientIp());
        }
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['delete-project-outcome'])) {
    $outcomeId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $showAlert = true;
    $success = false;

    try {
        if (!$schoolInfo) {
            throw new Exception('Unauthorized. Only designated school heads can delete project outcomes.');
        }

        $outcome = projectOutcome($outcomeId);
        if (!$outcome) {
            throw new Exception('Project outcome record not found.');
        }

        if ((string) $outcome['school_id'] !== (string) $schoolInfo['id']) {
            throw new Exception('Unauthorized. You can only delete outcomes belonging to your school.');
        }

        if (isSubmissionClosedForEditing($outcome['call_is_closed'], $outcome['submission_is_recalibrating'] ?? false)) {
            throw new Exception('This call for submission is closed. Outcomes can no longer be deleted.');
        }

        if (isSubmissionLockedStatus($outcome['submission_status'] ?? 'Draft')) {
            throw new Exception('Your submission is already finalized or recommended and outcomes cannot be deleted.');
        }

        $deleted = deleteProjectOutcome($outcomeId);
        if ($deleted === false) {
            throw new Exception('Failed to delete project outcome. Please try again later.');
        }

        touchCallSubmission((int) $outcome['submission_id']);
        $success = true;
        $message = 'Project outcome has been deleted successfully.';
        createSystemLog($stationId, $userId, 'Deleted project outcome', $outcomeId, clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

// ========== PROJECT OUTCOME REVIEWS (`project_outcome_reviews`) ==========

if (isset($_POST['save-outcome-review'])) {
    $outcomeId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $status = sanitize($_POST['status'] ?? '');
    $remarks = sanitize($_POST['remarks'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$canReviewOutcomes) {
            throw new Exception('Unauthorized. Only CID (EPS/PSDS) and SGOD personnel can evaluate project outcomes.');
        }

        $outcome = projectOutcome($outcomeId);
        if (!$outcome) {
            throw new Exception('Project outcome record not found.');
        }

        if (($outcome['submission_status'] ?? 'Draft') !== 'Draft') {
            throw new Exception('Outcome evaluations are only allowed during the planning stage while the submission is in Draft (not yet submitted) status.');
        }

        $allowedStatuses = ['Approved', 'For Revision', 'Needs Clarification'];
        if (!in_array($status, $allowedStatuses, true)) {
            throw new Exception('Please select a valid evaluation status.');
        }

        if ($status !== 'Approved' && empty($remarks)) {
            throw new Exception('Please provide remarks or recommendations when requesting a revision or clarification.');
        }

        $functionalDivision = reviewerFunctionalDivision($userId, $code);
        $existingReview = projectOutcomeReviewByReviewer($outcomeId, $userId);

        $result = saveProjectOutcomeReview($outcomeId, $userId, $functionalDivision, $status, $remarks ?? '');
        if ($result === false) {
            throw new Exception('Failed to save evaluation. Please try again later.');
        }

        $success = true;
        $message = $existingReview
            ? 'Your evaluation has been updated successfully.'
            : 'Your evaluation has been submitted successfully.';
        createSystemLog($stationId, $userId, ($existingReview ? 'Updated' : 'Submitted') . " project outcome evaluation ({$status})", $outcomeId, clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['delete-outcome-review'])) {
    $reviewId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $showAlert = true;
    $success = false;

    try {
        if (!$canReviewOutcomes) {
            throw new Exception('Unauthorized. Only CID (EPS/PSDS) and SGOD personnel can manage outcome evaluations.');
        }

        $review = projectOutcomeReview($reviewId);
        if (!$review) {
            throw new Exception('Evaluation record not found.');
        }

        if ((string) $review['reviewer_id'] !== (string) $userId) {
            throw new Exception('Unauthorized. You can only delete your own evaluation.');
        }

        if (($review['submission_status'] ?? 'Draft') !== 'Draft') {
            throw new Exception('Outcome evaluations can only be modified or removed while the submission is still in Draft (planning) status.');
        }

        $deleted = deleteProjectOutcomeReview($reviewId);
        if ($deleted === false) {
            throw new Exception('Failed to delete evaluation. Please try again later.');
        }

        $success = true;
        $message = 'Your evaluation has been removed successfully.';
        createSystemLog($stationId, $userId, 'Deleted project outcome evaluation', $review['outcome_id'], clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

// ========== PROJECT IMPLEMENTATION PROGRESS (`project_progress_logs`) ==========

if (isset($_POST['save-project-progress'])) {
    $projectId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $rawProgress = trim((string) ($_POST['progress_percentage'] ?? ''));
    $remarks = sanitize($_POST['remarks'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$schoolInfo) {
            throw new Exception('Unauthorized. Only designated school heads can update project implementation progress.');
        }

        $project = callSubmissionProject($projectId);
        if (!$project) {
            throw new Exception('Project record not found.');
        }

        if ((string) $project['school_id'] !== (string) $schoolInfo['id']) {
            throw new Exception('Unauthorized. You can only update progress for projects belonging to your school.');
        }

        if (($project['submission_status'] ?? 'Draft') !== 'Approved') {
            throw new Exception('Implementation progress can only be logged after the submission has been approved by the Schools Division Superintendent.');
        }

        if ($rawProgress === '' || !is_numeric($rawProgress)) {
            throw new Exception('Please enter a valid completion percentage between 0 and 100.');
        }

        $newPercentage = round((float) $rawProgress, 2);
        if ($newPercentage < 0 || $newPercentage > 100) {
            throw new Exception('Completion percentage must be between 0% and 100%.');
        }

        if (empty($remarks)) {
            throw new Exception('Please provide remarks or accomplishment notes for this progress update.');
        }

        $previousPercentage = round((float) ($project['progress_percentage'] ?? 0), 2);

        beginTransaction();

        $logId = logProjectProgress($projectId, $previousPercentage, $newPercentage, $remarks, $userId);
        if (!$logId) {
            throw new Exception('Failed to save progress update. Please try again later.');
        }

        touchCallSubmission((int) $project['submission_id']);
        commit();

        $success = true;
        $message = 'Implementation progress for ' . e($project['title']) . ' has been updated to ' . formatProgressPercent($newPercentage) . ' and logged to history.';
        createSystemLog(
            $stationId,
            $userId,
            'Updated project progress (' . formatProgressPercent($previousPercentage) . ' -> ' . formatProgressPercent($newPercentage) . ')',
            $projectId,
            clientIp()
        );
    } catch (Exception $e) {
        rollBack();
        $success = false;
        $message = $e->getMessage();
    }
}

// ========== CID / SGOD PROJECT PROGRESS FEEDBACK (`project_progress_feedback`) ==========

if (isset($_POST['save-progress-feedback'])) {
    $projectId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $feedbackId = (int) sanitize(decipher($_POST['feedback_verifier'] ?? null));
    $rawLogId = isset($_POST['progress_log_id']) && $_POST['progress_log_id'] !== '' ? (int) sanitize($_POST['progress_log_id']) : null;
    $status = sanitize($_POST['status'] ?? '');
    $feedbackText = sanitize($_POST['feedback'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$canMonitorProgress) {
            throw new Exception('Unauthorized. Only CID and SGOD personnel can submit project progress monitoring feedback.');
        }

        if (!in_array($status, progressFeedbackStatuses(), true)) {
            throw new Exception('Please select a valid monitoring status.');
        }

        if (empty($feedbackText)) {
            throw new Exception('Please enter your monitoring feedback or technical assistance notes.');
        }

        if ($feedbackId > 0) {
            $existing = projectProgressFeedbackItem($feedbackId);
            if (!$existing) {
                throw new Exception('Feedback record not found.');
            }
            if ((string) $existing['reviewer_id'] !== (string) $userId) {
                throw new Exception('Unauthorized. You can only edit your own progress monitoring feedback.');
            }
            if (($existing['submission_status'] ?? 'Draft') !== 'Approved') {
                throw new Exception('Progress feedback can only be managed on SDS-approved submissions.');
            }
            $projectId = (int) $existing['project_id'];
            $project = callSubmissionProject($projectId);
        } else {
            $project = callSubmissionProject($projectId);
            if (!$project) {
                throw new Exception('Project record not found.');
            }
            if (($project['submission_status'] ?? 'Draft') !== 'Approved') {
                throw new Exception('Monitoring feedback can only be given on projects from SDS-approved submissions.');
            }
        }

        $linkedLogId = null;
        $snapshotPct = round((float) ($project['progress_percentage'] ?? 0), 2);
        if (!empty($rawLogId)) {
            $logRow = find(
                "SELECT `id`, `progress_percentage` FROM `project_progress_logs` WHERE `id` = ? AND `project_id` = ? LIMIT 1",
                [$rawLogId, $projectId]
            );
            if ($logRow) {
                $linkedLogId = (int) $logRow['id'];
                $snapshotPct = round((float) $logRow['progress_percentage'], 2);
            }
        }

        if ($feedbackId > 0) {
            $updated = updateProjectProgressFeedback($feedbackId, $linkedLogId, $snapshotPct, $status, $feedbackText);
            if ($updated === false) {
                throw new Exception('Failed to update monitoring feedback. Please try again later.');
            }
            $success = true;
            $message = 'Progress monitoring feedback has been updated successfully.';
            createSystemLog($stationId, $userId, "Updated project progress feedback ({$status})", $projectId, clientIp());
        } else {
            $functionalDiv = reviewerFunctionalDivision($userId, $code);
            $newId = createProjectProgressFeedback($projectId, $linkedLogId, $snapshotPct, $userId, $functionalDiv, $status, $feedbackText);
            if (!$newId) {
                throw new Exception('Failed to save monitoring feedback. Please try again later.');
            }
            $success = true;
            $message = 'Progress monitoring feedback has been submitted for ' . e($project['title']) . '.';
            createSystemLog($stationId, $userId, "Submitted project progress feedback ({$status})", $projectId, clientIp());
        }
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['delete-progress-feedback'])) {
    $feedbackId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $showAlert = true;
    $success = false;

    try {
        if (!$canMonitorProgress) {
            throw new Exception('Unauthorized. Only CID and SGOD personnel can manage project progress feedback.');
        }

        $existing = projectProgressFeedbackItem($feedbackId);
        if (!$existing) {
            throw new Exception('Feedback record not found.');
        }

        if ((string) $existing['reviewer_id'] !== (string) $userId) {
            throw new Exception('Unauthorized. You can only delete your own progress monitoring feedback.');
        }

        $deleted = deleteProjectProgressFeedback($feedbackId);
        if ($deleted === false) {
            throw new Exception('Failed to delete progress feedback. Please try again later.');
        }

        $success = true;
        $message = 'Progress monitoring feedback has been removed.';
        createSystemLog($stationId, $userId, 'Deleted project progress feedback', (int) $existing['project_id'], clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

// ========== SUBMISSION RECALIBRATION REQUESTS & APPROVED BACKUPS ==========

if (isset($_POST['request-recalibration'])) {
    $subId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $reason = sanitize($_POST['reason'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$schoolInfo) {
            throw new Exception('Unauthorized. Only designated school heads can request submission recalibration.');
        }

        $submission = callSubmission($subId);
        if (!$submission) {
            throw new Exception('Submission record not found.');
        }

        if ((string) $submission['school_id'] !== (string) $schoolInfo['id']) {
            throw new Exception('Unauthorized. You can only request recalibration for your own school submission.');
        }

        if (($submission['status'] ?? 'Draft') !== 'Approved') {
            throw new Exception('Recalibration can only be requested for submissions that have been approved by the Schools Division Superintendent.');
        }

        if (pendingRecalibrationRequest($subId)) {
            throw new Exception('A recalibration request for this submission is already pending ASDS review.');
        }

        if (empty($reason)) {
            throw new Exception('Please provide the justification or reason for requesting recalibration.');
        }

        $reqId = createRecalibrationRequest($subId, $userId, $reason);
        if (!$reqId) {
            throw new Exception('Failed to submit recalibration request. Please try again later.');
        }

        $success = true;
        $message = 'Your recalibration request for ' . e($submission['call_title']) . ' has been sent to the Assistant Schools Division Superintendent for review.';
        createSystemLog($stationId, $userId, 'Requested submission recalibration', $subId, clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['cancel-recalibration'])) {
    $reqId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $showAlert = true;
    $success = false;

    try {
        if (!$schoolInfo) {
            throw new Exception('Unauthorized. Only designated school heads can cancel recalibration requests.');
        }

        $req = recalibrationRequestById($reqId);
        if (!$req) {
            throw new Exception('Recalibration request not found.');
        }

        if ((string) $req['school_id'] !== (string) $schoolInfo['id']) {
            throw new Exception('Unauthorized. You can only cancel recalibration requests belonging to your school.');
        }

        if (($req['status'] ?? '') !== 'Pending') {
            throw new Exception('Only pending recalibration requests can be cancelled.');
        }

        $cancelled = cancelRecalibrationRequest($reqId);
        if ($cancelled === false || (int) $cancelled === 0) {
            throw new Exception('Unable to cancel recalibration request. It may have already been reviewed.');
        }

        $success = true;
        $message = 'Your pending recalibration request has been cancelled.';
        createSystemLog($stationId, $userId, 'Cancelled submission recalibration request', (int) $req['submission_id'], clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['approve-recalibration'])) {
    $reqId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $reviewRemarks = sanitize($_POST['remarks'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$canRecommend) {
            throw new Exception('Unauthorized. Only the Assistant Schools Division Superintendent can approve recalibration requests.');
        }

        $req = recalibrationRequestById($reqId);
        if (!$req) {
            throw new Exception('Recalibration request not found.');
        }

        if (($req['status'] ?? '') !== 'Pending') {
            throw new Exception('This recalibration request has already been processed.');
        }

        if (($req['submission_status'] ?? 'Draft') !== 'Approved') {
            throw new Exception('Recalibration can only be approved while the submission is in Approved status.');
        }

        beginTransaction();

        $backup = approveRecalibrationWithBackup($reqId, $userId, $reviewRemarks);
        if (!$backup) {
            throw new Exception('Failed to back up the approved submission and unlock it for recalibration.');
        }

        commit();

        $success = true;
        $message = 'Approved submission for ' . e($req['school_name']) . ' has been backed up (' . e($backup['label']) . ') and unlocked as Draft for recalibration.';
        createSystemLog(
            $stationId,
            $userId,
            'Approved submission recalibration with backup (Rev. ' . $backup['revision_no'] . ')',
            (int) $req['submission_id'],
            clientIp()
        );
    } catch (Exception $e) {
        rollBack();
        $success = false;
        $message = $e->getMessage();
    }
}

if (isset($_POST['decline-recalibration'])) {
    $reqId = (int) sanitize(decipher($_POST['verifier'] ?? null));
    $reviewRemarks = sanitize($_POST['remarks'] ?? '');
    $showAlert = true;
    $success = false;

    try {
        if (!$canRecommend) {
            throw new Exception('Unauthorized. Only the Assistant Schools Division Superintendent can decline recalibration requests.');
        }

        $req = recalibrationRequestById($reqId);
        if (!$req) {
            throw new Exception('Recalibration request not found.');
        }

        if (($req['status'] ?? '') !== 'Pending') {
            throw new Exception('This recalibration request has already been processed.');
        }

        if (empty($reviewRemarks)) {
            throw new Exception('Please provide remarks explaining why the recalibration request is declined.');
        }

        $declined = declineRecalibrationRequest($reqId, $userId, $reviewRemarks);
        if ($declined === false || (int) $declined === 0) {
            throw new Exception('Unable to decline recalibration request. It may have already been processed.');
        }

        $success = true;
        $message = 'Recalibration request for ' . e($req['school_name']) . ' has been declined.';
        createSystemLog($stationId, $userId, 'Declined submission recalibration request', (int) $req['submission_id'], clientIp());
    } catch (Exception $e) {
        $success = false;
        $message = $e->getMessage();
    }
}
