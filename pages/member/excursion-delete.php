<?php
// ============================================================
// Deletes an excursion. This page renders nothing: it redirects.
// ============================================================

// 1. Load helpers and verify access
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/crud.php';

requireLogin();
$user = currentUser();

// 2. Accept only POST form submissions
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// 3. Validate the identifier
$id = $_POST['id'] ?? '';
if (!isValidId($id)) {
    setFlash('error', 'Excursion not found.');
    redirect('index.php');
}

// 4. Delete only if the excursion belongs to the current user
$deleted = delete('excursions', [
    'id' => (int) $id,
    'organizer_id' => $user['id'],
]);

// 5. Notify the user and return to the list
if ($deleted) {
    setFlash('success', 'Excursion deleted.');
} else {
    setFlash('error', 'Could not delete excursion.');
}

redirect('index.php');
