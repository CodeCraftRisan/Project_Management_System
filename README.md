# Project Management System

[![CI](https://github.com/CodeCraftRisan/Project_Management_System/actions/workflows/ci.yml/badge.svg?branch=Develop)](https://github.com/CodeCraftRisan/Project_Management_System/actions/workflows/ci.yml)

A shared workspace for tracking projects, assigning tasks and comparing individual progress with team totals. Laravel handles routing, validation and persistence. Inertia connects the controllers to a React interface styled with Tailwind CSS.

**Start exploring** · [Dashboard](resources/js/Pages/Dashboard.jsx) · [Task workflow](app/Http/Controllers/TaskController.php) · [Feature tests](tests/Feature/ProjectWorkflowTest.php) · [Setup](#local-setup)

## A workflow to try

Imagine a team preparing a new office. The project lead needs to know which tasks are still pending and who is responsible for them.

| Step | Action | What to check |
| --- | --- | --- |
| 1 | Add an **Office rollout** project with status **Pending**. | Leave the deadline blank. No date should be inferred. |
| 2 | Create a high-priority task called **Check inventory** and assign it to yourself. | The task appears in the project and in **My Tasks**. |
| 3 | Assign a second task to a different user. | **All Tasks** includes both. **My Tasks** only includes your assignments. |
| 4 | Filter **My Tasks** by status, then sort by deadline. | The view stays scoped to your account. |
| 5 | Mark **Check inventory** as completed. | The dashboard updates your completed count and removes the task from active work. |

The dashboard shows counts for pending, in-progress and completed tasks, plus the ten most recently created active assignments. Project and task records retain their creator and last editor. A project with linked tasks must be emptied by moving or deleting those tasks before it can be removed.

## Local setup

Use PHP 8.3 with Composer 2, PDO SQLite, DOM, mbstring and GD, plus Node.js 22 and npm. These versions match [CI](.github/workflows/ci.yml). The commands below assume a fresh clone and a local SQLite database.

```sh
git clone --branch Develop https://github.com/CodeCraftRisan/Project_Management_System.git
cd Project_Management_System
php -r "if (!file_exists('.env')) copy('.env.example', '.env');"
composer install
npm ci
php artisan key:generate
php -r "if (!file_exists('database/database.sqlite')) touch('database/database.sqlite');"
php artisan migrate
php artisan storage:link
npm run build
php artisan serve
```

Open [the local app](http://127.0.0.1:8000). Register with a test address. With the default log mailer, open the verification link from the latest message in `storage/logs/laravel.log` in the same browser. For a second assignee, use **Users** with fictional data. No database seed is required.

For live frontend changes, run `npm run dev` in a second terminal alongside the PHP server. Keep your application key, environment file, verification links and logs private.

## How the application fits together

```mermaid
flowchart TD
  UI["React pages and Inertia forms"] --> Routes["Laravel web routes"]
  Routes --> Auth["Authentication and email verification"]
  Auth --> Controllers["Controllers and form requests"]
  Controllers --> Models["Eloquent models"]
  Models --> DB[("SQLite by default")]
  Controllers --> Files["Public image storage"]
  Controllers --> Resources["Inertia page props"]
  Resources --> UI
```

| Area | Implementation |
| --- | --- |
| Page access | [Web routes](routes/web.php) group project, task, user and dashboard routes behind authentication and email verification. |
| Relationships | A [project](app/Models/Project.php) has many [tasks](app/Models/Task.php). Each task references one project, an assignee, a creator and a last editor. |
| Lists | [ListQuery](app/Support/ListQuery.php) validates sort fields and filters, breaks ties by ID and keeps filters across pages of ten results. |
| Dashboard | [DashboardController](app/Http/Controllers/DashboardController.php) calculates personal and team counts in one grouped query. |
| Browser controls | [Table controls](resources/js/tableControls.js) preserve the current route and reset pagination when a filter changes. |

## Verification

Run these from the repository root after installing dependencies and building the frontend.

| Command | Coverage |
| --- | --- |
| `npm test` | Node tests for scoped navigation, sorting, filter removal and keyboard search |
| `npm run build` | Vite production bundle, including React imports |
| `php artisan test` | Pest suite covering account flows, projects, task assignment, validation, dashboard totals and file handling |
| `php artisan test --filter=ProjectWorkflowTest` | Focused project and task regression suite |

The PHP suite uses a separate in-memory SQLite database. Uploaded images in the file test use a fake disk. CI runs on pushes and pull requests targeting `Develop` and `main`. The JavaScript tests exercise navigation logic without launching a browser.

## Scope and limitations

This is a shared-workspace application. Verified users share project and user-management routes. **My Tasks** is a filtered view, not a project permission boundary. Use fictional data locally. Before a public rollout, define authorization policies for user administration and project access, review dependencies and decide which uploads may be public.

## Project information

Maintained by [CodeCraftRisan](https://github.com/CodeCraftRisan) with [repository contributors](https://github.com/CodeCraftRisan/Project_Management_System/graphs/contributors). The project declares the MIT license in [composer.json](composer.json).
