<?php

namespace Tests;

/**
 * 集成测试基类
 * 
 * 提供完整的 HTTP 集成测试环境：
 * - 启动 PHP 内置 Web 服务器
 * - 提供 HTTP 客户端
 * - 数据库准备与清理
 * - 会话管理（登录/登出）
 */
abstract class IntegrationTestCase extends TestCase
{
    /** @var PhpServer PHP 内置服务器 */
    protected static $server;

    /** @var HttpClient HTTP 客户端 */
    protected $http;

    /**
     * 所有测试开始前启动服务器（一次性）
     */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        // 初始化测试数据库表结构
        \init_test_database();

        // 启动 PHP 内置服务器
        $docRoot = dirname(__DIR__) . '/api';
        self::$server = new PhpServer($docRoot, '127.0.0.1', 8088);
        self::$server->start();
    }

    /**
     * 所有测试结束后停止服务器
     */
    public static function tearDownAfterClass(): void
    {
        if (self::$server) {
            self::$server->stop();
            self::$server = null;
        }

        parent::tearDownAfterClass();
    }

    /**
     * 每个测试方法前调用
     */
    protected function setUp(): void
    {
        parent::setUp();

        // 创建 HTTP 客户端
        $this->http = new HttpClient(self::$server->getBaseUrl());

        // 设置默认请求头（模拟前端请求）
        $this->http->setDefaultHeader('Origin', 'http://localhost:3000');
        $this->http->setDefaultHeader('Accept', 'application/json');
    }

    /**
     * 模拟管理员登录
     * 
     * 通过设置 Session Cookie 来模拟已登录状态。
     * 这是 mock 会话鉴权的核心方法。
     */
    protected function loginAsAdmin(): void
    {
        // 先调用登录接口建立会话
        $response = $this->http->postJson('login.php', [
            'username' => ADMIN_USER,
            'password' => ADMIN_PASS,
        ]);

        if (!$response->isSuccessful()) {
            throw new \RuntimeException('Admin login failed: ' . $response->getBody());
        }
    }

    /**
     * 登出（重置会话）
     */
    protected function logout(): void
    {
        $this->http->resetSession();
    }

    /**
     * 调用 API 的快捷方法
     */
    protected function apiGet(string $path, array $params = []): HttpResponse
    {
        return $this->http->get($path, $params);
    }

    protected function apiPost(string $path, array $data = []): HttpResponse
    {
        return $this->http->postJson($path, $data);
    }

    protected function apiPut(string $path, array $data = []): HttpResponse
    {
        return $this->http->putJson($path, $data);
    }

    protected function apiDelete(string $path, array $params = []): HttpResponse
    {
        return $this->http->delete($path, $params);
    }
}
