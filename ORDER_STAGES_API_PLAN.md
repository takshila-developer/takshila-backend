# Order Stages API - Implementation Plan

## Overview
Create a single API endpoint to fetch all order stages for a customer order with detailed information about each stage.

## Order Stages Flow
The order progresses through the following stages:
1. **order_placed** - Order is placed and payment is confirmed
2. **cad_approved** - CAD files are submitted and approved by customer
3. **diamond_sourced** - Diamond has been sourced
4. **ring_in_production** - Ring is being produced
5. **certification** - Certification stage
6. **shipping** - Order is being shipped
7. **delivered** - Order is delivered

## API Endpoints

### Get All Stages
```
GET /api/order/{id}/stages
```

### Get Single Stage
```
GET /api/order/{id}/stages/{stage}
```

**Parameters:**
- `id` - Order ID
- `stage` - Stage name (one of: `order_placed`, `cad_approved`, `diamond_sourced`, `ring_in_production`, `certification`, `shipping`, `delivered`)

### Authentication
- Requires: `auth:sanctum` middleware
- Authorization: User must own the order (order.user_id === authenticated user id)

### Response Structure

```json
{
  "success": true,
  "data": {
    "order_id": 123,
    "order_number": "ORD20250106ABC123",
    "stages": [
      {
        "stage": "order_placed",
        "label": "Order Status",
        "status": "completed",
        "is_current": false,
        "started_at": "2025-01-06T10:30:00Z",
        "completed_at": "2025-01-06T10:35:00Z",
        "details": {
          "order_amount": 1500.00,
          "order_number": "ORD20250106ABC123",
          "order_details_link": "https://domain.com/orders/123/details"
        }
      },
      {
        "stage": "cad_approved",
        "label": "CAD Approved",
        "status": "in_progress",
        "is_current": true,
        "started_at": "2025-01-06T10:35:00Z",
        "completed_at": null,
        "submissions": [
          {
            "id": 1,
            "version": 1,
            "status": "pending",
            "notes": "Initial CAD design",
            "feedback": null,
            "files": [
              {
                "name": "design.glb",
                "path": "orders/cad/design.glb",
                "url": "https://s3.../design.glb",
                "extension": "glb"
              }
            ],
            "submitted_at": "2025-01-06T11:00:00Z",
            "reviewed_at": null,
            "can_approve": true
          }
        ],
        "submissions_count": 1,
        "pending_submissions": 1,
        "approved_submissions": 0
      },
      {
        "stage": "diamond_sourced",
        "label": "Diamond Sourced",
        "status": "completed",
        "is_current": false,
        "started_at": "2025-01-07T09:00:00Z",
        "completed_at": "2025-01-07T10:00:00Z",
        "submission": {
          "id": 2,
          "version": 1,
          "notes": "Diamond specifications and details",
          "files": [
            {
              "name": "diamond-cert.pdf",
              "path": "orders/diamonds/cert.pdf",
              "url": "https://s3.../cert.pdf",
              "extension": "pdf"
            }
          ],
          "submitted_at": "2025-01-07T09:30:00Z"
        },
        "has_submission": true
      },
      {
        "stage": "ring_in_production",
        "label": "Ring Status",
        "status": "in_progress",
        "is_current": true,
        "started_at": "2025-01-08T08:00:00Z",
        "completed_at": null,
        "submission": {
          "id": 3,
          "version": 1,
          "notes": "Production progress update",
          "files": [
            {
              "name": "production-video.mp4",
              "path": "orders/production/video.mp4",
              "url": "https://s3.../video.mp4",
              "extension": "mp4"
            }
          ],
          "submitted_at": "2025-01-08T10:00:00Z"
        },
        "has_submission": true
      },
      {
        "stage": "certification",
        "label": "Certification",
        "status": "pending",
        "is_current": false,
        "started_at": null,
        "completed_at": null,
        "has_submission": false
      },
      {
        "stage": "shipping",
        "label": "Shipping",
        "status": "pending",
        "is_current": false,
        "started_at": null,
        "completed_at": null,
        "details": {
          "tracking_number": "TRACK123456",
          "tracking_details": "Package in transit",
          "shipping_status": "Preparing for shipment",
          "estimated_delivery": "2025-01-15",
          "shipping_address": {
            "address": "123 Main St",
            "city": "New York",
            "state": "NY",
            "zip": "10001",
            "country": "USA"
          },
          "delivery_notes": null
        }
      },
      {
        "stage": "delivered",
        "label": "Delivered",
        "status": "pending",
        "is_current": false,
        "started_at": null,
        "completed_at": null,
        "details": {
          "tracking_number": "TRACK123456",
          "tracking_details": "Delivered successfully",
          "shipping_status": "Delivered to customer",
          "estimated_delivery": "2025-01-15",
          "shipping_address": {
            "address": "123 Main St",
            "city": "New York",
            "state": "NY",
            "zip": "10001",
            "country": "USA"
          },
          "delivery_notes": "Left at front door"
        }
      }
    ],
    "current_stage": {
      "stage": "ring_in_production",
      "label": "Ring Status",
      "status": "in_progress"
    }
  }
}
```

## Implementation Details

### Stage Status Logic
- **completed**: Stage exists and `is_active = false` (has completed_at)
- **in_progress**: Stage exists and `is_active = true`
- **pending**: Stage doesn't exist yet or hasn't started

### Special Handling
1. **Order Placed Stage**: Includes order amount, order number, and details link
2. **CAD Stage**: 
   - Returns ALL submissions (for history) with full details
   - Each submission includes: id, version, status, notes, feedback, files (with URLs), dates, and can_approve flag
   - Shows as available if there are pending submissions even if stage is not active
3. **Diamond Sourced, Ring Status, Certification**: Returns only the latest submission with full details
4. **Shipping/Delivery**: Includes complete shipping information:
   - Tracking number and details
   - Shipping status
   - Estimated delivery date
   - Full shipping address
   - Delivery notes

### File URL Formatting
- All file paths are automatically converted to full URLs using ImageUrlService
- Files include: name, path, url, and extension
- Supports images, videos, PDFs, and 3D models (GLB, STL)

### Database Queries
- Load order with `orderStages` relationship
- Load `submissions` relationship for submission counts
- Filter by order ownership (user_id)

## Error Handling
- 404: Order not found
- 403: Unauthorized (order doesn't belong to user)
- 422: Invalid stage name (for single stage endpoint)
- 500: Server error

## Single Stage Endpoint Response

The single stage endpoint returns the same detailed structure as the all stages endpoint, but for just one stage:

```json
{
  "success": true,
  "data": {
    "order_id": 123,
    "order_number": "ORD20250106ABC123",
    "stage": {
      "stage": "cad_approved",
      "label": "CAD Approved",
      "status": "in_progress",
      "is_current": true,
      "started_at": "2025-01-06T10:35:00Z",
      "completed_at": null,
      "submissions": [...],
      "submissions_count": 2,
      "pending_submissions": 1,
      "approved_submissions": 0
    }
  }
}
```

This endpoint is useful when you only need detailed information about a specific stage without fetching all stages.

