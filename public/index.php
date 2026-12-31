<?php
// ============================================================
// Home page: list of upcoming excursions, with filters.
// ============================================================

// 1. Load helpers
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/queries.php';

// 2. Read filters from the URL (example: index.php?q=atlas)
$difficulties = ['facile', 'intermediaire', 'difficile'];
$search = trim($_GET['q'] ?? '');
$difficulty = $_GET['difficulty'] ?? '';
$destinationId = $_GET['destination_id'] ?? '';

// Ignore invalid filter values.
if (!in_array($difficulty, $difficulties)) {
    $difficulty = '';
}
if (!isValidId($destinationId)) {
    $destinationId = '';
}

// 3. Load data
$excursions = getPublicExcursions($search, $difficulty, $destinationId);
$destinations = getDestinations();

// 4. Render the page
$pageTitle = 'Excursions';
require __DIR__ . '/../includes/header.php';
?>
<section class="hero">
    <h1>Available Excursions</h1>
    <p>Browse outings, filter by destination or difficulty, and open details to book.</p>
</section>

<!-- With GET, filters appear directly in the URL -->
<form class="filters-bar" method="GET" action="index.php">
    <input type="search" name="q" placeholder="Search by title" value="<?= escapeHtml($search) ?>">
    <select name="destination_id">
        <option value="">All destinations</option>
        <?php foreach ($destinations as $destination): ?>
            <option value="<?= escapeHtml($destination['id']) ?>" <?php if ($destinationId == $destination['id']): ?>selected<?php endif; ?>>
                <?= escapeHtml($destination['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <select name="difficulty">
        <option value="">All difficulties</option>
        <?php foreach ($difficulties as $option): ?>
            <option value="<?= $option ?>" <?php if ($difficulty === $option): ?>selected<?php endif; ?>>
                <?= difficultyLabel($option) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
</form>

<?php if (empty($excursions)): ?>
    <p class="empty">No excursions match your search.</p>
<?php else: ?>
    <div class="card-grid">
        <?php foreach ($excursions as $excursion): ?>
            <article class="card">
                <img class="card-image" src="<?= escapeHtml($excursion['image_path']) ?>" alt="<?= escapeHtml($excursion['title']) ?>">
                <div class="card-body">
                    <p class="badge"><?= escapeHtml(difficultyLabel($excursion['difficulty'])) ?></p>
                    <h2><a href="excursion.php?id=<?= escapeHtml($excursion['id']) ?>"><?= escapeHtml($excursion['title']) ?></a></h2>
                    <p><?= escapeHtml($excursion['destinations']) ?></p>
                    <ul class="meta">
                        <li>Organizer: <?= escapeHtml($excursion['organizer_name']) ?></li>
                        <li>Departure: <?= escapeHtml(formatDateTime($excursion['starts_at'])) ?></li>
                        <li>Price: <?= escapeHtml(formatPrice($excursion['price'])) ?></li>
                        <li>Registered: <?= escapeHtml($excursion['registered']) ?> / <?= escapeHtml($excursion['capacity']) ?></li>
                    </ul>
                    <a class="btn btn-small" href="excursion.php?id=<?= escapeHtml($excursion['id']) ?>">View details</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
