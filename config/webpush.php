<?php

use NotificationChannels\WebPush\PushSubscription;

$vapidValue = static function (string $key): ?string {
    $value = env($key);

    if (! is_string($value)) {
        return null;
    }

    $value = trim($value);
    $value = trim($value, "\"'");
    $value = preg_replace('/^'.preg_quote($key, '/').'\s*=\s*/i', '', $value) ?? $value;
    $value = trim($value);
    $value = trim($value, "\"'");
    $value = preg_replace('/\s+/', '', $value) ?? $value;

    return $value === '' ? null : $value;
};

return [

    /**
     * These are the keys for authentication (VAPID).
     * These keys must be safely stored and should not change.
     */
    'vapid' => [
        'subject' => $vapidValue('VAPID_SUBJECT'),
        'public_key' => $vapidValue('VAPID_PUBLIC_KEY'),
        'private_key' => $vapidValue('VAPID_PRIVATE_KEY'),
        'pem_file' => env('VAPID_PEM_FILE'),
    ],

    /**
     * This is model that will be used to for push subscriptions.
     */
    'model' => PushSubscription::class,

    /**
     * This is the name of the table that will be created by the migration and
     * used by the PushSubscription model shipped with this package.
     */
    'table_name' => env('WEBPUSH_DB_TABLE', 'push_subscriptions'),

    /**
     * This is the database connection that will be used by the migration and
     * the PushSubscription model shipped with this package.
     */
    'database_connection' => env('WEBPUSH_DB_CONNECTION', env('DB_CONNECTION', 'mysql')),

    /**
     * The HTTP client options used to deliver push notifications.
     */
    'client_options' => [],

    /**
     * The automatic padding in bytes used by Minishlink\WebPush.
     * Set to false to support Firefox Android with v1 endpoint.
     */
    'automatic_padding' => env('WEBPUSH_AUTOMATIC_PADDING', true),

];
