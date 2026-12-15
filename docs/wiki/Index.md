# Index

**Summary:** Map of the TaskFlow knowledge graph. Read this page and the linked notes before planning a change.
**Libraries:** Laravel, Livewire, Flux, Alpine, PHPUnit
**Links:** [[Application]], [[Task_Flow]], [[Taxonomy]], [[Test_Setup]]

## Map

- [[Application]] — how to run the app, sign-in, and page paths
- [[Task_Flow]] — tasks, reports, and task groups
- [[Taxonomy]] — categories, projects, topics, and people
- [[Test_Setup]] — `composer test`

## Scope

This skeleton was created on 2026-12-08. Individual class and Blade files are not indexed one by one yet. INGEST adds a note for each unit that does not have one and links it here.

## Operations

- **INGEST** indexes code that has no wiki note and updates this page.
- **SYNC** updates the note for a changed, added, or removed unit. A removed module is marked `[DEPRECATED]`. Broken `[[links]]` are removed.
- **QUERY** reads this page and the related notes before planning new work.

## Changelog

- 2026-12-15 — Local Sail uses PHP 8.4, matching CI and production. [[Application]] [[Test_Setup]]
- 2026-12-15 — Tasks soft-delete with Undo. Deadline and flag filters sit beside the activity timeframe. Critical and Warning marks filter. People link through pivots; Manage exports SQL/JSON and imports JSON. Stats counts every linked project. [[Task_Flow]] [[Taxonomy]] [[Application]]
- 2026-12-15 — The Tags column matches the widest tag row on the page. It no longer adds the longest label of each kind together. [[Task_Flow]] [[Taxonomy]]
- 2026-12-15 — The Tasks time range includes 3 months and 2 months. [[Task_Flow]] [[Taxonomy]]
- 2026-12-15 — A task or report can hold any number of categories, projects, and topics. The Report action on a task opens a report with that task and its tags already selected. [[Task_Flow]] [[Taxonomy]]
- 2026-12-10 — Manage list tabs share the Settings card, field, and color chip. Behavior is unchanged. [[Taxonomy]]
- 2026-12-10 — Categories, projects, and topics can be deleted from Manage. Tasks and reports stay; the deleted tag is cleared. [[Taxonomy]]
- 2026-12-10 — README shows the Tasks and Manage screenshots. [[Application]]
- 2026-12-10 — Project text, README, and wiki notes are English. The public repo is a single `v1` commit. [[Application]]
- 2026-12-10 — Root `README.md` covers setup, updates, and the screens. [[Application]]
- 2026-12-10 — The app name is TaskFlow. [[Application]]
- 2026-12-10 — Page paths are English. [[Application]]
- 2026-12-10 — A Manage Statuses title is saved when the field loses focus. [[Taxonomy]]
- 2026-12-10 — `composer test` uses the PHP inside the Sail container, not the PHP on the Windows PATH. [[Test_Setup]]
- 2026-12-10 — The subtask box and the task edit title offer `@` and `#` suggestions, including create. [[Task_Flow]]
- 2026-12-10 — Meeting opens with subtasks collapsed. Collapse and Expand on a group affect only that group's subtasks. [[Task_Flow]]
- 2026-12-09 — Right-click on a task row: Set Critical, Unset Critical, and Copy Title. [[Task_Flow]]
- 2026-12-09 — Manage Settings lists one setting per row for Tasks and New records. [[Taxonomy]]
- 2026-12-09 — The export window chooses subtasks and details separately. [[Task_Flow]]
- 2026-12-09 — Export downloads the visible tasks as a PDF or sends that PDF by email. Mail settings live in the environment file. [[Task_Flow]]
- 2026-12-09 — Tags sit side by side. A missing kind does not leave a gap. [[Task_Flow]] [[Taxonomy]]
- 2026-12-09 — The Tags column is as wide as the longest project, category, and topic labels on the page. [[Task_Flow]] [[Taxonomy]]
- 2026-12-09 — Table view defaults to one Tags column. Separate columns restores the three columns. [[Task_Flow]] [[Taxonomy]]
- 2026-12-09 — A topic can be chosen on its own, the same way a project can. [[Task_Flow]] [[Taxonomy]]
- 2026-12-09 — Long project, category, and topic names are truncated. Narrow windows keep the row intact. [[Task_Flow]]
- 2026-12-09 — Details are not shown under the list row. They appear on hover, in edit, and on the task page. [[Task_Flow]]
- 2026-12-09 — The demo seeder replaces tasks, groups, categories, topics, projects, people, and reports with sample rows. The sign-in user stays. [[Application]]
- 2026-12-09 — The Tasks time range includes 2 weeks and 1 week. [[Task_Flow]] [[Taxonomy]]
- 2026-12-09 — Project and topic labels in titles use the record color. New records start from the Manage Settings default. [[Task_Flow]] [[Taxonomy]]
- 2026-12-09 — Tasks has search, a time range, group and subtask collapsing, and a wide report row. The default range is on the Manage Settings tab. [[Task_Flow]] [[Taxonomy]]
- 2026-12-09 — Finished roots whose deadline has passed stay hidden until Show finished is on. [[Task_Flow]]
- 2026-12-08 — The details box supports lists, table rows and columns, and Clear. [[Task_Flow]]
- 2026-12-08 — The new task or report window closes only with Cancel. [[Task_Flow]]
- 2026-12-08 — Choosing a `#` record closes the suggestion list. The next `#` opens it again. [[Task_Flow]]
- 2026-12-08 — Wiki skeleton and the `composer test` command were added.
