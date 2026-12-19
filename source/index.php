<?php
// ============================================================
// index.php — Library Book Manager: list, search, filter + stats
//
// This page reads the books from MySQL and prints them as a
// table. Adding, editing, deleting, issuing and returning
// happen through the forms in the modals below (add.php,
// edit.php, delete.php, issue.php, return.php).
//
// Filters come from the address bar (?q=..., ?category=...,
// ?status=issued, ?sort=author) so a search can be bookmarked
// or shared.
// ============================================================
require __DIR__ . '/includes/config.php';

// ---------- Read the filters (GET) ----------
$search   = trim($_GET['q'] ?? '');
$category = trim($_GET['category'] ?? '');
$status   = trim($_GET['status'] ?? '');
$sort     = trim($_GET['sort'] ?? 'title');

// Ignore a category / status / sort that is not a real value.
if ($category !== '' && !in_array($category, validCategories(), true)) {
    $category = '';
}
if (!in_array($status, ['', 'available', 'issued', 'overdue'], true)) {
    $status = '';
}
if (!in_array($sort, ['title', 'author', 'newest'], true)) {
    $sort = 'title';
}

// ---------- Stats (always about ALL books) ----------
try {
    $db = getDb();
    $totalBooks     = (int) $db->query('SELECT COUNT(*) FROM books')->fetchColumn();
    $availableBooks = (int) $db->query(
        "SELECT COUNT(*) FROM books WHERE status = 'available'"
    )->fetchColumn();
    $issuedBooks    = (int) $db->query(
        "SELECT COUNT(*) FROM books WHERE status = 'issued'"
    )->fetchColumn();
    $overdueBooks   = (int) $db->query(
        "SELECT COUNT(*) FROM books WHERE status = 'issued' AND due_date < CURDATE()"
    )->fetchColumn();
    $categoryCount  = (int) $db->query(
        'SELECT COUNT(DISTINCT category) FROM books'
    )->fetchColumn();
} catch (PDOException $e) {
    error_log('Library Book Manager stats DB error: ' . $e->getMessage());
    // The page still loads — the list below shows the same
    // friendly message instead of crashing.
    $totalBooks = $availableBooks = $issuedBooks = $overdueBooks = $categoryCount = 0;
    $dbError = true;
}

// ---------- Book list (with filters) ----------
// LIKE wildcards in the search box are escaped, so typing
// "%" searches for a real "%" instead of matching everything.
$books = [];
if (empty($dbError)) {
    $sql    = 'SELECT id, title, author, isbn, category, published_year,
                      status, issued_to, due_date, created_at
               FROM books WHERE 1 = 1';
    $params = [];

    if ($search !== '') {
        $safe = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
        $sql .= ' AND (title LIKE ? OR author LIKE ? OR isbn LIKE ? OR issued_to LIKE ?)';
        $params[] = '%' . $safe . '%';
        $params[] = '%' . $safe . '%';
        $params[] = '%' . $safe . '%';
        $params[] = '%' . $safe . '%';
    }
    if ($category !== '') {
        $sql .= ' AND category = ?';
        $params[] = $category;
    }
    if ($status === 'available' || $status === 'issued') {
        $sql .= ' AND status = ?';
        $params[] = $status;
    } elseif ($status === 'overdue') {
        $sql .= " AND status = 'issued' AND due_date < CURDATE()";
    }

    // Sort: title A–Z, author A–Z, or newest added first.
    if ($sort === 'author') {
        $sql .= ' ORDER BY author ASC, title ASC';
    } elseif ($sort === 'newest') {
        $sql .= ' ORDER BY created_at DESC, id DESC';
    } else {
        $sql .= ' ORDER BY title ASC';
    }

    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $books = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Library Book Manager list DB error: ' . $e->getMessage());
        $dbError = true;
    }
}

// ---------- Flash message + failed-form state ----------
$flash = getFlash();
$form  = getFormState(); // ['mode' => 'add'|'edit'|'issue', 'errors' => [...], 'old' => [...], 'id' => ...]
$hasFilters = ($search !== '' || $category !== '' || $status !== '' || $sort !== 'title');

// If an issue failed validation, the Issue modal needs the
// book's title again (it was typed into the modal by app.js).
$issueBookTitle = '';
if ($form && $form['mode'] === 'issue' && !empty($form['id']) && empty($dbError)) {
    try {
        $stmt = getDb()->prepare('SELECT title FROM books WHERE id = ?');
        $stmt->execute([(int) $form['id']]);
        $row = $stmt->fetch();
        $issueBookTitle = $row ? $row['title'] : '';
    } catch (PDOException $e) {
        error_log('Library Book Manager issue-title DB error: ' . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Library Book Manager — Add, issue and return books</title>
<meta name="description" content="Library Book Manager: add, edit, delete and search books, issue them to readers and track due dates. Built with HTML, CSS, Bootstrap, PHP and MySQL.">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Merriweather:wght@700;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- ================= Top bar ================= -->
<nav class="navbar navbar-dark">
  <div class="container">
    <a class="navbar-brand" href="index.php">
      <span class="brand-mark">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
      </span>
      Library Book Manager
    </a>
    <span class="navbar-text d-none d-sm-block">PHP &middot; MySQL &middot; Project #29</span>
  </div>
</nav>

<!-- ================= Hero ================= -->
<header class="hero">
  <div class="container d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
    <div>
      <h1 class="hero-title">My Library</h1>
      <p class="hero-sub">Every book on the shelf — who has it, and when it is due back. Stored in a MySQL database.</p>
    </div>
    <button type="button" class="btn btn-light btn-add" data-bs-toggle="modal" data-bs-target="#bookModal" data-mode="add">
      <span class="plus">+</span> Add a Book
    </button>
  </div>
</header>

<main class="container pb-5">

  <!-- Flash message (after an add / edit / delete / issue / return) -->
  <?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show mt-4" role="alert">
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
  <?php endif; ?>

  <!-- ================= Stats ================= -->
  <section class="row g-3 stats-row" aria-label="Overview">
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Total Books</div>
        <div class="stat-value"><?= $totalBooks ?></div>
        <div class="stat-note">in the library</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Available</div>
        <div class="stat-value stat-value-available"><?= $availableBooks ?></div>
        <div class="stat-note">on the shelf, ready to issue</div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Issued</div>
        <div class="stat-value stat-value-issued"><?= $issuedBooks ?></div>
        <div class="stat-note <?= $overdueBooks > 0 ? 'stat-note-overdue' : '' ?>">
          <?= $overdueBooks > 0
              ? $overdueBooks . ' overdue — chase it up!'
              : 'out with readers, none overdue' ?>
        </div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="stat-card">
        <div class="stat-label">Categories</div>
        <div class="stat-value"><?= $categoryCount ?></div>
        <div class="stat-note">of 6 in use</div>
      </div>
    </div>
  </section>

  <!-- ================= Books card ================= -->
  <section class="card records-card">
    <div class="card-body">

      <!-- Search + filters -->
      <form method="get" action="index.php" class="row g-2 align-items-end toolbar">
        <div class="col-12 col-md-4">
          <label for="q" class="form-label">Search</label>
          <input type="search" class="form-control" id="q" name="q" placeholder="Search title, author, ISBN or borrower&hellip;"
                 value="<?= e($search) ?>">
        </div>
        <div class="col-6 col-md-2">
          <label for="category" class="form-label">Category</label>
          <select class="form-select" id="category" name="category">
            <option value="">All categories</option>
            <?php foreach (validCategories() as $c): ?>
              <option value="<?= $c ?>" <?= $category === $c ? 'selected' : '' ?>><?= $c ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <label for="status" class="form-label">Status</label>
          <select class="form-select" id="status" name="status">
            <option value="" <?= $status === '' ? 'selected' : '' ?>>All statuses</option>
            <option value="available" <?= $status === 'available' ? 'selected' : '' ?>>Available</option>
            <option value="issued" <?= $status === 'issued' ? 'selected' : '' ?>>Issued</option>
            <option value="overdue" <?= $status === 'overdue' ? 'selected' : '' ?>>Overdue</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <label for="sort" class="form-label">Sort by</label>
          <select class="form-select" id="sort" name="sort">
            <option value="title" <?= $sort === 'title' ? 'selected' : '' ?>>Title A–Z</option>
            <option value="author" <?= $sort === 'author' ? 'selected' : '' ?>>Author A–Z</option>
            <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
          </select>
        </div>
        <div class="col-6 col-md-2 d-flex align-items-end gap-2">
          <button type="submit" class="btn btn-primary flex-fill">Search</button>
          <?php if ($hasFilters): ?>
            <a href="index.php" class="btn btn-outline-secondary">Clear</a>
          <?php endif; ?>
        </div>
      </form>

      <!-- Books table -->
      <?php if (!empty($dbError)): ?>
        <div class="empty-state">
          <p class="empty-title">Could not connect to the database</p>
          <p class="empty-text">Check that MySQL is running and that <code>database/schema.sql</code> has been imported, then refresh the page.</p>
        </div>
      <?php elseif (count($books) === 0): ?>
        <div class="empty-state">
          <p class="empty-title">No books found</p>
          <?php if ($hasFilters): ?>
            <p class="empty-text">Nothing matches your search. <a href="index.php">Clear the filters</a> to see all books.</p>
          <?php else: ?>
            <p class="empty-text">The library is empty. Click <strong>Add a Book</strong> to put the first one on the shelf.</p>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="table-responsive">
          <table class="table books-table">
            <thead>
              <tr>
                <th scope="col">Book</th>
                <th scope="col">Author</th>
                <th scope="col">Category</th>
                <th scope="col">Year</th>
                <th scope="col">Status</th>
                <th scope="col" class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($books as $book): ?>
                <?php $overdue = isOverdue($book); ?>
                <tr>
                  <td>
                    <span class="book-title"><?= e($book['title']) ?></span>
                    <?php if (!empty($book['isbn'])): ?>
                      <span class="book-isbn d-block">ISBN <?= e($book['isbn']) ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="book-author"><?= e($book['author']) ?></td>
                  <td><span class="badge <?= categoryBadgeClass($book['category']) ?>"><?= e($book['category']) ?></span></td>
                  <td class="book-year"><?= (int) $book['published_year'] ?></td>
                  <td>
                    <?php if ($book['status'] === 'available'): ?>
                      <span class="badge badge-available">Available</span>
                    <?php elseif ($overdue): ?>
                      <span class="badge badge-overdue">Overdue</span>
                      <span class="status-detail status-detail-overdue">
                        <?= e($book['issued_to']) ?> &middot; due <?= date('d M Y', strtotime($book['due_date'])) ?>
                      </span>
                    <?php else: ?>
                      <span class="badge badge-issued">Issued</span>
                      <span class="status-detail">
                        <?= e($book['issued_to']) ?> &middot; due <?= date('d M Y', strtotime($book['due_date'])) ?>
                      </span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <div class="book-actions">
                      <?php if ($book['status'] === 'available'): ?>
                        <button type="button" class="btn btn-sm btn-primary"
                                data-bs-toggle="modal" data-bs-target="#issueModal"
                                data-id="<?= (int) $book['id'] ?>"
                                data-title="<?= e($book['title']) ?>">Issue</button>
                      <?php else: ?>
                        <form method="post" action="return.php">
                          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                          <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
                          <button type="submit" class="btn btn-sm btn-success">Return</button>
                        </form>
                      <?php endif; ?>
                      <button type="button" class="btn btn-sm btn-outline-primary"
                              data-bs-toggle="modal" data-bs-target="#bookModal" data-mode="edit"
                              data-id="<?= (int) $book['id'] ?>"
                              data-title="<?= e($book['title']) ?>"
                              data-author="<?= e($book['author']) ?>"
                              data-isbn="<?= e($book['isbn'] ?? '') ?>"
                              data-category="<?= e($book['category']) ?>"
                              data-year="<?= (int) $book['published_year'] ?>"
                              data-status="<?= e($book['status']) ?>"
                              data-issued-to="<?= e($book['issued_to'] ?? '') ?>"
                              data-due-date="<?= e($book['due_date'] ?? '') ?>">Edit</button>
                      <button type="button" class="btn btn-sm btn-outline-danger"
                              data-bs-toggle="modal" data-bs-target="#deleteModal"
                              data-id="<?= (int) $book['id'] ?>"
                              data-title="<?= e($book['title']) ?>">Delete</button>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>

      <p class="records-count">
        Showing <?= count($books) ?> of <?= $totalBooks ?> book<?= $totalBooks === 1 ? '' : 's' ?>
        <?php if ($hasFilters): ?>matching your search<?php endif; ?>
      </p>

    </div>
  </section>

  <footer class="page-footer">
    Built with HTML &middot; CSS &middot; Bootstrap &middot; PHP &middot; MySQL &mdash; Project #29 in the GitHub portfolio.
    Books are stored in the <code>library_books</code> database.
  </footer>
</main>

<!-- ================= Add / Edit modal ================= -->
<?php
// If a save failed validation, the modal re-opens with the
// errors highlighted and the typed values still in place.
$bookForm  = ($form && $form['mode'] !== 'issue') ? $form : null;
$formMode  = $bookForm['mode'] ?? 'add';
$formErrors = $bookForm['errors'] ?? [];
$formOld   = $bookForm['old'] ?? [];
$formId    = $bookForm['id'] ?? null;
$isEditForm = ($formMode === 'edit');
$formStatus = $formOld['status'] ?? 'available';
?>
<div class="modal fade" id="bookModal" tabindex="-1" aria-labelledby="bookModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form id="bookForm" method="post" action="<?= $isEditForm ? 'edit.php' : 'add.php' ?>" novalidate>
        <div class="modal-header">
          <h5 class="modal-title" id="bookModalLabel"><?= $isEditForm ? 'Edit Book' : 'Add a Book' ?></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <?php if (!empty($formErrors['general'])): ?>
            <div class="alert alert-danger"><?= e($formErrors['general']) ?></div>
          <?php endif; ?>

          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="id" id="fieldId" value="<?= $formId !== null ? (int) $formId : '' ?>">

          <div class="mb-3">
            <label for="fieldTitle" class="form-label">Title *</label>
            <input type="text" class="form-control <?= isset($formErrors['title']) ? 'is-invalid' : '' ?>"
                   id="fieldTitle" name="title" placeholder="e.g. Clean Code" maxlength="150"
                   value="<?= e($formOld['title'] ?? '') ?>" required>
            <?php if (isset($formErrors['title'])): ?><div class="invalid-feedback"><?= e($formErrors['title']) ?></div><?php endif; ?>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label for="fieldAuthor" class="form-label">Author *</label>
              <input type="text" class="form-control <?= isset($formErrors['author']) ? 'is-invalid' : '' ?>"
                     id="fieldAuthor" name="author" placeholder="e.g. Robert C. Martin" maxlength="100"
                     value="<?= e($formOld['author'] ?? '') ?>" required>
              <?php if (isset($formErrors['author'])): ?><div class="invalid-feedback"><?= e($formErrors['author']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6 mb-3">
              <label for="fieldIsbn" class="form-label">ISBN</label>
              <input type="text" class="form-control <?= isset($formErrors['isbn']) ? 'is-invalid' : '' ?>"
                     id="fieldIsbn" name="isbn" placeholder="e.g. 978-0132350884" maxlength="17"
                     value="<?= e($formOld['isbn'] ?? '') ?>">
              <?php if (isset($formErrors['isbn'])): ?><div class="invalid-feedback"><?= e($formErrors['isbn']) ?></div><?php endif; ?>
              <div class="field-hint">Optional — ISBN-10 or ISBN-13, must be unique.</div>
            </div>
          </div>

          <div class="row">
            <div class="col-md-4 mb-3">
              <label for="fieldCategory" class="form-label">Category *</label>
              <select class="form-select <?= isset($formErrors['category']) ? 'is-invalid' : '' ?>"
                      id="fieldCategory" name="category" required>
                <option value="">Select category</option>
                <?php foreach (validCategories() as $c): ?>
                  <option value="<?= $c ?>" <?= ($formOld['category'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($formErrors['category'])): ?><div class="invalid-feedback"><?= e($formErrors['category']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-4 mb-3">
              <label for="fieldYear" class="form-label">Published Year *</label>
              <input type="number" class="form-control <?= isset($formErrors['published_year']) ? 'is-invalid' : '' ?>"
                     id="fieldYear" name="published_year" placeholder="e.g. 2008" min="1900" max="<?= (int) date('Y') + 1 ?>"
                     value="<?= e($formOld['published_year'] ?? '') ?>" required>
              <?php if (isset($formErrors['published_year'])): ?><div class="invalid-feedback"><?= e($formErrors['published_year']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-4 mb-3">
              <label for="fieldStatus" class="form-label">Status *</label>
              <select class="form-select <?= isset($formErrors['status']) ? 'is-invalid' : '' ?>"
                      id="fieldStatus" name="status" required>
                <option value="available" <?= $formStatus === 'available' ? 'selected' : '' ?>>Available</option>
                <option value="issued" <?= $formStatus === 'issued' ? 'selected' : '' ?>>Issued</option>
              </select>
              <?php if (isset($formErrors['status'])): ?><div class="invalid-feedback"><?= e($formErrors['status']) ?></div><?php endif; ?>
            </div>
          </div>

          <div class="row" id="issuedFields" <?= $formStatus !== 'issued' ? 'style="display:none"' : '' ?>>
            <div class="col-md-6 mb-3">
              <label for="fieldIssuedTo" class="form-label">Issued To *</label>
              <input type="text" class="form-control <?= isset($formErrors['issued_to']) ? 'is-invalid' : '' ?>"
                     id="fieldIssuedTo" name="issued_to" placeholder="e.g. Ahmed Raza" maxlength="100"
                     value="<?= e($formOld['issued_to'] ?? '') ?>">
              <?php if (isset($formErrors['issued_to'])): ?><div class="invalid-feedback"><?= e($formErrors['issued_to']) ?></div><?php endif; ?>
            </div>
            <div class="col-md-6 mb-3">
              <label for="fieldDueDate" class="form-label">Due Date *</label>
              <input type="date" class="form-control <?= isset($formErrors['due_date']) ? 'is-invalid' : '' ?>"
                     id="fieldDueDate" name="due_date"
                     value="<?= e($formOld['due_date'] ?? '') ?>">
              <?php if (isset($formErrors['due_date'])): ?><div class="invalid-feedback"><?= e($formErrors['due_date']) ?></div><?php endif; ?>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary" id="bookSubmitBtn"><?= $isEditForm ? 'Save Changes' : 'Add Book' ?></button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ================= Issue modal ================= -->
<?php
$issueForm   = ($form && $form['mode'] === 'issue') ? $form : null;
$issueErrors = $issueForm['errors'] ?? [];
$issueOld    = $issueForm['old'] ?? [];
?>
<div class="modal fade" id="issueModal" tabindex="-1" aria-labelledby="issueModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form id="issueForm" method="post" action="issue.php" novalidate>
        <div class="modal-header">
          <h5 class="modal-title" id="issueModalLabel">Issue Book</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="id" id="issueId" value="<?= $issueForm ? (int) $issueForm['id'] : '' ?>">
          <p class="mb-3">Lending <strong id="issueTitle"><?= e($issueBookTitle) ?></strong> — who is taking it, and when is it due back?</p>
          <div class="mb-3">
            <label for="issueIssuedTo" class="form-label">Issued To *</label>
            <input type="text" class="form-control <?= isset($issueErrors['issued_to']) ? 'is-invalid' : '' ?>"
                   id="issueIssuedTo" name="issued_to" placeholder="e.g. Ahmed Raza" maxlength="100"
                   value="<?= e($issueOld['issued_to'] ?? '') ?>" required>
            <?php if (isset($issueErrors['issued_to'])): ?><div class="invalid-feedback"><?= e($issueErrors['issued_to']) ?></div><?php endif; ?>
          </div>
          <div class="mb-1">
            <label for="issueDueDate" class="form-label">Due Date *</label>
            <input type="date" class="form-control <?= isset($issueErrors['due_date']) ? 'is-invalid' : '' ?>"
                   id="issueDueDate" name="due_date" min="<?= date('Y-m-d') ?>"
                   value="<?= e($issueOld['due_date'] ?? date('Y-m-d', strtotime('+14 days'))) ?>" required>
            <?php if (isset($issueErrors['due_date'])): ?><div class="invalid-feedback"><?= e($issueErrors['due_date']) ?></div><?php endif; ?>
            <div class="field-hint">Defaults to 14 days from today.</div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Issue Book</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ================= Delete confirm modal ================= -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-sm">
    <div class="modal-content">
      <form method="post" action="delete.php">
        <div class="modal-header">
          <h5 class="modal-title" id="deleteModalLabel">Delete book?</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="id" id="deleteId" value="">
          <p class="mb-0">This will permanently delete <strong id="deleteTitle"></strong> from your library. This cannot be undone.</p>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger">Delete</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php if ($form): ?>
  <!-- A save failed validation: re-open the same modal on load. -->
  <script>window.FORM_STATE = <?= json_encode(['mode' => $form['mode'], 'id' => $form['id']]) ?>;</script>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
