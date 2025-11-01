@extends('layout')

@section('content')
    <section>
        <form method="POST" action="/tasks{{ $currentStatus ? '?status=' . $currentStatus : '' }}" class="form grid gap-6">
            @csrf
            <div class="grid gap-2">
                <label for="task_description">Description</label>
                <div class="grid grid-cols-[1fr_180px] gap-2">
                    <input type="text" id="task_description" name="description" placeholder="describe the task..." tabindex="1" autofocus value="{{ old('description') }}">
                    <button type="submit" class="btn" tabindex="3">Add</button>
                </div>
                @error('description')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-2">
                <label for="task_due_date">Due date</label>
                <input type="date" id="task_due_date" name="due_date" tabindex="2" value="{{ old('due_date') }}">
                @error('due_date')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </form>
    </section>

    <hr>

    <section>
        <form method="GET" action="/" class="form flex gap-2 mb-6">
            <label for="filter_status">Filter tasks</label>
            <select id="filter_status" name="status">
                <option value="" {{ $currentStatus === '' ? 'selected' : '' }}>All</option>
                <option value="open" {{ $currentStatus === 'open' ? 'selected' : '' }}>Open</option>
                <option value="overdue" {{ $currentStatus === 'overdue' ? 'selected' : '' }}>Overdue</option>
            </select>
            <button type="submit" class="btn">Filter</button>
        </form>

        <ul class="grid gap-4">
            @foreach($tasks as $task)
                <li class="flex items-center gap-4 task-item {{ session('newTaskId') == $task->id ? 'newly-added' : '' }}" data-task-id="{{ $task->id }}">
                    @if($task->editing ?? false)
                        {{-- In-place editing form --}}
                        <form method="POST" action="/tasks/{{ $task->id }}" class="form flex-1 flex gap-2 items-center">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $currentStatus }}">
                            <input type="text" name="description" value="{{ $task->description }}" class="flex-1" required>
                            <input type="date" name="due_date" value="{{ $task->due_date ? $task->due_date->format('Y-m-d') : '' }}" class="w-40">
                            <button type="submit" class="btn-sm-outline">Save</button>
                            <button type="button" class="btn-sm-outline cancel-edit">Cancel</button>
                        </form>
                    @else
                        <div class="flex flex-col gap-1 mr-auto task-display" data-task-id="{{ $task->id }}" style="cursor: pointer;">
                            <p class="text-sm font-medium leading-none {{ $task->done ? 'line-through' : '' }} task-description">{{ $task->description }}</p>
                            @if($task->due_date)
                                <p class="text-sm font-muted leading-none {{ $task->done ? 'line-through' : '' }} task-due-date">
                                    {{ $task->due_date->format('d-m-Y') }}
                                    @if(!$task->done && $task->due_date->isPast())
                                        <span class="text-red-600">(Overdue)</span>
                                    @endif
                                </p>
                            @endif
                        </div>

                        @if(!$task->done)
                            <form method="POST" action="/tasks/{{ $task->id }}" class="form">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="done" value="1">
                                <input type="hidden" name="status" value="{{ $currentStatus }}">
                                <button type="submit" class="btn-sm-outline">Done</button>
                            </form>
                        @endif
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    <script>
        // Pass data to JavaScript
        window.tasksData = @json($tasksForJs);
        window.csrfToken = @json(csrf_token());
        window.currentStatus = @json($currentStatus);
    </script>
@endsection
