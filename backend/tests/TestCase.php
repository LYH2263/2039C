<?php

namespace Tests;

use PHPUnit\Framework\TestCase as BaseTestCase;

/**
 * 测试基类
 * 
 * 提供通用的测试基础设施：
 * - 数据库连接管理
 * - 测试数据准备与清理
 * - 数据库事务回滚（测试隔离）
 */
abstract class TestCase extends BaseTestCase
{
    /** @var \mysqli */
    protected $conn;

    /**
     * 每个测试方法执行前调用
     */
    protected function setUp(): void
    {
        parent::setUp();

        // 初始化测试数据库连接
        $this->conn = \get_test_db_connection();

        // 清空所有表，保证测试隔离
        $this->truncateAllTables();
    }

    /**
     * 每个测试方法执行后调用
     */
    protected function tearDown(): void
    {
        // 关闭数据库连接
        if ($this->conn) {
            $this->conn->close();
        }

        parent::tearDown();
    }

    /**
     * 清空所有业务表
     */
    protected function truncateAllTables(): void
    {
        // 先禁用外键约束以允许截断
        $this->conn->query('SET FOREIGN_KEY_CHECKS = 0');
        $this->conn->query('TRUNCATE TABLE comments');
        $this->conn->query('TRUNCATE TABLE posts');
        $this->conn->query('SET FOREIGN_KEY_CHECKS = 1');
    }

    /**
     * 创建测试帖子
     *
     * @param string $title
     * @param string $content
     * @param string $author
     * @return int 帖子 ID
     */
    protected function createPost(string $title = 'Test Post', string $content = 'Test content', string $author = 'Tester'): int
    {
        $stmt = $this->conn->prepare('INSERT INTO posts (title, content, author_name) VALUES (?, ?, ?)');
        $stmt->bind_param('sss', $title, $content, $author);
        $stmt->execute();
        return $this->conn->insert_id;
    }

    /**
     * 创建测试评论
     *
     * @param int $postId
     * @param string $author
     * @param string $content
     * @return int 评论 ID
     */
    protected function createComment(int $postId, string $author = 'Commenter', string $content = 'Test comment'): int
    {
        $stmt = $this->conn->prepare('INSERT INTO comments (post_id, author_name, content) VALUES (?, ?, ?)');
        $stmt->bind_param('iss', $postId, $author, $content);
        $stmt->execute();
        return $this->conn->insert_id;
    }

    /**
     * 获取帖子数量
     */
    protected function getPostCount(): int
    {
        $result = $this->conn->query('SELECT COUNT(*) as count FROM posts');
        return (int)$result->fetch_assoc()['count'];
    }

    /**
     * 获取评论数量
     */
    protected function getCommentCount(): int
    {
        $result = $this->conn->query('SELECT COUNT(*) as count FROM comments');
        return (int)$result->fetch_assoc()['count'];
    }

    /**
     * 获取指定帖子的评论数量
     */
    protected function getCommentCountForPost(int $postId): int
    {
        $stmt = $this->conn->prepare('SELECT COUNT(*) as count FROM comments WHERE post_id = ?');
        $stmt->bind_param('i', $postId);
        $stmt->execute();
        return (int)$stmt->get_result()->fetch_assoc()['count'];
    }
}
