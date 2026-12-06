# API Documentation v1

The full API reference (community, products, profile, etc.) is in **[COMMUNITY_API_DOCUMENTATION.md](./COMMUNITY_API_DOCUMENTATION.md)**.

## Product `meta_data` in responses

JSON responses **omit** the internal `prompt` field from `meta_data` (full image-generation prompt). Other stored keys are returned as usual.

---

## Profile (authenticated)

**GET** `/api/v1/user/profile`

- **Auth:** `Authorization: Bearer {token}` (Sanctum)
- **Query:** `products_filter` = `all` | `community` | `non_community`, `page`, `per_page`, `include_inactive`

Returns `user`, `product_counts`, `products_filter`, `products` (paginated), `pagination`. Each product’s `meta_data` excludes `prompt`.

See **User Profile API** in [COMMUNITY_API_DOCUMENTATION.md](./COMMUNITY_API_DOCUMENTATION.md) for the full request/response example.

---

## Newsletter (authenticated)

**POST** `/api/v1/newsletter`

- **Auth:** `Authorization: Bearer {token}` (Sanctum)
- **Body:** optional `email`; when provided it must match the signed-in user's email.
- Stores or reactivates the signed-in user's subscription and sends the welcome email.
- Repeated requests for an active subscription are idempotent.

**GET** `/api/v1/newsletter/unsubscribe/{subscription}/{token}`

- No login is required. Use the signed link from the welcome email.
- A valid link soft-deletes the subscription; it does not permanently remove the record.
