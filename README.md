# TaskFlow

A Laravel app for tasks, subtasks, and reports in one list. Records link to projects, topics, categories, and people. Each install has its own database. Cloning the repo does not copy anyone else's tasks.

## Tasks

The task list groups work and shows status, deadline, and tags on each row. `@` in a title picks a person. `#` picks a project, topic, or category.

![Task list grouped by week, product, and design, with status, deadline, and tags](screenshots/app_flow.png)

- Subtasks stay under their parent.
- Search, a time range, and hiding finished work narrow the list.
- The meeting screen opens the same list with subtasks collapsed.
- Export downloads the visible list as a PDF or sends it by email.
- Stats, an activity report, and history pages cover people, projects, topics, and categories.
- A presentation link does not ask for a login. The token in the address is enough.

## Manage

Statuses, task groups, categories, projects, topics, and people are edited on one screen. Inactive records stay on old rows and drop out of new choices.

![Manage screen with status names, colors, and the switches for completes, cancels, and active](screenshots/app_manage.png)

## Requirements

- Docker Desktop
- PHP 8.2 and Composer
- Git

The built interface is already in the repo. Node is not required for the first run.

## Setup

From the project folder:

```bash
composer install
copy .env.example .env
```

On macOS and Linux, the second line is `cp .env.example .env`.

Set these in `.env`:

- `APP_USER_NAME`
- `APP_USER_EMAIL`
- `APP_USER_PASSWORD`

Then:

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan db:seed
```

Open http://localhost:9876

Sign in with the email and password from `.env`. `db:seed` also loads sample tasks and replaces any tasks already stored. Do not run it again during normal use.

## Updates

```bash
git pull
./vendor/bin/sail artisan migrate
```

Your `.env` file and database stay in place. `git pull` updates the program files only.

## Development

Tests run with the PHP inside Sail:

```bash
composer test
```

After changing the interface, build it:

```bash
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

## License

MIT
