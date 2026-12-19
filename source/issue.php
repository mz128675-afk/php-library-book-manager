<?php
// ============================================================
// issue.php — lend an available book to someone
//
// Only accepts POST requests from the Issue modal. The book
// must currently be available (checked again here, so two
// people cannot issue the same book), the borrower name and
// a due date of today or later are required. A failed save
// re-opens the Issue modal with the errors shown.
// ============================================================
require __DIR__ . '/includes/config.php';

// Only the form may call this page — not a direct visit.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// CSRF check: the form must carry this session's token.
if (!checkCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Your session expired. Please try again.');
    redirect('index.php');
}

// The id must be a real number — anything else is rejected.
$id = $_POST['id'] ?? '';
if (!ctype_digit((string) $id)) {
    setFlash('danger', 'Book not found.');
    redirect('index.php');
}
$id = (int) $id;

// Validate who is taking the book and when it is due back.
[$errors, $clean] = validateIssue($_POST);

if (count($errors) > 0) {
    setFormState('issue', $errors, $_POST, $id);
    redirect('index.php');
}

try {
    // Only an available book can be issued — the WHERE clause
    // makes the check and the update one atomic step.
    $stmt = getDb()->prepare(
        "UPDATE books SET status = 'issued', issued_to = ?, due_date = ?
          WHERE id = ? AND status = 'available'"
    );
    $stmt->execute([$clean['issued_to'], $clean['due_date'], $id]);
    if ($stmt->rowCount() === 0) {
        setFlash('danger', 'This book is not available to issue.');
    } else {
        setFlash('success', 'Book issued to ' . $clean['issued_to']
            . ' — due back ' . date('d M Y', strtotime($clean['due_date'])) . '.');
    }
} catch (PDOException $e) {
    dbError($e); // logs the real error, shows a generic message
}

redirect('index.php');
