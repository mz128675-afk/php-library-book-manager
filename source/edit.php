<?php
// ============================================================
// edit.php — save changes to an existing book
//
// Only accepts POST requests from the Edit Book form.
// Same validation as add.php, except the book's own ISBN
// does not count as a duplicate. A failed save re-opens
// the form with the errors and the typed values kept.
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

// Validate everything (the book's own ISBN is not a duplicate).
[$errors, $clean] = validateBook($_POST, $id);

if (count($errors) > 0) {
    setFormState('edit', $errors, $_POST, $id);
    redirect('index.php');
}

try {
    $stmt = getDb()->prepare(
        'UPDATE books
            SET title = ?, author = ?, isbn = ?, category = ?,
                published_year = ?, status = ?, issued_to = ?, due_date = ?
          WHERE id = ?'
    );
    $stmt->execute([
        $clean['title'],
        $clean['author'],
        $clean['isbn'],
        $clean['category'],
        $clean['published_year'],
        $clean['status'],
        $clean['issued_to'],
        $clean['due_date'],
        $id,
    ]);
    if ($stmt->rowCount() === 0) {
        // Either the book is gone, or nothing actually changed.
        // Check which one it is so the message stays honest.
        $check = getDb()->prepare('SELECT id FROM books WHERE id = ?');
        $check->execute([$id]);
        if ($check->fetch()) {
            setFlash('success', 'No changes were made to: ' . $clean['title']);
        } else {
            setFlash('danger', 'Book not found.');
        }
    } else {
        setFlash('success', 'Book updated successfully: ' . $clean['title']);
    }
} catch (PDOException $e) {
    dbError($e); // logs the real error, shows a generic message
}

redirect('index.php');
