<div>
@if ($show)
    <div class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-950/60 p-4 sm:items-center">
        <form wire:submit="save" class="w-full max-w-2xl space-y-4 rounded-3xl bg-white p-6 shadow-2xl dark:bg-zinc-900" style="max-height: 90vh; overflow-y: auto;">
            <div>
            <flux:heading size="lg">Update task</flux:heading>
            <flux:text class="mt-1">The earlier entry stays. This adds a new update line.</flux:text>
            </div>
            <x-mention-box :people="$mentionPeople" :contexts="$mentionContexts">
                <flux:textarea wire:model="title" label="Title" rows="3" placeholder="Use @ for a person, # for a project, topic, or category" />
            </x-mention-box>
            @error('title') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <div>
                <p class="mb-2 text-sm text-zinc-500">Status</p>
                <div class="flex flex-wrap gap-2">
                    @foreach (\App\Enums\TaskStatus::ordered() as $case)
                        @continue(! $case->isSelectable() && $status !== $case->value)
                        <button
                            type="button"
                            wire:click="$set('status', '{{ $case->value }}')"
                            class="text-xs font-semibold"
                            style="color: {{ $case->textColor() }}; background: {{ $case->backgroundColor() }}; border-radius: 0; padding: 0.45rem 0.95rem; {{ $status === $case->value ? 'outline: 2px solid '.$case->textColor().'; outline-offset: 1px;' : '' }}"
                        >{{ $case->label() }}</button>
                    @endforeach
                </div>
            </div>
            <div class="grid gap-3">
                <label class="grid gap-1 text-sm">
                    <span class="text-zinc-500">Category</span>
                    <select wire:model.live="categoryId" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                        @endforeach
                    </select>
                </label>
                @error('categoryId') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <div class="grid grid-cols-2 gap-3">
                    <label class="grid gap-1 text-sm">
                        <span class="text-zinc-500">Project</span>
                        <select wire:model="projectId" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                            <option value="">None</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->name }}{{ $project->category ? ' · '.$project->category->name : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="grid gap-1 text-sm">
                        <span class="text-zinc-500">Topic</span>
                        <select wire:model="topicId" class="rounded-lg border border-zinc-200 bg-white px-3 py-2 dark:border-zinc-700 dark:bg-zinc-950">
                            <option value="">None</option>
                            @foreach ($topics as $topic)
                                <option value="{{ $topic->id }}">{{ $topic->name }}{{ $topic->category ? ' · '.$topic->category->name : '' }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                @error('projectId') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                @error('topicId') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="when-grid">
                <flux:input wire:model="deadlineDate" type="date" label="Deadline" />
                <flux:input wire:model="deadlineTime" type="time" label="Time" />
            </div>
            <div class="when-grid">
                <flux:input wire:model="occurredDate" type="date" label="Update date" />
                <flux:input wire:model="occurredTime" type="time" label="Update time" />
            </div>
            <div wire:key="task-details-{{ $taskId }}">
                <x-rich-note :value="$note" label="Details" />
            </div>
            @error('note') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            <div class="flex justify-end gap-2">
                <flux:button type="button" wire:click="close">Cancel</flux:button>
                <flux:button type="submit" variant="primary">Save</flux:button>
            </div>
        </form>
    </div>
@endif
</div>
