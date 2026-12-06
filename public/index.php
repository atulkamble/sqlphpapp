<?php
declare(strict_types=1);

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);

header('Cache-Control: no-store');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function escape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function studentId(int $source): ?int
{
    return filter_input($source, 'id', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 2147483647],
    ]) ?: null;
}

function field(string $name): string
{
    $value = filter_input(INPUT_POST, $name);
    return is_string($value) ? trim($value) : '';
}

$error = '';
$notice = $_SESSION['notice'] ?? '';
unset($_SESSION['notice']);

$students = [];
$form = ['full_name' => '', 'email' => '', 'program' => ''];
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$id = studentId($isPost ? INPUT_POST : INPUT_GET);
$ready = false;

if ($isPost && !hash_equals($_SESSION['csrf'], field('csrf'))) {
    http_response_code(403);
    exit('Form expired. Reload the page and try again.');
}

try {
    $dsn = 'sqlsrv:Server=winserver\SQLEXPRESS;Database=university;'
        . 'Encrypt=yes;TrustServerCertificate=yes;LoginTimeout=15';

    $pdo = new PDO($dsn, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    if ($isPost) {
        $action = field('action');

        if (($action === 'delete' || $action === 'update') && $id === null) {
            throw new InvalidArgumentException('Select a valid student record.');
        }

        if ($action === 'delete') {
            $stmt = $pdo->prepare('DELETE FROM dbo.StudentRecords WHERE student_id = ?');
            $stmt->execute([$id]);
            $_SESSION['notice'] = $stmt->rowCount()
                ? 'Student deleted.'
                : 'Student record was already removed.';
        } elseif ($action === 'create' || $action === 'update') {
            $form = [
                'full_name' => field('full_name'),
                'email' => field('email'),
                'program' => field('program'),
            ];

            if (
                $form['full_name'] === ''
                || strlen(mb_convert_encoding($form['full_name'], 'UTF-16LE', 'UTF-8')) > 200
                || $form['program'] === ''
                || strlen(mb_convert_encoding($form['program'], 'UTF-16LE', 'UTF-8')) > 200
                || strlen($form['email']) > 254
                || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)
            ) {
                throw new InvalidArgumentException(
                    'Enter a name and program up to 100 characters each, and a valid email.'
                );
            }

            $values = array_values($form);

            if ($action === 'update') {
                $stmt = $pdo->prepare(
                    'UPDATE dbo.StudentRecords
                     SET full_name = ?, email = ?, program = ?
                     WHERE student_id = ?'
                );
                $stmt->execute([...$values, $id]);
                $_SESSION['notice'] = $stmt->rowCount()
                    ? 'Student updated.'
                    : 'Student record was already removed.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO dbo.StudentRecords (full_name, email, program)
                     VALUES (?, ?, ?)'
                );
                $stmt->execute($values);
                $_SESSION['notice'] = 'Student added.';
            }
        } else {
            throw new InvalidArgumentException('Select a valid action.');
        }

        header('Location: ./index.php', true, 303);
        exit;
    }

    if ($id !== null) {
        $stmt = $pdo->prepare(
            'SELECT full_name, email, program
             FROM dbo.StudentRecords
             WHERE student_id = ?'
        );
        $stmt->execute([$id]);
        $record = $stmt->fetch();

        if ($record) {
            $form = $record;
        } else {
            http_response_code(404);
            $id = null;
            $error = 'Student record was not found.';
        }
    }
} catch (InvalidArgumentException $exception) {
    http_response_code(422);
    $error = $exception->getMessage();
} catch (PDOException $exception) {
    if (in_array((int) ($exception->errorInfo[1] ?? 0), [2601, 2627], true)) {
        http_response_code(409);
        $error = 'That email is already assigned to a student.';
    } else {
        http_response_code(503);
        error_log('Student database operation failed. SQLSTATE ' . $exception->getCode());
        $error = 'Database unavailable. Check the PowerShell window for the SQL error code.';
    }
}

if (isset($pdo) && http_response_code() !== 503) {
    try {
        $students = $pdo->query(
            'SELECT student_id, full_name, email, program
             FROM dbo.StudentRecords
             ORDER BY student_id DESC'
        )->fetchAll();
        $ready = true;
    } catch (PDOException $exception) {
        http_response_code(503);
        error_log('Student list unavailable. SQLSTATE ' . $exception->getCode());
        $error = 'Student records are unavailable. Check the table and database permissions.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>University Student Records</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<main>
    <header><h1>University Student Records</h1></header>

    <?php if ($error !== ''): ?>
        <p class="error" role="alert"><?= escape($error) ?></p>
    <?php endif; ?>

    <?php if ($notice !== ''): ?>
        <p class="notice" role="status"><?= escape($notice) ?></p>
    <?php endif; ?>

    <?php if ($ready): ?>
        <section>
            <h2><?= $id === null ? 'Add student' : 'Edit student' ?></h2>
            <form method="post" class="student-form">
                <input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>">
                <input type="hidden" name="id" value="<?= $id ?>">

                <label>
                    Full name
                    <input name="full_name" required maxlength="100"
                           value="<?= escape($form['full_name']) ?>">
                </label>
                <label>
                    Email
                    <input type="email" name="email" required maxlength="254"
                           value="<?= escape($form['email']) ?>">
                </label>
                <label>
                    Program
                    <input name="program" required maxlength="100"
                           value="<?= escape($form['program']) ?>">
                </label>

                <div class="actions">
                    <button name="action" value="<?= $id === null ? 'create' : 'update' ?>">
                        <?= $id === null ? 'Add student' : 'Save changes' ?>
                    </button>
                    <?php if ($id !== null): ?>
                        <a href="./index.php">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section>
            <h2>Students (<?= count($students) ?>)</h2>

            <?php if ($students === []): ?>
                <p>No students yet.</p>
            <?php else: ?>
                <div class="table-scroll">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Full name</th>
                                <th scope="col">Email</th>
                                <th scope="col">Program</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?= (int) $student['student_id'] ?></td>
                                <td><?= escape($student['full_name']) ?></td>
                                <td><?= escape($student['email']) ?></td>
                                <td><?= escape($student['program']) ?></td>
                                <td class="actions">
                                    <a href="?id=<?= (int) $student['student_id'] ?>">Edit</a>
                                    <form method="post"
                                          onsubmit="return confirm('Delete this student record?')">
                                        <input type="hidden" name="csrf"
                                               value="<?= escape($_SESSION['csrf']) ?>">
                                        <input type="hidden" name="id"
                                               value="<?= (int) $student['student_id'] ?>">
                                        <button class="delete" name="action" value="delete">
                                            Delete
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
