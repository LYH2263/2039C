<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * check_admin_auth 函数单元测试
 * 
 * 测试 config.php 中的管理员鉴权函数。
 * 
 * 覆盖场景：
 * - 未设置 is_admin 返回 401
 * - is_admin 为 false 返回 401
 * - is_admin 为 true 正常通过
 */
class CheckAdminAuthTest extends TestCase
{
    /**
     * 测试未登录时返回 401
     *
     * @runInSeparateProcess
     */
    public function testNotLoggedInReturns401(): void
    {
        // 启动 session 但不设置 is_admin
        session_start();
        unset($_SESSION['is_admin']);

        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        check_admin_auth();
        $output = ob_get_clean();

        $this->assertEquals(401, http_response_code());

        $data = json_decode($output, true);
        $this->assertEquals('Unauthorized', $data['error']);
    }

    /**
     * 测试 is_admin 为 false 时返回 401
     *
     * @runInSeparateProcess
     */
    public function testAdminFlagFalseReturns401(): void
    {
        session_start();
        $_SESSION['is_admin'] = false;

        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        check_admin_auth();
        $output = ob_get_clean();

        $this->assertEquals(401, http_response_code());

        $data = json_decode($output, true);
        $this->assertEquals('Unauthorized', $data['error']);
    }

    /**
     * 测试 is_admin 为 null 时返回 401
     *
     * @runInSeparateProcess
     */
    public function testAdminFlagNullReturns401(): void
    {
        session_start();
        $_SESSION['is_admin'] = null;

        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        check_admin_auth();
        $output = ob_get_clean();

        $this->assertEquals(401, http_response_code());

        $data = json_decode($output, true);
        $this->assertEquals('Unauthorized', $data['error']);
    }

    /**
     * 测试 is_admin 为字符串 'true' 时返回 401
     * 因为全等比较 (=== true)，字符串不会通过
     *
     * @runInSeparateProcess
     */
    public function testAdminFlagStringTrueReturns401(): void
    {
        session_start();
        $_SESSION['is_admin'] = 'true';

        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        check_admin_auth();
        $output = ob_get_clean();

        $this->assertEquals(401, http_response_code());

        $data = json_decode($output, true);
        $this->assertEquals('Unauthorized', $data['error']);
    }

    /**
     * 测试 is_admin 为 1 时返回 401
     * 因为全等比较 (=== true)，整数 1 不会通过
     *
     * @runInSeparateProcess
     */
    public function testAdminFlagIntOneReturns401(): void
    {
        session_start();
        $_SESSION['is_admin'] = 1;

        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        check_admin_auth();
        $output = ob_get_clean();

        $this->assertEquals(401, http_response_code());

        $data = json_decode($output, true);
        $this->assertEquals('Unauthorized', $data['error']);
    }

    /**
     * 测试正常登录状态（is_admin === true）不返回 401
     * 
     * 注意：这个测试有点特殊，因为 check_admin_auth 通过时不会 exit
     * 所以脚本会继续执行
     *
     * @runInSeparateProcess
     */
    public function testLoggedInDoesNotReturn401(): void
    {
        session_start();
        $_SESSION['is_admin'] = true;

        require_once dirname(__DIR__, 2) . '/config.php';

        // 调用 check_admin_auth，如果通过了，脚本会继续执行
        ob_start();
        check_admin_auth();
        $output = ob_get_clean();

        // 如果函数正常返回（没有 exit），输出应该为空
        $this->assertEmpty($output);
    }

    /**
     * 测试 session 中没有 is_admin 键
     *
     * @runInSeparateProcess
     */
    public function testNoIsAdminKeyInSessionReturns401(): void
    {
        session_start();
        $_SESSION = ['other_key' => 'value'];

        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        check_admin_auth();
        $output = ob_get_clean();

        $this->assertEquals(401, http_response_code());

        $data = json_decode($output, true);
        $this->assertEquals('Unauthorized', $data['error']);
    }

    /**
     * 测试空 session
     *
     * @runInSeparateProcess
     */
    public function testEmptySessionReturns401(): void
    {
        session_start();
        $_SESSION = [];

        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        check_admin_auth();
        $output = ob_get_clean();

        $this->assertEquals(401, http_response_code());

        $data = json_decode($output, true);
        $this->assertEquals('Unauthorized', $data['error']);
    }
}
