<?php
// ============================================================
// Destinations list (admin), with deletion.
// ============================================================

// 1. Load helpers and verify access
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/queries.php';

requireAdmin();

// 2. Delete a destination when the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';

    if (!isValidId($id)) {
        setFlash('error', 'Destination not found.');
        redirect('destinations.php');
    }

    if (destinationIsLinked((int) $id)) {
        setFlash('error', 'Cannot delete a destination that is still linked to an excursion.');
        redirect('destinations.php');
    }

    $deleted = delete('destinations', ['id' => (int) $id]);
    if ($deleted) {
        setFlash('success', 'Destination deleted.');
    } else {
        setFlash('error', 'Could not delete destination.');
    }
    redirect('destinations.php');
}

// 3. Load data and render the page
$destinations = getDestinations();
$pageTitle = 'Destinations';
require __DIR__ . '/../../includes/header.php';
?>
<section class="hero heading-row">
    <div>
        <h1>Manage Destinations</h1>
        <p>Add, edit, or delete destinations in the catalog.</p>
    </div>
    <a class="btn" href="destination-form.php">Add a destination</a>
</section>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Country</th>
                <th>Description</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($destinations as $destination): ?>
                <tr>
                    <td><?= escapeHtml($destination['id']) ?></td>
                    <td><?= escapeHtml($destination['name']) ?></td>
                    <td><?= escapeHtml($destination['country']) ?></td>
                    <td><?= escapeHtml($destination['description']) ?></td>
                    <td class="actions">
                        <a class="btn btn-small" href="destination-form.php?id=<?= escapeHtml($destination['id']) ?>">Edit</a>
                        <form method="POST" onsubmit="return confirm('Delete this destination?');">
                            <input type="hidden" name="id" value="<?= escapeHtml($destination['id']) ?>">
                            <button class="btn btn-small btn-danger" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
