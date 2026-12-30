<?php
// =====================================================================
// 「冰箱救星」MySQL 資料庫連線檔 (db.php)
// 適用環境：XAMPP / Laragon 本機伺服器
// =====================================================================

$host = 'localhost';
$dbname = 'fridge_saver'; // 對應 fridge_saver_db.sql 建立的資料庫名稱
$username = 'root';       // XAMPP 預設帳號
$password = '';           // XAMPP 預設密碼為空

try {
    // 使用 PDO 建立連線並強制使用 utf8mb4 編碼支援繁體中文
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    // 友善的錯誤提示，方便除錯
    die("資料庫連線失敗，請確認 XAMPP 的 MySQL 已啟動，且已匯入 fridge_saver_db.sql。錯誤訊息：" . $e->getMessage());
}
?>