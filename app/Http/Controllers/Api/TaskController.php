<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\TaskStoreRequest;
use App\Http\Requests\TaskUpdateRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TaskController extends Controller
{
    public function index(Request $request)
    {
        $tasks = Task::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return TaskResource::collection($tasks);
    }

    public function store(TaskStoreRequest $request)
    {
        $data = $request->validated();

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('tasks', 'public');
        }

        $task = Task::create([
            'user_id' => $request->user()->id,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'is_done' => $data['is_done'] ?? false,
            'image_path' => $imagePath,
        ]);

        return (new TaskResource($task))->response()->setStatusCode(201);
    }

    public function show(Request $request, Task $task)
    {
        $this->authorizeOwner($request, $task);
        return new TaskResource($task);
    }

    public function update(TaskUpdateRequest $request, Task $task)
    {
        $this->authorizeOwner($request, $task);

        $data = $request->validated();

        if ($request->hasFile('image')) {
            if ($task->image_path) {
                Storage::disk('public')->delete($task->image_path);
            }
            $task->image_path = $request->file('image')->store('tasks', 'public');
        }

        $task->fill([
            'title' => $data['title'] ?? $task->title,
            'description' => array_key_exists('description', $data) ? $data['description'] : $task->description,
            'is_done' => $data['is_done'] ?? $task->is_done,
        ])->save();

        return new TaskResource($task);
    }

    public function destroy(Request $request, Task $task)
    {
        $this->authorizeOwner($request, $task);

        if ($task->image_path) {
            Storage::disk('public')->delete($task->image_path);
        }

        $task->delete();
        return response()->json(['message' => 'تسک با موفقیت حذف شد.']);
    }

    private function authorizeOwner(Request $request, Task $task): void
    {
        abort_unless($task->user_id === $request->user()->id, 403, 'شما اجازه دسترسی به این تسک را ندارید.');
    }
}
