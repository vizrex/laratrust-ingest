# Change Log

All notable changes to this project will be documented in this file. Latest version comes first.

> The format is based on [Keep a Changelog](https://keepachangelog.com/) and this project adheres to [Semantic Versioning](https://semver.org/).

## 4.0.0 - 2026-12-11

### Changed
- **Breaking:** requires PHP 8.3+, Laravel 13 and Laratrust 9.
- **Breaking:** role and permission models are read from `config/laratrust.php` instead of `App\Role` and `App\Permission`. Table names are read from there too.
- **Breaking:** existing records are deleted instead of truncated, so auto-increment IDs are no longer reset.
- The import runs in a database transaction, so a failure leaves existing data unchanged.
- The command exits with a non-zero status and an error message when the import fails.
- `y` is accepted in either case, with or without surrounding spaces.

### Added
- Validation of the CSV file before any data is changed: missing or empty file, short rows, and empty or duplicate names.
- Laratrust's cache is cleared for affected roles and users.

### Fixed
- A trailing newline or blank line in the CSV file no longer breaks the import.
- The service provider can now be autoloaded.
- Foreign key checks are no longer disabled with a MySQL-only statement.

### Removed
- **Breaking:** dependency on `vizrex/laraviz`.

## 3.0.0 - 2019-11-21

Support Laravel 6.0
- Updated illuminate/support from "~5" to "~5.1|^6.0"
- Updated php from >=7.0.0 to >=7.2.0

## 2.0.0 - 2019-03-27

- santigarcor/laratrust version updated from 5.0.* to 5.*

## 1.1.0 - 2019-01-22

- Removed dependency of maatwebsite/excel

## 1.0.1 - 2019-01-20

- Update maatwebsite/excel to v3

## 1.0.0 - 2019-01-16

- Added `roles-and-permissions:update {csvFilePath}` command
