<?php

/*
 *  Copyright © All Rights Reserved by Vizrex (Private) Limited 
 *  Usage or redistribution of this code is strictly prohibited
 *  without written consent of Vizrex (Private) Limited.
 *  Queries are welcomed at copyright@vizrex.com
 */

namespace Vizrex\LaratrustIngest;

use Illuminate\Support\ServiceProvider;
use Vizrex\LaratrustIngest\Console\Commands\UpdateRolesAndPermissions;

class LaratrustIngestProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([UpdateRolesAndPermissions::class]);
        }
    }
}
