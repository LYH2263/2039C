<?php

namespace Tests\Integration;

use Tests\IntegrationTestCase;

/**
 * 登录接口集成测试
 * 
 * 测试 api/login.php 的登录和状态检查功能。
 * 
 * 覆盖场景：
 * - 登录成功
 * - 登录失败（错误密码）
 * - 检查登录状态（已登录/未登录）
 */
class LoginTest extends IntegrationTestCase
{
    /**
     * 测试登录成功
     */
    public function testLoginSuccess(): void
    {
        $response = $this->apiPost('login.php', [
            'username' => ADMIN_USER,
            'password' => ADMIN_PASS,
        ]);

        $this->assertTrue($response->isSuccessful());
        $this->assertTrue($response->getData('success'));
        $this->assertEquals('Login successful', $response->getData('message'));
    }

    /**
     * 测试登录失败 - 错误密码
     */
    public function testLoginWrongPassword(): void
    {
        $response = $this->apiPost('login.php', [
            'username' => ADMIN_USER,
            'password' => 'wrongpassword',
        ]);

        $this->assertEquals(401, $response->getStatusCode());
        $this->assertFalse($response->getData('success'));
        $this->assertEquals('Invalid credentials', $response->getError());
    }

    /**
     * 测试登录失败 - 错误用户名
     */
    public function testLoginWrongUsername(): void
    {
        $response = $this->apiPost('login.php', [
            'username' => 'wronguser',
            'password' => ADMIN_PASS,
        ]);

        $this->assertEquals(401, $response->getStatusCode());
        $this->assertFalse($response->getData('success'));
        $this->assertEquals('Invalid credentials', $response->getError());
    }

    /**
     * 测试登录失败 - 空用户名和密码
     */
    public function testLoginEmptyCredentials(): void
    {
        $response = $this->apiPost('login.php', [
            'username' => '',
            'password' => '',
        ]);

        $this->assertEquals(401, $response->getStatusCode());
        $this->assertEquals('Invalid credentials', $response->getError());
    }

    /**
     * 测试登录状态检查 - 未登录
     */
    public function testCheckLoginStatusNotLoggedIn(): void
    {
        $response = $this->apiGet('login.php');

        $this->assertTrue($response->isSuccessful());
        $this->assertFalse($response->getData('logged_in'));
    }

    /**
     * 测试登录状态检查 - 已登录
     */
    public function testCheckLoginStatusLoggedIn(): void
    {
        // 先登录
        $this->apiPost('login.php', [
            'username' => ADMIN_USER,
            'password' => ADMIN_PASS,
        ]);

        // 再检查状态（同一个 http client 保持了 cookie）
        $response = $this->apiGet('login.php');

        $this->assertTrue($response->isSuccessful());
        $this->assertTrue($response->getData('logged_in'));
    }

    /**
     * 测试登录后可以访问管理员接口
     */
    public function testLoginGrantsAdminAccess(): void
    {
        // 未登录时访问管理员接口返回 401
        $response = $this->apiGet('admin/stats.php');
        $this->assertEquals(401, $response->getStatusCode());

        // 登录
        $this->apiPost('login.php', [
            'username' => ADMIN_USER,
            'password' => ADMIN_PASS,
        ]);

        // 登录后可以访问
        $response = $this->apiGet('admin/stats.php');
        $this->assertTrue($response->isSuccessful());
    }

    /**
     * 测试登出后无法访问管理员接口
     */
    public function testLogoutRevokesAdminAccess(): void
    {
        // 登录
        $this->apiPost('login.php', [
            'username' => ADMIN_USER,
            'password' => ADMIN_PASS,
        ]);

        // 确认可以访问
        $response = $this->apiGet('admin/stats.php');
        $this->assertTrue($response->isSuccessful());

        // 重置会话（模拟登出）
        $this->logout();

        // 再次访问应该返回 401
        $response = $this->apiGet('admin/stats.php');
        $this->assertEquals(401, $response->getStatusCode());
    }
}
