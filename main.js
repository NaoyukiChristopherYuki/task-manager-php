// ==============================================
// FILE NAME: main.js
// ==============================================
// PURPOSE: Handles all client-side logic,
// rendering, and communication with main.php.
//
// Additional notes:
// - JSON contract: { success, message, data }.
//   The "list" action returns data.tasks and
//   data.overdue (matches main.php).
// - Task text is written with textContent, never
//   innerHTML (PO, section 7).
// - Requests use fetch (PO, section 9).
// - Description length is bounded on the client to
//   match the server bound (F-006).
// - Allman braces are used.
//
// Clean Code structure:
// 1. Constants and DOM references
// 2. Small utilities
// 3. API layer
// 4. Rendering layer
// 5. Event handlers
// 6. Initialization
// ==============================================

'use strict';

// -- 1. Constants and DOM references ----------------------

const ENDPOINT = 'main.php';

// Bounds that mirror main.php (F-006). The server is
// still authoritative (PO, section 6).
const MAX_TITLE_LENGTH = 255;
const MAX_DESCRIPTION_LENGTH = 5000;

const PRIORITY_LABELS = Object.freeze(
    {
        1: 'Low',
        2: 'Medium',
        3: 'High'
    }
);

const elements = {
    form: document.getElementById('task-form'),
    formHeading: document.getElementById('form-heading'),
    formMessage: document.getElementById('form-message'),
    listMessage: document.getElementById('list-message'),
    taskList: document.getElementById('task-list'),
    overdueTotal: document.getElementById('overdue-total'),
    overdueBreakdown:
        document.getElementById('overdue-breakdown'),
    taskId: document.getElementById('task-id'),
    title: document.getElementById('title'),
    description: document.getElementById('description'),
    priority: document.getElementById('priority'),
    dueDate: document.getElementById('due-date'),
    cancelEdit: document.getElementById('cancel-edit'),
    filterCompletion:
        document.getElementById('filter-completion'),
    filterPriority: document.getElementById('filter-priority'),
    sortKey: document.getElementById('sort-key')
};

// -- 2. Small utilities -----------------------------------

function priorityLabel(value)
{
    return PRIORITY_LABELS[Number(value)] || 'Unknown';
}

// Write a status message and toggle the error class.
// textContent is used so no markup is interpreted.
function setMessage(element, text, isError)
{
    element.textContent = text;
    element.classList.toggle('error', Boolean(isError));
}

// Read the current filter and sort state.
function currentState()
{
    return {
        completion: elements.filterCompletion.value,
        priority: elements.filterPriority.value,
        sort: elements.sortKey.value
    };
}

// A task is overdue when it is incomplete and its due
// date is earlier than today (PO, section 5.8). The
// comparison uses the client date for display only,
// and the server count remains the source of truth
// (see audit finding F-007).
function isOverdue(task)
{
    if (Number(task.is_completed) === 1 || !task.due_date)
    {
        return false;
    }

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const due = new Date(task.due_date + 'T00:00:00');

    return due.getTime() < today.getTime();
}

// -- 3. API layer -----------------------------------------

// Send a request to main.php and return the parsed
// JSON body. Network and parse failures are raised as
// thrown errors so callers can report them.
async function request(action, payload)
{
    let response;

    try
    {
        response = await fetch(
            ENDPOINT,
            {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(
                    Object.assign({ action }, payload || {})
                )
            }
        );
    }
    catch (networkError)
    {
        throw new Error(
            'Network error. Please check the server.'
        );
    }

    try
    {
        return await response.json();
    }
    catch (parseError)
    {
        throw new Error('Server returned an invalid response.');
    }
}

// -- 4. Rendering layer -----------------------------------

function buildButton(label, handler)
{
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = label;
    button.addEventListener('click', handler);
    return button;
}

function buildTaskRow(task)
{
    const item = document.createElement('li');
    item.className = 'task-row';
    item.dataset.id = String(task.id);

    if (Number(task.is_completed) === 1)
    {
        item.classList.add('completed');
    }

    if (isOverdue(task))
    {
        item.classList.add('overdue');
    }

    const title = document.createElement('span');
    title.className = 'task-title';
    title.textContent = task.title;
    item.appendChild(title);

    const priority = document.createElement('span');
    priority.className =
        'task-priority priority-' + Number(task.priority);
    priority.textContent = priorityLabel(task.priority);
    item.appendChild(priority);

    const due = document.createElement('span');
    due.className = 'task-due';
    due.textContent = task.due_date
        ? 'Due ' + task.due_date
        : 'No due date';
    item.appendChild(due);

    const actions = document.createElement('span');
    actions.className = 'task-actions';
    actions.appendChild(
        buildButton('Edit', () => startEdit(task))
    );

    if (Number(task.is_completed) === 0)
    {
        actions.appendChild(
            buildButton(
                'Complete',
                () => completeTask(task.id)
            )
        );
    }

    actions.appendChild(
        buildButton('Delete', () => deleteTask(task.id))
    );

    item.appendChild(actions);
    return item;
}

function renderTasks(tasks)
{
    elements.taskList.textContent = '';

    if (!Array.isArray(tasks) || tasks.length === 0)
    {
        setMessage(elements.listMessage, 'No tasks to show.', false);
        return;
    }

    setMessage(elements.listMessage, '', false);
    tasks.forEach(
        (task) => elements.taskList.appendChild(buildTaskRow(task))
    );
}

function renderOverdue(summary)
{
    const total = summary && typeof summary.total === 'number'
        ? summary.total
        : 0;

    elements.overdueTotal.textContent = String(total);
    elements.overdueBreakdown.textContent = '';

    if (!summary || !Array.isArray(summary.by_priority))
    {
        return;
    }

    summary.by_priority.forEach(
        (row) =>
        {
            const item = document.createElement('li');
            item.textContent =
                priorityLabel(row.priority) + ': ' + row.total;
            elements.overdueBreakdown.appendChild(item);
        }
    );
}

// -- 5. Event handlers ------------------------------------

async function refresh()
{
    try
    {
        const data = await request('list', currentState());

        if (!data.success)
        {
            setMessage(elements.listMessage, data.message, true);
            return;
        }

        renderTasks(data.data.tasks);
        renderOverdue(data.data.overdue);
    }
    catch (error)
    {
        setMessage(elements.listMessage, error.message, true);
    }
}

function resetForm()
{
    elements.form.reset();
    elements.taskId.value = '';
    elements.formHeading.textContent = 'Add Task';
    elements.cancelEdit.hidden = true;
    setMessage(elements.formMessage, '', false);
}

// Client-side validation before submit (PO, section 3.3).
// The server remains authoritative (PO, section 6). The
// description bound mirrors main.php (F-006).
function validateForm()
{
    const title = elements.title.value.trim();

    if (title === '')
    {
        return 'Title is required.';
    }

    if (title.length > MAX_TITLE_LENGTH)
    {
        return 'Title is too long.';
    }

    const description = elements.description.value.trim();

    if (description.length > MAX_DESCRIPTION_LENGTH)
    {
        return 'Description is too long.';
    }

    return '';
}

async function submitForm(event)
{
    event.preventDefault();

    const validationError = validateForm();

    if (validationError !== '')
    {
        setMessage(elements.formMessage, validationError, true);
        return;
    }

    const editing = elements.taskId.value !== '';
    const payload = {
        title: elements.title.value.trim(),
        description: elements.description.value.trim(),
        priority: Number(elements.priority.value),
        due_date: elements.dueDate.value === ''
            ? null
            : elements.dueDate.value
    };

    if (editing)
    {
        payload.id = Number(elements.taskId.value);
    }

    try
    {
        const data = await request(
            editing ? 'update' : 'create',
            payload
        );

        if (!data.success)
        {
            setMessage(elements.formMessage, data.message, true);
            return;
        }

        setMessage(elements.formMessage, data.message, false);
        resetForm();
        await refresh();
    }
    catch (error)
    {
        setMessage(elements.formMessage, error.message, true);
    }
}

function startEdit(task)
{
    elements.taskId.value = String(task.id);
    elements.title.value = task.title || '';
    elements.description.value = task.description || '';
    elements.priority.value = String(task.priority || 2);
    elements.dueDate.value = task.due_date || '';
    elements.formHeading.textContent = 'Edit Task';
    elements.cancelEdit.hidden = false;
    setMessage(elements.formMessage, '', false);
    elements.title.focus();
}

async function completeTask(id)
{
    try
    {
        const data = await request('complete', { id });

        if (!data.success)
        {
            setMessage(elements.listMessage, data.message, true);
            return;
        }

        await refresh();
    }
    catch (error)
    {
        setMessage(elements.listMessage, error.message, true);
    }
}

async function deleteTask(id)
{
    if (!window.confirm('Delete this task permanently?'))
    {
        return;
    }

    try
    {
        const data = await request('delete', { id });

        if (!data.success)
        {
            setMessage(elements.listMessage, data.message, true);
            return;
        }

        await refresh();
    }
    catch (error)
    {
        setMessage(elements.listMessage, error.message, true);
    }
}

// -- 6. Initialization ------------------------------------

elements.form.addEventListener('submit', submitForm);
elements.cancelEdit.addEventListener('click', resetForm);
elements.filterCompletion.addEventListener('change', refresh);
elements.filterPriority.addEventListener('change', refresh);
elements.sortKey.addEventListener('change', refresh);

refresh();