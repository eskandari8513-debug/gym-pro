<?php
/**
 * Gym Pro test-account seeder. Run only after migration_v1.sql.
 * CLI: php seed_test_accounts.php
 * Demo password for all test accounts: Gym@12345
 * Change all demo credentials before production.
 */
declare(strict_types=1);

$host = '127.0.0.1';
$db = 'gymmanagement';
$dbUser = 'root';
$dbPass = ''; // Set this to your local XAMPP MySQL password if needed.

$pdo = new PDO(
    "mysql:host={$host};dbname={$db};charset=utf8mb4",
    $dbUser,
    $dbPass,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
);

$plainPassword = 'Gym@12345';
$hash = password_hash($plainPassword, PASSWORD_DEFAULT);

function upsertUser(PDO $pdo, string $username, string $name, string $mobile,
                    string $role, string $hash): int {
    $q = $pdo->prepare("SELECT User_ID FROM users WHERE Username = ? LIMIT 1");
    $q->execute([$username]);
    $row = $q->fetch();

    if ($row) {
        $id = (int)$row['User_ID'];
        $q = $pdo->prepare(
            "UPDATE users SET FullName=?, MobileNumber=?, Password=?, Role=?,
             IsActive=1, MustChangePassword=1 WHERE User_ID=?"
        );
        $q->execute([$name, $mobile, $hash, $role, $id]);
        return $id;
    }

    $q = $pdo->prepare(
        "INSERT INTO users
         (FullName, Username, MobileNumber, Password, Role, IsActive, MustChangePassword)
         VALUES (?, ?, ?, ?, ?, 1, 1)"
    );
    $q->execute([$name, $username, $mobile, $hash, $role]);
    return (int)$pdo->lastInsertId();
}

$pdo->beginTransaction();

try {
    // Existing admin login is retained, but its password becomes a secure hash.
    upsertUser($pdo, 'admin', 'مدیر سیستم', '09990000001', 'admin', $hash);

    // Preserve the legacy employee account (if present) by giving it the
    // deterministic username used below. This avoids leaving the old
    // plaintext-password employee account active beside the new test account.
    $legacy = $pdo->query(
        "SELECT User_ID FROM users WHERE Username='employee' LIMIT 1"
    )->fetch();
    $target = $pdo->query(
        "SELECT User_ID FROM users WHERE Username='employee_1' LIMIT 1"
    )->fetch();
    if ($legacy && !$target) {
        $q = $pdo->prepare("UPDATE users SET Username='employee_1' WHERE User_ID=?");
        $q->execute([(int)$legacy['User_ID']]);
    }

    $employee = $pdo->query(
        "SELECT Employee_ID, FirstName FROM employees ORDER BY Employee_ID"
    )->fetchAll();

    foreach ($employee as $row) {
        $id = (int)$row['Employee_ID'];
        $mobile = sprintf('0999%07d', 1000000 + $id);
        $userId = upsertUser(
            $pdo, 'employee_' . $id, $row['FirstName'] ?: 'کارمند آزمایشی',
            $mobile, 'employee', $hash
        );
        $q = $pdo->prepare("UPDATE employees SET User_ID=?, PhoneNumber=? WHERE Employee_ID=?");
        $q->execute([$userId, $mobile, $id]);
    }

    $trainers = $pdo->query(
        "SELECT Trainer_ID, TrainerName FROM trainers ORDER BY Trainer_ID"
    )->fetchAll();

    foreach ($trainers as $row) {
        $id = (int)$row['Trainer_ID'];
        $mobile = sprintf('0999%07d', 2000000 + $id);
        $userId = upsertUser(
            $pdo, 'trainer_' . $id, $row['TrainerName'] ?: 'مربی آزمایشی',
            $mobile, 'trainer', $hash
        );
        $q = $pdo->prepare("UPDATE trainers SET User_ID=?, PhoneNumber=? WHERE Trainer_ID=?");
        $q->execute([$userId, $mobile, $id]);
    }

    $members = $pdo->query(
        "SELECT Member_ID, FirstName FROM members ORDER BY Member_ID"
    )->fetchAll();

    foreach ($members as $row) {
        $id = (int)$row['Member_ID'];
        $mobile = sprintf('0999%07d', 3000000 + $id);
        $userId = upsertUser(
            $pdo, 'member_' . $id, $row['FirstName'],
            $mobile, 'member', $hash
        );
        $q = $pdo->prepare("UPDATE members SET User_ID=?, PhoneNumber=? WHERE Member_ID=?");
        $q->execute([$userId, $mobile, $id]);
    }

    $pdo->commit();

    echo "Test accounts created/updated successfully.\n";
    echo "Shared demo password: {$plainPassword}\n";
    echo "Admin: 09990000001\n";
    $rows = $pdo->query(
        "SELECT FullName, MobileNumber, Role FROM users
         ORDER BY FIELD(Role,'admin','employee','trainer','member'), User_ID"
    )->fetchAll();
    foreach ($rows as $row) {
        echo $row['Role'] . " | " . $row['FullName'] . " | " . $row['MobileNumber'] . "\n";
    }
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    exit("Seeder failed; transaction rolled back: " . $e->getMessage() . "\n");
}
