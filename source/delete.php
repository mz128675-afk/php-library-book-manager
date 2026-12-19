<?php
// ============================================================
// delete.php — permanently remove a book from the library
//
// Only accepts POST requests (from the delete modal on
// index.php). The CSRF token is checked, the id must be a
// real number, and the user is sent back to index.php
// with a flash message.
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
    $stmt = getDb()->prepare('SELECT title FROM books WHERE id = ?');
    $stmt->execute([$id]);
    $book = $stmt->fetch();
    if (!$book) {
        setFlash('danger', 'Book not found.');
        redirect('index.php');
    }
    $stmt = getDb()->prepare('DELETE FROM books WHERE id = ?');
    $stmt->execute([$id]);
    setFlash('success', 'Book deleted successfully: ' . $book['title']);
} catch (PDOException $e) {
    dbError($e); // logs the real error, shows a generic message
}

redirect('index.php');
