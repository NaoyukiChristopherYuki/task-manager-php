<?php
// ==============================================
// FILE NAME: main.php
// ==============================================
// PURPOSE: Handles all server-side logic, input
// validation, and database access for the task
// manager.
//
// Additional notes:
// - PDO with prepared statements throughout (A2).
// - Sort and filter options are whitelisted before
//   any query runs (PO, sections 5.6, 5.7, 7).
// - Responses are JSON consumed by main.js
//   (PO, sections 3.2, 8).
// - Requires PHP 8.1 or later (A1).
// - Credentials may be supplied through environment
//   variables (addresses F-002 in part). Constants
//   remain as a local fallback.
// - Diagnostic log is written outside the web root
//   (addresses F-003).
// - Security headers are emitted on every response
//   (addresses F-005).
// - Description length is bounded (addresses F-006).
//
// Clean Code structure:
// 1. Configuration
// 2. HTTP helpers and security headers
// 3. Validation helpers
// 4. Data access layer (TaskRepository)
// 5. Application layer (dispatch)
// 6. Entry point
// ==============================================

declare(strict_types=1);

// -- 1. Configuration -------------------------------------

// Fallback values used when the environment does not
// supply the corresponding variable. Replace the
// placeholders for local use, or set the environment
// variables (TM_DB_HOST, TM_DB_PORT, TM_DB_NAME,
// TM_DB_USER, TM_DB_PASS). Environment variables
// take precedence (F-002, partial).
function env_or(string $name, string $fallback): string
{
    $value = getenv($name);

    if ($value === false || $value === '')
    {
        return $fallback;
    }

    return $value;
}

const MAX_TITLE_LENGTH = 255; // Matches schema (A4).
const MAX_DESCRIPTION_LENGTH = 5000; // F-006.

const ALLOWED_PRIORITIES = [1, 2, 3]; // PO, section 4.1.
const ALLOWED_COMPLETION_FILTERS =
    ['all', 'incomplete', 'completed']; // PO, 5.6.
const ALLOWED_SORT_KEYS =
    ['due_date', 'priority', 'created_at']; // PO, 5.7.

// -- 2. HTTP helpers and security headers -----------------

// Headers that do not change legitimate local behavior
// but reduce common browser-side risks (F-005).
function emit_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: no-referrer');
}

function respond_json(array $payload, int $status = 200): void
{
    emit_security_headers();
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

function respond_error(string $message, int $status): void
{
    respond_json(
        ['success' => false, 'message' => $message],
        $status
    );
}

function respond_ok(
    string $message,
    array $data = [],
    int $status = 200
): void
{
    respond_json(
        [
            'success' => true,
            'message' => $message,
            'data' => $data
        ],
        $status
    );
}

// -- 3. Validation helpers --------------------------------

function require_valid_title(mixed $value): string
{
    $title = trim((string) $value);

    if ($title === '')
    {
        respond_error('Title is required.', 422);
    }

    if (mb_strlen($title) > MAX_TITLE_LENGTH)
    {
        respond_error('Title is too long.', 422);
    }

    return $title;
}

// F-006: bound description length. Empty becomes null.
function parse_description(mixed $value): ?string
{
    $text = trim((string) $value);

    if ($text === '')
    {
        return null;
    }

    if (mb_strlen($text) > MAX_DESCRIPTION_LENGTH)
    {
        respond_error('Description is too long.', 422);
    }

    return $text;
}

function require_valid_priority(mixed $value): int
{
    $priority = (int) $value;

    if (!in_array($priority, ALLOWED_PRIORITIES, true))
    {
        respond_error('Invalid priority.', 422);
    }

    return $priority;
}

function parse_due_date(mixed $value): ?string
{
    if ($value === null)
    {
        return null;
    }

    $text = trim((string) $value);

    if ($text === '')
    {
        return null;
    }

    $parsed = DateTime::createFromFormat('Y-m-d', $text);

    if ($parsed === false || $parsed->format('Y-m-d') !== $text)
    {
        respond_error('Invalid due date.', 422);
    }

    return $text;
}

function require_valid_completion(mixed $value): string
{
    $completion = (string) $value;

    if (!in_array($completion, ALLOWED_COMPLETION_FILTERS, true))
    {
        respond_error('Invalid completion filter.', 422);
    }

    return $completion;
}

function parse_priority_filter(mixed $value): ?int
{
    if ($value === null || $value === '' || $value === 'any')
    {
        return null;
    }

    return require_valid_priority($value);
}

function require_valid_sort_key(mixed $value): string
{
    $key = (string) $value;

    if (!in_array($key, ALLOWED_SORT_KEYS, true))
    {
        respond_error('Invalid sort option.', 422);
    }

    return $key;
}

// -- 4. Data access layer ---------------------------------

final class TaskRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    private function orderBy(string $sortKey): string
    {
        $secondary = match ($sortKey)
        {
            'due_date'   => 'due_date ASC, id DESC',
            'priority'   => 'priority DESC, id DESC',
            'created_at' => 'created_at DESC, id DESC',
        };

        return
            'CASE WHEN is_completed = 0 THEN 0 ELSE 1 END ASC, '
            . $secondary;
    }

    private function whereClause(
        string $completion,
        ?int $priority
    ): array
    {
        $conditions = [];
        $params = [];

        if ($completion === 'incomplete')
        {
            $conditions[] = 'is_completed = 0';
        }
        elseif ($completion === 'completed')
        {
            $conditions[] = 'is_completed = 1';
        }

        if ($priority !== null)
        {
            $conditions[] = 'priority = :priority';
            $params[':priority'] = $priority;
        }

        $where = count($conditions) > 0
            ? 'WHERE ' . implode(' AND ', $conditions)
            : '';

        return [$where, $params];
    }

    public function findAll(
        string $completion,
        ?int $priority,
        string $sortKey
    ): array
    {
        [$where, $params] = $this->whereClause(
            $completion,
            $priority
        );

        $sql = 'SELECT id, title, description, priority, '
            . 'due_date, is_completed, created_at, completed_at '
            . 'FROM tasks ' . $where . ' '
            . 'ORDER BY ' . $this->orderBy($sortKey);

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function exists(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM tasks WHERE id = ? LIMIT 1'
        );
        $stmt->execute([$id]);

        return $stmt->fetchColumn() !== false;
    }

    public function create(
        string $title,
        ?string $description,
        int $priority,
        ?string $dueDate
    ): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tasks '
            . '(title, description, priority, due_date) '
            . 'VALUES (:title, :description, :priority, :due_date)'
        );

        $stmt->execute(
            [
                ':title' => $title,
                ':description' => $description,
                ':priority' => $priority,
                ':due_date' => $dueDate
            ]
        );

        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, array $fields): void
    {
        if (count($fields) === 0)
        {
            respond_error('No fields to update.', 422);
        }

        $assignments = [];

        foreach (array_keys($fields) as $column)
        {
            $assignments[] = $column . ' = :' . $column;
        }

        $params = $fields;
        $params['id'] = $id;

        $sql = 'UPDATE tasks SET '
            . implode(', ', $assignments)
            . ' WHERE id = :id';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }

    public function markComplete(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'UPDATE tasks '
            . 'SET is_completed = 1, '
            . 'completed_at = CURRENT_TIMESTAMP '
            . 'WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM tasks WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
    }

    public function overdueSummary(): array
    {
        $where = 'WHERE is_completed = 0 '
            . 'AND due_date IS NOT NULL '
            . 'AND due_date < CURDATE()';

        $totalStmt = $this->pdo->query(
            'SELECT COUNT(*) FROM tasks ' . $where
        );

        $groupStmt = $this->pdo->query(
            'SELECT priority, COUNT(*) AS total FROM tasks '
            . $where . ' GROUP BY priority ORDER BY priority'
        );

        return [
            'total' => (int) $totalStmt->fetchColumn(),
            'by_priority' => $groupStmt->fetchAll()
        ];
    }
}

// -- 5. Application layer (dispatch) ----------------------

function require_existing_task(TaskRepository $repo, int $id): void
{
    if ($id <= 0 || !$repo->exists($id))
    {
        respond_error('Task not found.', 404);
    }
}

function handle_list(TaskRepository $repo, array $input): void
{
    $completion = require_valid_completion(
        $input['completion'] ?? 'all'
    );
    $priority = parse_priority_filter($input['priority'] ?? null);
    $sortKey = require_valid_sort_key($input['sort'] ?? 'due_date');

    respond_ok(
        'Tasks loaded.',
        [
            'tasks' => $repo->findAll($completion, $priority, $sortKey),
            'overdue' => $repo->overdueSummary()
        ]
    );
}

function handle_create(TaskRepository $repo, array $input): void
{
    $title = require_valid_title($input['title'] ?? '');
    $description = parse_description($input['description'] ?? '');
    $priority = require_valid_priority($input['priority'] ?? 2);
    $dueDate = parse_due_date($input['due_date'] ?? null);

    $id = $repo->create($title, $description, $priority, $dueDate);

    respond_ok('Task created.', ['id' => $id], 201);
}

function handle_update(TaskRepository $repo, array $input): void
{
    $id = (int) ($input['id'] ?? 0);
    require_existing_task($repo, $id);

    $fields = [];

    if (array_key_exists('title', $input))
    {
        $fields['title'] = require_valid_title($input['title']);
    }

    if (array_key_exists('description', $input))
    {
        $fields['description'] =
            parse_description($input['description']);
    }

    if (array_key_exists('priority', $input))
    {
        $fields['priority'] =
            require_valid_priority($input['priority']);
    }

    if (array_key_exists('due_date', $input))
    {
        $fields['due_date'] = parse_due_date($input['due_date']);
    }

    $repo->update($id, $fields);
    respond_ok('Task updated.');
}

function handle_complete(TaskRepository $repo, array $input): void
{
    $id = (int) ($input['id'] ?? 0);
    require_existing_task($repo, $id);
    $repo->markComplete($id);
    respond_ok('Task completed.');
}

function handle_delete(TaskRepository $repo, array $input): void
{
    $id = (int) ($input['id'] ?? 0);
    require_existing_task($repo, $id);
    $repo->delete($id);
    respond_ok('Task deleted.');
}

function dispatch(
    TaskRepository $repo,
    string $action,
    array $input
): void
{
    match ($action)
    {
        'list'     => handle_list($repo, $input),
        'create'   => handle_create($repo, $input),
        'update'   => handle_update($repo, $input),
        'complete' => handle_complete($repo, $input),
        'delete'   => handle_delete($repo, $input),
        default    => respond_error('Unknown action.', 400)
    };
}

// -- 6. Entry point ---------------------------------------

function read_request(): array
{
    $raw = file_get_contents('php://input');

    if ($raw !== false && $raw !== '')
    {
        $decoded = json_decode($raw, true);

        if (is_array($decoded))
        {
            return $decoded;
        }
    }

    return $_POST;
}

function connect(): PDO
{
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        env_or('TM_DB_HOST', '127.0.0.1'),
        env_or('TM_DB_PORT', '3306'),
        env_or('TM_DB_NAME', 'db_task_manager_main')
    );

    return new PDO(
        $dsn,
        env_or('TM_DB_USER', 'REPLACE_WITH_DB_USER'),
        env_or('TM_DB_PASS', 'REPLACE_WITH_DB_PASSWORD'),
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
}

// Write a diagnostic line outside the web root (F-003).
// The client never sees this text (PO, section 7).
// Override the path with TM_LOG_PATH if needed. Remove
// this function and its two calls once the cause of
// any persistent failure has been resolved.
function log_diagnostic(string $label, Throwable $error): void
{
    $path = getenv('TM_LOG_PATH');

    if ($path === false || $path === '')
    {
        $path = sys_get_temp_dir() . DIRECTORY_SEPARATOR
            . 'task-manager-php.log';
    }

    $line = sprintf(
        "[%s] %s: %s in %s on line %d\n",
        date('c'),
        $label,
        $error->getMessage(),
        $error->getFile(),
        $error->getLine()
    );

    error_log($line, 3, $path);
}

try
{
    $input = read_request();
    $action = (string) ($_GET['action'] ?? $input['action'] ?? 'list');

    $repository = new TaskRepository(connect());
    dispatch($repository, $action, $input);
}
catch (PDOException $e)
{
    log_diagnostic('PDO', $e);
    respond_error('A database error occurred.', 500);
}
catch (Throwable $e)
{
    log_diagnostic('General', $e);
    respond_error('An unexpected error occurred.', 500);
}