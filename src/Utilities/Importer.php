<?php

/*
 *  Copyright © All Rights Reserved by Vizrex (Private) Limited 
 *  Usage or redistribution of this code is strictly prohibited
 *  without written consent of Vizrex (Private) Limited.
 *  Queries are welcomed at copyright@vizrex.com
 */

namespace Vizrex\LaratrustIngest\Utilities;

use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Arr;
use RuntimeException;

/**
 * Replaces all roles and permissions with the ones defined in a CSV file.
 *
 * The CSV is comma separated and its first row is a header:
 *
 * permission_name,permission_display_name,permission_description,<role_1>,<role_2>,...,<role_n>
 *
 * Each role header is "name", "name;display_name" or "name;display_name;description".
 * Every following row is a permission, with "y" under each role that should get it.
 */
class Importer
{
    /** Number of columns that precede the role columns. */
    private const PERMISSION_COLUMNS = 3;

    public function __construct(private readonly Command $command)
    {
    }

    public function import(string $csvFilePath): void
    {
        // The whole file is parsed and validated before the database is touched.
        ['roles' => $roles, 'permissions' => $permissions] = $this->loadDataFromCsv($csvFilePath);

        $roleModel = config('laratrust.models.role');
        $permissionModel = config('laratrust.models.permission');
        $connection = (new $roleModel)->getConnection();

        // SQLite ignores changes to foreign key checks inside a transaction, so they are disabled around it.
        $connection->getSchemaBuilder()->withoutForeignKeyConstraints(
            fn () => $connection->transaction(function () use ($connection, $roleModel, $permissionModel, $roles, $permissions) {
                $this->deleteExistingData($connection, $roleModel, $permissionModel);
                $createdPermissions = $this->createPermissions($permissionModel, $permissions);
                $this->createRoles($roleModel, $roles, $createdPermissions);
            })
        );
    }

    private function deleteExistingData(Connection $connection, string $roleModel, string $permissionModel): void
    {
        $this->command->info('Deleting existing roles, permissions and assignments...');

        // Deleting through the models lets Laratrust flush the cache of affected roles and users.
        foreach ([$permissionModel, $roleModel] as $model) {
            $model::query()->withoutGlobalScopes()->get()->each->forceDelete();
        }

        // Removes any assignment rows that did not belong to an existing role or permission.
        foreach (['permission_user', 'permission_role', 'role_user'] as $table) {
            $connection->table(config("laratrust.tables.$table"))->delete();
        }
    }

    /**
     * @return array<string, \Illuminate\Database\Eloquent\Model> Created permissions, keyed by name.
     */
    private function createPermissions(string $permissionModel, array $permissions): array
    {
        $created = [];

        foreach ($permissions as $permission) {
            $created[$permission['name']] = $permissionModel::create(
                Arr::only($permission, ['name', 'display_name', 'description'])
            );

            $this->command->line("Created permission: {$permission['name']}", verbosity: 'v');
        }

        return $created;
    }

    private function createRoles(string $roleModel, array $roles, array $permissions): void
    {
        foreach ($roles as $role) {
            $assigned = array_values(Arr::only($permissions, $role['permissions']));

            $roleModel::create(Arr::only($role, ['name', 'display_name', 'description']))
                ->syncPermissions($assigned);

            $this->command->info("Created role {$role['name']} with " . count($assigned) . ' permission(s).');
        }
    }

    private function loadDataFromCsv(string $csvFilePath): array
    {
        if (!is_file($csvFilePath) || !is_readable($csvFilePath)) {
            throw new RuntimeException("File not found or not readable: $csvFilePath");
        }

        $handle = fopen($csvFilePath, 'r');

        try {
            $header = $this->readRow($handle);

            if ($header === false || $this->isBlank($header)) {
                throw new RuntimeException("The CSV file is empty or has no header row: $csvFilePath");
            }

            if (count($header) < self::PERMISSION_COLUMNS) {
                throw new RuntimeException('The header row needs at least ' . self::PERMISSION_COLUMNS . ' columns.');
            }

            $roles = $this->readRoles(array_slice($header, self::PERMISSION_COLUMNS));
            $permissions = [];

            for ($line = 2; ($row = $this->readRow($handle)) !== false; $line++) {
                if ($this->isBlank($row)) {
                    continue;
                }

                if (count($row) < count($header)) {
                    throw new RuntimeException("Row $line has " . count($row) . ' columns, expected ' . count($header) . '.');
                }

                $name = trim($row[0]);

                if ($name === '') {
                    throw new RuntimeException("Row $line has no permission name.");
                }

                if (isset($permissions[$name])) {
                    throw new RuntimeException("Row $line repeats the permission name \"$name\".");
                }

                $permissions[$name] = [
                    'name' => $name,
                    'display_name' => $row[1],
                    'description' => $row[2],
                ];

                foreach ($roles as $index => $role) {
                    if (strtolower(trim($row[self::PERMISSION_COLUMNS + $index])) === 'y') {
                        $roles[$index]['permissions'][] = $name;
                    }
                }
            }
        } finally {
            fclose($handle);
        }

        if ($permissions === []) {
            throw new RuntimeException("The CSV file has no permission rows: $csvFilePath");
        }

        return ['roles' => $roles, 'permissions' => $permissions];
    }

    /**
     * @param  resource  $handle
     */
    private function readRow($handle): array|false
    {
        return fgetcsv($handle, null, ',', '"', '');
    }

    private function isBlank(array $row): bool
    {
        return trim(implode('', $row)) === '';
    }

    private function readRoles(array $headers): array
    {
        $roles = [];
        $names = [];

        foreach ($headers as $index => $header) {
            $parts = explode(';', (string) $header);
            $name = trim($parts[0]);
            $column = self::PERMISSION_COLUMNS + $index + 1;

            if ($name === '') {
                throw new RuntimeException("Column $column of the header row has no role name.");
            }

            if (isset($names[$name])) {
                throw new RuntimeException("Column $column of the header row repeats the role name \"$name\".");
            }

            $names[$name] = true;
            $roles[] = [
                'name' => $name,
                'display_name' => $parts[1] ?? null,
                'description' => $parts[2] ?? null,
                'permissions' => [],
            ];
        }

        return $roles;
    }
}
