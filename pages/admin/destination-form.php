<?php
// ============================================================
// Destination form (admin): handles BOTH create and edit.
// ============================================================

// 1. Load helpers and verify access
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/queries.php';
require_once __DIR__ . '/../../includes/validation.php';

requireAdmin();

// 2. Prepare default form values
$errors = [];
$destinationId = 0;
$isEdit = false;
$pageTitle = 'Add a Destination';
$buttonLabel = 'Add';
$form = ['name' => '', 'country' => '', 'description' => ''];

// 3. When editing, populate the form with existing values
if (isset($_GET['id'])) {
    if (!isValidId($_GET['id'])) {
        setFlash('error', 'Destination not found.');
        redirect('destinations.php');
    }

    $destinationId = (int) $_GET['id'];
    $form = findById('destinations', $destinationId);

    if (!$form) {
        setFlash('error', 'Destination not found.');
        redirect('destinations.php');
    }

    $isEdit = true;
    $pageTitle = 'Edit Destination';
    $buttonLabel = 'Save';
}

// 4. Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'name' => trim($_POST['name'] ?? ''),
        'country' => trim($_POST['country'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
    ];

    $errors = validateDestinationData($form);
    if (empty($errors['name']) && destinationNameExists($form['name'], $destinationId)) {
        $errors['name'] = 'A destination with this name already exists.';
    }

    if (empty($errors)) {
        try {
            if ($isEdit) {
                update('destinations', $form, ['id' => $destinationId]);
                setFlash('success', 'Destination updated.');
            } else {
                create('destinations', $form);
                setFlash('success', 'Destination added.');
            }
            redirect('destinations.php');
        } catch (Exception $error) {
            setFlash('error', 'Could not save destination. The name may already be in use.');
        }
    }
}

// 5. Render the page
require __DIR__ . '/../../includes/header.php';
?>
<section class="hero">
    <h1><?= escapeHtml($pageTitle) ?></h1>
</section>

<form class="stack-form panel" method="POST">
    <label for="name">Name</label>
    <input type="text" id="name" name="name" value="<?= escapeHtml($form['name']) ?>">
    <?php if (!empty($errors['name'])): ?>
        <span class="field-error"><?= escapeHtml($errors['name']) ?></span>
    <?php endif; ?>

    <label for="country">Country</label>
    <input type="text" id="country" name="country" value="<?= escapeHtml($form['country']) ?>">
    <?php if (!empty($errors['country'])): ?>
        <span class="field-error"><?= escapeHtml($errors['country']) ?></span>
    <?php endif; ?>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="5"><?= escapeHtml($form['description']) ?></textarea>
    <?php if (!empty($errors['description'])): ?>
        <span class="field-error"><?= escapeHtml($errors['description']) ?></span>
    <?php endif; ?>

    <button class="btn" type="submit"><?= escapeHtml($buttonLabel) ?></button>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
