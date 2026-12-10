<?php

/*
 *  Copyright © All Rights Reserved by Vizrex (Private) Limited 
 *  Usage or redistribution of this code is strictly prohibited
 *  without written consent of Vizrex (Private) Limited.
 *  Queries are welcomed at copyright@vizrex.com
 */

namespace Vizrex\LaratrustIngest\Console\Commands;

use Illuminate\Console\Command;
use Throwable;
use Vizrex\LaratrustIngest\Utilities\Importer;

class UpdateRolesAndPermissions extends Command
{
    protected $signature = 'roles-and-permissions:update {csvFilePath}';

    protected $description = 'Update roles and permissions from CSV to database';

    public function handle(): int
    {
        try {
            (new Importer($this))->import($this->argument('csvFilePath'));
        } catch (Throwable $e) {
            $this->error('Import failed, no changes were made to the database.');
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Roles and permissions updated.');

        return self::SUCCESS;
    }
}
