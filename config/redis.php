<?php
/** IQSkool — Redis (sessions, cache, rate limits, queues). Empty URL = file sessions (local only). */
declare(strict_types=1);

return [
    'url' => env('REDIS_URL', ''),   // e.g. tcp://redis:6379
];
