<?php
// ============================================================
// config.php — database connection + shared helpers
// Plain PHP, no framework. Uses PDO with prepared statements,
// so user input can never break the SQL (SQL-injection safe).
//
// SECURITY NOTES:
// - Database credentials live ONLY here (XAMPP defaults for
//   local use). No other file has credentials.
// - Every form carries a CSRF token (one per session). The
//   add / edit / delete / issue / return scripts reject
//   requests without it.
// - Errors sent to the browser are generic — the real database
//   error is written to the server log only (error_log).
// - All values printed into the HTML go through e(), which
//   escapes them (no stored XSS from a book title or name).
// ============================================================

// --- Database settings (XAMPP defaults) ---
// On XAMPP: host = localhost, database = library_books,
// username = root, password = empty.
define('DB_HOST', 'localhost');
define('DB_NAME', 'library_books');
define('DB_USER', 'root');
define('DB_PASS', '');

// --- The 6 valid categories (used for validation + the form) ---
function validCategories() {
    return ['Programming', 'Web Development', 'Databases', 'Computer Science', 'Fiction', 'Other'];
}

// Category badge colours (CSS classes in assets/css/style.css).
function categoryBadgeClass($category) {
    switch ($category) {
        case 'Programming':      return 'badge-programming';
        case 'Web Development':  return 'badge-web';
        case 'Databases':        return 'badge-databases';
        case 'Computer Science': return 'badge-cs';
        case 'Fiction':          return 'badge-fiction';
        default:                 return 'badge-other';
    }
}

// --- Start the session (flash messages + CSRF token) ---
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- Connect to MySQL with PDO ---
function getDb() {
    static $pdo = null; // connect once, reuse the same connection
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errors throw exceptions
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // rows come back as arrays
        ]);
    }
    return $pdo;
}

// --- Escape a value before printing it into HTML ---
// Example: e($book['title'])
function e($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// --- Redirect to another page and stop ---
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

// --- Flash message: shown once on the next page load ---
// Example: setFlash('success', 'Book added successfully.');
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

// Returns the flash message (if any) and clears it, so it
// shows only once even if the page is refreshed.
function getFlash() {
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// --- CSRF token: one random token per session ---
// Every form sends it as a hidden field; the action scripts
// check it with checkCsrfToken(). A form posted from another
// site will not have the token, so it is rejected.
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function checkCsrfToken($token) {
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// --- Remember a failed form (errors + what was typed) ---
// The action script saves it, then redirects back to index.php,
// which re-opens the same modal with the errors highlighted
// and the typed values still in the fields.
// $mode is 'add', 'edit' or 'issue'.
function setFormState($mode, $errors, $old, $id = null) {
    $_SESSION['form'] = [
        'mode'   => $mode,
        'errors' => $errors, // ['field' => 'message']
        'old'    => $old,    // ['field' => 'typed value']
        'id'     => $id,
    ];
}

// Returns the saved form state (if any) and clears it.
function getFormState() {
    if (empty($_SESSION['form'])) {
        return null;
    }
    $form = $_SESSION['form'];
    unset($_SESSION['form']);
    return $form;
}

// ============================================================
// Book helpers
// ============================================================

// --- Is this issued book past its due date? ---
function isOverdue($book) {
    return $book['status'] === 'issued'
        && !empty($book['due_date'])
        && $book['due_date'] < date('Y-m-d');
}

// --- A real calendar date in YYYY-MM-DD form? ---
// createFromFormat alone would roll 2026-02-31 over to March,
// so the formatted result must match the input exactly.
function isValidDate($value) {
    $date = DateTime::createFromFormat('Y-m-d', (string) $value);
    return $date !== false && $date->format('Y-m-d') === $value;
}

// --- ISBN check: optional, but if given it must look real ---
// Hyphens are ignored. ISBN-10 = 9 digits + a digit or X.
// ISBN-13 = 13 digits. Returns true when the ISBN is usable.
function isValidIsbn($isbn) {
    $compact = strtoupper(str_replace(['-', ' '], '', $isbn));
    if (strlen($compact) === 13) {
        return ctype_digit($compact);
    }
    if (strlen($compact) === 10) {
        return ctype_digit(substr($compact, 0, 9))
            && (ctype_digit($compact[9]) || $compact[9] === 'X');
    }
    return false;
}

// ============================================================
// Validation helpers (used by add.php, edit.php, issue.php)
// ============================================================

// --- Validate all book fields. Returns [errors, clean]. ---
// $excludeId: when editing, the book's own id is excluded
// from the "ISBN already exists" check (so keeping your own
// ISBN is not flagged as a duplicate).
function validateBook($data, $excludeId = null) {
    $errors = [];

    $title    = trim($data['title'] ?? '');
    $author   = trim($data['author'] ?? '');
    $isbn     = trim($data['isbn'] ?? '');
    $category = trim($data['category'] ?? '');
    $yearRaw  = trim((string) ($data['published_year'] ?? ''));
    $status   = trim($data['status'] ?? 'available');
    $issuedTo = trim($data['issued_to'] ?? '');
    $dueDate  = trim($data['due_date'] ?? '');

    if ($title === '') {
        $errors['title'] = 'Title is required.';
    } elseif (mb_strlen($title) < 3) {
        $errors['title'] = 'Title must be at least 3 characters.';
    } elseif (mb_strlen($title) > 150) {
        $errors['title'] = 'Title must be 150 characters or less.';
    }

    if ($author === '') {
        $errors['author'] = 'Author name is required.';
    } elseif (mb_strlen($author) < 3) {
        $errors['author'] = 'Author name must be at least 3 characters.';
    } elseif (mb_strlen($author) > 100) {
        $errors['author'] = 'Author name must be 100 characters or less.';
    }

    // ISBN is optional — but a typed ISBN must be a real one.
    if ($isbn !== '' && !isValidIsbn($isbn)) {
        $errors['isbn'] = 'ISBN must be a valid ISBN-10 or ISBN-13 (digits and hyphens, e.g. 978-0132350884).';
    }

    if ($category === '') {
        $errors['category'] = 'Please select a category.';
    } elseif (!in_array($category, validCategories(), true)) {
        $errors['category'] = 'Invalid category. Choose one of the 6 categories.';
    }

    $maxYear = (int) date('Y') + 1; // next year's books exist
    if ($yearRaw === '') {
        $errors['published_year'] = 'Published year is required.';
    } elseif (!ctype_digit($yearRaw) || (int) $yearRaw < 1900 || (int) $yearRaw > $maxYear) {
        $errors['published_year'] = 'Published year must be a year between 1900 and ' . $maxYear . '.';
    }

    if (!in_array($status, ['available', 'issued'], true)) {
        $errors['status'] = 'Invalid status. Choose Available or Issued.';
        $status = 'available';
    }

    if ($status === 'issued') {
        // An issued book must say WHO has it and WHEN it is due.
        if ($issuedTo === '') {
            $errors['issued_to'] = 'Issued to is required when the book is issued.';
        } elseif (mb_strlen($issuedTo) < 3) {
            $errors['issued_to'] = 'Issued to must be at least 3 characters.';
        } elseif (mb_strlen($issuedTo) > 100) {
            $errors['issued_to'] = 'Issued to must be 100 characters or less.';
        }
        if ($dueDate === '') {
            $errors['due_date'] = 'Due date is required when the book is issued.';
        } elseif (!isValidDate($dueDate)) {
            $errors['due_date'] = 'Due date must be a real date.';
        }
    } else {
        // An available book has no borrower and no due date —
        // clear them so stale values can never linger.
        $issuedTo = null;
        $dueDate  = null;
    }

    // --- "ISBN already exists" check (only if the ISBN is valid) ---
    if ($isbn !== '' && empty($errors['isbn'])) {
        try {
            $db = getDb();
            $sql = 'SELECT id FROM books WHERE isbn = ?';
            $params = [$isbn];
            if ($excludeId !== null) {
                $sql .= ' AND id <> ?';
                $params[] = $excludeId;
            }
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            if ($stmt->fetch()) {
                $errors['isbn'] = 'A book with this ISBN already exists in the library.';
            }
        } catch (PDOException $e) {
            error_log('Library Book Manager validation DB error: ' . $e->getMessage());
            $errors['general'] = 'Something went wrong. Please try again later.';
        }
    }

    // Clean values, ready to save. Empty ISBN is stored as NULL
    // so the UNIQUE column allows many books without an ISBN.
    $clean = [
        'title'          => $title,
        'author'         => $author,
        'isbn'           => $isbn === '' ? null : $isbn,
        'category'       => $category,
        'published_year' => ctype_digit($yearRaw) ? (int) $yearRaw : 0,
        'status'         => $status,
        'issued_to'      => $issuedTo,
        'due_date'       => $dueDate,
    ];

    return [$errors, $clean];
}

// --- Validate an issue request (who + due date). ---
// A book issued today cannot already be overdue, so the due
// date must be today or later. Returns [errors, clean].
function validateIssue($data) {
    $errors = [];
    $issuedTo = trim($data['issued_to'] ?? '');
    $dueDate  = trim($data['due_date'] ?? '');

    if ($issuedTo === '') {
        $errors['issued_to'] = 'Issued to is required — who is taking this book?';
    } elseif (mb_strlen($issuedTo) < 3) {
        $errors['issued_to'] = 'Issued to must be at least 3 characters.';
    } elseif (mb_strlen($issuedTo) > 100) {
        $errors['issued_to'] = 'Issued to must be 100 characters or less.';
    }

    if ($dueDate === '') {
        $errors['due_date'] = 'Due date is required.';
    } elseif (!isValidDate($dueDate)) {
        $errors['due_date'] = 'Due date must be a real date.';
    } elseif ($dueDate < date('Y-m-d')) {
        $errors['due_date'] = 'Due date cannot be in the past.';
    }

    return [$errors, ['issued_to' => $issuedTo, 'due_date' => $dueDate]];
}

// --- Log the real error, show the user something generic ---
function dbError(PDOException $e) {
    error_log('Library Book Manager database error: ' . $e->getMessage());
    setFlash('danger', 'Something went wrong. Please try again later.');
    redirect('index.php');
}
