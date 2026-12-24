# Personal Portfolio with Admin Dashboard

**IT 110: Web Systems and Technologies, Final Project**
Caraga State University
Developed by Charls Hidalgo

**Live site:** https://charls-portfolio.up.railway.app/

## Overview

This web application has two parts. The **public portfolio** presents my profile, skills and projects to visitors. The **private admin dashboard** lets me, as the portfolio owner, manage those projects and read messages sent through the contact form.

**Contents:** [Requirements](#project-requirements) · [Features](#features) · [Built with](#built-with) · [Setup](#setup) · [Demo account](#demo-owner-account) · [Database](#database) · [Screenshots](#screenshots) · [Browser checks](#browser-checks)

## Project requirements

| Requirement from the guide | Where it is met |
|---|---|
| Public portfolio with profile, skills and latest projects | Home page, `/` |
| Add, edit and delete projects from the sidebar | **Projects** and **New project** in the dashboard sidebar |
| Sign-in and owner-only management | Starter kit sign-in with the `manage-portfolio` permission |
| FormKit form and server-side validation | `ProjectForm.vue`, `StoreProjectRequest`, `UpdateProjectRequest` |
| Changes persist after refreshing | Records are saved in SQLite |
| Bonus: Hosting | [Live on Railway](https://charls-portfolio.up.railway.app/) |
| Bonus: Contact and Inbox | Contact form and `/admin/messages` |

## Features

| Module | What it does |
|---|---|
| Public portfolio | Shows profile, skills and the latest saved projects |
| Project management | Add, edit and delete projects, with an optional image (JPG, PNG or WebP, up to 2 MB) |
| Owner access | Only the owner account can open the dashboard and change projects |
| Contact and inbox (bonus) | Visitors send messages; the owner reads them and marks them as read |
| Appearance | Light, dark and system themes |

## Built with

Laravel 13, Vue (Laravel Vue Starter Kit), Inertia, FormKit and SQLite.

## Requirements

- PHP 8.3 or newer
- Composer
- Node.js 22.12 or newer, with npm

## Setup

1. Clone the project and install the packages.

   ```bash
   git clone https://github.com/charlshidalgo588/IT110Portfolio.git
   cd IT110Portfolio
   composer install
   npm install
   ```

2. Create your environment file and app key. On Windows Command Prompt, use `copy` instead of `cp`.

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. In `.env`, set the portfolio owner.

   ```dotenv
   PORTFOLIO_OWNER_EMAIL=charlshidalgo588@gmail.com
   ```

4. Set up the database. SQLite is the default, so no database server is needed. If asked to create the database file, answer **yes**.

   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```

5. Run the app, then open http://localhost:8000.

   ```bash
   composer run dev
   ```

## Demo owner account

The seeder in step 4 creates this account. Sign in at http://localhost:8000/login.

| Email | Password |
|---|---|
| charlshidalgo588@gmail.com | password |

This password is for local testing only. The live site uses a different password.

## Database

SQLite is used by default. The tables are created by the files in `database/migrations`.

| Table | Purpose | Main fields |
|---|---|---|
| `users` | Sign-in | `name`, `email`, `password` |
| `projects` | Portfolio projects | `title`, `description`, `category`, `project_url`, `image_path` |
| `messages` | Contact form submissions | `name`, `email`, `body`, `read_at` |

## Security and validation

- Admin routes require sign-in and the `manage-portfolio` permission.
- Project and message input is validated on the server with Laravel Form Requests.
- The contact form allows 3 messages per minute from one visitor to limit spam.

## Screenshots

### Public portfolio

**Profile and introduction**

![Portfolio home with profile and About me](docs/screenshots/portfolio-home.png)

**Latest projects, filtered by category**

![Projects section](docs/screenshots/projects.png)

**Skills**

![Skills grouped by area](docs/screenshots/skills.png)

**Contact form**

![Contact form](docs/screenshots/contact.png)

### Admin dashboard

**Overview:** project totals, monthly activity and categories

![Admin dashboard overview](docs/screenshots/dashboard.png)

**Manage projects:** search, edit and delete

![Project management page](docs/screenshots/manage-projects.png)

<details>
<summary><strong>More portfolio sections</strong> (services and work process)</summary>

**What I do**

![What I do](docs/screenshots/what-i-do.png)

**How I analyze data (sample data)**

![How I analyze data (sample data)](docs/screenshots/insights-data.png)

**How I develop web applications**

![How I develop web applications](docs/screenshots/insights-web.png)

**How I manage projects (sample plan)**

![How I manage projects (sample plan)](docs/screenshots/insights-projects.png)

</details>

## Browser checks

| Check | Expected result | Result |
|---|---|---|
| Add, edit and delete a project | Each change appears on the portfolio after a refresh | ✅ Passed |
| Submit a project without a title | A validation message appears and nothing is saved | ✅ Passed |
| Open the dashboard while signed out | The sign-in page appears | ✅ Passed |
| Open project management as a non-owner | Access is denied | ✅ Passed |
| Use the app at phone and desktop widths | Portfolio and dashboard are usable | ✅ Passed |

**Summary:** All browser checks passed. Project changes appeared on the public portfolio after refreshing, a project without a title was rejected with a validation message, management access was limited to the owner, and the layout was usable at phone and desktop widths.