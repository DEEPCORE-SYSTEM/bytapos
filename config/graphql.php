<?php

return [
    'endpoint' => env('GRAPHQL_ENDPOINT', '/graphql'),

    'playground' => env('GRAPHQL_PLAYGROUND', env('APP_ENV') !== 'production'),

    'introspection' => env('GRAPHQL_INTROSPECTION', env('APP_ENV') !== 'production'),

    'schema' => [
        'query' => [
            'App\\GraphQL\\Queries\\BusinessQuery',
            'App\\GraphQL\\Queries\\ProductQuery',
            'App\\GraphQL\\Queries\\TransactionQuery',
            'App\\GraphQL\\Queries\\CustomerQuery',
            'App\\GraphQL\\Queries\\NotificationQuery',
        ],
        'mutation' => [
            'App\\GraphQL\\Mutations\\ProductMutation',
            'App\\GraphQL\\Mutations\\TransactionMutation',
            'App\\GraphQL\\Mutations\\CustomerMutation',
            'App\\GraphQL\\Mutations\\NotificationMutation',
        ],
        'subscription' => [
            'App\\GraphQL\\Subscriptions\\TransactionSubscription',
            'App\\GraphQL\\Subscriptions\\NotificationSubscription',
        ],
    ],

    'types' => [
        'App\\GraphQL\\Types\\BusinessType',
        'App\\GraphQL\\Types\\ProductType',
        'App\\GraphQL\\Types\\TransactionType',
        'App\\GraphQL\\Types\\CustomerType',
        'App\\GraphQL\\Types\\UserType',
        'App\\GraphQL\\Types\\NotificationType',
    ],

    'security' => [
        'query_max_complexity' => 1000,
        'query_max_depth' => 15,
        'disable_introspection' => env('APP_ENV') === 'production',
    ],

    'cache' => [
        'enable' => env('GRAPHQL_CACHE_ENABLE', true),
        'store' => env('GRAPHQL_CACHE_STORE', 'default'),
        'ttl' => env('GRAPHQL_CACHE_TTL', 3600),
    ],

    'middleware' => [
        'auth:api',
        'throttle:60,1',
    ],

    'error_handling' => [
        'debug' => env('GRAPHQL_DEBUG', false),
        'format_error' => 'App\\GraphQL\\ErrorFormatter',
    ],

    'batch_requests' => env('GRAPHQL_BATCH_REQUESTS', true),

    'file_uploads' => env('GRAPHQL_FILE_UPLOADS', true),

    'subscriptions' => [
        'enable' => env('GRAPHQL_SUBSCRIPTIONS_ENABLE', true),
        'driver' => env('GRAPHQL_SUBSCRIPTIONS_DRIVER', 'pusher'),
        'pusher' => [
            'app_id' => env('PUSHER_APP_ID'),
            'key' => env('PUSHER_APP_KEY'),
            'secret' => env('PUSHER_APP_SECRET'),
            'cluster' => env('PUSHER_APP_CLUSTER'),
        ],
    ],
];
