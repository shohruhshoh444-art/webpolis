# Fix for DataPolicy Class Not Found Error

## Problem
When users clicked the "Renew" button on the CRM Monitor items page, they encountered an error:
```
Error: Class 'backend\modules\policy\models\DataPolicy' not found
```

### Root Cause
- `DataPolicy` model is in `common\models\data\` namespace
- `PolicyOsgo` model is in `backend\modules\policy\models\` namespace
- Controller's `actionForm()` assumed all encrypted models were in `backend\modules\policy\models\`
- When encrypting a `DataPolicy`, it used default `formName()` which returns full class name
- Controller tried to instantiate `backend\modules\policy\models\DataPolicy` → class not found

## Solution

### Files Changed

#### 1. `/common/models/data/DataPolicy.php`
- Added `formName()` method override to return `'DataPolicy'` instead of full class name
- This allows the controller to identify the model type from the encrypted hash

#### 2. `/backend/modules/policy/models/PolicyOsgo.php`
- Added `formName()` method override to return `'PolicyOsgo'`
- Ensures consistency across both model types

#### 3. `/backend/modules/policy/controllers/OsgoController.php`

**Added import:**
```php
use common\models\data\DataPolicy;
```

**Modified `actionForm()` method:**
- Changed from hardcoded namespace to use `resolveModelClassName()`
- Added check for `DataPolicy` instances
- When DataPolicy is detected, convert it to PolicyOsgo via `populateFromDataPolicy()`

**New `resolveModelClassName()` method:**
- Maps formName to correct full class names
- Returns `common\models\data\DataPolicy` for 'DataPolicy'
- Returns `backend\modules\policy\models\PolicyOsgo` for 'PolicyOsgo'
- Falls back to `backend\modules\policy\models\{formName}` for other types

**New `populateFromDataPolicy()` method:**
- Creates new PolicyOsgo with DataPolicy::SCENARIO_SITE_STEP_FORM
- Copies relevant fields from DataPolicy to PolicyOsgo:
  - policy_series, policy_number
  - vehicle_gov_number
  - owner_pinfl (from owner_pinfl_inn)
  - app_phone
  - region_id
  - driver_limit_id (from driver_limit_id)
- Converts applicant_name to app_* fields
- Sets default values for remaining fields
- Returns populated PolicyOsgo instance

**Modified `findModelHash()` method:**
- Changed to use `resolveModelClassName()` for proper model resolution

## How It Works Now

1. User clicks "Renew" button on DataPolicy
2. `DataPolicy::getRenewUrl()` encrypts the DataPolicy model
3. URL contains encrypted hash: `{id}|DataPolicy`
4. Controller decrypts hash and calls `resolveModelClassName('DataPolicy')`
5. Returns `common\models\data\DataPolicy::class`
6. Loads DataPolicy by ID
7. Checks if DataPolicy instance → calls `populateFromDataPolicy()`
8. Converts DataPolicy to PolicyOsgo with all fields populated
9.CONTINUE with normal PolicyOsgo form flow
10. User sees pre-filled form to renew policy

## Auto-population from DataPolicy

When a DataPolicy is used to create a new policy, the following fields are automatically filled:

| DataPolicy Field | PolicyOsgo Field | Notes |
|-----------------|------------------|-------|
| policy_series | policy_series | Policy number |
| policy_number | policy_number | Policy number |
| vehicle_gov_number | vehicle_gov_number | Vehicle registration number |
| owner_pinfl_inn | owner_pinfl | Owner PINFL/INN |
| app_phone | app_phone | Applicant phone |
| region_id | region_id | Region ID |
| driver_limit_id | driver_limit_id | Driver limit flag |
| applicant_name | app_last_name, app_first_name, app_middle_name | Name parsed from full name |
| start_date | start_date | Policy start date |
| end_date | end_date | Policy end date |

## Testing Recommendations

1. Create a DataPolicy record without corresponding PolicyOsgo
2. Click "Renew" button in CRM Monitor
3. Verify the form opens with fields pre-filled
4. Verify PolicyOsgo record is created when form is submitted
5. Test with existing PolicyOsgo records (should reuse existing record)
6. Test with DataPolicy that has matching PolicyOsgo (should use existing PolicyOsgo)

## Backward Compatibility

- Existing PolicyOsgo records continue to work as before
- The formName mapping ensures both model types are handled correctly
- No breaking changes to existing functionality
