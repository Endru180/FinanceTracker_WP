# Mantra (Finance Tracker)

5th semester Web Programming (COMP6821001) project. Mantra helps you record expenses and income, set spending goals, and ask an AI advisor about your finances.

## Members
- Andrew Frederick Iskandar/2802410264
- Jason Nicholas Rahardjo/2802411411
- Bryan Vincent/2802557232
- Nataniel Valen Andriko/2802519303

## Features
- Expense and income tracking
- Private categories linked to users through a `category_user` pivot table
- Spending goals with reminders (overall and per category)
- Dashboard with monthly and daily summary
- AI finance advisor (Groq LLM API) with saved chat history
- Login, registration, and an About page

## Tech stack
Laravel 11, PostgreSQL (Supabase), Blade, Tailwind CSS, Alpine.js, Vite.

## Requirements
- PHP 8.2+ with these extensions enabled in `php.ini`: `pdo_pgsql`, `pgsql`, `curl`, `mbstring`, `openssl`
- Composer
- Node.js and npm
- A PostgreSQL database (we use a shared Supabase project)

## Setup
1. Clone the repo and enter the folder.
2. `composer install`
3. `npm install`
4. Copy `.env.example` to `.env`, then `php artisan key:generate`
5. Fill in the database values in `.env`. Ask a teammate privately for the shared Supabase credentials.
6. Add your own `GROQ_API_KEY` (create one at https://console.groq.com/keys).
7. `php artisan migrate` (the shared database is already migrated, so this normally does nothing)
8. In one terminal: `npm run dev`. In another: `php artisan serve`
9. Open http://127.0.0.1:8000

### Important
- Never commit `.env`. It contains the database password and API keys.
- Never run `php artisan migrate:fresh` against the shared database. It deletes everyone's data.

### Category migration
Run `php artisan migrate` to create the `category_user` pivot table. The migration does not assign existing categories to users.

Adding a category reuses an existing category record when its name (ignoring case) and type match, and adds only the current user's pivot membership. Otherwise, it creates the category and membership together. Names must be unique within each user's list. Visibility is controlled by pivot membership; transactions and goals remain private to each user. Removing a category detaches that user's membership and removes their category goal without affecting anyone else. New users receive Food, Hobbies, and Essentials as default expense categories during registration and can add more from Profile.

## Tests
Tests run on an in-memory SQLite database (set in `phpunit.xml`), so they never touch Supabase.
```
npm run build
php artisan test
```

## ERD
![ERD](ERD.png)
