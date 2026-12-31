<?php
// ============================================================
// helpers.php: small utility functions shared across all pages.
// Complete guide: docs/guide.html
// ============================================================

// The session persists data across page requests.
// Start it once, here.
session_start();

// ------------------------------------------------------------
// Display and navigation
// ------------------------------------------------------------

// Escapes text before rendering it inside HTML.
// Example: escapeHtml('<b>') returns '&lt;b&gt;'
function escapeHtml($text)
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

// Sends the browser to another page and stops the script.
function redirect($url)
{
    header('Location: ' . $url);
    exit();
}

// Returns true if the value is a valid numeric identifier (digits only).
function isValidId($id)
{
    if (!is_string($id)) {
        return false;
    }

    // Maximum 9 digits to stay within PostgreSQL integer bounds.
    return ctype_digit($id) && strlen($id) <= 9;
}

// ------------------------------------------------------------
// Temporary flash messages (shown once)
// ------------------------------------------------------------

// Stores a message for the next page load.
// $type is 'success' or 'error'.
function setFlash($type, $message)
{
    $_SESSION['flash'][$type] = $message;
}

// Reads and removes a flash message. Returns null if none exists.
function getFlash($type)
{
    $message = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $message;
}

// ------------------------------------------------------------
// Form values and errors kept across a redirect
// ------------------------------------------------------------

function saveFormValues($values)
{
    // Never store passwords in the session.
    unset($values['password'], $values['confirmation']);
    $_SESSION['form_values'] = $values;
}

// Returns the previously entered value, or $default if missing.
function formValue($field, $default = '')
{
    return $_SESSION['form_values'][$field] ?? $default;
}

function clearFormValues()
{
    unset($_SESSION['form_values']);
}

function saveFormErrors($errors)
{
    $_SESSION['form_errors'] = $errors;
}

// Reads and clears stored errors. Returns an empty array if none exist.
function getFormErrors()
{
    $errors = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_errors']);
    return $errors;
}

// ------------------------------------------------------------
// Signed-in user
// ------------------------------------------------------------

// Returns the signed-in user, or null for guests.
function currentUser()
{
    return $_SESSION['user'] ?? null;
}

function loginUser($user)
{
    // Regenerating the session ID helps prevent session fixation attacks.
    session_regenerate_id(true);

    // Keep only essential fields, never the password hash.
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'display_name' => $user['display_name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

// Blocks access if nobody is signed in.
function requireLogin()
{
    if (!currentUser()) {
        setFlash('error', 'Sign in to access this page.');
        redirect('/auth/login.php');
    }
}

// Blocks access if the user is not an administrator.
function requireAdmin()
{
    requireLogin();

    $user = currentUser();
    if ($user['role'] !== 'admin') {
        setFlash('error', 'Access restricted to administrators.');
        redirect('/public/index.php');
    }
}

// Redirects users who are already signed in away from guest-only pages.
function requireGuest()
{
    if (currentUser()) {
        redirect('/public/index.php');
    }
}

// ------------------------------------------------------------
// Data formatting
// ------------------------------------------------------------

function difficultyLabel($difficulty)
{
    if ($difficulty === 'facile') {
        return 'Easy';
    }
    if ($difficulty === 'intermediaire') {
        return 'Intermediate';
    }
    if ($difficulty === 'difficile') {
        return 'Hard';
    }
    return $difficulty;
}

function statusLabel($status)
{
    if ($status === 'en_attente') {
        return 'Pending';
    }
    if ($status === 'confirmee') {
        return 'Confirmed';
    }
    if ($status === 'annulee') {
        return 'Cancelled';
    }
    return $status;
}

// Example: formatPrice(180) returns '180.00 MAD'
function formatPrice($price)
{
    if ($price == 0) {
        return 'Free';
    }
    return number_format($price, 2, '.', ',') . ' MAD';
}

// Example: '2027-01-02 07:30:00' becomes '02/01/2027 07:30'
function formatDateTime($date)
{
    return date('d/m/Y H:i', strtotime($date));
}

// ------------------------------------------------------------
// Excursion images
// ------------------------------------------------------------

// Returns true if the user selected a file to upload.
function hasUploadedFile($file)
{
    return isset($file['error']) && $file['error'] !== UPLOAD_ERR_NO_FILE;
}

// Returns the file extension ('jpg', 'png', 'webp') based on the real file content,
// or '' if it is not an accepted image.
function imageExtension($filePath)
{
    $info = getimagesize($filePath);

    if ($info === false) {
        return '';
    }
    if ($info['mime'] === 'image/jpeg') {
        return 'jpg';
    }
    if ($info['mime'] === 'image/png') {
        return 'png';
    }
    if ($info['mime'] === 'image/webp') {
        return 'webp';
    }
    return '';
}

// Saves the image to disk and returns its web path.
// Only this path is stored in the database.
// Returns '' on failure.
function saveExcursionImage($file)
{
    $extension = imageExtension($file['tmp_name']);
    if ($extension === '') {
        return '';
    }

    // A unique filename prevents overwriting another image.
    $fileName = uniqid('excursion-', true) . '.' . $extension;
    $folder = __DIR__ . '/../public/images/excursions/';

    if (!move_uploaded_file($file['tmp_name'], $folder . $fileName)) {
        return '';
    }

    return '/public/images/excursions/' . $fileName;
}
