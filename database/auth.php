<?php
// ============================================================
// database/auth.php: queries on the users table.
// ============================================================

require_once __DIR__ . '/crud.php';

// Creates a member account and returns its id.
function registerUser($displayName, $email, $password)
{
    return create('users', [
        'display_name' => $displayName,
        'email' => $email,
        // Store a hash, never the plaintext password.
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'role' => 'member',
    ]);
}

// Finds a user by email, ignoring letter case.
function getUserByEmail($email)
{
    return queryOne('SELECT * FROM users WHERE lower(email) = lower(?)', [$email]);
}

// Finds a user by id, without returning the password hash.
function getUserById($id)
{
    return queryOne(
        'SELECT id, display_name, email, role, registered_at FROM users WHERE id = ?',
        [$id]
    );
}

// Returns true if another account already uses this email.
// $ignoredId is used on the profile page so the user's own account is excluded.
function emailExists($email, $ignoredId = 0)
{
    $user = queryOne(
        'SELECT id FROM users WHERE lower(email) = lower(?) AND id <> ?',
        [$email, $ignoredId]
    );

    return $user !== null;
}
