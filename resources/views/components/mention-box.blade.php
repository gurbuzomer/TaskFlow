@props(['people' => [], 'contexts' => [], 'bindContext' => false, 'shared' => false])

@php
    $peopleExpr = $shared ? "mentionCatalog('people')" : \Illuminate\Support\Js::from(array_values($people));
    $contextExpr = $shared ? "mentionCatalog('contexts')" : \Illuminate\Support\Js::from(array_values($contexts));
@endphp

<div
    {{ $attributes->merge(['style' => 'position: relative;']) }}
    x-data="mentionBox({!! $peopleExpr !!}, {!! $contextExpr !!}, {{ $bindContext ? 'true' : 'false' }})"
    x-on:input="scan($event)"
    x-on:keydown.capture="onKey($event)"
>
    {{ $slot }}
    <template x-teleport="body">
    <div
        x-show="open"
        x-cloak
        x-ref="menu"
        style="position: fixed; z-index: 70;"
        class="max-h-40 overflow-auto rounded-xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900"
    >
        <template x-for="(person, index) in items" :key="index + '-' + (person.create || person.key || mark) + person.name">
            <button
                type="button"
                class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800"
                :class="index === active ? 'bg-zinc-100 dark:bg-zinc-800' : ''"
                x-on:mousedown.prevent="pick(person)"
            >
                <span x-text="person.label"></span>
                <span class="text-xs text-zinc-500" x-text="person.hint || (mark + person.name)"></span>
            </button>
        </template>
    </div>
    </template>
</div>
