# Stage Change Email Notification System

This system automatically sends email notifications to applicants when administrators make changes to their request status in the ExoTrack system.

## Overview

When an admin performs any of the following actions on a request:
- Moves the request to the next stage (via `handleRequestAction()`)
- Rejects the request (via `rejectRequest()`)

The system will automatically:
1. Update the request status in the database
2. Create a tracking record with any comments
3. Send a formatted email notification to the applicant
4. Display a success message to the admin

## Key Components

### 1. Mail Class: `StageChangeNotification`
**Location:** `app/Mail/StageChangeNotification.php`

This class handles the email composition and sending logic:
- Accepts request object, previous status, new status, and optional comment
- Loads all request tracks for progress display
- Uses the stage-change email template
- Configures sender address and subject line

### 2. Email Template: `stage-change.blade.php`
**Location:** `resources/views/emails/stage-change.blade.php`

Dynamic HTML email template featuring:
- Professional design with ExoTrack branding
- Dynamic progress stages based on request flow configuration
- Shows completed, current, and pending stages with appropriate icons
- Displays admin comments for each stage
- Special messaging for completed/rejected requests

### 3. RequestDetails Page Controller
**Location:** `app/Filament/Resources/RequestResource/Pages/RequestDetails.php`

Enhanced methods with email notifications:
- `handleRequestAction()`: Sends email when moving request to next stage
- `rejectRequest()`: Sends email when rejecting request
- Includes error handling to prevent email failures from blocking request updates

### 4. Database Schema Updates
**Location:** `database/migrations/2025_07_24_160544_add_comment_and_action_at_to_request_tracks_table.php`

Added fields to `request_tracks` table:
- `comment`: Admin comments for each stage change
- `action_at`: Timestamp when action was performed

## Email Content Structure

The email dynamically generates content based on:

### Progress Stages
Shows all stages from the request flow configuration with status indicators:
- ✅ **Completed**: Green checkmark for passed stages
- 🔄 **In Progress**: Blue icon for current stage
- ⏳ **Pending**: Gray icon for future stages

### Comments
Displays admin comments for each completed stage when available.

### Status-specific Messages
- **Completed**: Congratulatory message with document delivery info
- **Rejected**: Apologetic message with contact instructions
- **In Progress**: Standard progress update message

## Configuration

### Request Flow
The email uses the existing request flow configuration from:
`config/request-flow.php`

This ensures the email stages always match the actual system workflow.

### Email Settings
Configure your mail settings in `.env`:
```
MAIL_MAILER=smtp
MAIL_HOST=your-smtp-host
MAIL_PORT=587
MAIL_USERNAME=your-email@domain.com
MAIL_PASSWORD=your-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=no-reply@exotrack.com
MAIL_FROM_NAME="ExoTrack System"
```

## Testing

### Test Command
Use the provided test command to verify email functionality:
```bash
php artisan test:email {request_id} {test_email@example.com}
```

This will send a sample stage change email to the specified address.

### Manual Testing
1. Login as an admin user
2. Navigate to any request details page
3. Add a comment in the comment field
4. Click "Verify and Forward" or "Reject" button
5. Check that email is sent to the request applicant

## Error Handling

The system includes robust error handling:
- Email failures are logged but don't prevent request status updates
- Graceful fallback if applicant email is missing
- Database transaction integrity maintained

## Customization

### Email Template
Modify `resources/views/emails/stage-change.blade.php` to:
- Change branding colors or logos
- Adjust content layout
- Add additional information sections

### Mail Class
Extend `StageChangeNotification` to:
- Add more email recipients (CC/BCC)
- Include file attachments
- Customize subject lines based on status

### Admin Interface
The comment field in the request details page allows admins to:
- Add context about stage changes
- Provide instructions to applicants
- Document decision rationale

## Security

- Emails only sent to verified applicant email addresses
- Admin actions properly authorized through role-based permissions
- Email content sanitized to prevent XSS attacks
- No sensitive admin information exposed in emails

## Performance

- Email sending is handled synchronously but includes error recovery
- For high-volume usage, consider implementing queue-based email sending
- Database queries optimized with proper relationships and selective loading
