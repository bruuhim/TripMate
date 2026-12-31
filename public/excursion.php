<?php
// ============================================================
// Excursion details and booking form.
// ============================================================

// 1. Load helpers
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/queries.php';

// 2. Load the excursion requested in the URL
$id = $_GET['id'] ?? '';
if (!isValidId($id)) {
    setFlash('error', 'Excursion not found.');
    redirect('index.php');
}

$excursion = getExcursionDetails((int) $id);
if (!$excursion) {
    setFlash('error', 'Excursion not found.');
    redirect('index.php');
}

// 3. Prepare data for display
$seatsLeft = $excursion['capacity'] - $excursion['registered'];
$hasStarted = strtotime($excursion['starts_at']) <= time();
$errors = getFormErrors();

$user = currentUser();
$alreadyBooked = null;
$isOrganizer = false;

if ($user) {
    $alreadyBooked = getActiveReservation($user['id'], $excursion['id']);
    $isOrganizer = $user['id'] == $excursion['organizer_id'];
}

// 4. Render the page
$pageTitle = $excursion['title'];
require __DIR__ . '/../includes/header.php';
?>
<article class="detail">
    <img class="detail-image" src="<?= escapeHtml($excursion['image_path']) ?>" alt="<?= escapeHtml($excursion['title']) ?>">
    <p class="badge"><?= escapeHtml(difficultyLabel($excursion['difficulty'])) ?></p>
    <h1><?= escapeHtml($excursion['title']) ?></h1>
    <p><?= escapeHtml($excursion['description']) ?></p>
    <ul class="meta">
        <li>Organizer: <?= escapeHtml($excursion['organizer_name']) ?></li>
        <li>Destinations: <?= escapeHtml($excursion['destinations']) ?></li>
        <li>Departure: <?= escapeHtml(formatDateTime($excursion['starts_at'])) ?></li>
        <li>Meeting point: <?= escapeHtml($excursion['meeting_point']) ?></li>
        <li>Price: <?= escapeHtml(formatPrice($excursion['price'])) ?></li>
        <li>Registered participants: <?= escapeHtml($excursion['registered']) ?></li>
        <li>Seats remaining: <?= escapeHtml($seatsLeft) ?> / <?= escapeHtml($excursion['capacity']) ?></li>
    </ul>

    <!-- Only one of these blocks renders, depending on the visitor's state -->
    <?php if (!$user): ?>
        <p><a class="btn" href="../auth/login.php">Sign in to book</a></p>
    <?php elseif ($isOrganizer): ?>
        <p class="alert">You organize this excursion, so you cannot book it.</p>
        <a class="btn" href="../pages/member/excursion-form.php?id=<?= escapeHtml($excursion['id']) ?>">Edit my excursion</a>
    <?php elseif ($alreadyBooked): ?>
        <p class="alert alert-success">You already have an active reservation (<?= escapeHtml(statusLabel($alreadyBooked['status'])) ?>).</p>
        <a class="btn" href="../pages/member/reservations.php">View my reservations</a>
    <?php elseif ($seatsLeft <= 0): ?>
        <p class="alert alert-error">This excursion is full.</p>
    <?php elseif ($hasStarted): ?>
        <p class="alert">This excursion has already started.</p>
    <?php else: ?>
        <form class="stack-form" method="POST" action="../pages/member/reserve.php">
            <input type="hidden" name="excursion_id" value="<?= escapeHtml($excursion['id']) ?>">
            <label for="participants">Number of participants</label>
            <input type="number" id="participants" name="participants" min="1" max="<?= escapeHtml($seatsLeft) ?>" value="<?= escapeHtml(formValue('participants', '1')) ?>">
            <?php if (!empty($errors['participants'])): ?>
                <span class="field-error"><?= escapeHtml($errors['participants']) ?></span>
            <?php endif; ?>
            <button class="btn" type="submit">Book now</button>
        </form>
    <?php endif; ?>
</article>
<?php require __DIR__ . '/../includes/footer.php'; ?>
