# DataPolicy CRM Monitor Implementation

## Summary

Successfully implemented a new listing of all DataPolicy items with CRM job status attached in the CrmMonitorController's `actionItems()` method.

## Changes Made

### 1. New Search Model: `backend/modules/user/models/search/DataPolicySearch.php`
- Created `DataPolicySearch` class extending `DataPolicy`
- Implements filtering by:
  - Date range (end_date)
  - Policy series and number
  - Applicant name
  - Phone number
  - Vehicle gov number
  - Region
  - CRM status (assigned/unassigned)

### 2. Updated Controller: `backend/modules/user/controllers/CrmMonitorController.php`
- Replaced old `actionItems()` that listed `CrmJobItem` records
- Now lists all `DataPolicy` records with CRM status via search model
- Uses `DataPolicySearch` for filtering and pagination (30 items per page)

### 3. Updated View: `backend/modules/user/views/crm-monitor/items.php`
- Completely rewritten to display `DataPolicy` records
- Added search form with filters:
  - Date range picker
  - Policy series/number inputs
  - Applicant name
  - Phone number
  - Vehicle gov number
  - Region dropdown
  - CRM status dropdown (assigned/unassigned)
- Changed grid columns to show:
  - Policy number
  - Applicant name
  - End date with expiry indicator
  - Phone
  - Vehicle number
  - Region
  - CRM status (latest CRM job item status)
  - Renew button

### 4. Updated DataPolicy Model: `common/models/data/DataPolicy.php`
- Added relations:
  - `getLatestCrmJobItem()` - Gets the most recent CRM job item for this policy
- Added helper methods:
  - `getCrmStatusLabel()` - Returns formatted CRM status label with color
- Added imports:
  - `CrmJobItem`
  - `CrmStatus`

## Key Features

1. **All DataPolicy records displayed**: The listing now shows ALL ingested DataPolicy records, not just those with CRM items
2. **CRM status attachment**: Shows the latest CRM status from the most recent CrmJobItem (if any)
3. **Filtering capabilities**:
   - Filter by date range
   - Filter by policy number
   - Filter by applicant
   - Filter by phone
   - Filter by vehicle number
   - Filter by region
   - Filter by CRM assignment status (assigned vs unassigned)
4. **Pagination**: 30 items per page
5. **Sorting**: Default sort by end_date descending, then by id descending
6. **Renew functionality**: Each policy has a "Renew" button that links to the renewal form

## Query Optimization

The search query uses:
- LEFT JOIN to crm_job_item to attach CRM data
- Selects all DataPolicy columns plus crm_status_id for efficient queries
- Uses eager loading via `getLatestCrmJobItem()` relation to minimize N+1 queries

## Implementation Notes

- The view now correctly addresses the DataPolicy model directly instead of going through CrmJobItem
- CRM status is displayed from the latest CrmJobItem (if exists)
- Policies without CRM items show "Not assigned" status
- Date range filter uses Uzbek text "dan" as separator
- All form fields are properly typed and styled with Bootstrap classes
