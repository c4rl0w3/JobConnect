# JobConnect

A web-based job matching and endorsement system for the Persons with Disabilities Affairs Office (PDAO) of Pagadian City.
Built by Team Phoenix Firewall, School of Computing Studies, J.H. Cerilles State College.

## Stack
PHP 8.x, MySQL/MariaDB, Google Maps JavaScript and Places APIs. Hosted on InfinityFree.

## Setup
1. Upload the files to your hosting `htdocs` folder.
2. Create a database and import `jobconnect_schema.sql`.
3. Copy `config/db.example.php` to `config/db.php` and fill in your values.
4. Copy `config/encryption.example.php` to `config/encryption.php` and generate your own keys.
5. Run `setup.php` once to create the first PDAO account, then delete `setup.php` and `migrate.php` from the server.

See the User Manual for full instructions.

## Branches and commits
Work on a branch, commit with a clear message, and merge after a peer review. Never commit real credentials.
