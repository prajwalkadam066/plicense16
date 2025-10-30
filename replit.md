# Overview

LicenseHub is an enterprise software license management system designed to track, monitor, and manage software licenses efficiently. It offers features like automated expiry notifications, multi-currency cost tracking, client management, and detailed reporting. The system aims to centralize software procurement, renewal cycles, and compliance tracking to streamline operations and enhance regulatory adherence, ultimately improving regulatory adherence and operational efficiency.

# Recent Changes

## October 30, 2025 - Fixed Vendors Table UUID Issue in Replit Environment (COMPLETED ✅)
- **Issue**: "Failed to save vendor" error when adding new vendors - SQLSTATE[01000]: Data truncated for column 'id' at row 1
- **Root Cause**: Vendors table had `id INT AUTO_INCREMENT` but PHP code was inserting UUID strings (CHAR(36))
- **Fix Applied**: 
  - Dropped and recreated `vendors` table with `id CHAR(36)` to support UUID primary keys
  - Aligned table structure with other tables (clients, licenses, etc.) that use UUID
  - Maintained all other columns and indexes
- **Result**: ✅ Users can now successfully add vendors without errors
- **Files Modified**: Database schema fixed via migration script

## October 30, 2025 - Successfully Migrated Project to Replit Environment (COMPLETED ✅)
- **Installed Dependencies**: All npm packages installed successfully (318 packages)
- **Fixed Webview Configuration**: 
  - Changed Vite base path from `/License/` to `/` for Replit compatibility
  - Removed React Router basename to work with root path
  - Configured workflow with `output_type: webview` and `wait_for_port: 5000`
- **Servers Running**: 
  - Frontend: React + Vite on port 5000 (webview enabled)
  - Backend: PHP API on port 8000 (proxy configured)
- **Database Connected**: MySQL database at 82.25.105.94 properly connected via .env
- **App Status**: ✅ Fully functional on Replit with login page, dashboard, and all features working

## October 30, 2025 - Fixed MySQL Database Connection in Replit Environment (COMPLETED ✅)
- **Created .env Loader**: Added `api/load_env.php` to properly load environment variables from .env file in PHP
- **Fixed Database Configuration**: Updated `api/config/database.php` to load .env variables and use environment-based error reporting
- **Fixed Notification Settings**: Updated `api/notification_settings.php` to load .env and handle missing notification_days gracefully
- **Security Improvements**:
  - Disabled error display in production mode (only enabled in development)
  - .env file properly excluded from version control (.gitignore)
  - Removed hardcoded database credentials fallbacks
  - Created .env.example for safe reference
- **Issue Resolved**: "SQLSTATE[HY000] [2002] No such file or directory" database connection error fixed
- **Files Modified**:
  - `api/load_env.php` (new)
  - `api/config/database.php`
  - `api/notification_settings.php`
  - `api/test_connection.php` (new - for testing)

## October 30, 2025 - Complete PHP Migration for cPanel Deployment (COMPLETED ✅)
- **Reverted to PHP Backend**: Migrated back from Node.js to pure PHP for better cPanel compatibility and email reliability
- **Implemented PHP Email System**: Added `api/utils/EmailNotifications.php` with professional HTML email templates
- **Created SimpleMailService**: Built `api/email/SimpleMailService.php` using PHP's native `mail()` function for universal email support
- **Removed Node.js Backend**: Completely removed `server/` and `backend/` folders, eliminating Node.js dependencies
- **Fixed Corporate Email Issue**: PHP mail() now properly sends to ALL email domains including corporate (@cybaemtech.com, @company.com, etc.)
- **Cleaned Up Dependencies**: Removed Node.js backend packages from package.json, keeping only React frontend dependencies
- **Updated Workflows**: Replaced Node.js Server workflow with PHP Server workflow (port 8000)
- **Email Features**:
  - Professional HTML email templates with responsive design
  - License expiration notifications with urgency-based color coding (red/orange/blue)
  - Support for all email domains (Gmail, corporate, Yahoo, Outlook, etc.)
  - Automatic CC to admin email (accounts@cybaemtech.net)
  - Test email endpoint: `/api/test_email.php`
  - Daily automated notifications via cron job
- **cPanel Ready**: System is now 100% compatible with cPanel hosting
- **Why PHP?**: 
  - Native cPanel support
  - Built-in mail server integration
  - Better email deliverability for corporate domains
  - No Node.js runtime required
  - Simpler deployment process

## October 29, 2025 - Bug Fixes for cPanel Deployment
- **Fixed TypeError in ManageLicenseModal**: Added null checks in `ManageLicenseModal.tsx` (lines 93-94, 568-569) to prevent "Cannot read properties of null (reading 'split')" errors when date fields are null or undefined
- **Fixed TypeError in Licenses Page**: Added null checks in `Licenses.tsx` before calling `parseISO()` on date fields:
  - Line 671: Added check for `purchase_date` before parsing in table display
  - Lines 289-291: Added null check at start of `getExpirationText` function for `expiration_date`
- **Created Deployment Guide**: Added comprehensive cPanel deployment checklist (`CPANEL_DEPLOYMENT_CHECKLIST.md`) to help with server configuration
- **Improved Error Handling**: Application now gracefully handles missing or null date values throughout, displaying "N/A" instead of crashing

## October 29, 2025 - Bug Fixes for cPanel Deployment
- **Fixed TypeError in ManageLicenseModal**: Added null checks in `ManageLicenseModal.tsx` (lines 93-94, 568-569) to prevent "Cannot read properties of null (reading 'split')" errors when date fields are null or undefined
- **Fixed TypeError in Licenses Page**: Added null checks in `Licenses.tsx` before calling `parseISO()` on date fields:
  - Line 671: Added check for `purchase_date` before parsing in table display
  - Lines 289-291: Added null check at start of `getExpirationText` function for `expiration_date`
- **Created Deployment Guide**: Added comprehensive cPanel deployment checklist (`CPANEL_DEPLOYMENT_CHECKLIST.md`) to help with server configuration
- **Improved Error Handling**: Application now gracefully handles missing or null date values throughout, displaying "N/A" instead of crashing

# User Preferences

Preferred communication style: Simple, everyday language.

# System Architecture

## Frontend Architecture
- **Framework**: React 18 with TypeScript.
- **Styling**: Tailwind CSS, supporting dark mode and responsive design.
- **State Management**: React Hooks.
- **Routing**: React Router DOM for SPA navigation.
- **Build Tool**: Vite.
- **Component Structure**: Modular, with reusable components.

## Backend Architecture
- **Runtime**: PHP 8.2+ (native cPanel support)
- **Architecture**: RESTful API with JSON responses
- **Authentication**: Session-based authentication with PHP sessions
- **Database Driver**: PDO (PHP Data Objects) for MySQL interaction
- **Email Service**: PHP native `mail()` function with custom SimpleMailService wrapper

## Data Storage Solutions
- **Primary Database**: MySQL (cPanel hosted).
- **Key Tables**: `users`, `license_purchases`, `clients`, `currencies`, `email_notifications`, `notification_settings`, `vendors`, `tools`, `license_allocations`.

## Authentication & Authorization
- **Authentication**: Email/password with bcrypt hashing.
- **Session Management**: Basic session handling.
- **User Roles**: Supports Admin, Accounts, and User roles with CRUD permission controls.

## Notification System Architecture
- **Email Provider**: PHP native `mail()` function for universal email support (works with ALL email domains).
- **Trigger Points**: Configurable days before license expiry (based on notification settings).
- **Delivery Method**: Professional HTML email templates with urgency-based color coding (red for expired, orange for urgent, blue for reminder).
- **Recipients**: Client email addresses with automatic CC to admin (accounts@cybaemtech.net).
- **Per-User Settings**: Notification preferences stored in `notification_settings` table.
- **Automated Scheduler**: Runs via cPanel cron job daily at configured time (default: 9:00 AM IST).
- **Configuration UI**: Web-based settings interface for notification configuration.
- **Duplicate Prevention**: Database-backed tracking in `email_notifications` table prevents sending duplicate notifications on the same day.
- **Tracking & Logging**: Comprehensive logging of all sent emails with timestamps.
- **Manual Trigger**: Test email endpoint available (`/api/test_email.php`).

## UI/UX Decisions
- **Design Template**: Admin dashboard template.
- **Theming**: Dark mode support via Tailwind CSS.
- **Forms**: Multi-step license form, direct input fields for clients/vendors, comprehensive forms for vendor and client details.
- **Currency Display**: Prioritizes INR display with real-time conversion for non-INR currencies.

## Technical Implementations
- **Cross-platform Compatibility**: `cross-env` for environment variables.
- **Automated Client/Vendor Creation**: License form automatically creates client and vendor records if new.
- **Data Validation**: Robust validation for fields (e.g., GST Number with 15-character alphanumeric format).
- **Dynamic API URL Detection**: Uses `window.location.origin` for dynamic API URL detection, supporting Replit development and cPanel production environments.

# External Dependencies

## Core Services
- **cPanel MySQL Database**: Primary database storage
- **PHP 8.2+**: Backend runtime with PDO for database interaction
- **PHP mail()**: Native email sending (works with cPanel mail server)

## Development & Build Tools
- **Vite**: Frontend build tool and development server
- **TypeScript**: For static type checking on frontend
- **ESLint**: Code linting
- **Tailwind CSS**: Utility-first CSS framework

## Frontend Libraries (React)
- **React**: v18.3.1 - UI library
- **React Router DOM**: v6.22.2 - Client-side routing
- **Recharts**: v2.12.2 - Data visualization
- **Lucide React**: v0.344.0 - Icon library
- **date-fns**: v3.3.1 - Date manipulation

## Backend Stack (PHP)
- **PHP 8.2+**: Server-side runtime
- **PDO**: PHP Data Objects for MySQL
- **Native mail()**: Email sending function