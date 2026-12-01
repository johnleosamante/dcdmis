<?php
require_once __DIR__ . '/../../../includes/function.php';
require_once(root() . '/includes/database/database.php');
require_once(root() . '/includes/database/account.php');

header('Content-Type: application/json');

if (empty($userId) || !userRole($userId, 'hrtdms')) {
    http_response_code(403);
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized access."
    ]);
    exit;
}

// PHPMailer
require_once __DIR__ . '/../../../assets/vendor/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../../../assets/vendor/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../../../assets/vendor/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// GET DATA
$attendance_id = $_POST['attendance_id'] ?? null;
$email = $_POST['email'] ?? null;
$employeeID = $_POST['employeeID'] ?? null;
$trainingID = $_POST['trainingID'] ?? null;
$repositoryUrl = 'https://depeddipolog.com/hrtdms/repository';

// VALIDATION
if (!$attendance_id || !$email) {
    echo json_encode([
        "status" => "error",
        "message" => "Missing required data"
    ]);
    exit;
}

$emp = find(
    "SELECT first_name, middle_name, last_name FROM employees WHERE id = ? LIMIT 1",
    [(int) $employeeID]
);

if (!$emp) {
    echo json_encode([
        "status" => "error",
        "message" => "Employee not found"
    ]);
    exit;
}

$employeeName = strtoupper(trim(
    $emp['first_name'] . ' ' .
    ($emp['middle_name'] ? substr($emp['middle_name'], 0, 1) . '. ' : '') .
    $emp['last_name']
));

$training = find(
    "SELECT title FROM trainings WHERE id = ? LIMIT 1",
    [$trainingID]
);
$title = $training['title'] ?? 'Training';

$certificate = 'https://depeddipolog.com/print/?&v=' . urlencode(base64_encode("Certificate of Participation")) . '&id=' . urlencode(base64_encode($trainingID)) . '&p=' . urlencode(base64_encode($employeeID));
$appearance = 'https://depeddipolog.com/print/?&v=' . urlencode(base64_encode("Certificate of Appearance")) . '&id=' . urlencode(base64_encode($trainingID)) . '&p=' . urlencode(base64_encode($employeeID));

// SEND EMAIL
$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = SMTP_HOST;
    $mail->SMTPAuth = true;
    $mail->Username = SMTP_USER;
    $mail->Password = SMTP_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = SMTP_PORT;

    $mail->setFrom(SITE_AUTHOR_EMAIL, SITE_AUTHOR);
    $email = PRODUCTION_MODE ? $email : DEVELOPER_EMAIL;
    $mail->addAddress($email);

    $mail->isHTML(false);
    $mail->Subject = $title;

    $mail->Body = <<<EOT
Hello, {$employeeName}

Congratulations you have successfully completed {$title}

Get your certificates by clicking the links below.

Certificate of Appearance: {$appearance}
Certificate of Participation: {$certificate}

If nothing happens when you click the link, copy the links above and paste to your web browser search bar instead.

You can also go to the DepEd Dipolog City Division Training Repository ($repositoryUrl) to view your trainings.

Thank you.

***** THIS IS A SYSTEM GENERATED EMAIL. PLEASE DO NOT REPLY. *****
EOT;

    $mail->send();

    execute("UPDATE training_attendees SET is_mail = 1 WHERE id = ?", [(int) $attendance_id]);

    echo json_encode([
        "status" => "success",
        "message" => "Email sent successfully"
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => "error",
        "message" => $mail->ErrorInfo
    ]);
}