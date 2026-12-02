<?php

declare(strict_types=1);

namespace App\Observers;

use App\Concerns\ClearsLookupCache;

class GenderObserver
{
    use ClearsLookupCache;

    protected const string CACHE_KEY = 'genders';
}
