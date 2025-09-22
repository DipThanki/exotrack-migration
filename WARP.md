# WARP.md

This file provides guidance to WARP (warp.dev) when working with code in this repository.

## Project Overview

ExoTrack is a Laravel-based request management and processing system built with Filament admin panel. It manages multi-stage approval workflows for financial authorities, featuring comprehensive notification systems, multi-language support, and role-based access control.

## Development Commands

### Environment Setup
```bash
# Copy environment file
cp .env.example .env

# Install PHP dependencies
composer install

# Install Node.js dependencies
npm install

# Generate application key
php artisan key:generate

# Set up database and run migrations
php artisan migrate

# Create symbolic link for storage
php artisan storage:link
```

### Development Server
```bash
# Start the full development environment (server, queue, logs, and frontend)
composer run dev

# Or start components individually:
php artisan serve                    # Laravel server (port 8000)
npm run dev                         # Vite development server (frontend assets)
php artisan queue:listen --tries=1  # Queue worker
php artisan pail --timeout=0       # Log monitoring
```

### Testing
```bash
# Run all tests
php artisan test
# or
./vendor/bin/phpunit

# Run specific test suite
php artisan test --testsuite=Feature
php artisan test --testsuite=Unit

# Run single test class
php artisan test tests/Feature/RequestFlowTest.php

# Run single test method
php artisan test --filter testRequestCanBeSubmitted
```

### Code Quality & Assets
```bash
# Code formatting (Laravel Pint)
./vendor/bin/pint

# Build frontend assets for production
npm run build

# Clear caches
php artisan optimize:clear
php artisan config:clear
php artisan cache:clear
php artisan view:clear
```

### Database & Seeding
```bash
# Fresh migration with seeding
php artisan migrate:fresh --seed

# Reset database completely
php artisan db:wipe
php artisan migrate
php artisan db:seed

# Show database information
php artisan db:show
php artisan db:table users
```

### Filament Specific Commands
```bash
# Create Filament resources
php artisan make:filament-resource ModelName

# Create Filament pages
php artisan make:filament-page PageName

# Create Filament widgets
php artisan make:filament-widget WidgetName

# Cache Filament components for production
php artisan filament:optimize

# Clear Filament cache
php artisan filament:optimize-clear

# Install Shield (role/permission system)
php artisan shield:install
php artisan shield:generate

# Create super admin user
php artisan shield:super-admin
```

### Custom Testing Commands
```bash
# Test email notifications
php artisan test:email {request_id} {test_email@example.com}

# Test notification system
php artisan test:notification

# Test tax calculations
php artisan test:tax-calculation

# Validate request flow configuration
php artisan test:validate-flow

# Test FO creation functionality
php artisan test:fo-creation
```

## High-Level Architecture

### Core Domain Models

The application centers around a multi-stage **request approval workflow**:

- **Request**: Core entity representing financial/administrative requests that flow through multiple approval stages
- **Project**: Container for requests, with budget tracking and user assignments
- **Contract**: Legal agreements associated with projects and requests
- **User**: System users with role-based permissions (Applicant, Secretariat, Coordinator, Financial Authorities, etc.)

### Request Flow Architecture

The system implements a **configurable multi-stage approval workflow** defined in `config/request-flow.php`:

1. **Application Submission** (Applicant)
2. **Secretariat Review** (Document verification)
3. **Coordinator Review** (Business validation) 
4. **Financial Review** (Parallel processing by DGI, DGDA, DGRAD)
5. **Calculation Notes Transmission** (Document preparation)
6. **FO Preparation** (DTMF Team generates formal orders)
7. **Transmission to Secretariat** (Documentation)
8. **Coordinator Final Validation** (Final business approval)
9. **Ministerial Review** (High-level approval)
10. **Title Generation** (Certificate issuance)

Each stage supports decision-based routing with sub-statuses: `in_progress`, `rejected`, `request_info`, `completed`.

### Key Service Classes

- **`NotificationService`**: Centralized notification handling for projects, requests, contracts, and system-wide alerts
- **`EmailNotificationService`**: Email delivery with stage change notifications to applicants
- **`CertificateService`**: Document and certificate generation
- **`FinancialAuthorityService`**: Handles parallel processing by multiple financial authorities
- **`MinisterialReviewService`**: Ministerial approval workflow management

### Filament Integration

Built on **Filament v3** admin panel framework:
- **Resources**: CRUD interfaces for all major entities (ProjectResource, RequestResource, UserResource, etc.)
- **Widgets**: Dashboard analytics (request stats, processing times, amounts processed)
- **Custom Pages**: Specialized interfaces (request details with approval actions, dashboard)
- **Role-based Access**: Integration with Spatie Laravel Permission + Filament Shield

### Notification System Architecture

**Dual notification approach**:
- **Database notifications** (persistent): Custom `Notification` model with user targeting, object linking, metadata storage
- **UI notifications** (session-based): Filament notifications for immediate feedback
- **Email notifications**: Automated email alerts for stage changes with progress tracking

### Multi-Language Support

Full internationalization support:
- Translation files: `resources/lang/en/admin.php`, `resources/lang/fr/admin.php`
- Dynamic language switching with session persistence
- All UI elements, forms, notifications use `__('admin.key')` translation helpers

### Database Architecture Patterns

- **UUID primary keys** for all major entities (Projects, Requests, Users)
- **Soft deletes** for data retention
- **Polymorphic relationships** for file attachments (`Galleries` model)
- **Pivot tables** for many-to-many relationships (request-addresses, scheduling sheets)
- **Audit trails** via `RequestTrack` model for all status changes

## Key Configuration Files

- **`config/request-flow.php`**: Defines the complete workflow, roles, permissions, and decision logic
- **`config/authorities.php`**: Financial authorities configuration for parallel processing
- **`config/filament.php`**: Filament panel configuration and customizations
- **`config/permission.php`**: Role-based access control settings

## Important File Locations

### Models & Business Logic
- `app/Models/Request.php` - Core request entity with workflow methods
- `app/Models/Project.php` - Project management with relationships  
- `app/Models/User.php` - User model with role integration
- `app/Services/NotificationService.php` - Centralized notification logic

### Filament Admin Interface
- `app/Filament/Resources/RequestResource/` - Request management interface
- `app/Filament/Resources/RequestResource/Pages/RequestDetails.php` - Custom approval page
- `app/Filament/Widgets/` - Dashboard analytics and charts

### Email Templates & Notifications
- `resources/views/emails/stage-change.blade.php` - Dynamic stage change email template
- `app/Mail/StageChangeNotification.php` - Email composition logic

### Frontend Assets
- `resources/css/app.css` - Tailwind CSS customizations
- `tailwind.config.js` - Tailwind configuration with Filament integration
- `vite.config.js` - Asset compilation with Laravel integration

## Development Notes

### Testing Strategy
- **Feature tests** for complete workflow scenarios
- **Unit tests** for service classes and business logic
- **Custom artisan commands** for testing specific functionality (email, calculations, flow validation)

### Performance Considerations
- **Eager loading** relationships to prevent N+1 queries
- **Scoped queries** for optimized data fetching (`optimizedForListing`, `withCalculatedAmounts`)
- **Cached configuration** for request flow and status colors
- **Queue system** for background processing (email sending, document generation)

### Security Features
- **Role-based permissions** with granular control per workflow stage
- **CSRF protection** for all form submissions
- **Input sanitization** for email content and user data
- **Audit trails** for all administrative actions

### Deployment Considerations
- **Queue workers** must be running for notifications and email processing
- **File storage** configured for document uploads (supports local and S3)
- **Database optimizations** for large-scale request processing
- **Cache configuration** for production performance

## Multi-Language Implementation

The system supports English and French throughout:
- Use `__('admin.key')` for all translatable strings
- Language files organized by feature area
- Dynamic language switching available
- Email templates support both languages

When adding new features, always include translations in both `resources/lang/en/admin.php` and `resources/lang/fr/admin.php`.
