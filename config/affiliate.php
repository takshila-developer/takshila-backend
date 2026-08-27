<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Max total affiliate percentage (base + role bonuses)
    |--------------------------------------------------------------------------
    */
    'max_commission_percentage' => (float) env('AFFILIATE_MAX_COMMISSION_PERCENTAGE', 15),

    /*
    |--------------------------------------------------------------------------
    | Stack role bonuses
    |--------------------------------------------------------------------------
    | Kept for admin overrides. Defaults are 0% on all roles so commission is
    | a single rate from the affiliate account / config (1%).
    */
    'stack_role_bonuses' => (bool) env('AFFILIATE_STACK_ROLE_BONUSES', true),

    /*
    |--------------------------------------------------------------------------
    | Affiliate commission
    |--------------------------------------------------------------------------
    | Commission comes from the affiliate role bonus (1%). Account "default"
    | commission stays 0 so it is not a second stacked rate.
    | Buyer "off" % is separate (promo discount_value).
    */
    'signup_enabled' => (bool) env('AFFILIATE_SIGNUP_ENABLED', true),
    'default_commission_percentage' => (float) env('AFFILIATE_DEFAULT_COMMISSION_PERCENTAGE', 0),
    'default_discount_percentage' => (float) env('AFFILIATE_DEFAULT_DISCOUNT_PERCENTAGE', 5),

    /*
    |--------------------------------------------------------------------------
    | Referral commission
    |--------------------------------------------------------------------------
    | When enabled, paid orders by a referred user can pay the referrer.
    | Limits below are DEFAULTS copied onto each affiliate_accounts row at
    | creation (admin can override per affiliate). 0 = that rule is off.
    | Exceeded limits stop further referral commissions for that invitee
    | (promo-code commissions are unaffected).
    */
    'referral_lifetime_commission' => (bool) env('AFFILIATE_REFERRAL_LIFETIME_COMMISSION', true),

    // First N months after the invitee was attributed (0 = off)
    'referral_commission_months' => (int) env('AFFILIATE_REFERRAL_COMMISSION_MONTHS', 0),

    // First N paid orders from that invitee (0 = off). Default: 3.
    'referral_commission_max_orders' => (int) env('AFFILIATE_REFERRAL_COMMISSION_MAX_ORDERS', 3),

    // Cap total commission $ earned from that invitee (0 = off)
    'referral_commission_max_amount' => (float) env('AFFILIATE_REFERRAL_COMMISSION_MAX_AMOUNT', 0),
];
