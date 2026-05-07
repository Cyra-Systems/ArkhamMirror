<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Frame API
|--------------------------------------------------------------------------
| The Frame and each shard register their own routes via FrameServiceProvider
| and ShardServiceProvider, respectively. This file exists so Laravel 11's
| `withRouting(api: ...)` can apply API middleware (throttle, sanctum stateful)
| to that prefix group. Per-shard routes live under app/Modules/{Name}/routes/.
*/
