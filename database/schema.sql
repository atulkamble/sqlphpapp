-- Run while connected to the university database.
IF OBJECT_ID(N'dbo.StudentRecords', N'U') IS NULL
BEGIN
    CREATE TABLE dbo.StudentRecords (
        student_id INT IDENTITY(1,1) NOT NULL PRIMARY KEY,
        full_name NVARCHAR(100) NOT NULL,
        email NVARCHAR(254) NOT NULL UNIQUE,
        program NVARCHAR(100) NOT NULL
    );
END;
