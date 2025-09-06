<?php
// สคริปต์สำหรับสร้างรหัสผ่านที่เข้ารหัสแล้ว
echo "Password hash for 'admin123': " . password_hash('admin123', PASSWORD_DEFAULT) . "\n";
echo "\nSQL Command to update password:\n";
echo "UPDATE users SET password = '" . password_hash('admin123', PASSWORD_DEFAULT) . "' WHERE username = 'admin';\n";
?>