<?php
// ============================================================
// return.php — mark an issued book as returned
//
// Only accepts POST requests (from the Return button on
// index.php). The book becomes available again and the
// borrower + due date are cleared. Returning a book that
// is already available is reported, not silently ignored.
// ============================================================
require __DIR__ . '/includes/config.php';

// Only a form may call this page — not a direct visit.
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

try {
    // Read the title first so the flash message can name it.
    $stmt = getDb()->prepare('SELECT title, status FROM books WHERE id = ?');
    $stmt->execute([$id]);
    $book = $stmt->fetch();
    if (!$book) {
        setFlash('danger', 'Book not found.');
        redirect('index.php');
    }
    if ($book['status'] !== 'issued') {
        setFlash('danger', '"' . $book['title'] . '" is already available — nothing to return.');
        redirect('index.php');
    }
    $stmt = getDb()->prepare(
        "UPDATE books SET status = 'available', issued_to = NULL, due_date = NULL
          WHERE id = ? AND status = 'issued'"
    );
    $stmt->execute([$id]);
    setFlash('success', 'Book returned successfully: ' . $book['title']);
} catch (PDOException $e) {
    dbError($e); // logs the real error, shows a generic message
}

redirect('index.php');
