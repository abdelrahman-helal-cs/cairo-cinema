Running the integration tests (optional, uses a separate database)

1. Create the test database and import the schema + demo data:

   C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE cinema_test CHARACTER SET utf8mb4"
   C:\xampp\mysql\bin\mysql.exe -u root cinema_test < database\schema.sql
   C:\xampp\mysql\bin\mysql.exe -u root cinema_test < database\seed.sql

   Note: schema.sql and seed.sql contain "CREATE DATABASE cinema" / "USE cinema".
   If you import them into cinema_test, delete those two lines first (or import into
   "cinema" and skip step 1 - the tests only add new rows and never delete demo data).

2. Run the tests from the command line:

   set CINEMA_DB_NAME=cinema_test
   C:\xampp\php\php.exe tests\run_tests.php

The script refuses to run unless the database is cinema_test, so the demo data stays clean.
Exit code 0 means every check passed.
