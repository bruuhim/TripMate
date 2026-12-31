<?php
// ============================================================
// Statistics on destinations and countries.
// ============================================================

// 1. Load helpers
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../database/queries.php';

// 2. Load data
$byDestination = statsDestinationsCount();
$byCountry = statsByCountry();
$popular = statsPopularDestinations();

// 3. Render the page
$pageTitle = 'Statistics';
require __DIR__ . '/../includes/header.php';
?>
<section class="hero">
    <h1>Statistics</h1>
    <p>Destination popularity and average prices by country.</p>
</section>

<section class="panel">
    <h2>Excursions by Destination</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Destination</th><th>Country</th><th>Excursions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($byDestination as $row): ?>
                    <tr>
                        <td><?= escapeHtml($row['name']) ?></td>
                        <td><?= escapeHtml($row['country']) ?></td>
                        <td><?= escapeHtml($row['nb_excursions']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Excursions and Average Price by Country</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Country</th><th>Excursions</th><th>Average Price</th></tr>
            </thead>
            <tbody>
                <?php foreach ($byCountry as $row): ?>
                    <tr>
                        <td><?= escapeHtml($row['country']) ?></td>
                        <td><?= escapeHtml($row['nb_excursions']) ?></td>
                        <td><?= escapeHtml(formatPrice($row['prix_moyen'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel">
    <h2>Destinations Linked to at Least 3 Excursions</h2>
    <?php if (empty($popular)): ?>
        <p class="empty">No destination has reached this threshold yet.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Destination</th><th>Country</th><th>Excursions</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($popular as $row): ?>
                        <tr>
                            <td><?= escapeHtml($row['name']) ?></td>
                            <td><?= escapeHtml($row['country']) ?></td>
                            <td><?= escapeHtml($row['nb_excursions']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
