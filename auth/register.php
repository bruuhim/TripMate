<?php
// Registration form. Handled by auth.php.
require_once __DIR__ . '/../includes/helpers.php';
requireGuest();

$errors = getFormErrors();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | TripMate</title>
    <link rel="stylesheet" href="../public/css/auth.css">
</head>
<body class="auth-page">
    <section class="auth-left">
        <a href="../public/index.php" class="auth-brand">Trip<span>Mate.</span></a>
        <div class="auth-presentation">
            <span class="auth-tag">JOIN TRIPMATE</span>
            <h1>Organize and book excursions.</h1>
            <p>Create a member account to publish your outings and book those organized by others.</p>
        </div>
        <div class="auth-left-footer">TRIPMATE — ORGANIZE, EXPLORE, SHARE.</div>
    </section>

    <section class="auth-right">
        <div class="auth-form-container">
            <a href="../public/index.php" class="mobile-brand">Trip<span>Mate.</span></a>
            <div class="form-heading">
                <span class="form-label">NEW MEMBER</span>
                <h2>Create your account.</h2>
                <p>Just a few details to get started.</p>
            </div>

            <form action="auth.php" method="POST" class="auth-form">
                <div class="form-group">
                    <label for="display_name">Display name</label>
                    <input type="text" id="display_name" name="display_name" value="<?= escapeHtml(formValue('display_name')) ?>" autocomplete="name">
                    <?php if (!empty($errors['display_name'])): ?><span class="field-error"><?= escapeHtml($errors['display_name']) ?></span><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="<?= escapeHtml(formValue('email')) ?>" autocomplete="email">
                    <?php if (!empty($errors['email'])): ?><span class="field-error"><?= escapeHtml($errors['email']) ?></span><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="new-password">
                    <?php if (!empty($errors['password'])): ?><span class="field-error"><?= escapeHtml($errors['password']) ?></span><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="confirmation">Confirm password</label>
                    <input type="password" id="confirmation" name="confirmation" autocomplete="new-password">
                    <?php if (!empty($errors['confirmation'])): ?><span class="field-error"><?= escapeHtml($errors['confirmation']) ?></span><?php endif; ?>
                </div>
                <button type="submit" name="register_submit" class="submit-button">Create my account <span>→</span></button>
            </form>

            <div class="form-footer">
                <p>Already have an account?</p>
                <a href="login.php" class="outline-button">Sign in</a>
            </div>
            <a href="../public/index.php" class="back-link">← Back to excursions</a>
        </div>
    </section>
</body>
</html>
<?php clearFormValues(); ?>
