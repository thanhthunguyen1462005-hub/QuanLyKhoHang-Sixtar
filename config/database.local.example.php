<?php
/**
 * File mẫu cấu hình kết nối DB dùng chung (vd: Aiven for MySQL / Cloud MySQL / XAMPP LAN).
 *
 * Hướng dẫn sử dụng:
 *   1. Sao chép file này thành: config/database.local.php (đã được .gitignore, không đẩy lên GitHub)
 *   2. Nếu dùng Aiven: tải file CA Certificate (ca.pem) về lưu tại config/ca.pem
 *   3. Điền đúng Host, Port, User, Password từ Aiven Console -> Overview -> Connection information
 *   4. Import database/schema.sql lên Aiven 1 lần (tự tạo database quanlykhohang_db)
 */

return [
    'host'            => 'mysql-xxxx.aivencloud.com',
    'port'            => 12345,
    'dbname'          => 'quanlykhohang_db',
    'user'            => 'avnadmin',
    'pass'            => 'YOUR_AIVEN_PASSWORD',
    'charset'         => 'utf8mb4',
    // Đường dẫn tương đối trong thư mục config/ (hoặc đường dẫn tuyệt đối tới file ca.pem)
    // Để chuỗi rỗng '' nếu kết nối XAMPP local không dùng SSL
    'ssl_ca'          => 'ca.pem',
    'ssl_verify'      => true,
    'connect_timeout' => 5,
];
