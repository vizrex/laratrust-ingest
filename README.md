# Laratrust Ingest

Define your roles and permissions in a CSV file and load them into your [Laratrust](https://github.com/santigarcor/laratrust) tables with a single Artisan command.

> [!WARNING]
> Every run **replaces all roles and permissions**, and **removes every role and permission assigned to your users**. Back up your database before running it on live data.

## Requirements

| Dependency | Version |
|------------|---------|
| PHP        | 8.3 or later |
| Laravel    | 13.x |
| Laratrust  | 9.x |

## Installation

```bash
composer require vizrex/laratrust-ingest
```

The service provider is registered automatically through Laravel's package discovery.

## Set up Laratrust

Laratrust must be set up before you import anything. If you haven't done that yet:

1. Publish its configuration and generate the migration and models:

   ```bash
   php artisan vendor:publish --tag="laratrust"
   php artisan laratrust:setup
   ```

2. Update your `User` model:

   ```php
   use Laratrust\Contracts\LaratrustUser;
   use Laratrust\Traits\HasRolesAndPermissions;

   class User extends Authenticatable implements LaratrustUser
   {
       use HasRolesAndPermissions;
   }
   ```

3. Run the migrations:

   ```bash
   php artisan migrate
   ```

See the [Laratrust documentation](https://laratrust.santigarcor.me) for details.

## Usage

```bash
php artisan roles-and-permissions:update {csvFilePath}
```

For example:

```bash
php artisan roles-and-permissions:update database/roles_and_permissions.csv
```

Add `-v` to also list each permission as it is created.

## CSV format

The file is comma separated. The first row is a header and every following row is one permission.

```csv
permission_name,permission_display_name,permission_description,super-admin;Super Admin,administrator;Administrator,user;User
configure-system,Configure System,Configure System,y,n,n
browse-users,Browse Users,Browse Users,y,y,n
view-own-profile,View Own Profile,View Own Profile,y,y,y
```

### Header row

The first three columns describe the permission:

1. `permission_name`
2. `permission_display_name`
3. `permission_description`

Each column after those defines a role, written as `name;display_name;description`. Only the name is required, so all of these are valid:

- `editor`
- `editor;Editor`
- `editor;Editor;Can edit content`

### Permission rows

The first three cells hold the permission's name, display name and description. In each role column, `y` (or `Y`) gives the permission to that role. Any other value, such as `n`, does not.

### Validation

The whole file is checked before the database is touched. The import is rejected if:

- the file is missing, unreadable or empty, or has no permission rows
- a row has fewer columns than the header
- a permission name or role name is empty or used more than once

Blank lines are ignored.

### Sample

- [Sample spreadsheet](https://docs.google.com/spreadsheets/d/1b_x1orATTR_QWxabVPg2Kg6WFqPmlwKT9RtfxuxYYtE/edit#gid=0) on Google Sheets
- [`roles_and_permissions.csv`](src/resources/assets/roles_and_permissions.csv), bundled with the package

To try the bundled file:

```bash
php artisan roles-and-permissions:update vendor/vizrex/laratrust-ingest/src/resources/assets/roles_and_permissions.csv
```

## What the command does

1. Reads and validates the CSV file.
2. Deletes all records from the `permission_user`, `permission_role`, `permissions`, `role_user` and `roles` tables.
3. Creates the permissions and roles from the file and links them.

Steps 2 and 3 run in a database transaction, so if anything fails your existing data is left as it was. The command then exits with a non-zero status, which makes it safe to use in deployment scripts.

Good to know:

- Users have to be assigned their roles and permissions again after each import.
- New records get new IDs. Don't store role or permission IDs elsewhere in your application; refer to them by name.
- Model classes and table names are read from `config/laratrust.php`.
- Records are deleted through your Laratrust models, so Laratrust's cache is cleared for the affected roles and users.

## Upgrading from 3.x

1. Upgrade your application to PHP 8.3+, Laravel 13 and Laratrust 9, following the [Laratrust documentation](https://laratrust.santigarcor.me).
2. Run `composer require vizrex/laratrust-ingest:^4.0`.

The command and CSV format are the same. What has changed:

- Models are taken from `config/laratrust.php` instead of the hardcoded `App\Role` and `App\Permission`.
- IDs are no longer reset to start from 1 on each import.
- Invalid files are now rejected before any data is changed.
- `vizrex/laraviz` is no longer installed as a dependency.

See the [changelog](CHANGELOG.md) for the full list.

## License

Proprietary. Copyright © Vizrex (Private) Limited. Usage or redistribution is prohibited without written consent. See [LICENSE](LICENSE); queries are welcome at copyright@vizrex.com.
