<?php
/**
 * PHPUnit 测试引导文件
 * 
 * 职责：
 * 1. 注册 Composer 自动加载
 * 2. 初始化测试数据库连接
 * 3. 创建测试所需的数据表
 * 4. 定义测试环境下的辅助函数
 */

require_once __DIR__ . '/../vendor/autoload.php';

// 确保错误显示便于调试
ini_set('display_errors', '1');
error_reporting(E_ALL);

// 定义测试环境下的配置常量（与 config.php 保持一致，但从环境变量读取）
if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') ?: 'forum_test');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') ?: 'root');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('DB_PASS') ?: 'root_password_secure');
}
if (!defined('ADMIN_USER')) {
    define('ADMIN_USER', getenv('ADMIN_USER') ?: 'admin');
}
if (!defined('ADMIN_PASS')) {
    define('ADMIN_PASS', getenv('ADMIN_PASS') ?: '123456');
}

/**
 * 获取测试数据库连接
 * 使用环境变量配置，可通过 phpunit.xml 或 CI 环境覆盖
 */
function get_test_db_connection() {
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: 'root_password_secure';
    $name = getenv('DB_NAME') ?: 'forum_test';

    $conn = new mysqli($host, $user, $pass);

    if ($conn->connect_error) {
        throw new RuntimeException("Test database connection failed: " . $conn->connect_error);
    }

    $conn->set_charset("utf8mb4");

    // 创建测试数据库（如果不存在）
    $conn->query("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $conn->select_db($name);

    return $conn;
}

/**
 * 初始化测试数据库表结构
 */
function init_test_database() {
    $conn = get_test_db_connection();

    $sqlFile = __DIR__ . '/../database.sql';
    $sql = file_get_contents($sqlFile);

    // 移除 CREATE DATABASE 和 USE 语句，因为我们已经选好了数据库
    $sql = preg_replace('/CREATE DATABASE.*?;/s', '', $sql);
    $sql = preg_replace('/USE.*?;/s', '', $sql);

    // 执行多条 SQL 语句
    $statements = explode(';', $sql);
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if (!empty($statement)) {
            $conn->query($statement);
        }
    }

    return $conn;
}

/**
 * 清空指定表的数据
 */
function truncate_table($conn, $table) {
    $conn->query("TRUNCATE TABLE `{$table}`");
}
