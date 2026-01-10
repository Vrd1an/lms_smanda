<?php
require_once __DIR__ . '/../config/supabase.php';

/**
 * Upload file to Supabase Storage OR fallback to local
 * 
 * @param array $file $_FILES['input_name']
 * @param string $userId User ID for unique filename
 * @return string|false Public URL of uploaded file or false on failure
 */
function uploadToSupabase($file, $userId)
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        return false;
    }

    // Validate file size (max 2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        return false;
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'avatar_' . $userId . '_' . time() . '.' . $extension;
    $targetPath = $userId . '/' . $filename; // Organize by user folder

    // Read file content
    $fileContent = file_get_contents($file['tmp_name']);

    // Supabase API Endpoint
    $url = SUPABASE_URL . '/storage/v1/object/' . SUPABASE_BUCKET . '/' . $filename;

    // Initialize cURL
    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $fileContent);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . SUPABASE_KEY,
        'Content-Type: ' . $file['type'],
        'x-upsert: true' // Overwrite if exists
    ]);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10); // 10 second timeout

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        // Construct Public URL
        return SUPABASE_URL . '/storage/v1/object/public/' . SUPABASE_BUCKET . '/' . $filename;
    } else {
        // FALLBACK TO LOCAL UPLOAD
        return uploadToLocal($file, $userId);
    }
}

/**
 * Fallback: Upload to local server
 */
function uploadToLocal($file, $userId)
{
    // Create uploads directory if not exists
    $uploadDir = __DIR__ . '/../uploads/avatars/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'avatar_' . $userId . '_' . time() . '.' . $extension;
    $targetPath = $uploadDir . $filename;

    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Return relative URL
        return '../uploads/avatars/' . $filename;
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['error'] = "Gagal mengupload file ke server.";
    }
    return false;
}

/**
 * Upload material file to Supabase Storage
 * 
 * @param array $file $_FILES array element
 * @param int $course_id Course ID
 * @param int $meeting_number Meeting number
 * @return string|false Public URL on success, false on failure
 */
function uploadMaterialToSupabase($file, $course_id, $meeting_number)
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['error'] = "Error uploading file.";
        }
        return false;
    }

    // Validate file size (max 10MB for materials)
    $maxSize = 10 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['error'] = "File terlalu besar. Maksimal 10MB.";
        }
        return false;
    }

    // Validate file type
    $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'zip'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['error'] = "Format file tidak didukung.";
        }
        return false;
    }

    $mimeType = mime_content_type($file['tmp_name']);

    try {
        $fileName = 'course_' . $course_id . '/meeting_' . $meeting_number . '/' . uniqid() . '.' . $ext;
        $fileContent = file_get_contents($file['tmp_name']);

        $url = SUPABASE_URL . '/storage/v1/object/' . SUPABASE_BUCKET . '/' . $fileName;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fileContent);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . SUPABASE_KEY,
            'Content-Type: ' . $mimeType,
            'apikey: ' . SUPABASE_KEY
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return SUPABASE_URL . '/storage/v1/object/public/' . SUPABASE_BUCKET . '/' . $fileName;
        } else {
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['error'] = "Upload gagal. HTTP: $httpCode. Error: $curlError";
            }
            return false;
        }
    } catch (Exception $e) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['error'] = "Exception: " . $e->getMessage();
        }
        return false;
    }
}

/**
 * Upload assignment file to Supabase Storage
 */
function uploadAssignmentToSupabase($file, $course_id, $meeting_number)
{
    return uploadMaterialToSupabase($file, $course_id, $meeting_number);
}

/**
 * Upload student submission to Supabase Storage
 */
function uploadSubmissionToSupabase($file, $student_id, $assignment_id)
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['error'] = "Error uploading file.";
        }
        return false;
    }

    $maxSize = 5 * 1024 * 1024; // 5MB
    if ($file['size'] > $maxSize) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['error'] = "File terlalu besar. Maksimal 5MB.";
        }
        return false;
    }

    $allowed = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png', 'zip'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['error'] = "Format file tidak didukung.";
        }
        return false;
    }

    $mimeType = mime_content_type($file['tmp_name']);

    try {
        $fileName = 'submissions/student_' . $student_id . '/assignment_' . $assignment_id . '/' . uniqid() . '.' . $ext;
        $fileContent = file_get_contents($file['tmp_name']);

        $url = SUPABASE_URL . '/storage/v1/object/' . SUPABASE_BUCKET . '/' . $fileName;

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fileContent);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . SUPABASE_KEY,
            'Content-Type: ' . $mimeType,
            'apikey: ' . SUPABASE_KEY
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return SUPABASE_URL . '/storage/v1/object/public/' . SUPABASE_BUCKET . '/' . $fileName;
        } else {
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['error'] = "Upload gagal. HTTP: $httpCode. Error: $curlError";
            }
            return false;
        }
    } catch (Exception $e) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['error'] = "Exception: " . $e->getMessage();
        }
        return false;
    }
}
?>