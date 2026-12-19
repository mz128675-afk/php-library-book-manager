// ============================================================
// app.js — Library Book Manager (plain JavaScript, no libraries)
//
// 1. One modal serves both Add and Edit. The button that opens
//    it carries data-mode="add" or "edit"; for edit, the book's
//    values travel on data-* attributes.
// 2. The status select shows/hides the "Issued to" + "Due date"
//    fields — they only matter when the book is issued.
// 3. The Issue modal is filled with the book's id + title and
//    a due date 14 days from today. The delete modal is filled
//    with the book's id + title.
// 4. If a save failed server-side validation, PHP sets
//    window.FORM_STATE and this script re-opens the same modal
//    (the errors are already printed into it by index.php).
// ============================================================

(function () {
  'use strict';

  var bookModal = document.getElementById('bookModal');
  var bookForm = document.getElementById('bookForm');
  var modalTitle = document.getElementById('bookModalLabel');
  var submitBtn = document.getElementById('bookSubmitBtn');
  var issueModal = document.getElementById('issueModal');
  var deleteModal = document.getElementById('deleteModal');
  var statusSelect = document.getElementById('fieldStatus');
  var issuedFields = document.getElementById('issuedFields');

  // Field ids, in the same order as the data-* attributes.
  var FIELDS = [
    ['fieldId', 'id'],
    ['fieldTitle', 'title'],
    ['fieldAuthor', 'author'],
    ['fieldIsbn', 'isbn'],
    ['fieldCategory', 'category'],
    ['fieldYear', 'year'],
    ['fieldStatus', 'status'],
    ['fieldIssuedTo', 'issued-to'],
    ['fieldDueDate', 'due-date']
  ];

  // --- Show the borrower fields only for an issued book ---
  function syncIssuedFields() {
    if (!statusSelect || !issuedFields) {
      return;
    }
    issuedFields.style.display = statusSelect.value === 'issued' ? '' : 'none';
  }

  if (statusSelect) {
    statusSelect.addEventListener('change', syncIssuedFields);
  }

  // --- Open the modal for ADD: empty form, posts to add.php ---
  // Note: reset() alone is not enough — after a failed save the
  // HTML default values are the typed values, so clear each
  // field by hand to get a truly empty form.
  function setupAddMode() {
    bookForm.action = 'add.php';
    modalTitle.textContent = 'Add a Book';
    submitBtn.textContent = 'Add Book';
    bookForm.reset();
    FIELDS.forEach(function (pair) {
      var input = document.getElementById(pair[0]);
      if (input) {
        input.value = '';
      }
    });
    statusSelect.value = 'available';
    clearValidation(bookForm);
    syncIssuedFields();
  }

  // --- Open the modal for EDIT: fill from the button, posts to edit.php ---
  function setupEditMode(button) {
    bookForm.action = 'edit.php';
    modalTitle.textContent = 'Edit Book';
    submitBtn.textContent = 'Save Changes';
    clearValidation(bookForm);
    FIELDS.forEach(function (pair) {
      var input = document.getElementById(pair[0]);
      var value = button.getAttribute('data-' + pair[1]);
      if (input && value !== null) {
        input.value = value;
      }
    });
    syncIssuedFields();
  }

  // Remove red borders / error text (the server prints fresh
  // ones when a save fails, so this only clears stale state).
  function clearValidation(form) {
    if (!form) {
      return;
    }
    form.querySelectorAll('.is-invalid').forEach(function (el) {
      el.classList.remove('is-invalid');
    });
    form.querySelectorAll('.invalid-feedback').forEach(function (el) {
      el.remove();
    });
  }

  // --- Add / Edit modal: configure it from the clicked button ---
  if (bookModal) {
    bookModal.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      if (!button) {
        return; // opened by script (failed validation) — keep server values
      }
      if (button.getAttribute('data-mode') === 'edit') {
        setupEditMode(button);
      } else {
        setupAddMode();
      }
    });

    // After a failed save, the next open must be a clean Add form.
    bookModal.addEventListener('hidden.bs.modal', function () {
      if (window.FORM_STATE && window.FORM_STATE.mode !== 'issue') {
        window.FORM_STATE = null;
        setupAddMode();
      }
    });
  }

  // --- Issue modal: which book, and a due date 14 days out ---
  if (issueModal) {
    issueModal.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      if (!button) {
        return; // opened by script (failed validation) — keep server values
      }
      var form = document.getElementById('issueForm');
      clearValidation(form);
      document.getElementById('issueId').value = button.getAttribute('data-id') || '';
      document.getElementById('issueTitle').textContent = button.getAttribute('data-title') || '';
      document.getElementById('issueIssuedTo').value = '';
      var due = new Date();
      due.setDate(due.getDate() + 14);
      document.getElementById('issueDueDate').value = due.toISOString().slice(0, 10);
    });

    issueModal.addEventListener('hidden.bs.modal', function () {
      if (window.FORM_STATE && window.FORM_STATE.mode === 'issue') {
        window.FORM_STATE = null;
      }
    });
  }

  // --- Delete modal: fill in which book is being deleted ---
  if (deleteModal) {
    deleteModal.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      if (!button) {
        return;
      }
      document.getElementById('deleteId').value = button.getAttribute('data-id') || '';
      document.getElementById('deleteTitle').textContent = button.getAttribute('data-title') || '';
    });
  }

  // --- Re-open the right modal when a save failed validation ---
  syncIssuedFields();
  if (window.FORM_STATE && window.bootstrap) {
    var target = window.FORM_STATE.mode === 'issue' ? issueModal : bookModal;
    if (target) {
      var modal = new window.bootstrap.Modal(target);
      modal.show();
    }
  }
})();
