<?php
// ============================================================
// List of the member's reservations, with a cancel button.
// ============================================================

// 1. Load helpers and verify access
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/queries.php';

requireLogin();
$user = currentUser();

// 2. Cancel a reservation when the form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reservationId = $_POST['reservation_id'] ?? '';

    if (!isValidId($reservationId)) {
        setFlash('error', 'Reservation not found.');
        redirect('reservations.php');
    }

    $reservation = findById('reservations', (int) $reservationId);
    if (!$reservation || $reservation['user_id'] != $user['id']) {
        setFlash('error', 'You can only cancel your own reservations.');
        redirect('reservations.php');
    }

    if ($reservation['status'] === 'annulee') {
        setFlash('error', 'This reservation is already cancelled.');
        redirect('reservations.php');
    }

    // Keep the row and update only its status.
    update('reservations', ['status' => 'annulee'], [
        'id' => (int) $reservationId,
        'user_id' => $user['id'],
    ]);

    setFlash('success', 'Reservation cancelled.');
    redirect('reservations.php');
}

// 3. Load data and render the page
$reservations = getMemberReservations($user['id']);
$pageTitle = 'My Reservations';
require __DIR__ . '/../../includes/header.php';
?>
<section class="hero">
    <h1>My Reservations</h1>
    <p>Check the status of each reservation and cancel any that are still active.</p>
</section>

<?php if (empty($reservations)): ?>
    <p class="empty">You do not have any reservations yet.</p>
<?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Excursion</th>
                    <th>Departure</th>
                    <th>Participants</th>
                    <th>Status</th>
                    <th>Booked on</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <td>
                            <a href="../../public/excursion.php?id=<?= escapeHtml($reservation['excursion_id']) ?>">
                                <?= escapeHtml($reservation['title']) ?>
                            </a>
                        </td>
                        <td><?= escapeHtml(formatDateTime($reservation['starts_at'])) ?></td>
                        <td><?= escapeHtml($reservation['participants']) ?></td>
                        <td><?= escapeHtml(statusLabel($reservation['status'])) ?></td>
                        <td><?= escapeHtml(formatDateTime($reservation['reserved_at'])) ?></td>
                        <td>
                            <?php if ($reservation['status'] !== 'annulee'): ?>
                                <form method="POST" onsubmit="return confirm('Cancel this reservation?');">
                                    <input type="hidden" name="reservation_id" value="<?= escapeHtml($reservation['id']) ?>">
                                    <button class="btn btn-small btn-danger" type="submit">Cancel</button>
                                </form>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
