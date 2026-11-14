<?php

namespace App\Observers;

use App\Support\PublicCache;
use Illuminate\Database\Eloquent\Model;

class CacheFlushObserver
{
    public function saved(Model $model): void
    {
        PublicCache::flush();
    }

    public function deleted(Model $model): void
    {
        PublicCache::flush();
    }
}
