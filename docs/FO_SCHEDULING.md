# FO Scheduling Feature

This document explains the new FO (Financial Order) Scheduling feature that has been added to the admin panel.

## Overview

The FO Scheduling feature allows administrators to create Financial Order schedules by grouping multiple requests that have reached the "FO Preparation" status. This streamlines the process of generating Financial Orders for multiple approved requests.

## Access and Permissions

The FO Scheduling feature is accessible through the admin panel sidebar under "FO Scheduling".

### Role-Based Access Control:

- **Super Admin**: Full access (view, create, edit, delete, add notes)
- **DTMF Delegation**: Can view and create FOs, but cannot edit after creation or add notes
- **Secretariat**: Can view FOs and add explanatory notes, but cannot create new FOs
- **Other roles**: No access to FO Scheduling

## Features

### Main Table View

The main FO Scheduling table displays:
- **FO Number**: Auto-generated unique identifier (format: FO-YYYY-XXXXXX)
- **Total Requests**: Number of requests included in this FO
- **Created Date**: When the FO schedule was created
- **Total Amount**: Sum of all request amounts in this FO (displayed in DZD)
- **Processing Status**: Current workflow status with color-coded badges
- **Actions**: View and Edit buttons (role-dependent)

### Creating a New FO

**Access Requirements**: Only Super Admin and DTMF Delegation roles can create FOs.

1. Click the "Add New FO" button
2. The system automatically sets default values:
   - **FO Number**: Auto-generated based on current year (format: FO-YYYY-XXXXXX)
   - **Submission Date**: Current date/time
   - **Processing Status**: "Sent to Secretariat"
   - **Prepared By**: Current logged-in user

3. Select Requests:
   - The system displays only requests with status "FO Preparation" in a card-style layout
   - Requests already assigned to other FO schedules will not appear
   - Each request card shows:
     - Request Number (prominently displayed)
     - Applicant Name
     - Project Name
     - Created Date
     - Total Amount (highlighted in green)
   - Use checkboxes to select multiple requests
   - Cards are displayed in a responsive 2-column grid
   - Use the "Select all" option for convenience
   - Search functionality is available to find specific requests

4. Click "Create" to save the FO schedule

**Note**: Once created, the FO status is automatically set to "Sent to Secretariat" and can only be edited by Super Admin and Secretariat roles.

### Viewing FO Details

Click the "View" button on any FO schedule to see a professionally formatted document that includes:

- **Header Section**: 
  - "SCHEDULING SHEET (FO)" title
  - "Tax Coverage Authorization Document" subtitle
  - FO Number prominently displayed

- **Information Cards**:
  - Prepared By (DTMF user)
  - Submission Date
  - Processing Status (with color-coded badges)
  - Total Requests count

- **Requests Table**:
  - Interactive table with all attached requests
  - Columns: Request ID, Applicant Name, Submission Date, DGI Amount, DGDA Amount, DGRAD Amount, Total Amount
  - Each request row is clickable and opens the request details in a new tab
  - Hover effects and visual feedback for better UX

- **Consolidated Exemptions Summary**:
  - Breakdown by financial authority (DGI, DGDA, DGRAD)
  - Total amount to be scheduled prominently displayed
  - Professional styling with color-coded sections

- **Explanatory Notes Section**:
  - Text area for Secretariat to add explanatory notes
  - Only Super Admin and Secretariat can edit notes
  - DTMF Delegation can view notes in read-only mode
  - Professional styling with save functionality

- **Signature Section**:
  - Prepared By: DTMF Delegate
  - Reviewed By: Tax Unit Coordinator
  - Signature lines for official documentation

### Editing FO Schedules

**Access Requirements**: Only Super Admin and Secretariat roles can edit FOs after creation.

- Use the "Edit" button to modify FO details
- Add or remove requests from the FO
- Update processing status and notes
- Totals are automatically recalculated when requests are changed

### Filtering and Search

The FO Scheduling list includes advanced filtering options:

- **Date Range Filter**: Filter FOs by creation date (From/To)
- **Amount Range Filter**: Filter FOs by total amount in DZD (From/To)
- **Status Filter**: Filter by processing status
- **Search**: Search by FO Number

### Processing Status Workflow

FO Scheduling follows a defined workflow:

1. **Sent to Secretariat** (Initial status - Yellow badge)
   - FO is created and sent to Secretariat for review
   - Only Admin and Secretariat can perform actions

2. **Under Review** (Blue badge)
   - Secretariat is reviewing the FO
   - Notes can be added for explanations

3. **Approved** (Green badge)
   - FO has been approved and ready for processing

4. **Completed** (Purple badge)
   - FO processing is complete

## Request Requirements

For a request to appear in the FO Scheduling selection:
1. Must have `current_status` = "FO Preparation"
2. Must not already be assigned to another FO schedule
3. Must have associated entities (line items) with pricing

## Financial Breakdown

The system automatically calculates totals based on the `financial_authority` field of request entities:
- **DGI Total**: Sum of entities with financial_authority = "DGI"
- **DGDA Total**: Sum of entities with financial_authority = "DGDA"  
- **DGRAD Total**: Sum of entities with financial_authority = "DGRAD"
- **Total Amount**: Sum of all authority totals

## Database Structure

The feature uses the existing `scheduling_sheets` table and `scheduling_sheet_requests` pivot table to manage the many-to-many relationship between FO schedules and requests.

## Navigation

The FO Scheduling feature is positioned at navigation sort order 4 in the admin sidebar, making it easily accessible to administrators who need to manage Financial Orders.
