# Task_Flow

**Summary:** The flow page lists task groups and, at the bottom, reports. A task or report can carry any number of categories, projects, topics, and linked people. Search, an activity time range, a deadline view, and a flag filter narrow the list. Tasks soft-delete with a short Undo. Export still sends the visible list as a PDF; full work backups live on [[Taxonomy]] Settings.
**Libraries:** Livewire, Alpine, Flux
**Links:** [[Index]], [[Application]], [[Taxonomy]]

## Task groups

Groups are created on the manage screen. The default group is Tasks. Subtasks stay under the parent. Only root tasks are grouped and dragged. The sort control cycles through ascending, descending, and custom order. While sorting is on, a task can move to another group. Dragging inside a group applies when custom order is off.

With Show finished off, a root leaves the list when its own status and every subtask are complete or cancelled and the root deadline has passed. A row stays when the deadline has not arrived, there is no deadline, or a subtask is still open. The switch lasts for the session. If every task in a group is hidden, the row says "Finished tasks are hidden."

Collapse groups and Expand groups open or close every task group and the Reports section. Collapse and Expand on one group close or open every subtask in that group. The choice stays in the browser.

Meeting uses the same table and starts with subtasks closed. Collapse and Expand on a group affect only that group's subtasks. That choice lasts while the tab is open and is separate from the Tasks page.

The search box keeps rows whose title, details, context, status, or report text match as you type. A matching subtask stays with its root. The time range is All time, 1 year, 6 months, 3 months, 2 months, 1 month, 2 weeks, or 1 week. A task, subtask, or report appears when it has activity (`occurred_at`) or an update (`updated_at`) inside the range. With no session choice, the page uses the default on the [[Taxonomy]] Settings tab. That default is 6 months.

A separate Deadline control filters by due date: All deadlines, Overdue, Due this week, or No deadline. A separate Flags control keeps Critical only, Warning only, Flagged, or all. Both last for the session.

In Reports, the title also covers the Status and Deadline columns. The copy button next to the date copies the report title.

Right-clicking a task row opens a menu. Set Critical stores a red mark (`priority = critical`). Set Warning stores a yellow mark (`priority = warning`). Each Unset returns the row to normal. Copy Title copies the task title. Delete soft-deletes the task and its subtasks; Undo restores them for about ten seconds. The mark also shows on the task page title. Report rows do not have this menu.

Saving a task or report syncs `@` people from the title and details into `person_task` / `activity_person`. The `@` text stays in the title. The person page loads linked rows by that relation, not by scanning every title.

A `#` project or topic in a title is painted with that record's color. An `@` person link stays blue. The first color of a new project or topic is the default on the [[Taxonomy]] Settings tab.

Details do not sit under the list row. Hovering the title shows the full title and the details. A long project, category, or topic name is cut with `...` in its column. Hover shows the full name. With the default Table view on the [[Taxonomy]] Settings tab, every project, category, and topic sits together in one **Tags** column. The column is as wide as the widest tag row on the page, across every task and task group. Labels use their own width and sit next to each other. A row that does not carry every kind does not leave space at the end of the column. Separate columns brings the three columns back, and each cell lists every tag of that kind. Meeting uses the same table. The title column takes the remaining width. If the window is too narrow, the row wraps. The edit window opens saved details in the Details box. The task page shows the title and details, with activity under them.

## Export

Export takes the tasks and reports visible on the page. Search, the time range, and Show finished stay as they are. The window checks task groups and Reports. All and None change those checks together. Sub-tasks and Details are separate. When they are on, the PDF shows subtasks and details. Download saves the PDF. Send email sends it to the address you type. Delivery uses `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, and `MAIL_FROM_NAME` from `.env`. `MAIL_MAILER=log` writes the message to `storage/logs`.

## Entry

The new task or report window does not close when the empty area is clicked. It closes with Cancel. A new row can be a task or a report. `@` in Entry picks a person. `#` picks a project, topic, or category. If Context is empty, that choice is written into Context. If Context is already filled, a later choice does not replace it. A person, project, or topic that is not in the list can be created from the menu. A new project or topic is saved without a category. Choosing one `#` project, topic, or category closes the suggestions. The rest of the sentence does not suggest a new record. The next `#` opens the list again.

The subtask row in the Tasks table uses the same menu. The box opened with `+` offers `@` and `#` suggestions and create. The chosen text is written into the subtask title. The subtask keeps every category, project, and topic on the parent. The title in the task edit window uses the same menu. Categories, projects, and topics are already filled, so a `#` choice does not change those chips. The text is added to the title.

Saving a task requires at least one category. A report can be saved with only a project or only a topic. Each of those can be added more than once: choosing another category, project, or topic adds a chip instead of replacing the one already there. A project or topic from another category can sit beside any categories already chosen. If no category is selected yet, choosing a project or topic that has a category adds that category.

The Report action on a task row opens a new report with that task already chosen. Its categories, projects, and topics are selected too. On Tasks the window opens in place. On Meeting and history pages the same action opens Tasks with that report ready.

The details box shows list marks. With the cursor in a table, rows and columns can be added or removed. Clear deletes the whole detail after confirmation.
