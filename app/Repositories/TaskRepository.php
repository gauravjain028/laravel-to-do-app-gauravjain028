<?php

namespace App\Repositories;

use App\Models\Task;
use Illuminate\Database\Eloquent\Collection;

class TaskRepository
{
    /**
     * Get tasks filtered by status and ordered properly
     *
     * @param string $status Filter status: 'overdue', 'open', or ''
     * 
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function getFilteredTasks(string $status = ''): Collection
    {
        $query = Task::query();

        // Apply filters
        if ($status === 'overdue') {
            $query->where('done', false)
                  ->whereNotNull('due_date')
                  ->where('due_date', '<', now()->toDateString());
        } elseif ($status === 'open') {
            $query->where('done', false);
        }

        // Order by: urgency first (tasks with due date, oldest first), 
        // then tasks without due date (latest created_at first),
        // then done tasks
        return $query->orderByRaw('
            CASE 
                WHEN done = 1 THEN 2
                WHEN due_date IS NOT NULL THEN 0
                ELSE 1
            END
        ')
        ->orderByRaw('CASE WHEN due_date IS NOT NULL THEN due_date ELSE NULL END ASC')
        ->orderBy('created_at', 'desc')
        ->get();
    }

    /**
     * Create a new task
     *
     * @param array $data Task data
     * 
     * @return \App\Models\Task
     */
    public function create(array $data): Task
    {
        return Task::create([
            'description' => $data['description'],
            'due_date'    => $data['due_date'] ?? null,
            'done'        => false,
        ]);
    }

    /**
     * Update a task
     *
     * @param \App\Models\Task $task
     * @param array $data Update data
     * 
     * @return bool
     */
    public function update(Task $task, array $data): bool
    {
        return $task->update($data);
    }

    /**
     * Mark a task as done
     *
     * @param \App\Models\Task $task
     * 
     * @return bool
     */
    public function markAsDone(Task $task): bool
    {
        return $task->update(['done' => true]);
    }

    /**
     * Prepare tasks data for JavaScript (for in-place editing)
     *
     * @param \Illuminate\Database\Eloquent\Collection $tasks
     * 
     * @return array
     */
    public function prepareTasksForJs(Collection $tasks): array
    {
        return $tasks->map(function($task) {
            return [
                'id'          => $task->id,
                'description' => $task->description,
                'due_date'    => $task->due_date ? $task->due_date->format('Y-m-d') : null,
                'done'        => $task->done,
            ];
        })->values()->toArray();
    }
}

