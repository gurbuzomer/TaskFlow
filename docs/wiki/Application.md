# Application

**Summary:** TaskFlow stores task and report rows with categories, projects, topics, and person links. Stats counts open work against every linked project, not only the first `project_id`. A signed-in user opens the flow, history, stats, meeting, and manage pages.
**Libraries:** Laravel 12, Livewire 3, Volt, Flux, Alpine, Sail
**Links:** [[Index]], [[Task_Flow]], [[Taxonomy]], [[Test_Setup]]

## Running

The local app runs on Sail with PHP 8.4 at `http://localhost:9876`. The database is MySQL inside the container. On Windows, `php artisan migrate` and `php artisan optimize` run inside Sail. Running `optimize` on the host caches Windows paths and the container cannot find the log folder.

## Pages

Paths that require a signed-in user with a verified email are in `routes/web.php`.

| Path | Page |
| --- | --- |
| `/flow` | [[Task_Flow]] |
| `/tasks/{task}` | Task page |
| `/activities` | Activity report |
| `/stats` | Stats |
| `/meeting` | Meeting |
| `/manage` | [[Taxonomy]] |
| `/people` | Redirects to the people list |
| `/people/{person}` | Person history |
| `/categories/{category}` | Category history |
| `/projects/{project}` | Project history |
| `/topics/{topic}` | Topic history |
| `/presentation/{token}` | Shared presentation, no sign-in |

The root path goes to the flow when a session exists, and to sign-in otherwise. Settings are Volt pages: profile, password, and appearance.
