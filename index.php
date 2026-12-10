<?php
// ==============================================
// FILE NAME: index.php
// ==============================================
// PURPOSE: Displays the full page structure and
// loads main.js and main.css. Contains no business
// logic, no database access, and no computation.
//
// Accessibility notes:
// - Every form control has an explicit label.
// - Status regions use role="status" and aria-live
//   (A11).
// - Buttons and inputs meet a 44 px touch target
//   (A9).
// ==============================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport"
      content="width=device-width, initial-scale=1">
<title>Task Manager</title>
<link rel="stylesheet" href="main.css">
</head>
<body>
<a class="skip-link" href="#main-content">Skip to content</a>

<header class="app-header">
<h1>Task Manager</h1>
</header>

<main id="main-content">

<section class="panel" aria-labelledby="overdue-heading">
<h2 id="overdue-heading">Overdue</h2>
<p>
<span id="overdue-total">0</span> overdue task(s)
</p>
<ul id="overdue-breakdown"></ul>
</section>

<section class="panel" aria-labelledby="form-heading">
<h2 id="form-heading">Add Task</h2>
<form id="task-form" novalidate>
<input type="hidden" id="task-id" name="id" value="">
<div class="field">
<label for="title">Title</label>
<input type="text" id="title" name="title"
       maxlength="255" autocomplete="off" required>
</div>
<div class="field">
<label for="description">Description</label>
<textarea id="description" name="description"
          rows="3"></textarea>
</div>
<div class="field-row">
<div class="field">
<label for="priority">Priority</label>
<select id="priority" name="priority">
<option value="1">Low</option>
<option value="2" selected>Medium</option>
<option value="3">High</option>
</select>
</div>
<div class="field">
<label for="due-date">Due date</label>
<input type="date" id="due-date" name="due_date">
</div>
</div>
<div class="actions">
<button type="submit" class="primary">Save</button>
<button type="button" id="cancel-edit" hidden>Cancel</button>
</div>
<p id="form-message" role="status" aria-live="polite"></p>
</form>
</section>

<section class="panel" aria-labelledby="controls-heading">
<h2 id="controls-heading">Filters and Sort</h2>
<div class="field-row">
<div class="field">
<label for="filter-completion">Completion</label>
<select id="filter-completion">
<option value="all">All</option>
<option value="incomplete">Incomplete</option>
<option value="completed">Completed</option>
</select>
</div>
<div class="field">
<label for="filter-priority">Priority</label>
<select id="filter-priority">
<option value="any">Any</option>
<option value="1">Low</option>
<option value="2">Medium</option>
<option value="3">High</option>
</select>
</div>
<div class="field">
<label for="sort-key">Sort by</label>
<select id="sort-key">
<option value="due_date">Due date</option>
<option value="priority">Priority</option>
<option value="created_at">Created date</option>
</select>
</div>
</div>
</section>

<section class="panel" aria-labelledby="list-heading">
<h2 id="list-heading">Tasks</h2>
<p id="list-message" role="status" aria-live="polite"></p>
<ul id="task-list" class="task-list"></ul>
</section>

</main>

<script src="main.js"></script>
</body>
</html>