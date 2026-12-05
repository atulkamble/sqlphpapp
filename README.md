# University Student Records

A plain PHP CRUD lab for Azure SQL Database. Add, view, edit and delete student records with a full name, unique email and program.

# install softwares 

```
brew install php@8.5 unixodbc autoconf automake libtool m4 make pkg-config
export PATH="$(brew --prefix php@8.5)/bin:$PATH"

brew tap microsoft/mssql-release https://github.com/Microsoft/homebrew-mssql-release
brew trust microsoft/mssql-release
HOMEBREW_ACCEPT_EULA=Y brew install msodbcsql18

curl -fL https://github.com/php/pie/releases/latest/download/pie.phar -o /tmp/pie.phar
export CPPFLAGS="-I$(brew --prefix unixodbc)/include"
export LDFLAGS="-L$(brew --prefix unixodbc)/lib"
php /tmp/pie.phar install microsoft/pdo_sqlsrv
```
# old command 

```
php -m | grep -E '^(pdo_sqlsrv|mbstring)$'

export DB_USER='sqladmin'
export DB_SERVER='tcp:mysqldatabase66868.database.windows.net,1433'
export DB_NAME='university'

read -rsp 'Azure SQL password: ' DB_PASSWORD
printf '\n'
export DB_PASSWORD

php -S 127.0.0.1:8000 -t public

```

# new command
```
php -m | grep -E '^(pdo_sqlsrv|mbstring)$'

php <<'PHP'
<?php
$server = getenv('DB_SERVER') ?: 'tcp:mysqldatabase66868.database.windows.net,1433';
$database = getenv('DB_NAME') ?: 'university';

try {
    $pdo = new PDO(
        "sqlsrv:Server=$server;Database=$database;Encrypt=true;TrustServerCertificate=false;LoginTimeout=15",
        getenv('DB_USER'),
        getenv('DB_PASSWORD'),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    echo "Connected to $database\n";
    $pdo->query('SELECT TOP (1) student_id FROM dbo.StudentRecords')->fetch();
    echo "dbo.StudentRecords is readable\n";
} catch (PDOException $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
PHP
```
# restart app 
```
php --ri pdo_sqlsrv
php -m | grep -E '^(pdo_sqlsrv|mbstring)$'
php -S 127.0.0.1:8000 -t public
```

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

## Run locally on Windows (PowerShell)

Complete [Prepare Azure SQL](#1-prepare-azure-sql) first.

### Install PHP and the SQL Server driver

1. Install [Git for Windows](https://git-scm.com/install/windows) and the [Microsoft Visual C++ Redistributable](https://learn.microsoft.com/en-us/cpp/windows/latest-supported-vc-redist).
2. Download the [PHP 8.5 x64 Non Thread Safe ZIP](https://windows.php.net/download/) and extract it to `C:\php`.
3. Install [Microsoft ODBC Driver 18 for SQL Server](https://learn.microsoft.com/en-us/sql/connect/odbc/download-odbc-driver-for-sql-server) for Windows.
4. Download the Windows ZIP from [Microsoft Drivers for PHP for SQL Server](https://learn.microsoft.com/en-us/sql/connect/php/download-drivers-php-sql-server). Copy `php_pdo_sqlsrv_85_nts_x64.dll` into `C:\php\ext`. For a different PHP build, match the DLL to the PHP minor version, architecture, and thread-safety mode.

In PowerShell, add PHP to the current session's `PATH` and create `php.ini` if needed.

```powershell
$env:Path = "C:\php;$env:Path"
if (-not (Test-Path 'C:\php\php.ini')) {
    Copy-Item 'C:\php\php.ini-development' 'C:\php\php.ini'
}
php --ini
```

Set these lines in the loaded `php.ini`. Uncomment or replace existing entries to avoid duplicates.

```ini
extension_dir = "C:\php\ext"
extension=mbstring
extension=php_pdo_sqlsrv_85_nts_x64.dll
```

### Start the app

Run these commands in the same PowerShell window. If you already cloned the repository, open that folder and start at the module check.

```powershell
git clone https://github.com/atulkamble/sqlphpapp.git
Set-Location sqlphpapp

php -m | Select-String '^(mbstring|pdo_sqlsrv)

1. Add a test student with the email `student@example.com`.
2. Edit the program and refresh the page to confirm the change persisted.
3. Try adding a second student with the same email. Confirm that the app reports the duplicate.
4. Delete the test record and confirm it disappears from the list.

The app is intended for a localhost lab. For shared hosting, configure authentication and HTTPS at the hosting layer before giving users access. Set the web root to `public/` and inject credentials through the hosting platform's secret settings.


$env:DB_USER = 'your_database_user'
$env:DB_SERVER = 'tcp:mysqldatabase66868.database.windows.net,1433'
$env:DB_NAME = 'university'
$dbPassword = Read-Host 'Azure SQL password' -AsSecureString
$env:DB_PASSWORD = [System.Net.NetworkCredential]::new('', $dbPassword).Password
Remove-Variable dbPassword

php -S 127.0.0.1:8000 -t public
```

The module check should show `mbstring` and `pdo_sqlsrv`. Open [http://127.0.0.1:8000](http://127.0.0.1:8000). Press **Ctrl+C** to stop the server. Run `Remove-Item Env:DB_PASSWORD` to clear the password from the current PowerShell session.

If you see `could not find driver`, check `php --ini` and confirm the DLL matches `php -v` and the thread-safety mode shown in `php -i`. See [Microsoft's Windows driver setup](https://learn.microsoft.com/en-us/sql/connect/php/windows-install).

## 3. Try the lab

1. Add a test student with the email `student@example.com`.
2. Edit the program and refresh the page to confirm the change persisted.
3. Try adding a second student with the same email. Confirm that the app reports the duplicate.
4. Delete the test record and confirm it disappears from the list.

The app is intended for a localhost lab. For shared hosting, configure authentication and HTTPS at the hosting layer before giving users access. Set the web root to `public/` and inject credentials through the hosting platform's secret settings.
