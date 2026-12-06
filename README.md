# University Student Records on Windows

Run [sqlphpapp](https://github.com/atulkamble/sqlphpapp) against SQL Server Express on a Windows PC or inside an Azure Windows VM. For a VM, connect over RDP and run the entire lab, including the browser test, inside the VM.

## 1. Install the prerequisites

1. Install [SQL Server Express](https://www.microsoft.com/en-us/sql-server/sql-server-downloads). Use the named instance **SQLEXPRESS** and add your Windows account as a SQL Server administrator during setup.
2. Install [SQL Server Management Studio (SSMS)](https://learn.microsoft.com/en-us/ssms/install/install) and [sqlcmd](https://learn.microsoft.com/en-us/sql/tools/sqlcmd/sqlcmd-download-install).
3. Install [Git for Windows](https://git-scm.com/install/windows), the [x64 Visual C++ Redistributable](https://learn.microsoft.com/en-us/cpp/windows/latest-supported-vc-redist), and [Microsoft ODBC Driver 18 for SQL Server (x64)](https://learn.microsoft.com/en-us/sql/connect/odbc/download-odbc-driver-for-sql-server).
4. Download the **PHP 8.5 x64 Non Thread Safe (NTS) ZIP** from [PHP for Windows](https://windows.php.net/download/). Extract it so the executable is **C:\php\php.exe**.
5. Download and extract the Windows ZIP from [Microsoft Drivers for PHP for SQL Server](https://learn.microsoft.com/en-us/sql/connect/php/download-drivers-php-sql-server). Copy **php_pdo_sqlsrv_85_nts_x64.dll** into **C:\php\ext**. DLLs must match the PHP minor version, architecture, and thread-safety mode.

## 2. Configure and verify PHP

Open a new PowerShell window. Use a window with write access to **C:\php**.

```powershell
$phpExe = 'C:\php\php.exe'
$phpIni = 'C:\php\php.ini'

& $phpExe -n -v

if (-not (Test-Path -LiteralPath $phpIni)) {
    Copy-Item 'C:\php\php.ini-development' $phpIni
}

notepad.exe $phpIni
```

Confirm the version output shows **PHP 8.5**, **NTS**, and **x64**. In Notepad, set the following three lines. Update any existing active entries for these settings so each appears once.

```ini
extension_dir = "C:\php\ext"
extension = php_mbstring.dll
extension = php_pdo_sqlsrv_85_nts_x64.dll
```

Save and verify the exact configuration file used by the app.

```powershell
& $phpExe -c $phpIni --ini
& $phpExe -c $phpIni --ri mbstring
& $phpExe -c $phpIni --ri pdo_sqlsrv
```

Both extension commands should display module details. See [Microsoft’s Windows PHP driver instructions](https://learn.microsoft.com/en-us/sql/connect/php/windows-install).

## 3. Clone the app

```powershell
Set-Location $env:USERPROFILE
git clone https://github.com/atulkamble/sqlphpapp.git
Set-Location .\sqlphpapp
```

If the app is already cloned, open that directory. The commands below assume the project root contains **public\index.php** and **database\schema.sql**.

## 4. Create the database and app login

In SSMS, connect to **localhost\SQLEXPRESS** with **Windows Authentication**. For the local instance’s self-signed certificate, select **Trust server certificate** in the connection dialog.

In Object Explorer, open **Server Properties → Security**, select **SQL Server and Windows Authentication mode**, and restart **SQL Server (SQLEXPRESS)** if you changed the setting. Reconnect with Windows Authentication. [Microsoft Learn](https://learn.microsoft.com/en-us/sql/database-engine/configure-windows/change-server-authentication-mode)

Run this in an SSMS query window.

```sql
USE [master];
GO

IF DB_ID(N'university') IS NULL
    CREATE DATABASE [university];
GO
```

Run the repository schema from the project directory in PowerShell. It creates **dbo.StudentRecords** if it is missing.

```powershell
sqlcmd -S 'localhost\SQLEXPRESS' -d 'university' -E -C -b -i '.\database\schema.sql'
if ($LASTEXITCODE -ne 0) { throw 'Schema setup failed.' }
```

Run the following in SSMS as the administrator. Replace **REPLACE_WITH_A_STRONG_PASSWORD** with a unique strong password before executing. If **app_user** already exists, this script keeps its current password.

```sql
USE [master];
GO

IF SUSER_ID(N'app_user') IS NULL
    CREATE LOGIN [app_user]
        WITH PASSWORD = 'REPLACE_WITH_A_STRONG_PASSWORD', CHECK_POLICY = ON;
GO

USE [university];
GO

IF DATABASE_PRINCIPAL_ID(N'app_user') IS NULL
    CREATE USER [app_user] FOR LOGIN [app_user];
GO

GRANT SELECT, INSERT, UPDATE, DELETE ON OBJECT::dbo.StudentRecords TO [app_user];
GO
```

## 5. Verify the app login and table

Run in PowerShell. Enter the SQL login password when prompted.

```powershell
sqlcmd -S 'localhost\SQLEXPRESS' -d 'university' -U 'app_user' -C -b -Q 'SELECT TOP (10) student_id, full_name, email, program FROM dbo.StudentRecords ORDER BY student_id DESC;'
```

An empty result is expected on a fresh database. The query checks the SQL login and read access. **-E** selects Windows Authentication. **-U** selects the SQL login. **-C** trusts the local certificate. [sqlcmd reference](https://learn.microsoft.com/en-us/sql/tools/sqlcmd/sqlcmd-utility)

## 6. Enable local certificate trust in the app

The repository requires **DB_USER** and **DB_PASSWORD** and sets **TrustServerCertificate=false** in **public\index.php**. If your local SQL Server presents a self-signed certificate, make the following two edits in your local copy. If the SQL Server certificate is already trusted and matches the server name, skip these edits.

```powershell
notepad.exe .\public\index.php
```

Immediately before **$pdo = new PDO(**, add:

```php
$trustServerCertificate =
    $server === 'localhost\SQLEXPRESS' && getenv('DB_TRUST_SERVER_CERTIFICATE') === '1'
        ? 'true'
        : 'false';
```

In the DSN on the next line, replace **TrustServerCertificate=false** with **TrustServerCertificate=$trustServerCertificate**. Leave **Encrypt=true** in place. This opt-in applies only to **localhost\SQLEXPRESS**.

## 7. Start and test the app

Run in the same PowerShell window from the project root. Set **DB_TRUST_SERVER_CERTIFICATE** only if you made the local certificate edit in step 6.

```powershell
$env:DB_SERVER = 'localhost\SQLEXPRESS'
$env:DB_NAME = 'university'
$env:DB_USER = 'app_user'
$env:DB_TRUST_SERVER_CERTIFICATE = '1'

$dbPassword = Read-Host 'SQL Server app_user password' -AsSecureString
$env:DB_PASSWORD = [System.Net.NetworkCredential]::new('', $dbPassword).Password
Remove-Variable dbPassword

& $phpExe -c $phpIni -S 127.0.0.1:8000 -t public
```

Open [http://127.0.0.1:8000/](http://127.0.0.1:8000/). Add a test record, refresh the list, then edit and delete the record to verify all four database permissions. Press **Ctrl+C** to stop PHP, then clear the SQL password from the current PowerShell session.

```powershell
Remove-Item Env:DB_PASSWORD
```

## Troubleshooting

| Symptom | Check |
| --- | --- |
| PDO reports **could not find driver** | Run **& $phpExe -c $phpIni --ri pdo_sqlsrv**. Verify the DLL filename, PHP build, ODBC 18, and Visual C++ runtime. |
| **mbstring** fails to load | Run **& $phpExe -n -d 'extension_dir=C:\php\ext' -d 'extension=php_mbstring.dll' --ri mbstring**. If this succeeds, check the INI file from step 2. |
| SQL Server instance connection fails | Run **Get-Service -Name 'MSSQL$SQLEXPRESS'**. Confirm PHP and SQL Server run on the same Windows machine and the instance is named **SQLEXPRESS**. |
| Login failed for **app_user** | Repeat step 5. Check mixed mode, the SQL login password, and the database user mapping. |
| Certificate chain error | Check the exact **DB_SERVER** value and the certificate configuration in step 6. |
| HTTP 404 or wrong homepage | Run **Test-Path .\public\index.php** from the project root. Start PHP with **-t public**. |

### Windows Authentication connection test

A standalone PDO script can connect as the current Windows account by passing **null** for both credentials. The app’s credential check requires a SQL login, so use this example only in a separate PHP test script.

```php
<?php
$pdo = new PDO(
    'sqlsrv:Server=localhost\SQLEXPRESS;Database=university;Encrypt=true;TrustServerCertificate=true',
    null,
    null,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
echo $pdo->query('SELECT DB_NAME()')->fetchColumn(), PHP_EOL;
```

[Microsoft Learn on Windows Authentication from PHP](https://learn.microsoft.com/en-us/sql/connect/php/sql-windows-authentication)

Commands were checked against the PHP and Microsoft documentation and the repository source. The Windows installation and end-to-end database run were not executed in this workspace.

