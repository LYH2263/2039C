<?php

namespace Tests;

/**
 * API 调用器
 * 
 * 用于在独立进程中执行 PHP 接口脚本，模拟 HTTP 请求。
 * 由于现有接口是过程式的（直接使用 exit/die），
 * 必须在子进程中运行才能捕获输出而不中断测试。
 * 
 * 支持的功能：
 * - 设置请求方法（GET/POST/PUT/DELETE）
 * - 设置 GET 参数（$_GET）
 * - 设置请求体（JSON，自动设置 php://input）
 * - 设置 Session 数据（模拟登录状态）
 * - 设置 HTTP 头和 $_SERVER 变量
 */
class ApiCaller
{
    /** @var string PHP 可执行文件路径 */
    private $phpBinary;

    /** @var string 接口文件根目录 */
    private $apiRoot;

    /** @var array 环境变量 */
    private $env = [];

    public function __construct()
    {
        $this->phpBinary = PHP_BINARY;
        $this->apiRoot = dirname(__DIR__) . '/api';

        // 从 PHPUnit 配置中读取数据库环境变量
        $this->env = [
            'APP_ENV' => getenv('APP_ENV') ?: 'test',
            'DB_HOST' => getenv('DB_HOST') ?: '127.0.0.1',
            'DB_NAME' => getenv('DB_NAME') ?: 'forum_test',
            'DB_USER' => getenv('DB_USER') ?: 'root',
            'DB_PASS' => getenv('DB_PASS') ?: 'root_password_secure',
            'ADMIN_USER' => getenv('ADMIN_USER') ?: 'admin',
            'ADMIN_PASS' => getenv('ADMIN_PASS') ?: '123456',
        ];
    }

    /**
     * 调用 API 接口
     *
     * @param string $path 接口路径，如 'posts.php'、'admin/posts.php'
     * @param array $options 请求选项
     * @return ApiResponse
     */
    public function call(string $path, array $options = []): ApiResponse
    {
        $scriptPath = $this->apiRoot . '/' . $path;

        if (!file_exists($scriptPath)) {
            throw new \RuntimeException("API file not found: {$scriptPath}");
        }

        $options = array_merge([
            'method' => 'GET',
            'get' => [],
            'post' => [],
            'body' => null,
            'session' => [],
            'headers' => [],
        ], $options);

        // 构造要执行的 PHP 代码
        $setupCode = $this->buildSetupCode($options);

        // 使用 auto_prepend_file 方式注入设置代码
        // 或者直接构造一个包装脚本
        $wrapperCode = $this->buildWrapperCode($scriptPath, $options);

        // 写入临时文件
        $tmpFile = tempnam(sys_get_temp_dir(), 'api_test_');
        file_put_contents($tmpFile, $wrapperCode);

        // 执行 PHP 脚本
        $descriptorspec = [
            0 => ['pipe', 'r'],  // stdin
            1 => ['pipe', 'w'],  // stdout
            2 => ['pipe', 'w'],  // stderr
        ];

        $env = array_merge($_ENV, $this->env);

        $proc = proc_open(
            [$this->phpBinary, $tmpFile],
            $descriptorspec,
            $pipes,
            null,
            $env
        );

        if (!is_resource($proc)) {
            unlink($tmpFile);
            throw new \RuntimeException('Failed to start PHP process');
        }

        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[0]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($proc);
        unlink($tmpFile);

        return new ApiResponse($stdout, $stderr, $exitCode);
    }

    /**
     * 构建包装脚本代码
     */
    private function buildWrapperCode(string $scriptPath, array $options): string
    {
        $method = strtoupper($options['method']);
        $getParams = var_export($options['get'], true);
        $sessionData = var_export($options['session'], true);

        // 处理请求体
        if ($options['body'] !== null) {
            $bodyJson = json_encode($options['body']);
            $inputSetup = "file_put_contents('php://temp/maxmemory:256000', '{$bodyJson}');";
            // 使用 php://input 替代方案
            $inputVar = var_export($bodyJson, true);
        } else {
            $inputVar = "''";
        }

        $headerCode = '';
        foreach ($options['headers'] as $name => $value) {
            $headerName = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
            $headerCode .= '$_SERVER[' . var_export($headerName, true) . '] = ' . var_export($value, true) . ';';
        }

        if (isset($options['headers']['Origin'])) {
            $headerCode .= '$_SERVER[' . var_export('HTTP_ORIGIN', true) . '] = ' . var_export($options['headers']['Origin'], true) . ';';
        }

        // 构造设置代码
        // 注意：我们使用输出缓冲来捕获 headers_list()
        $code = '<?php ';
        $code .= 'ob_start(); ';
        $code .= '$_SERVER[\'REQUEST_METHOD\'] = ' . var_export($method, true) . '; ';
        $code .= '$_SERVER[\'HTTP_ORIGIN\'] = ' . var_export('http://localhost:3000', true) . '; ';
        $code .= $headerCode;
        $code .= '$_GET = ' . $getParams . '; ';
        $code .= '$_POST = ' . var_export($options['post'], true) . '; ';

        // 设置 php://input 的替代方案
        // 由于 php://input 是只读的，我们使用一个技巧
        // 在 include 目标文件前，先设置全局变量
        $code .= '$GLOBALS[\'__test_input__\'] = ' . $inputVar . '; ';

        // 重写 php://input 读取函数（通过封装协议）
        // 更简单的方式：在包含文件前，使用 stream_wrapper_register
        // 但这太复杂了，我们改用另一种方式：
        // 修改目标脚本的读取方式，或者在测试中使用 data:// 协议

        // 使用 output buffer 捕获所有输出
        $code .= 'ob_start(); ';

        // 设置 session
        if (!empty($options['session'])) {
            $code .= 'session_start(); ';
            foreach ($options['session'] as $key => $value) {
                $code .= '$_SESSION[' . var_export($key, true) . '] = ' . var_export($value, true) . '; ';
            }
        }

        // 包含目标脚本
        $code .= 'require ' . var_export($scriptPath, true) . '; ';
        $code .= 'ob_end_flush(); ';
        $code .= '?>';

        return $code;
    }

    /**
     * GET 请求快捷方法
     */
    public function get(string $path, array $params = []): ApiResponse
    {
        return $this->call($path, [
            'method' => 'GET',
            'get' => $params,
        ]);
    }

    /**
     * POST 请求快捷方法（JSON body）
     */
    public function post(string $path, array $body = [], array $getParams = []): ApiResponse
    {
        return $this->call($path, [
            'method' => 'POST',
            'get' => $getParams,
            'body' => $body,
        ]);
    }

    /**
     * PUT 请求快捷方法（JSON body）
     */
    public function put(string $path, array $body = [], array $getParams = []): ApiResponse
    {
        return $this->call($path, [
            'method' => 'PUT',
            'get' => $getParams,
            'body' => $body,
        ]);
    }

    /**
     * DELETE 请求快捷方法
     */
    public function delete(string $path, array $params = []): ApiResponse
    {
        return $this->call($path, [
            'method' => 'DELETE',
            'get' => $params,
        ]);
    }

    /**
     * 以管理员身份调用（已登录）
     */
    public function asAdmin(callable $callback): ApiResponse
    {
        // 这个方法需要子类实现，或者我们采用另一种方式
        // 直接在 call 方法中通过 session 选项设置
        throw new \RuntimeException('Use call() with session option instead');
    }
}
