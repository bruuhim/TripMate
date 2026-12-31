<?php
// ============================================================
// List of excursions organized by the signed-in member.
// ============================================================

// 1. Load helpers and verify access
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/queries.php';

requireLogin();
$user = currentUser();

// 2. Load data
$excursions = getMemberExcursions($user['id']);

// 3. Render the page
$pageTitle = 'My Excursions';
require __DIR__ . '/../../includes/header.php';
?>
<section class="hero heading-row">
    <div>
        <h1>My Excursions</h1>
        <p>Create, edit, or delete only the outings you organize.</p>
    </div>
    <a class="btn" href="excursion-form.php">Create an excursion</a>
</section>

<?php if (empty($excursions)): ?>
    <p class="empty">You are not organizing any excursions yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Title</th>
                    <th>Departure</th>
                    <th>Destinations</th>
                    <th>Registered</th>
                    <th>Capacity</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($excursions as $excursion): ?>
                    <tr>
                        <td>
                            <img class="table-image" src="<?= escapeHtml($excursion['image_path']) ?>" alt="<?= escapeHtml($excursion['title']) ?>">
                        </td>
                        <td>
                            <a href="../../public/excursion.php?id=<?= escapeHtml($excursion['id']) ?>">
                                <?= escapeHtml($excursion['title']) ?>
                            </a>
                        </td>
                        <td><?= escapeHtml(formatDateTime($excursion['starts_at'])) ?></td>
                        <td><?= escapeHtml($excursion['destinations']) ?></td>
                        <td><?= escapeHtml($excursion['registered']) ?></td>
                        <td><?= escapeHtml($excursion['capacity']) ?></td>
                        <td class="actions">
                            <a class="btn btn-small" href="excursion-form.php?id=<?= escapeHtml($excursion['id']) ?>">Edit</a>
                            <form method="POST" action="excursion-delete.php" onsubmit="return confirm('Delete this excursion?');">
                                <input type="hidden" name="id" value="<?= escapeHtml($excursion['id']) ?>">
                                <button class="btn btn-small btn-danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
