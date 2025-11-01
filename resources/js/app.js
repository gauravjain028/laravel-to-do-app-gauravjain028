import './bootstrap';

// In-place editing functionality (BONUS)
document.addEventListener('DOMContentLoaded', function() {
    // Get data from window object (set by Blade template)
    const tasks = window.tasksData || [];
    const csrfToken = window.csrfToken || '';
    const currentStatus = window.currentStatus || '';

    const taskItems = document.querySelectorAll('.task-item');
    
    taskItems.forEach(item => {
        const taskDisplay = item.querySelector('.task-display');
        const taskId = parseInt(item.dataset.taskId);

        // Make the entire task display area clickable
        if (taskDisplay && !taskDisplay.closest('.editing-form')) {
            taskDisplay.addEventListener('click', function(e) {
                // Don't trigger if clicking on a button or form inside
                if (e.target.tagName === 'BUTTON' || e.target.closest('form')) {
                    return;
                }
                
                if (!item.querySelector('.editing-form')) {
                    enableEditing(item, taskId, tasks, csrfToken, currentStatus);
                }
            });
        }
    });

    // Handle cancel buttons
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('cancel-edit')) {
            location.reload();
        }
    });

    function enableEditing(item, taskId, tasks, csrfToken, currentStatus) {
        const taskDisplay = item.querySelector('.task-display');
        const currentTask = tasks.find(t => t.id === taskId);

        if (!currentTask || !taskDisplay) return;

        const description = currentTask.description || '';
        const dueDate = currentTask.due_date || '';

        // Hide the done button if it exists
        const doneForm = item.querySelector('form:not(.editing-form)');
        if (doneForm) {
            doneForm.style.display = 'none';
        }

        // Create the edit form
        const editForm = document.createElement('form');
        editForm.method = 'POST';
        editForm.action = '/tasks/' + taskId;
        editForm.className = 'form flex-1 flex gap-2 items-center editing-form';
        
        // CSRF token
        const tokenInput = document.createElement('input');
        tokenInput.type = 'hidden';
        tokenInput.name = '_token';
        tokenInput.value = csrfToken;
        editForm.appendChild(tokenInput);

        // Method spoofing for PATCH
        const methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = '_method';
        methodInput.value = 'PATCH';
        editForm.appendChild(methodInput);

        // Status filter preservation
        if (currentStatus) {
            const statusInput = document.createElement('input');
            statusInput.type = 'hidden';
            statusInput.name = 'status';
            statusInput.value = currentStatus;
            editForm.appendChild(statusInput);
        }

        // Description input
        const descInput = document.createElement('input');
        descInput.type = 'text';
        descInput.name = 'description';
        descInput.value = description;
        descInput.className = 'flex-1';
        descInput.required = true;
        descInput.autofocus = true;
        editForm.appendChild(descInput);

        // Due date input
        const dateInput = document.createElement('input');
        dateInput.type = 'date';
        dateInput.name = 'due_date';
        dateInput.value = dueDate;
        dateInput.className = 'w-40';
        editForm.appendChild(dateInput);

        // Save button
        const saveBtn = document.createElement('button');
        saveBtn.type = 'submit';
        saveBtn.className = 'btn-sm-outline';
        saveBtn.textContent = 'Save';
        editForm.appendChild(saveBtn);

        // Cancel button
        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'btn-sm-outline cancel-edit';
        cancelBtn.textContent = 'Cancel';
        cancelBtn.addEventListener('click', function() {
            location.reload();
        });
        editForm.appendChild(cancelBtn);

        // Replace the display with the form
        taskDisplay.replaceWith(editForm);

        // Focus on the description input
        descInput.focus();
        descInput.select();
    }
});
