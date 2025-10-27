
# Blueprint

## Overview
This project is a full-stack web application built with Laravel. It is designed to be developed within the Firebase Studio (formerly Project IDX) environment. The focus is on creating a fast, robust, and scalable application by leveraging Laravel's powerful features for routing, data handling, and backend logic.

## Implemented Features

### Database Schema
- **Users Table:** Contains user information, including name, lastname, email, password, and role.
- **Sessions Table:** Stores user session data, including IP address, country, and city.

### Seeding
- **UserSeeder:** Populates the `users` table with sample data.
- **DatabaseSeeder:** Orchestrates the seeding process.

### Authentication
- Basic user authentication is set up, including login, logout, and registration.

## Current Task: Database Schema and Seeding Fix

### Plan
1.  **Add Timestamps to Sessions Table:** Add `created_at` and `updated_at` columns to the `sessions` table.
2.  **Add Email Verification and Remember Token to Users Table:** Add `email_verified_at` and `remember_token` columns to the `users` table.
3.  **Update User Factory:** Modify the `UserFactory` to generate a `lastname` for new users.
4.  **Refresh Database:** Run `php artisan migrate:fresh --seed` to apply the changes.
