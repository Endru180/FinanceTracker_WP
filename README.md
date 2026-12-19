# Mantra (Finance Tracker)

5th semester Web Programming (COMP6821001) project, Group 3.

**Live app:** https://mantra-24c8.onrender.com
The app runs on a free server that sleeps when idle, so the first load after a quiet period can take about a minute.

## Problem

Students and first-job earners usually keep their money in several places at once: cash, bank accounts and e-wallets. Each place has its own balance, so there is no single total. Checking them all is slow and it is easy to lose track of how much is really left this month. Without that picture they guess, which often leads to overspending and little or no savings.

## Solution

Mantra brings every account into one place. Users record income and expenses, group them by category, set monthly spending goals with reminders, and ask an AI advisor for practical suggestions based on their own numbers. The advisor only gives suggestions and cannot change any record.

**Target users:** students, first-job earners, and anyone who wants simple budgeting.

## Features
- Register, login and logout. Every app page requires a logged-in user (guests are redirected to the login page).
- Multiple accounts (cash, bank, e-wallet) with balances
- Record, search, filter, edit and delete income and expense transactions
- Private categories per user (income and expense), linked through a `category_user` pivot table
- Spending goals with reminders at 50%, 75%, 90% or a custom level (overall and per category)
- Dashboard with balance, monthly and daily summary, and top spending categories
- AI finance advisor (Groq LLM API) with saved chat history
- Light and dark mode
- Validation errors and success messages shown after every form action

## Test accounts

| Role | Email | Password |
|---|---|---|
| Normal user | `demo.mantraGroup3@example.com` | `dem0__M4nTR44123` |

Mantra has a single user role: every user manages only their own data. There is no admin role.
You can also register your own account at `/register`.

## Tech stack
Laravel 11, PostgreSQL (Supabase), Blade, Tailwind CSS, Alpine.js, Vite, Groq API. Deployed on Render with Docker.

## Run locally

Requirements:
- PHP 8.2+ with these extensions enabled in `php.ini`: `pdo_pgsql`, `pgsql`, `curl`, `mbstring`, `openssl`
- Composer
- Node.js and npm
- A PostgreSQL database (we use a shared Supabase project)

Steps:
1. Clone the repo and enter the folder.
2. `composer install`
3. `npm install`
4. Copy `.env.example` to `.env`, then `php artisan key:generate`
5. Fill in the database values in `.env`. Ask the person in charge privately for the shared Supabase credentials.
6. Add your own `GROQ_API_KEY` (create one at https://console.groq.com/keys).
7. `php artisan migrate` (the shared database is already migrated, so this normally does nothing)
8. In one terminal: `npm run dev`. In another: `php artisan serve`
9. Open http://127.0.0.1:8000 and log in or register.

### Important
- Never commit `.env`. It contains the database password and API keys.
- Never run `php artisan migrate:fresh` against the shared database. It deletes everyone's data.

## Contribution

| Member | NIM | Contribution |
|---|---|---|
| Andrew Frederick Iskandar | 2802410264 | Project setup and Supabase connection, Authentication, goals and categories, Renamed the app to Mantra and added the About page, Login protection: auth middleware on app pages, logout redirect, signup throttling and input limits, Automated tests for protected pages and login/logout, Docker deployment on Render, README and architecture overview |
| Jason Nicholas Rahardjo | 2802411411 | Implementation of the AI advisor feature, Assisted in redesigning the frontend display, Created a model and migrations for the Database, Backend bug fixing, Assisted in creating the PPT |
| Bryan Vincent | 2802557232 | Making the login and registration page, Designing the PPT, Made the demo video |
| Nataniel Valen Andriko | 2802519303 | Designing the website UI, Implementing the design on the front end, Basic back-end development, Creating and designing the presentation slides (PPT) |

## ERD
![ERD](docs/ERD.png)

## Architecture overview

Auto-generated from this repository with [GitDiagram](https://gitdiagram.com).

<details>
<summary>Show architecture diagram</summary>

<img src="docs/gitdiagram.png" alt="Mantra architecture diagram generated with GitDiagram" width="900">

</details>

A request passes through the routes and their middleware (`auth`, `guest`, `throttle`); then a controller validates the input and calls the `FinanceStore` service. The service reads and writes Supabase PostgreSQL through Eloquent models, always scoped to the logged-in user, and the result is rendered as a Blade view. The AI advisor sends a summary of the user's finances to the Groq API. The app runs in Docker on Render, with secrets kept in environment variables.
