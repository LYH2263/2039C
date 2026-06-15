<?php

namespace Tests;

/**
 * PHP 内置服务器管理器
 * 
 * 用于在测试期间启动和停止 PHP 内置 Web 服务器，
 * 以便通过 HTTP 请求进行集成测试。
 */
class PhpServer
{
    /** @var string 服务器主机 */
    private $host;

    /** @var int 服务器端口 */
    private $port;

    /** @var string 文档根目录 */
    private $docRoot;

    /** @var resource|null 进程资源 */
    private $process;

    /** @var array 管道 */
    private $pipes;

    /** @var string 服务器 URL */
    private $baseUrl;

    /** @var array 环境变量 */
    private $env = [];

    /**
     * @param string $docRoot 文档根目录
     * @param string $host 监听主机
     * @param int $port 监听端口
     */
    public function __construct(string $docRoot, string $host = '127.0.0.1', int $port = 8088)
    {
        $this->docRoot = $docRoot;
        $this->host = $host;
        $this->port = $port;
        $this->baseUrl = "http://{$host}:{$port}";

        // 设置测试环境变量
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
     * 启动服务器
     */
    public function start(): void
    {
        if ($this->process) {
            return;
        }

        $phpBinary = PHP_BINARY;
        $command = sprintf(
            '%s -S %s:%d -t %s',
            $phpBinary,
            $this->host,
            $this->port,
            escapeshellarg($this->docRoot)
        );

        $descriptorspec = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $env = array_merge($_ENV, $this->env);

        $this->process = proc_open(
            $command,
            $descriptorspec,
            $this->pipes,
            null,
            $env
        );

        if (!is_resource($this->process)) {
            throw new \RuntimeException('Failed to start PHP server');
        }

        // 等待服务器启动
        $this->waitForServer();
    }

    /**
     * 等待服务器就绪
     */
    private function waitForServer(): void
    {
        $maxAttempts = 20;
        $attempt = 0;

        while ($attempt < $maxAttempts) {
            $attempt++;
            usleep(100000); // 100ms

            $connection = @fsockopen($this->host, $this->port, $errno, $errstr, 0.5);
            if ($connection) {
                fclose($connection);
                return;
            }
        }

        throw new \RuntimeException('PHP server failed to start within 2 seconds');
    }

    /**
     * 停止服务器
     */
    public function stop(): void
    {
        if ($this->process) {
            foreach ($this->pipes as $pipe) {
                if (is_resource($pipe)) {
                    fclose($pipe);
                }
            }

            proc_terminate($this->process, SIGTERM);
            usleep(100000);
            proc_close($this->process);

            $this->process = null;
            $this->pipes = [];
        }
    }

    /**
     * 获取服务器基础 URL
     */
    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * 析构函数：确保服务器被停止
     */
    public function __destruct()
    {
        $this->stop();
    }
}
