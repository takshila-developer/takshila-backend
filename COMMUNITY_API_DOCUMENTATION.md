# Community Page API Documentation

## Overview
This document describes the API endpoints for the Community Page functionality. These APIs allow clients to interact with the community features including viewing products, liking, reviewing, and managing community uploads.

## Base URL
All endpoints are prefixed with `/api/community`

## Authentication
Some endpoints require authentication using Laravel Sanctum. Include the Bearer token in the Authorization header:
```
Authorization: Bearer {token}
```

---

## Public Endpoints

### 1. Get All Community Products
**GET** `/api/community`

Retrieve a paginated list of all community products.

**Query Parameters:**
- `per_page` (optional, default: 12) - Number of items per page
- `page` (optional, default: 1) - Page number

**Response:**
```json
{
  "success": true,
  "data": {
    "products": [
      {
        "id": 1,
        "name": "Product Name",
        "user": {
          "id": 1,
          "name": "User Name",
          "avatar": "https://..."
        },
        "description": "Product description",
        "image": "https://...",
        "images": ["https://..."],
        "price": 1500.00,
        "meta_data": {...},
        "likes_count": 10,
        "reviews_count": 5,
        "created_at": "2024-01-01 12:00:00"
      }
    ],
    "pagination": {
      "current_page": 1,
      "last_page": 5,
      "per_page": 12,
      "total": 50,
      "from": 1,
      "to": 12
    }
  }
}
```

---

### 2. Get Single Product
**GET** `/api/community/{id}`

Retrieve details of a single community product.

**Response:**
```json
{
  "success": true,
  "data": {
    "product": {
      "id": 1,
      "name": "Product Name",
      "user": {
        "id": 1,
        "name": "User Name",
        "avatar": "https://..."
      },
      "description": "Product description",
      "image": "https://...",
      "images": ["https://..."],
      "price": 1500.00,
      "meta_data": {...},
      "attributes": {...},
      "details": "Additional product details",
      "likes_count": 10,
      "reviews_count": 5,
      "created_at": "2024-01-01 12:00:00"
    }
  }
}
```

**Error Responses:**
- `404` - Product not found or not available in community

---

### 3. Get Product with Reviews and Likes
**GET** `/api/community/{id}/details`

Retrieve a product with its reviews, likes count, and user's like status.

**Response:**
```json
{
  "success": true,
  "data": {
    "product": {
      "id": 1,
      "name": "Product Name",
      "user": {
        "id": 1,
        "name": "User Name",
        "avatar": "https://..."
      },
      "description": "Product description",
      "image": "https://...",
      "images": ["https://..."],
      "price": 1500.00,
      "attributes": {...},
      "details": "Additional product details",
      "created_at": "2024-01-01 12:00:00"
    },
    "reviews": [
      {
        "id": 1,
        "user": {
          "id": 2,
          "name": "Reviewer Name",
          "avatar": "https://..."
        },
        "review": "Great product!",
        "rating": 5,
        "created_at": "2024-01-02 10:00:00"
      }
    ],
    "likes_count": 10,
    "user_liked": false
  }
}
```

**Note:** `user_liked` will be `false` for unauthenticated users.

---

## Protected Endpoints (Require Authentication)

### 4. Toggle Like on Product
**POST** `/api/community/{id}/like`

Like or unlike a product. If the user has already liked the product, it will be unliked.

**Response:**
```json
{
  "success": true,
  "message": "Product liked successfully",
  "data": {
    "liked": true,
    "likes_count": 11
  }
}
```

**Error Responses:**
- `401` - Unauthenticated
- `404` - Product not found

---

### 5. Add Review to Product
**POST** `/api/community/{id}/review`

Add a review and rating to a product.

**Request Body:**
```json
{
  "review": "This is a great product!",
  "rating": 5
}
```

**Validation:**
- `review` (required, string, max: 500)
- `rating` (required, integer, min: 1, max: 5)

**Response:**
```json
{
  "success": true,
  "message": "Review submitted successfully",
  "data": {
    "review": {
      "id": 1,
      "user": {
        "id": 2,
        "name": "Reviewer Name",
        "avatar": "https://..."
      },
      "review": "This is a great product!",
      "rating": 5,
      "created_at": "2024-01-02 10:00:00"
    }
  }
}
```

**Error Responses:**
- `401` - Unauthenticated
- `404` - Product not found
- `422` - Validation failed

---

### 6. Upload Product to Community
**POST** `/api/community/upload`

Upload an existing product to the community.

**Request Body:**
```json
{
  "product_id": 1,
  "name": "Product Name" // optional, uses existing name if not provided
}
```

**Validation:**
- `product_id` (required, must exist in products table)
- `name` (optional, string, max: 255)

**Response:**
```json
{
  "success": true,
  "message": "Product uploaded to community successfully",
  "data": {
    "product": {
      "id": 1,
      "name": "Product Name",
      "is_community_uploaded": true
    }
  }
}
```

**Error Responses:**
- `401` - Unauthenticated
- `403` - User does not own the product
- `404` - Product not found
- `422` - Validation failed or product name is invalid

---

### 7. Remove Product from Community
**POST** `/api/community/{id}/remove`

Remove a product from the community (only the owner can do this).

**Response:**
```json
{
  "success": true,
  "message": "Product removed from community successfully",
  "data": {
    "product": {
      "id": 1,
      "name": "Product Name",
      "is_community_uploaded": false
    }
  }
}
```

**Error Responses:**
- `401` - Unauthenticated
- `403` - User does not own the product
- `404` - Product not found

---

### 8. Post New Design to Community
**POST** `/api/community/post-design`

Create a new product and upload it directly to the community with images.

**Request Body (multipart/form-data):**
- `name` (required, string, max: 255)
- `description` (required, string)
- `price` (required, numeric, min: 0)
- `images[]` (optional, array of image files, max: 2048KB each)
- `meta_data` (optional, array)

**Response:**
```json
{
  "success": true,
  "message": "Design posted successfully!",
  "data": {
    "product": {
      "id": 1,
      "name": "Product Name",
      "image": "https://...",
      "price": 1500.00,
      "is_community_uploaded": true,
      "created_at": "2024-01-01 12:00:00"
    }
  }
}
```

**Error Responses:**
- `401` - Unauthenticated
- `422` - Validation failed
- `500` - Image upload failed

---

## Error Response Format

All error responses follow this format:

```json
{
  "success": false,
  "message": "Error message",
  "errors": { // Only present for validation errors
    "field": ["Error message"]
  }
}
```

---

## Notes

1. **Image URLs**: All image URLs are generated using the `ImageUrlService` which handles S3 storage and local storage fallback.

2. **Dynamic Pricing**: Product prices are calculated dynamically using `getDisplayPrice()` method which considers current gold rates and calculation factors.

3. **Pagination**: The list endpoint supports standard Laravel pagination with customizable page size.

4. **User Ownership**: Users can only upload/remove products they own. The API checks ownership before allowing these operations.

5. **Product Status**: Only products with `is_community_uploaded = true` and `is_active = true` are returned in public endpoints.

---

## Example Usage

### JavaScript/Fetch Example

```javascript
// Get all community products
const response = await fetch('https://api.example.com/api/community?per_page=12&page=1');
const data = await response.json();

// Like a product (authenticated)
const likeResponse = await fetch('https://api.example.com/api/community/1/like', {
  method: 'POST',
  headers: {
    'Authorization': 'Bearer YOUR_TOKEN',
    'Content-Type': 'application/json'
  }
});
const likeData = await likeResponse.json();

// Add a review (authenticated)
const reviewResponse = await fetch('https://api.example.com/api/community/1/review', {
  method: 'POST',
  headers: {
    'Authorization': 'Bearer YOUR_TOKEN',
    'Content-Type': 'application/json'
  },
  body: JSON.stringify({
    review: 'Great product!',
    rating: 5
  })
});
const reviewData = await reviewResponse.json();
```

---

## Implementation Details

- All endpoints are implemented in `routes/api.php`
- Uses Laravel Sanctum for authentication
- Images are stored using S3StorageService with S3 or local fallback
- Product pricing uses JewelryCalculationService for dynamic calculations
- Reviews and likes are stored in separate tables with relationships to products and users

