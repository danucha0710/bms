<?php
/**
 * คัดลอกไฟล์นี้เป็น config/env.php บนเครื่องโฮสต์จริง (production)
 * แล้วกรอกข้อมูลเชื่อมต่อฐานข้อมูลจริง (ไฟล์ config/env.php จะไม่ถูกอัพขึ้น Git)
 */
return [
    'host' => 'localhost',
    'port' => 3306,
    'user' => 'your_db_username',
    'pass' => 'your_db_password',
    'name' => 'your_db_name',
];
