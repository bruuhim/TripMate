<?php
// ============================================================
// Profile: update account details or delete the account.
// ============================================================

// 1. Load helpers and verify access
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/auth.php';
require_once __DIR__ . '/../../includes/validation.php';

requireLogin();

// 2. Load the account from the database
$user = getUserById(currentUser()['id']);
if (!$user) {
    redirect('/auth/logout.php');
}

$errors = [];
$form = [
    'display_name' => $user['display_name'],
    'email' => $user['email'],
];

// 3. Handle either form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // "Delete my account" button
    if (isset($_POST['delete_account'])) {
        delete('users', ['id' => $user['id']]);
        redirect('/auth/logout.php');
    }

    // "Save" button
    $form = [
        'display_name' => trim($_POST['display_name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'confirmation' => $_POST['confirmation'] ?? '',
    ];

    $errors = validateProfileData($form);
    if (empty($errors['email']) && emailExists($form['email'], $user['id'])) {
        $errors['email'] = 'This email address is already in use.';
    }

    if (empty($errors)) {
        $userData = [
            'display_name' => $form['display_name'],
            'email' => $form['email'],
        ];

        // Only change the password if a new one was entered.
        if ($form['password'] !== '') {
            $userData['password_hash'] = password_hash($form['password'], PASSWORD_DEFAULT);
        }

        update('users', $userData, ['id' => $user['id']]);

        // Also update the session copy.
        $_SESSION['user']['display_name'] = $form['display_name'];
        $_SESSION['user']['email'] = $form['email'];

        setFlash('success', 'Profile updated.');
        redirect('profile.php');
    }
}

// 4. Render the page
$roleLabel = 'member';
if ($user['role'] === 'admin') {
    $roleLabel = 'administrator';
}

$pageTitle = 'My Profile';
require __DIR__ . '/../../includes/header.php';
?>
<section class="hero">
    <h1>My Profile</h1>
    <p>Registered on <?= escapeHtml(formatDateTime($user['registered_at'])) ?> — role: <?= escapeHtml($roleLabel) ?></p>
</section>

<form class="stack-form panel" method="POST">
    <label for="display_name">Display name</label>
    <input type="text" id="display_name" name="display_name" value="<?= escapeHtml($form['display_name']) ?>">
    <?php if (!empty($errors['display_name'])): ?>
        <span class="field-error"><?= escapeHtml($errors['display_name']) ?></span>
    <?php endif; ?>

    <label for="email">Email address</label>
    <input type="email" id="email" name="email" value="<?= escapeHtml($form['email']) ?>">
    <?php if (!empty($errors['email'])): ?>
        <span class="field-error"><?= escapeHtml($errors['email']) ?></span>
    <?php endif; ?>

    <label for="password">New password</label>
    <input type="password" id="password" name="password" placeholder="Leave blank to keep current password">
    <?php if (!empty($errors['password'])): ?>
        <span class="field-error"><?= escapeHtml($errors['password']) ?></span>
    <?php endif; ?>

    <label for="confirmation">Confirm password</label>
    <input type="password" id="confirmation" name="confirmation">
    <?php if (!empty($errors['confirmation'])): ?>
        <span class="field-error"><?= escapeHtml($errors['confirmation']) ?></span>
    <?php endif; ?>

    <button class="btn" type="submit">Save</button>
</form>

<form class="panel" method="POST" onsubmit="return confirm('Permanently delete your account?');">
    <p>Deleting your account also removes your organized excursions and reservations. Destinations remain in the catalog.</p>
    <button class="btn btn-danger" type="submit" name="delete_account" value="1">Delete my account</button>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
