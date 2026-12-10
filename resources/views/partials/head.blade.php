<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />

<title>{{ $title ?? config('app.name') }}</title>

<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

<style>
    [x-cloak] { display: none !important; }
    .when-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
        gap: 0.75rem;
    }
    .when-grid input[type="date"],
    .when-grid input[type="time"] {
        min-width: 0;
        width: 100%;
        max-width: 100%;
    }
    .task-row__name { flex-wrap: wrap; }
    .task-row__details { order: 3; flex: 1 0 100%; min-width: 0; white-space: normal; }
    .rich-editor { display: grid; gap: 0.35rem; }
    .rich-editor__label { color: #71717a; font-size: 0.875rem; }
    .rich-editor__toolbar { display: flex; flex-wrap: wrap; gap: 0.25rem; }
    .rich-editor__toolbar button {
        min-width: 2rem; height: 2rem; padding: 0 0.5rem; border: 1px solid #e4e4e7; border-radius: 0.5rem;
        background: #fff; color: #3f3f46; font-size: 0.8rem; cursor: pointer;
    }
    .rich-editor__toolbar button:hover { background: #f4f4f5; }
    .rich-editor__area {
        min-height: 7.5rem; padding: 0.65rem 0.75rem; border: 1px solid #e4e4e7; border-radius: 0.75rem;
        background: #fff; color: #18181b; line-height: 1.45; outline: none;
    }
    .rich-editor__area:focus { border-color: #2563eb; }
    .rich-editor__area.is-empty:before { content: attr(data-placeholder); color: #a1a1aa; }
    .rich-text, .rich-editor__area { overflow-wrap: anywhere; }
    .rich-text p, .rich-editor__area p { margin: 0.15rem 0; }
    .rich-text ul, .rich-editor__area ul { margin: 0.25rem 0; padding-left: 1.4rem; list-style: disc outside; }
    .rich-text ol, .rich-editor__area ol { margin: 0.25rem 0; padding-left: 1.4rem; list-style: decimal outside; }
    .rich-text li, .rich-editor__area li { display: list-item; }
    .rich-text table, .rich-editor__area table { width: 100%; margin: 0.4rem 0; border-collapse: collapse; }
    .rich-text td, .rich-text th, .rich-editor__area td, .rich-editor__area th {
        border: 1px solid #d4d4d8; padding: 0.3rem 0.45rem; vertical-align: top; text-align: left;
    }
    .rich-text a, .rich-editor__area a { color: #1d4ed8; text-decoration: underline; }
    .dark .rich-editor__toolbar button, .dark .rich-editor__area { background: #09090b; color: #fafafa; border-color: #3f3f46; }
    .dark .rich-text { color: #e4e4e7; }
</style>

@vite(['resources/css/app.css', 'resources/js/app.js'])
@fluxAppearance

<style>
    @media (max-width: 1023px) {
        .task-group { min-width: 0; margin-bottom: 28px; }
        .task-group__head { display: none; }
        .task-group__sorts { display: flex; gap: 8px; margin: 0 0 8px; }
        .task-group__sorts .task-group__sort { width: auto; padding: 6px 10px; border: 1px solid #d0d4e4; border-radius: 999px; background: #fff; }
        .task-row, .task-row.task-row--history {
            display: flex; flex-wrap: wrap; align-items: center; gap: 8px 10px;
            grid-template-columns: none; min-width: 0; padding: 10px 12px;
        }
        .task-row__cell { width: auto; min-height: 0; padding: 0; border-left: 0; justify-content: flex-start; }
        .task-row__name { order: 1; flex: 1 1 calc(100% - 7.5rem); min-width: 0; padding-left: 0; }
        .task-row--sub .task-row__name { padding-left: 1.15rem; }
        .task-row > .task-row__cell:last-child:not(.task-row__name) { order: 2; flex: 0 0 auto; margin-left: auto; }
        .task-row__cell:not(.task-row__name):not(:last-child) { order: 3; flex: 0 1 auto; max-width: 100%; min-width: 0; }
        .task-row__cell--blank { display: none; }
        .task-row__title { white-space: normal; overflow: visible; text-overflow: clip; }
        .task-group__title { overflow-wrap: break-word; }
        .task-row.task-row--history { flex-direction: column; align-items: stretch; }
        .task-row.task-row--history > .task-row__cell { flex: 1 1 auto; max-width: 100%; margin-left: 0; }
        .status-menu { width: auto; height: auto; min-height: 0; }
        .status-cell { width: auto; height: auto; min-height: 28px; line-height: 28px; padding: 0 10px; border-radius: 4px; }
    }
</style>
