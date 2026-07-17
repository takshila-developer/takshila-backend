-- =========================================================
-- Permission schema (Spatie laravel-permission style)
-- Guards: admin (admins), web (users)
-- =========================================================

CREATE TABLE `permissions` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `guard_name` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`, `guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `roles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(255) NOT NULL,
  `guard_name` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`, `guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `role_has_permissions` (
  `permission_id` BIGINT UNSIGNED NOT NULL,
  `role_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`permission_id`, `role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign`
    FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign`
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `model_has_roles` (
  `role_id` BIGINT UNSIGNED NOT NULL,
  `model_type` VARCHAR(255) NOT NULL,
  `model_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `model_id`, `model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`, `model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign`
    FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `model_has_permissions` (
  `permission_id` BIGINT UNSIGNED NOT NULL,
  `model_type` VARCHAR(255) NOT NULL,
  `model_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`permission_id`, `model_id`, `model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`, `model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign`
    FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- Roles
INSERT INTO `roles` (`name`, `guard_name`, `created_at`, `updated_at`) VALUES
('super_admin', 'admin', NOW(), NOW()),
('operations',  'admin', NOW(), NOW()),
('customer',    'web',   NOW(), NOW()),
('artisan',     'web',   NOW(), NOW());

-- =========================================================
-- Seed permissions
-- =========================================================

-- -------- ADMIN GUARD (staff / portal) --------
INSERT INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`) VALUES
-- users
('user_view', 'admin', NOW(), NOW()),
('user_create', 'admin', NOW(), NOW()),
('user_update', 'admin', NOW(), NOW()),
('user_delete', 'admin', NOW(), NOW()),
('user_impersonate', 'admin', NOW(), NOW()),
-- accounts (integrations)
('account_view', 'admin', NOW(), NOW()),
('account_update', 'admin', NOW(), NOW()),
-- admins
('admin_view', 'admin', NOW(), NOW()),
('admin_create', 'admin', NOW(), NOW()),
('admin_update', 'admin', NOW(), NOW()),
('admin_delete', 'admin', NOW(), NOW()),
-- roles & permissions
('role_view', 'admin', NOW(), NOW()),
('role_create', 'admin', NOW(), NOW()),
('role_update', 'admin', NOW(), NOW()),
('role_delete', 'admin', NOW(), NOW()),
('role_assign', 'admin', NOW(), NOW()),
('permission_view', 'admin', NOW(), NOW()),
('permission_assign', 'admin', NOW(), NOW()),
-- merchants
('merchant_view', 'admin', NOW(), NOW()),
('merchant_create', 'admin', NOW(), NOW()),
('merchant_update', 'admin', NOW(), NOW()),
('merchant_delete', 'admin', NOW(), NOW()),
('merchant_approve', 'admin', NOW(), NOW()),
-- artisan applications
('artisan_application_view', 'admin', NOW(), NOW()),
('artisan_application_review', 'admin', NOW(), NOW()),
('artisan_application_approve', 'admin', NOW(), NOW()),
('artisan_application_reject', 'admin', NOW(), NOW()),
-- onboarding
('onboarding_view', 'admin', NOW(), NOW()),
('onboarding_manage', 'admin', NOW(), NOW()),
-- products
('product_view', 'admin', NOW(), NOW()),
('product_create', 'admin', NOW(), NOW()),
('product_update', 'admin', NOW(), NOW()),
('product_delete', 'admin', NOW(), NOW()),
('product_publish', 'admin', NOW(), NOW()),
-- categories
('category_view', 'admin', NOW(), NOW()),
('category_create', 'admin', NOW(), NOW()),
('category_update', 'admin', NOW(), NOW()),
('category_delete', 'admin', NOW(), NOW()),
-- product types / tags
('product_type_view', 'admin', NOW(), NOW()),
('product_type_manage', 'admin', NOW(), NOW()),
('tag_view', 'admin', NOW(), NOW()),
('tag_manage', 'admin', NOW(), NOW()),
-- jewelry settings
('jewelry_setting_view', 'admin', NOW(), NOW()),
('jewelry_setting_manage', 'admin', NOW(), NOW()),
-- media
('media_view', 'admin', NOW(), NOW()),
('media_upload', 'admin', NOW(), NOW()),
('media_delete', 'admin', NOW(), NOW()),
-- checkout / orders
('checkout_view', 'admin', NOW(), NOW()),
('checkout_process', 'admin', NOW(), NOW()),
('order_view', 'admin', NOW(), NOW()),
('order_create', 'admin', NOW(), NOW()),
('order_update', 'admin', NOW(), NOW()),
('order_cancel', 'admin', NOW(), NOW()),
('order_refund', 'admin', NOW(), NOW()),
('order_fulfill', 'admin', NOW(), NOW()),
('order_stage_view', 'admin', NOW(), NOW()),
('order_stage_update', 'admin', NOW(), NOW()),
('order_conversation_view', 'admin', NOW(), NOW()),
('order_conversation_reply', 'admin', NOW(), NOW()),
-- nft / ipfs / chain
('nft_mint', 'admin', NOW(), NOW()),
('nft_view', 'admin', NOW(), NOW()),
('nft_transfer', 'admin', NOW(), NOW()),
('nft_burn', 'admin', NOW(), NOW()),
('ipfs_pin', 'admin', NOW(), NOW()),
('ipfs_view', 'admin', NOW(), NOW()),
('chain_query', 'admin', NOW(), NOW()),
('chain_order_manage', 'admin', NOW(), NOW()),
-- blogs / posts
('blog_view', 'admin', NOW(), NOW()),
('blog_create', 'admin', NOW(), NOW()),
('blog_update', 'admin', NOW(), NOW()),
('blog_delete', 'admin', NOW(), NOW()),
('blog_publish', 'admin', NOW(), NOW()),
('post_view', 'admin', NOW(), NOW()),
('post_create', 'admin', NOW(), NOW()),
('post_update', 'admin', NOW(), NOW()),
('post_delete', 'admin', NOW(), NOW()),
-- ai / settings / providers / logs
('ai_model_view', 'admin', NOW(), NOW()),
('ai_model_manage', 'admin', NOW(), NOW()),
('setting_view', 'admin', NOW(), NOW()),
('setting_update', 'admin', NOW(), NOW()),
('provider_view', 'admin', NOW(), NOW()),
('provider_manage', 'admin', NOW(), NOW()),
('api_log_view', 'admin', NOW(), NOW()),
('api_usage_view', 'admin', NOW(), NOW());


-- -------- WEB GUARD (customer / artisan SPA) --------
INSERT INTO `permissions` (`name`, `guard_name`, `created_at`, `updated_at`) VALUES
('account_view', 'web', NOW(), NOW()),
('account_update', 'web', NOW(), NOW()),
('merchant_view', 'web', NOW(), NOW()),
('artisan_application_view', 'web', NOW(), NOW()),
('product_view', 'web', NOW(), NOW()),
('product_create', 'web', NOW(), NOW()),
('product_update', 'web', NOW(), NOW()),
('media_upload', 'web', NOW(), NOW()),
('category_view', 'web', NOW(), NOW()),
('cart_view', 'web', NOW(), NOW()),
('cart_manage', 'web', NOW(), NOW()),
('wishlist_view', 'web', NOW(), NOW()),
('wishlist_manage', 'web', NOW(), NOW()),
('checkout_view', 'web', NOW(), NOW()),
('checkout_process', 'web', NOW(), NOW()),
('order_view_own', 'web', NOW(), NOW()),
('order_create', 'web', NOW(), NOW()),
('order_cancel', 'web', NOW(), NOW()),
('nft_view', 'web', NOW(), NOW()),
('blog_view', 'web', NOW(), NOW()),
('post_view', 'web', NOW(), NOW());
-- Assign all admin permissions to super_admin
INSERT INTO `role_has_permissions` (`permission_id`, `role_id`)
SELECT p.id, r.id
FROM `permissions` p
JOIN `roles` r ON r.name = 'super_admin' AND r.guard_name = 'admin'
WHERE p.guard_name = 'admin';

-- Assign role to admin user id = 1
INSERT INTO `model_has_roles` (`role_id`, `model_type`, `model_id`)
SELECT r.id, 'App\\Models\\Admin', 1
FROM `roles` r
WHERE r.name = 'super_admin' AND r.guard_name = 'admin';