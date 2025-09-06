<?php
// ไฟล์ทดสอบการล็อกอิน
require_once 'config.php';

echo "<h2>ทดสอบระบบล็อกอิน</h2>";

// ทดสอบการเข้ารหัสรหัสผ่าน
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);
echo "<p><strong>รหัสผ่านเดิม:</strong> $password</p>";
echo "<p><strong>รหัสผ่านที่เข้ารหัส:</strong> $hash</p>";

// ทดสอบการตรวจสอบรหัสผ่าน
$test_hashes = [
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // รหัสเดิมในฐานข้อมูล
    '$2y$10$7O.ztMZQtJ5YlBcxqp8hO.L5LE/Ej9S8W8jNVU5QGOxUOqLz6', // รหัสใหม่
    $hash // รหัสที่สร้างใหม่
];

echo "<h3>ผลการทดสอบ:</h3>";
foreach ($test_hashes as $i => $test_hash) {
    $result = password_verify($password, $test_hash) ? 'ถูกต้อง ✅' : 'ไม่ถูกต้อง ❌';
    echo "<p>Hash #" . ($i + 1) . ": $result</p>";
}

// ตรวจสอบข้อมูลในฐานข้อมูล
try {
    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT username, password FROM users WHERE username = 'admin'");
    $stmt->execute();
    $user = $stmt->fetch();
    
    if ($user) {
        echo "<h3>ข้อมูลในฐานข้อมูล:</h3>";
        echo "<p><strong>Username:</strong> " . htmlspecialchars($user['username']) . "</p>";
        echo "<p><strong>Password Hash:</strong> " . htmlspecialchars($user['password']) . "</p>";
        
        $db_verify = password_verify($password, $user['password']) ? 'ถูกต้อง ✅' : 'ไม่ถูกต้อง ❌';
        echo "<p><strong>การตรวจสอบกับฐานข้อมูล:</strong> $db_verify</p>";
    } else {
        echo "<p style='color: red;'>ไม่พบผู้ใช้ admin ในฐานข้อมูล</p>";
    }
} catch (PDOException $e) {
    echo "<p style='color: red;'>เกิดข้อผิดพลาด: " . htmlspecialchars($e->getMessage()) . "</p>";
}

echo "<hr>";
echo "<h3>วิธีแก้ไข:</h3>";
echo "<ol>";
echo "<li>ตรวจสอบว่าได้นำเข้าฐานข้อมูลจากไฟล์ database.sql แล้ว</li>";
echo "<li>หากยังไม่ได้ ให้รันคำสั่ง SQL ต่อไปนี้:</li>";
echo "</ol>";
echo "<pre style='background: #f8f9fa; padding: 10px; border-radius: 5px;'>";
echo "UPDATE users SET password = '$hash' WHERE username = 'admin';";
echo "</pre>";
echo "<p><a href='login.php' class='btn btn-primary'>ทดสอบล็อกอิน</a></p>";
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h2, h3 { color: #333; }
p { margin: 5px 0; }
.btn { display: inline-block; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
.btn:hover { background: #0056b3; }
</style>