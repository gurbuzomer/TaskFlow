# Taxonomy

**Summary:** The manage screen holds statuses, task groups, categories, projects, topics, people, Tasks page defaults, and full work backups. List tabs use the same card, field, and color chip as Settings. A project or topic can have no category. A task or report can hold any number of categories, projects, topics, and people links.
**Libraries:** Livewire, Flux
**Links:** [[Index]], [[Application]], [[Task_Flow]]

## Record types

- A category is the optional parent of a project and a topic.
- A project or topic can use **No category**. In the task and report window both are chosen independently of the selected category. If the category is empty, choosing a project or topic that has a category fills it in.
- A person name looks like `Ali` or `ayse.yilmaz`. `@` in the entry field suggests from this list. People have `is_active` like other tags. Active people appear in `@` suggestions. Saving a task or report syncs matching people into pivots (`person_task`, `activity_person`). Deleting a person removes the links; the `@` text in titles stays.
- A task group stores a name, color, and order. The last group cannot be deleted. Tasks from a deleted group move to the first remaining group.
- A status title is saved when the field loses focus or when Enter is pressed. An empty name, a name over 40 characters, or a duplicate is reverted.
- An inactive record stays on old rows and drops out of the lists used for new choices.
- Deleting a category, project, or topic removes that record. Tasks and reports stay. Only that tag is cleared; their other tags stay. A deleted category also clears itself from its projects and topics; those records stay.
- The Settings tab stores the default Tasks time range: All time, 1 year, 6 months, 3 months, 2 months, 1 month, 2 weeks, 1 week. With no saved value, 6 months is used. A choice on the page overrides that for the current session only.
- Table view on the same tab shows project, category, and topic in one **Tags** column or in separate columns on Tasks and Meeting. With no saved value, Tags is used. The Tags column opens to the widest tag row on the page, across every task and task group. Labels sit next to each other with a small gap. History pages that use the same table follow this choice.
- The same tab stores the color for a new project and topic. With no saved value, both use link blue `#0073ea`. A color set later in Manage changes only that record.
- Backup on Settings downloads SQL or JSON for work tables (tasks, reports, tags, people, settings). JSON can be imported on the same screen and replaces that work data. Sign-in users stay out of the file.
