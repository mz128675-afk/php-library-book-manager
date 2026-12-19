# Library Book Manager — Project #29

A library book manager built with **HTML, CSS, Bootstrap, PHP and MySQL**. Add books to
the shelf, issue them to readers with a due date, take them back, and see at a glance
what is available, what is out and what is overdue — all stored in a MySQL database.
A static demo (same design, same sample books) is included for GitHub Pages, which
cannot run PHP.

## Features

- **Add / edit / delete books** — title, author, ISBN (optional), category, published
  year and status, in a modal form; delete asks for confirmation first
- **Issue & return** — lend an available book to a named reader with a due date
  (defaults to 14 days); one click marks it returned and clears the borrower
- **Overdue tracking** — an issued book past its due date gets a red **Overdue** badge,
  and the stats card counts how many need chasing up
- **Search** — by title, author, ISBN or borrower (LIKE wildcards escaped, so `%`
  searches for a real `%`)
- **Category filter** — Programming, Web Development, Databases, Computer Science,
  Fiction, Other
- **Status filter** — all, available, issued, or overdue only
- **Sort** — title A–Z, author A–Z, or newest first (all in the address bar, so a
  search can be bookmarked)
- **Stats cards** — total books, available, issued (with overdue count), categories in use
- **Validation on every save** — title 3–150 chars, author 3–100 chars, a real
  ISBN-10/ISBN-13 if one is given (and no duplicate ISBNs), a real category, year
  1900–next year, and an issued book must name its borrower and due date; failed
  saves re-open the form with the errors highlighted and the typed values kept
- **Security** — PDO prepared statements (SQL-injection safe), CSRF tokens on all
  forms, all output escaped (no stored XSS), generic error messages to the browser,
  and issue/return updates that re-check the current status in the same query

## Tech used

HTML · CSS · Bootstrap 5 · PHP (plain, no framework) · MySQL (PDO)

## How to run (XAMPP)

1. Copy this folder to `C:\xampp\htdocs\library-book-manager`
2. Start **Apache** and **MySQL** in the XAMPP Control Panel
3. Open phpMyAdmin (http://localhost/phpmyadmin) → **Import** → choose
   `database/schema.sql` → **Go**. This creates the `library_books` database,
   the `books` table and 8 sample books.
4. Open http://localhost/library-book-manager — the library loads with the sample books.

## Files

| File | What it does |
| --- | --- |
| `index.php` | Book list: stats, search, category/status filters, sort, add/edit/issue/delete modals |
| `add.php` | Saves a new book (POST only, CSRF + validation) |
| `edit.php` | Saves changes to a book (POST only, CSRF + validation) |
| `delete.php` | Deletes a book (POST only, CSRF) |
| `issue.php` | Lends an available book to a reader (POST only, CSRF + validation) |
| `return.php` | Marks an issued book returned (POST only, CSRF) |
| `includes/config.php` | Database connection (PDO), helpers, CSRF, validation |
| `assets/css/style.css` | Custom styles on top of Bootstrap |
| `assets/js/app.js` | Modal handling + show/hide of the borrower fields |
| `database/schema.sql` | Database, table + 8 sample books |
| `demo/index.html` | Static demo for GitHub Pages (same design + sample books, CRUD via localStorage) |

## Sample books

8 real computer-science books from a BSCS student's shelf — including "Introduction to
Computer Theory" by Daniel I. A. Cohen, "Database System Concepts" and "Clean Code".
5 are available and 3 are issued (one already overdue, so the overdue badge shows).

## Demo (GitHub Pages)

GitHub Pages cannot run PHP or MySQL, so the live demo is the static version in
`demo/` — same design, same sample books, and you can add/edit/delete/issue/return
books there too (saved in your browser with localStorage). The full system with the
database runs on XAMPP locally — see "How to run" above.

## Project #29 in the GitHub portfolio

Built 2026-12-15 as part of the daily portfolio project series (one project every day,
using only the languages Mirza already knows). Upload to GitHub awaits Mirza's approval.
