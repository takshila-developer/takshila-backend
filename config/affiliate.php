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
    | true  = sum all web role bonuses
    | false = use the highest single role bonus
    */
    'stack_role_bonuses' => (bool) env('AFFILIATE_STACK_ROLE_BONUSES', true),
];
