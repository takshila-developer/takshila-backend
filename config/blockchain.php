<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Blockchain Network
    |--------------------------------------------------------------------------
    |
    | The default network the backend targets when talking to the blockchain
    | gateway (e.g. "amoy", "polygon", "sepolia"). The gateway maps this name
    | to the matching RPC provider, wallet and contract addresses.
    |
    */

    'chain' => env('BLOCKCHAIN_CHAIN', 'amoy'),

    /*
    |--------------------------------------------------------------------------
    | Blockchain Gateway Connection
    |--------------------------------------------------------------------------
    */

    'api_url' => env('BLOCKCHAIN_API_URL', 'http://localhost:3002'),
    'api_key' => env('BLOCKCHAIN_API_KEY', ''),

];
