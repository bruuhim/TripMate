<?php
// ============================================================
// Excursion form: handles BOTH create and edit.
// excursion-form.php       => create
// excursion-form.php?id=3  => edit excursion 3
// ============================================================

// 1. Load helpers and verify access
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/queries.php';
require_once __DIR__ . '/../../includes/validation.php';

requireLogin();
$user = currentUser();

// 2. Prepare default form values (empty when creating)
$destinations = getDestinations();
$errors = [];
$excursionId = 0;
$isEdit = false;
$originalDate = '';
$pageTitle = 'Create an Excursion';
$buttonLabel = 'Publish';

$form = [
    'image_path' => '',
    'title' => '',
    'description' => '',
    'starts_at' => '',
    'meeting_point' => '',
    'capacity' => '',
    'price' => '0',
    'difficulty' => '',
    'destination_ids' => [],
];

// 3. When editing, populate the form with the existing excursion
if (isset($_GET['id'])) {
    if (!isValidId($_GET['id'])) {
        setFlash('error', 'Excursion not found.');
        redirect('index.php');
    }

    $excursionId = (int) $_GET['id'];
    $excursion = findById('excursions', $excursionId);

    if (!$excursion || $excursion['organizer_id'] != $user['id']) {
        setFlash('error', 'You can only edit your own excursions.');
        redirect('index.php');
    }

    $isEdit = true;
    $pageTitle = 'Edit Excursion';
    $buttonLabel = 'Save';

    // The datetime-local input expects the format 2027-01-02T07:30
    $originalDate = date('Y-m-d\TH:i', strtotime($excursion['starts_at']));

    $form = $excursion;
    $form['starts_at'] = $originalDate;
    $form['destination_ids'] = getExcursionDestinationIds($excursionId);
}

// 4. Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 4a. Read submitted values
    $form['title'] = trim($_POST['title'] ?? '');
    $form['description'] = trim($_POST['description'] ?? '');
    $form['starts_at'] = trim($_POST['starts_at'] ?? '');
    $form['meeting_point'] = trim($_POST['meeting_point'] ?? '');
    $form['capacity'] = trim($_POST['capacity'] ?? '');
    $form['price'] = trim($_POST['price'] ?? '');
    $form['difficulty'] = $_POST['difficulty'] ?? '';
    $form['destination_ids'] = [];

    // Keep only destinations that actually exist.
    $checkedIds = $_POST['destination_ids'] ?? [];
    if (is_array($checkedIds)) {
        foreach ($destinations as $destination) {
            if (in_array($destination['id'], $checkedIds)) {
                $form['destination_ids'][] = (int) $destination['id'];
            }
        }
    }

    // 4b. Validate input
    $dateChanged = $form['starts_at'] !== $originalDate;
    $errors = validateExcursionData($form, $dateChanged);

    if ($isEdit && empty($errors['capacity'])) {
        $details = getExcursionDetails($excursionId);
        if ($form['capacity'] < $details['registered']) {
            $errors['capacity'] = 'Capacity cannot be lower than the number of already registered participants.';
        }
    }

    $image = $_FILES['image'] ?? [];
    $hasNewImage = hasUploadedFile($image);

    if ($hasNewImage) {
        $imageError = validateImage($image);
        if ($imageError !== '') {
            $errors['image'] = $imageError;
        }
    } elseif (!$isEdit) {
        $errors['image'] = 'Add an image for this excursion.';
    }

    // 4c. Save only if there are no errors
    if (empty($errors)) {
        $imagePath = $form['image_path'];
        if ($hasNewImage) {
            $imagePath = saveExcursionImage($image);
        }

        if ($imagePath === '') {
            $errors['image'] = 'The image could not be saved.';
        } else {
            // Only columns belonging to the excursions table.
            $excursionData = [
                'title' => $form['title'],
                'description' => $form['description'],
                'starts_at' => date('Y-m-d H:i:s', strtotime($form['starts_at'])),
                'meeting_point' => $form['meeting_point'],
                'capacity' => (int) $form['capacity'],
                'price' => round($form['price'], 2),
                'difficulty' => $form['difficulty'],
                'image_path' => $imagePath,
            ];

            if (saveExcursion($excursionId, $user['id'], $excursionData, $form['destination_ids'])) {
                if ($isEdit) {
                    setFlash('success', 'Excursion updated.');
                } else {
                    setFlash('success', 'Excursion created.');
                }
                redirect('index.php');
            }

            setFlash('error', 'Could not save the excursion. Please check the date and destinations.');
        }
    }
    // If there are errors, the form below re-renders with $form.
}

// 5. Render the page
$difficulties = ['facile', 'intermediaire', 'difficile'];
require __DIR__ . '/../../includes/header.php';
?>
<section class="hero">
    <h1><?= escapeHtml($pageTitle) ?></h1>
</section>

<!-- enctype="multipart/form-data" is required for file uploads -->
<form class="stack-form panel" method="POST" enctype="multipart/form-data">
    <label for="image">Excursion image</label>
    <?php if ($isEdit): ?>
        <img class="form-preview" src="<?= escapeHtml($form['image_path']) ?>" alt="Current excursion image">
    <?php endif; ?>
    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
    <?php if (!empty($errors['image'])): ?>
        <span class="field-error"><?= escapeHtml($errors['image']) ?></span>
    <?php endif; ?>

    <label for="title">Title</label>
    <input type="text" id="title" name="title" value="<?= escapeHtml($form['title']) ?>">
    <?php if (!empty($errors['title'])): ?>
        <span class="field-error"><?= escapeHtml($errors['title']) ?></span>
    <?php endif; ?>

    <label for="description">Description</label>
    <textarea id="description" name="description" rows="5"><?= escapeHtml($form['description']) ?></textarea>
    <?php if (!empty($errors['description'])): ?>
        <span class="field-error"><?= escapeHtml($errors['description']) ?></span>
    <?php endif; ?>

    <label for="starts_at">Departure date and time</label>
    <input type="datetime-local" id="starts_at" name="starts_at" value="<?= escapeHtml($form['starts_at']) ?>">
    <?php if (!empty($errors['starts_at'])): ?>
        <span class="field-error"><?= escapeHtml($errors['starts_at']) ?></span>
    <?php endif; ?>

    <label for="meeting_point">Meeting point</label>
    <input type="text" id="meeting_point" name="meeting_point" value="<?= escapeHtml($form['meeting_point']) ?>">
    <?php if (!empty($errors['meeting_point'])): ?>
        <span class="field-error"><?= escapeHtml($errors['meeting_point']) ?></span>
    <?php endif; ?>

    <label for="capacity">Capacity (seats)</label>
    <input type="number" id="capacity" name="capacity" min="1" value="<?= escapeHtml($form['capacity']) ?>">
    <?php if (!empty($errors['capacity'])): ?>
        <span class="field-error"><?= escapeHtml($errors['capacity']) ?></span>
    <?php endif; ?>

    <label for="price">Price per participant</label>
    <input type="number" id="price" name="price" min="0" step="0.01" value="<?= escapeHtml($form['price']) ?>">
    <?php if (!empty($errors['price'])): ?>
        <span class="field-error"><?= escapeHtml($errors['price']) ?></span>
    <?php endif; ?>

    <label for="difficulty">Difficulty</label>
    <select id="difficulty" name="difficulty">
        <option value="">Choose</option>
        <?php foreach ($difficulties as $difficulty): ?>
            <option value="<?= $difficulty ?>" <?php if ($form['difficulty'] === $difficulty): ?>selected<?php endif; ?>>
                <?= difficultyLabel($difficulty) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <?php if (!empty($errors['difficulty'])): ?>
        <span class="field-error"><?= escapeHtml($errors['difficulty']) ?></span>
    <?php endif; ?>

    <fieldset>
        <legend>Destinations</legend>
        <?php foreach ($destinations as $destination): ?>
            <label class="checkbox">
                <!-- [] lets PHP receive multiple checked boxes as an array -->
                <input type="checkbox" name="destination_ids[]" value="<?= escapeHtml($destination['id']) ?>"
                    <?php if (in_array($destination['id'], $form['destination_ids'])): ?>checked<?php endif; ?>>
                <?= escapeHtml($destination['name']) ?> (<?= escapeHtml($destination['country']) ?>)
            </label>
        <?php endforeach; ?>
        <?php if (!empty($errors['destination_ids'])): ?>
            <span class="field-error"><?= escapeHtml($errors['destination_ids']) ?></span>
        <?php endif; ?>
    </fieldset>

    <button class="btn" type="submit"><?= escapeHtml($buttonLabel) ?></button>
</form>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
