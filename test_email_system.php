<?php
require_once __DIR__ . '/includes/EmailHelper.php';
require_once __DIR__ . '/config/database.php';

echo "<h1>LMS Email System Test</h1>";
echo "<pre>";

function testFunction($name, $callback)
{
    echo "Testing $name... ";
    try {
        $result = $callback();
        if ($result) {
            echo "[OK] Sent/Logged\n";
        } else {
            echo "[FAIL] Return false (likely SMTP connect fail, which is expected without password)\n";
        }
    } catch (Exception $e) {
        echo "[ERROR] " . $e->getMessage() . "\n";
    }
}

// Dummy Data
$studentEmail = 'test_student@example.com';
$studentName = 'Test Student';
$teacherEmail = 'test_teacher@guru.sd.belajar.id';
$teacherName = 'Test Teacher';
$courseName = 'Matematika Dasar';
$loginLink = 'http://localhost/lms/login.php';
$dummyId = 1;

// 1. New Material
testFunction('New Material', function () use ($studentEmail, $studentName, $courseName, $teacherName, $loginLink, $dummyId) {
    return EmailHelper::sendNewMaterialNotification(
        $studentEmail,
        $studentName,
        $courseName,
        "Aljabar Linear",
        $teacherName,
        $loginLink,
        $dummyId,
        $dummyId
    );
});

/*
// 2. New Assignment
testFunction('New Assignment', function () use ($studentEmail, $studentName, $courseName, $teacherName, $loginLink, $dummyId) {
    return EmailHelper::sendNewAssignmentNotification(
        $studentEmail,
        $studentName,
        $courseName,
        "Tugas Halaman 10",
        $teacherName,
        date('Y-m-d H:i:s', strtotime('+2 days')),
        $loginLink,
        $dummyId,
        $dummyId
    );
});

// 3. Submission
testFunction('Submission', function () use ($teacherEmail, $teacherName, $studentName, $courseName, $loginLink, $dummyId) {
    return EmailHelper::sendSubmissionNotification(
        $teacherEmail,
        $teacherName,
        $studentName,
        $courseName,
        "Tugas Halaman 10",
        date('Y-m-d H:i:s'),
        $loginLink,
        $dummyId,
        $dummyId
    );
});

// 4. Enrollment
testFunction('Enrollment', function () use ($studentEmail, $studentName, $courseName, $teacherName, $loginLink, $dummyId) {
    return EmailHelper::sendEnrollmentNotification(
        $studentEmail,
        $studentName,
        $courseName,
        $teacherName,
        $loginLink,
        $dummyId,
        $dummyId
    );
});

// 5. Deadline Reminder
testFunction('Deadline Reminder', function () use ($studentEmail, $studentName, $courseName, $loginLink, $dummyId) {
    return EmailHelper::sendDeadlineReminderNotification(
        $studentEmail,
        $studentName,
        $courseName,
        "Tugas Halaman 10",
        date('Y-m-d H:i:s', strtotime('+1 day')),
        $loginLink,
        $dummyId,
        $dummyId
    );
});

// 6. OTP
testFunction('OTP', function () use ($studentEmail, $studentName, $dummyId) {
    return EmailHelper::sendOTPEmail(
        $studentEmail,
        $studentName,
        "123456",
        $dummyId
    );
});
*/

echo "\nCheck database table 'email_notifications' for logs.";
echo "</pre>";
