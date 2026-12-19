<?php
// ============================================================
// add.php — add a NEW book to the library
//
// Only accepts POST requests from the Add Book form.
// Validates every field (see validateBook() in
// includes/config.php). If anything is wrong, the form is
// shown again with the errors highlighted and the typed
// values still in place. If everything is fine, the book
// is inserted and the user is sent back to index.php.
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

// Validate everything. $clean holds the safe values to save.
[$errors, $clean] = validateBook($_POST);

if (count($errors) > 0) {
    setFormState('add', $errors, $_POST);
    redirect('index.php');
}

try {
    $stmt = getDb()->prepare(
        'INSERT INTO books (title, author, isbn, category, published_year, status, issued_to, due_date)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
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
    ]);
    setFlash('success', 'Book added successfully: ' . $clean['title']);
} catch (PDOException $e) {
    dbError($e); // logs the real error, shows a generic message
}

redirect('index.php');
