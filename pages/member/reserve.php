<?php
// ============================================================
// Handles the booking form submitted from public/excursion.php.
// ============================================================

// 1. Load helpers and verify access
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../database/queries.php';
require_once __DIR__ . '/../../includes/validation.php';

requireLogin();
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/public/index.php');
}

// 2. Read submitted data
$excursionId = $_POST['excursion_id'] ?? '';
if (!isValidId($excursionId)) {
    setFlash('error', 'Excursion not found.');
    redirect('/public/index.php');
}

$excursionId = (int) $excursionId;
$backUrl = '/public/excursion.php?id=' . $excursionId;
$data = ['participants' => trim($_POST['participants'] ?? '')];

// 3. Validate input
$errors = validateReservationData($data);
if (!empty($errors)) {
    // The form lives on another page, so pass values/errors via session.
    saveFormValues($data);
    saveFormErrors($errors);
    redirect($backUrl);
}

// 4. Attempt to create the reservation
$error = createReservation($user['id'], $excursionId, (int) $data['participants']);
if ($error !== '') {
    saveFormValues($data);
    setFlash('error', $error);
    redirect($backUrl);
}

// 5. Success
setFlash('success', 'Reservation confirmed.');
redirect('reservations.php');
