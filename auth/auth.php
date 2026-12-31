<?php
// ============================================================
// Handles login and registration form submissions.
// The clicked submit button name determines which action to run.
// ============================================================

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/auth.php';
require_once __DIR__ . '/../includes/validation.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('login.php');
}

// ---------------- Login ----------------
if (isset($_POST['login_submit'])) {
    $data = [
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
    ];

    // 1. Validate input
    $errors = validateLoginData($data);
    if (!empty($errors)) {
        saveFormValues($data);
        saveFormErrors($errors);
        redirect('login.php');
    }

    // 2. Find account and verify password against its hash
    $user = getUserByEmail($data['email']);
    if (!$user || !password_verify($data['password'], $user['password_hash'])) {
        saveFormValues($data);
        setFlash('error', 'Incorrect email or password.');
        redirect('login.php');
    }

    // 3. Sign in the user
    loginUser($user);
    setFlash('success', 'Signed in successfully.');
    redirect('/public/index.php');
}

// ---------------- Registration ----------------
if (isset($_POST['register_submit'])) {
    $data = [
        'display_name' => trim($_POST['display_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirmation' => $_POST['confirmation'] ?? '',
    ];

    // 1. Validate input
    $errors = validateRegisterData($data);
    if (empty($errors['email']) && emailExists($data['email'])) {
        $errors['email'] = 'This email address is already in use.';
    }

    if (!empty($errors)) {
        saveFormValues($data);
        saveFormErrors($errors);
        redirect('register.php');
    }

    // 2. Create the account
    registerUser($data['display_name'], $data['email'], $data['password']);

    setFlash('success', 'Account created. You can now sign in.');
    redirect('login.php');
}

redirect('login.php');
