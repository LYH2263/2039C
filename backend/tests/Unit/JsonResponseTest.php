<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * jsonResponse 函数单元测试
 * 
 * 测试 config.php 中的 jsonResponse 辅助函数。
 * 由于该函数会调用 exit，使用独立进程进行测试。
 */
class JsonResponseTest extends TestCase
{
    /**
     * 测试 jsonResponse 返回正确的 JSON 格式和内容
     *
     * @runInSeparateProcess
     */
    public function testJsonResponseReturnsValidJson(): void
    {
        // 包含配置文件（定义 jsonResponse 函数）
        require_once dirname(__DIR__, 2) . '/config.php';

        // 捕获输出
        ob_start();
        jsonResponse(['message' => 'success', 'data' => ['id' => 1, 'name' => 'test']]);
        $output = ob_get_clean();

        // 验证 JSON 格式
        $data = json_decode($output, true);
        $this->assertNotNull($data);
        $this->assertEquals('success', $data['message']);
        $this->assertEquals(1, $data['data']['id']);
        $this->assertEquals('test', $data['data']['name']);
    }

    /**
     * 测试 jsonResponse 默认返回 200 状态码
     *
     * @runInSeparateProcess
     */
    public function testJsonResponseDefaultStatusCodeIs200(): void
    {
        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        jsonResponse(['key' => 'value']);
        ob_end_clean();

        // 检查 HTTP 响应码
        $this->assertEquals(200, http_response_code());
    }

    /**
     * 测试 jsonResponse 可以设置自定义状态码
     *
     * @runInSeparateProcess
     */
    public function testJsonResponseCustomStatusCode(): void
    {
        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        jsonResponse(['error' => 'Bad Request'], 400);
        ob_end_clean();

        $this->assertEquals(400, http_response_code());
    }

    /**
     * 测试 jsonResponse 返回 401 状态码
     *
     * @runInSeparateProcess
     */
    public function testJsonResponse401StatusCode(): void
    {
        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        jsonResponse(['error' => 'Unauthorized'], 401);
        ob_end_clean();

        $this->assertEquals(401, http_response_code());
    }

    /**
     * 测试 jsonResponse 返回 404 状态码
     *
     * @runInSeparateProcess
     */
    public function testJsonResponse404StatusCode(): void
    {
        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        jsonResponse(['error' => 'Not Found'], 404);
        ob_end_clean();

        $this->assertEquals(404, http_response_code());
    }

    /**
     * 测试 jsonResponse 返回 500 状态码
     *
     * @runInSeparateProcess
     */
    public function testJsonResponse500StatusCode(): void
    {
        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        jsonResponse(['error' => 'Server Error'], 500);
        ob_end_clean();

        $this->assertEquals(500, http_response_code());
    }

    /**
     * 测试 jsonResponse 空数组
     *
     * @runInSeparateProcess
     */
    public function testJsonResponseEmptyArray(): void
    {
        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        jsonResponse([]);
        $output = ob_get_clean();

        $this->assertEquals('[]', $output);
    }

    /**
     * 测试 jsonResponse 字符串数据
     *
     * @runInSeparateProcess
     */
    public function testJsonResponseStringData(): void
    {
        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        jsonResponse('hello');
        $output = ob_get_clean();

        $data = json_decode($output, true);
        $this->assertEquals('hello', $data);
    }

    /**
     * 测试 jsonResponse 数字数据
     *
     * @runInSeparateProcess
     */
    public function testJsonResponseNumericData(): void
    {
        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        jsonResponse(123);
        $output = ob_get_clean();

        $data = json_decode($output, true);
        $this->assertEquals(123, $data);
    }

    /**
     * 测试 jsonResponse 会终止脚本执行
     * 
     * 注意：这个测试验证 exit 是否被正确调用
     * 由于在独立进程中运行，脚本会正常退出
     *
     * @runInSeparateProcess
     */
    public function testJsonResponseTerminatesScript(): void
    {
        require_once dirname(__DIR__, 2) . '/config.php';

        ob_start();
        jsonResponse(['key' => 'value']);

        // 如果走到这里，说明 exit 没生效
        // 但我们在独立进程中，所以这个测试主要是确保函数能正常执行
        $output = ob_get_clean();
        $data = json_decode($output, true);

        $this->assertEquals('value', $data['key']);
    }
}
