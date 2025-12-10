# Admin Order Management Flow - Documentation

## Overview
The admin order management system provides a step-by-step interface for managing orders through their lifecycle from placement to delivery. The system enforces sequential progression and includes customer approval workflows for CAD submissions.

## Access Point
- **Route**: `/admin/orders/{order}/manage`
- **Controller**: `OrderController@manage`
- **View**: `resources/views/admin/pages/orders/manage.blade.php`
- **Entry Point**: "Manage Order" button on the admin orders listing page

## Order Stages Flow

### Stage 1: Order Placed
- **Status**: Initial stage when order is created
- **Access**: Always available
- **Actions**:
  - View order details (customer info, product, attachments)
  - View shipping address (includes city field)
  - Mark as ready for next step
- **Next Stage**: Can proceed to CAD Approved or Diamond Sourced

### Stage 2: CAD Approved
- **Status**: Requires customer approval
- **Access**: Available after Order Placed is completed
- **Special Rules**:
  - **Cannot be manually marked as complete** - must be approved by customer
  - Admin submits CAD files (images, videos, 3D files: STL, GLB)
  - Files are stored with version numbers
  - Submission status: `under_review` → customer reviews → `approved` or `rejected`
  - Stage remains inactive until customer approves
- **Actions**:
  - Submit CAD files (multiple files allowed)
  - Add notes with submission
  - View submission history (all versions)
  - View customer feedback if rejected
- **Next Stage**: Diamond Sourced (only if CAD is approved by customer)

### Stage 3: Diamond Sourced
- **Status**: Can be submitted with content
- **Access**: 
  - Available after Order Placed is completed
  - **If CAD stage exists**: Must wait for customer approval of CAD before proceeding
- **Actions**:
  - Submit text content (optional)
  - Upload multiple files (images/videos) (optional)
  - Can submit text, files, or both simultaneously
  - Auto-approved (no customer review needed)
- **Next Stage**: Ring In Production

### Stage 4: Ring In Production
- **Status**: Can be submitted with content
- **Access**: Available after Diamond Sourced is completed OR has submission
- **Actions**:
  - Submit text content (optional)
  - Upload multiple files (images/videos) (optional)
  - Can submit text, files, or both simultaneously
  - Auto-approved (no customer review needed)
- **Next Stage**: Certification

### Stage 5: Certification
- **Status**: Can be submitted with content
- **Access**: Available after Ring In Production is completed OR has submission
- **Actions**:
  - Submit text content (optional)
  - Upload multiple files (images/videos) (optional)
  - Can submit text, files, or both simultaneously
  - Auto-approved (no customer review needed)
- **Next Stage**: Shipping

### Stage 6: Shipping
- **Status**: Requires tracking number
- **Access**: Available after Certification is completed OR has submission
- **Actions**:
  - Enter tracking number
  - Mark as shipped
- **Next Stage**: Delivered

### Stage 7: Delivered
- **Status**: Final stage
- **Access**: Available after Shipping is completed
- **Actions**:
  - View delivery confirmation
  - Order is complete

## Key Features

### 1. Sequential Progression Enforcement
- Admin cannot skip stages
- Each stage validates that previous required stages are completed
- Special validation for CAD approval requirement

### 2. Stage Status Indicators
- **Completed**: Green badge, checkmark icon
- **In Progress**: Blue badge, current step number
- **Pending**: Yellow badge, step number
- **Locked**: Gray badge, disabled (cannot access)

### 3. File Upload Support
- **CAD Stage**: Images, videos, 3D files (STL, GLB), PDFs, ZIP
- **Stages 3-5**: Images and videos only
- Multiple file uploads supported
- File previews before submission
- Files stored in S3 with organized folder structure

### 4. Submission History
- All submissions are versioned
- View all versions of CAD submissions
- Track submission status (under_review, approved, rejected)
- View customer feedback on rejected submissions

### 5. City Field Display
- Shipping address includes city field
- Displayed in Order Placed step
- Also shown in admin order detail modal

## Controllers

### OrderController
- `manage(Order $order)`: Loads order data, stages, submissions, and determines step accessibility

### OrderStatusController
- `updateStatus()`: Validates and updates order status
- `isValidStatusTransition()`: Validates stage progression rules
- Special handling for CAD approval requirement

### OrderSubmissionController
- `submitCad()`: Handles CAD file submissions
- `submitDiamondSourced()`: Handles diamond sourcing submissions
- `submitRingStatus()`: Handles ring production submissions
- `submitCertification()`: Handles certification submissions
- `submitContent()`: Generic method for stages 3-5 (supports text + multiple files)

## Validation Rules

### Status Transition Validation
```php
'order_placed' => [] // Always available
'cad_approved' => ['order_placed']
'diamond_sourced' => ['order_placed'] // + CAD approval if CAD exists
'ring_in_production' => ['diamond_sourced']
'certification' => ['ring_in_production']
'shipping' => ['certification']
'delivered' => ['shipping']
```

### CAD Approval Special Rule
- If CAD stage exists, it must be approved by customer before proceeding to Diamond Sourced
- CAD cannot be manually marked as complete
- Admin submits → Customer reviews → Approves/Rejects → Stage becomes active

### File Upload Validation
- **CAD**: Max 10MB per file, supports: jpg, jpeg, png, pdf, zip, glb, stl
- **Stages 3-5**: Max 100MB per file, supports: mp4, mov, avi, mkv, webm (video) or jpg, jpeg, png, gif, webp (image)

## JavaScript Functions

### `updateOrderStatus(status)`
- Updates order to next stage
- Validates transition rules
- Shows success/error messages

### `submitCadFiles()`
- Handles CAD file submission
- Supports multiple files
- Shows preview before submission

### `submitContentMultiple(type)`
- Handles submissions for stages 3-5
- Supports text + multiple files simultaneously
- Validates at least one content type is provided

### `previewFiles(input, containerId)`
- Generates client-side previews
- Supports images, videos, and generic file icons

## Database Structure

### OrderStages Table
- Tracks each stage's status and timing
- `is_active`: true for current stage, false for completed
- `started_at`, `completed_at`: Timestamps

### OrderSubmissions Table
- Stores submissions for each stage
- `version`: Tracks multiple submissions per stage
- `status`: under_review, approved, rejected
- `files`: JSON array of uploaded files
- `notes`: Text content

## UI/UX Features

### Dark Theme
- Consistent dark theme throughout
- Color-coded status badges
- Visual step indicators

### Step Cards
- Each stage displayed as a card
- Shows completion status
- Displays submission history
- Form inputs for new submissions

### File Previews
- Grid layout for multiple files
- Click to view full size
- Video playback support
- File type icons

## Error Handling

### Validation Errors
- Clear error messages for invalid transitions
- Special messages for CAD approval requirement
- File upload validation errors

### AJAX Error Handling
- SweetAlert2 for user-friendly error messages
- Automatic page reload on success
- Button state management during submission

## Routes

```php
// Order Management
GET  /admin/orders/{order}/manage  → OrderController@manage

// Status Updates
POST /admin/orders/{orderId}/status → OrderStatusController@updateStatus

// Submissions
POST /admin/orders/{orderId}/submissions/cad              → OrderSubmissionController@submitCad
POST /admin/orders/{orderId}/submissions/diamond-sourced   → OrderSubmissionController@submitDiamondSourced
POST /admin/orders/{orderId}/submissions/ring-status       → OrderSubmissionController@submitRingStatus
POST /admin/orders/{orderId}/submissions/certification     → OrderSubmissionController@submitCertification
```

## Future Enhancements (Potential)
- Email notifications on stage updates
- Bulk order management
- Order search and filtering
- Export order reports
- Customer communication log

