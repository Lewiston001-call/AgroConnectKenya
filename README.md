# AgroConnect Kenya

AgroConnect Kenya is a PHP and MySQL agricultural marketplace connecting farmers and buyers.

## Setup

1. Install the PHP dependencies with `composer install`.
2. Create the MySQL database and load the application's base schema.
3. Create `config.local.php` in the project root and return an array with `db_host`, `db_user`, `db_password`, `db_name`, and `app_key` entries. Keep this local configuration private; it is ignored by Git.
4. Apply the SQL files in `database/migrations` in filename order after loading the base schema.

The base schema and local configuration are not included in this repository. Do not commit database dumps, uploaded files, or credentials.
