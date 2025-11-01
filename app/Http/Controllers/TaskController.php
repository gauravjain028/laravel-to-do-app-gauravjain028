<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Repositories\TaskRepository;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    /**
     * Constructor
     *
     * @param \App\Repositories\TaskRepository $taskRepository
     */
    public function __construct(
        private readonly TaskRepository $taskRepository
    ) {}

    /**
     * List all tasks
     *
     * @param \Illuminate\Http\Request $request
     * 
     * @return \Illuminate\Contracts\View\View
     */
    public function index(Request $request)
    {
        $status = $request->query('status', '');

        $tasks = $this->taskRepository->getFilteredTasks($status);
        $tasksForJs = $this->taskRepository->prepareTasksForJs($tasks);

        return view('tasks.index', [
            'tasks' => $tasks,
            'tasksForJs' => $tasksForJs,
            'currentStatus' => $status,
        ]);
    }

    /**
     * Create a new task
     *
     * @param \Illuminate\Http\Request $request
     * 
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'description' => 'required|string|max:255',
            'due_date'    => 'nullable|date|after_or_equal:today',
        ], [
            'description.required'    => __('The description field is required.'),
            'due_date.after_or_equal' => __('The due date must not be in the past.'),
        ]);

        $task = $this->taskRepository->create($validated);

        $status = $request->query('status', '');
        $redirectUrl = '/';

        if ($status) {
            $redirectUrl .= '?status=' . $status;
        }

        return redirect($redirectUrl)
            ->with('newTaskId', $task->id);
    }

    /**
     * Update a task
     *
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\Task $task
     * 
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, Task $task)
    {
        $status = $request->input('status', '') ?: $request->query('status', '');
        $redirectUrl = '/';
        if ($status) {
            $redirectUrl .= '?status=' . $status;
        }

        // If it's a PATCH request to mark as done
        if ($request->has('done')) {
            $this->taskRepository->markAsDone($task);
            return redirect($redirectUrl);
        }

        // Otherwise, update description and/or due_date (for in-place editing)
        $validated = $request->validate([
            'description' => 'required|string|max:255',
            'due_date'    => 'nullable|date|after_or_equal:today',
        ], [
            'description.required'    => __('The description field is required.'),
            'due_date.after_or_equal' => __('The due date must not be in the past.'),
        ]);

        $this->taskRepository->update($task, [
            'description' => $validated['description'],
            'due_date'    => $validated['due_date'] ?? null,
        ]);

        return redirect($redirectUrl);
    }
}
