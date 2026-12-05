# University Student Records

A plain PHP CRUD lab for Azure SQL Database. Add, view, edit and delete student records with a full name, unique email and program.

## 1. Prepare Azure SQL

1. Connect to the **university** database on `mysqldatabase66868.database.windows.net` from SSMS, VS Code with the MSSQL extension, or the Azure portal query editor.
2. Run [database/schema.sql](database/schema.sql) in **university**. It creates `dbo.StudentRecords` if the table is absent.
3. Give the app's database user `SELECT`, `INSERT`, `UPDATE`, and `DELETE` on `dbo.StudentRecords`. For public endpoint access, allow the PHP host's outbound IP in the Azure SQL firewall. For private endpoint access, use a host with private network and DNS connectivity.

## 2. Run locally

Install PHP 8.2+, `mbstring`, Microsoft ODBC Driver 18 for SQL Server, and a matching version of [Microsoft's PDO_SQLSRV PHP extension](https://learn.microsoft.com/en-us/sql/connect/php/installation-tutorial-linux-mac).

```bash
git clone https://github.com/atulkamble/sqlphpapp.git
cd sqlphpapp
php -m | grep -E 'pdo_sqlsrv|mbstring'
export DB_USER='your_database_user'
read -rsp 'Azure SQL password: ' DB_PASSWORD
printf '\n'
export DB_PASSWORD
php -S 127.0.0.1:8000 -t public
```

Open [http://127.0.0.1:8000](http://127.0.0.1:8000). The connection uses TLS with certificate validation. Override `DB_SERVER` and `DB_NAME` for a different server or database.

## 3. Try the lab

1. Add a test student with the email `student@example.com`.
2. Edit the program and refresh the page to confirm the change persisted.
3. Try adding a second student with the same email. Confirm that the app reports the duplicate.
4. Delete the test record and confirm it disappears from the list.

The app is intended for a localhost lab. For shared hosting, configure authentication and HTTPS at the hosting layer before giving users access. Set the web root to `public/` and inject credentials through the hosting platform's secret settings.
