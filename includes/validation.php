<?php
// ============================================================
// validation.php: validates data submitted through forms.
//
// Two kinds of functions:
// - validateEmail, validatePassword, validateImage: return an error
//   message, or '' if everything is valid.
// - validate...Data: return an array ['field' => 'message'].
//   An empty array means the form is valid.
// ============================================================

function validateEmail($email)
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Invalid email address.';
    }
    return '';
}

function validatePassword($password)
{
    if (strlen($password) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    return '';
}

// Returns true for a positive integer greater than 0, such as '12'.
function isPositiveInteger($value)
{
    return ctype_digit((string) $value) && strlen((string) $value) <= 9 && $value > 0;
}

function validateLoginData($data)
{
    $errors = [];

    $emailError = validateEmail($data['email']);
    if ($emailError !== '') {
        $errors['email'] = $emailError;
    }

    if ($data['password'] === '') {
        $errors['password'] = 'Password is required.';
    }

    return $errors;
}

function validateRegisterData($data)
{
    // Reuse email and password validation checks.
    $errors = validateLoginData($data);

    if ($data['display_name'] === '') {
        $errors['display_name'] = 'Display name is required.';
    } elseif (strlen($data['display_name']) > 100) {
        $errors['display_name'] = 'Display name is too long.';
    }

    $passwordError = validatePassword($data['password']);
    if ($passwordError !== '') {
        $errors['password'] = $passwordError;
    }

    if ($data['password'] !== $data['confirmation']) {
        $errors['confirmation'] = 'Passwords do not match.';
    }

    return $errors;
}

function validateProfileData($data)
{
    $errors = [];

    if ($data['display_name'] === '') {
        $errors['display_name'] = 'Display name is required.';
    }

    $emailError = validateEmail($data['email']);
    if ($emailError !== '') {
        $errors['email'] = $emailError;
    }

    // Password is optional: validate it only if a new one is entered.
    if ($data['password'] !== '') {
        $passwordError = validatePassword($data['password']);
        if ($passwordError !== '') {
            $errors['password'] = $passwordError;
        }
        if ($data['password'] !== $data['confirmation']) {
            $errors['confirmation'] = 'Passwords do not match.';
        }
    }

    return $errors;
}

function validateDestinationData($data)
{
    $errors = [];

    if ($data['name'] === '') {
        $errors['name'] = 'Name is required.';
    }
    if ($data['country'] === '') {
        $errors['country'] = 'Country is required.';
    }
    if ($data['description'] === '') {
        $errors['description'] = 'Description is required.';
    }

    return $errors;
}

// $checkFutureDate = false when updating an excursion without changing its date.
function validateExcursionData($data, $checkFutureDate = true)
{
    $errors = [];

    if ($data['title'] === '') {
        $errors['title'] = 'Title is required.';
    }
    if ($data['description'] === '') {
        $errors['description'] = 'Description is required.';
    }
    if ($data['meeting_point'] === '') {
        $errors['meeting_point'] = 'Meeting point is required.';
    }

    // strtotime converts a date string to a timestamp in seconds, or returns false.
    $startTime = strtotime($data['starts_at']);
    if ($startTime === false) {
        $errors['starts_at'] = 'Departure date and time are required.';
    } elseif ($checkFutureDate && $startTime <= time()) {
        $errors['starts_at'] = 'The excursion date must be in the future.';
    }

    if (!isPositiveInteger($data['capacity'])) {
        $errors['capacity'] = 'Capacity must be a positive whole number.';
    }

    if (!is_numeric($data['price']) || $data['price'] < 0) {
        $errors['price'] = 'Price cannot be negative.';
    }

    $difficulties = ['facile', 'intermediaire', 'difficile'];
    if (!in_array($data['difficulty'], $difficulties)) {
        $errors['difficulty'] = 'Choose a difficulty level.';
    }

    if (empty($data['destination_ids'])) {
        $errors['destination_ids'] = 'Choose at least one destination.';
    }

    return $errors;
}

// $file is an element from $_FILES. Uses imageExtension() from helpers.php.
function validateImage($file)
{
    $maxSize = 2 * 1024 * 1024; // 2 MB in bytes

    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['size'] > $maxSize) {
        return 'Image must not exceed 2 MB.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'The image could not be uploaded.';
    }
    if (imageExtension($file['tmp_name']) === '') {
        return 'Choose a JPG, PNG, or WEBP image.';
    }

    return '';
}

function validateReservationData($data)
{
    $errors = [];

    if (!isPositiveInteger($data['participants'])) {
        $errors['participants'] = 'Number of participants must be a positive whole number.';
    }

    return $errors;
}
