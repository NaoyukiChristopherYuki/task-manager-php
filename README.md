# Task Manager

A small, self-contained web application for managing personal tasks
with priority levels, due dates, and completion status. It is
designed for a single user running the project on a local PHP server
with MySQL.

## Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Project Files](#project-files)
- [Requirements](#requirements)
- [Installation](#installation)
- [Database Setup](#database-setup)
- [Configuration](#configuration)
- [Usage](#usage)
- [Security Notes](#security-notes)
- [Troubleshooting](#troubleshooting)
- [Visual Media](#visual-media)
- [Contributing](#contributing)
- [Disclaimer](#disclaimer)

## Overview

Task Manager (PHP) lets one user add, edit, complete, delete, sort,
and filter personal tasks. It also shows an overdue count. The
project is an exercise in query design: it combines a variable sort
column with filters and overdue detection while keeping every query
parameterized.

The application uses no frameworks, libraries, or external APIs. All
server logic and database access live in `main.php`. All client
behavior lives in `main.js`. All presentation lives in `main.css`.
All schema creation lives in `db_main.sql`. `index.php` is display
only.

## Features

- Add a task with a title, optional description, priority, and due
  date.
- Edit any existing task.
- Mark a task complete. The completion time is recorded.
- Delete a task, with a confirmation prompt.
- Filter by completion status and by priority.
- Sort by due date, priority, or creation date.
- See a total overdue count and a per-priority breakdown.
- All database queries use prepared statements.
- Sort and filter options are checked against fixed lists.

## Project Files

The project uses exactly five files:

    index.php      Page structure and markup only.
    main.php       Server logic, validation, and database access.
    main.js        Client logic, rendering, and requests.
    main.css       All styling.
    db_main.sql    Database and schema creation.

Every file begins with a header block in the required format. The
header names the file and states its purpose.

## Requirements

- Apache 2.4 or later.
- PHP 8.1 or later with the PDO MySQL driver enabled.
- MySQL 8.0.16 or later. The CHECK constraint on priority is only
  enforced from this version onward.
- A web browser with JavaScript enabled.

The development environment used for testing reported Apache 2.4.65,
PHP 8.3.28 as an Apache module, and MySQL 8.4.7. Other versions
above the minimum may work, but I cannot confirm them.

## Installation

1. Copy the five project files into a folder served by Apache.
2. Confirm that `pdo_mysql` is enabled for the active PHP handler.
   Check the PHP "Loaded PHP extensions" page if unsure.
3. Create the database by following [Database Setup](#database-setup).
4. Set your credentials by following [Configuration](#configuration).
5. Open the project in a browser, for example:

       http://localhost/task-manager-php/index.php

If the page loads and shows the form, the setup is complete.

## Database Setup

1. Open a MySQL client such as phpMyAdmin, MySQL Workbench, or the
   `mysql` command line tool.
2. Run the script `db_main.sql`. It creates the database
   `db_task_manager_main`, the `tasks` table, and the required
   indexes.
3. The script also inserts a small set of sample rows at the end.
   These are marked in the file and may be removed for a clean
   install.

The script is meant to be run once. It drops and recreates the
`tasks` table, so rerunning it deletes existing data.

## Configuration

Open `main.php` and edit the constants near the top:

    DB_HOST    Database host, usually 127.0.0.1.
    DB_PORT    Database port, usually 3306.
    DB_NAME    Database name. Keep db_task_manager_main.
    DB_USER    Your MySQL user name.
    DB_PASS    Your MySQL password.

These values are never sent to the browser. Keep them out of version
control when the project is shared.

## Usage

- Use the Add Task form to create a task.
- Use Edit on a task row to load it into the form. Save to apply,
  or Cancel to return to Add mode.
- Use Complete to mark a task done. Completed tasks sort last.
- Use Delete to remove a task. A confirmation dialog appears first.
- Use the filters and sort controls to narrow or reorder the list.
- The Overdue panel shows how many incomplete tasks are past due,
  plus a per-priority breakdown.

## Security Notes

- Every query that includes user input uses prepared statements.
- Sort and filter choices are checked against fixed lists before
  they reach any query.
- Task text is inserted into the page as plain text, not markup.
- Database credentials stay on the server and are never sent to
  the client.
- The project assumes a local environment. If you deploy it to a
  public server, add HTTPS and access control. Those items are out
  of scope here.

## Troubleshooting

Symptom: "A database error occurred." appears.

The client shows a generic message on purpose. The cause is written
to `main.log` in the project folder by the current `main.php`. Open
that file and read the first line. Common causes:

- Credentials are still placeholders. Edit `DB_USER` and `DB_PASS`.
- The database was not created. Run `db_main.sql`.
- The PDO MySQL driver is not enabled. Enable `pdo_mysql`.
- MySQL is not running or is not listening on port 3306.

Symptom: The page loads but the task list never appears.

Open the browser developer console. A network or parse error will
be shown. Confirm that `main.js` is reachable and that `main.php`
returns JSON.

If the problem is not covered here, follow the steps in
[Contributing](#contributing) rather than editing files without
recording the change.

## Visual Media

No images or emojis are included in this README. All visual media,
including screenshots and images of the application, must be stored
in a dedicated folder within the project directory. Name the folder
clearly, for example `images`, `screenshots`, or `media`, so that it
is obvious it contains visual content related to the application.

## Contributing

Before changing any file, open an issue on the GitHub repository
that hosts this project. Describe the problem, the steps to
reproduce it, and the result you expected. If you prefer to submit
a fix, open a pull request instead. Do not fix issues silently or
outside the project, so that maintainers and contributors can
review the change and record it.

## Disclaimer
```
UNDER NO CIRCUMSTANCES SHOULD IMAGES OR EMOJIS BE INCLUDED DIRECTLY
IN THE README FILE. ALL VISUAL MEDIA, INCLUDING SCREENSHOTS AND
IMAGES OF THE APPLICATION, MUST BE STORED IN A DEDICATED FOLDER
WITHIN THE PROJECT DIRECTORY. THIS FOLDER SHOULD BE CLEARLY
STRUCTURED AND NAMED ACCORDINGLY TO INDICATE THAT IT CONTAINS ALL
VISUAL CONTENT RELATED TO THE APPLICATION (FOR EXAMPLE, A FOLDER
NAMED IMAGES, SCREENSHOTS, OR MEDIA).

I AM NOT LIABLE OR RESPONSIBLE FOR ANY MALFUNCTIONS, DEFECTS, OR
ISSUES THAT MAY OCCUR AS A RESULT OF COPYING, MODIFYING, OR USING
THIS SOFTWARE. IF YOU ENCOUNTER ANY PROBLEMS OR ERRORS, PLEASE DO
NOT ATTEMPT TO FIX THEM SILENTLY OR OUTSIDE THE PROJECT. INSTEAD,
KINDLY SUBMIT A PULL REQUEST OR OPEN AN ISSUE ON THE CORRESPONDING
GITHUB REPOSITORY, SO THAT IT CAN BE ADDRESSED APPROPRIATELY BY THE
MAINTAINERS OR CONTRIBUTORS.
```

---

END OF DOCUMENT

---
