<?php
// Login form. Handled by auth.php.
require_once __DIR__ . '/../includes/helpers.php';
requireGuest();

$errors = getFormErrors();
$error = getFlash('error');
$success = getFlash('success');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In | TripMate</title>
    <link rel="stylesheet" href="../public/css/auth.css">
</head>
<body class="auth-page">
    <section class="auth-left">
        <a href="../public/index.php" class="auth-brand">Trip<span>Mate.</span></a>
        <div class="auth-presentation">
            <span class="auth-tag">LOCAL AGENCY</span>
            <h1>Go further, book simpler.</h1>
            <p>Sign in to publish your excursions, track participants, and manage your reservations.</p>
        </div>
        <div class="auth-left-footer">TRIPMATE — ORGANIZE, EXPLORE, SHARE.</div>
    </section>

    <section class="auth-right">
        <div class="auth-form-container">
            <a href="../public/index.php" class="mobile-brand">Trip<span>Mate.</span></a>
            <div class="form-heading">
                <span class="form-label">MEMBER AREA</span>
                <h2>Welcome back.</h2>
                <p>Sign in to continue.</p>
            </div>

            <?php if ($success): ?><div class="form-message success-message"><?= escapeHtml($success) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="form-message error-message"><?= escapeHtml($error) ?></div><?php endif; ?>

            <form action="auth.php" method="POST" class="auth-form">
                <div class="form-group">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="<?= escapeHtml(formValue('email')) ?>" autocomplete="email">
                    <?php if (!empty($errors['email'])): ?><span class="field-error"><?= escapeHtml($errors['email']) ?></span><?php endif; ?>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password">
                    <?php if (!empty($errors['password'])): ?><span class="field-error"><?= escapeHtml($errors['password']) ?></span><?php endif; ?>
                </div>
                <button type="submit" name="login_submit" class="submit-button">Sign in <span>→</span></button>
            </form>

            <div class="form-footer">
                <p>Don't have an account yet?</p>
                <a href="register.php" class="outline-button">Create an account</a>
            </div>
            <a href="../public/index.php" class="back-link">← Back to excursions</a>
        </div>
    </section>
</body>
</html>
<?php clearFormValues(); ?>
