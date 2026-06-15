<?php

namespace Tests;

/**
 * API 响应封装类
 * 
 * 封装 API 调用的响应结果，提供便捷的访问方法。
 */
class ApiResponse
{
    /** @var string 原始输出内容 */
    private $body;

    /** @var string 错误输出 */
    private $stderr;

    /** @var int 退出码 */
    private $exitCode;

    /** @var array|null 解析后的 JSON 数据 */
    private $json;

    /** @var int HTTP 状态码（从响应体或退出码推断） */
    private $statusCode;

    public function __construct(string $body, string $stderr = '', int $exitCode = 0)
    {
        $this->body = $body;
        $this->stderr = $stderr;
        $this->exitCode = $exitCode;

        // 尝试解析 JSON
        $this->json = json_decode($body, true);

        // 默认状态码
        $this->statusCode = $this->inferStatusCode();
    }

    /**
     * 从响应中推断 HTTP 状态码
     * 
     * 注意：由于是 CLI 模式运行，没有真正的 HTTP 状态码。
     * 我们通过响应 JSON 中的 error 字段和常见模式来推断。
     * 更准确的方式是使用 http_response_code()，但这需要在脚本中捕获。
     */
    private function inferStatusCode(): int
    {
        // 如果有 JSON 且包含 error，可能是 400/401/404/500
        if ($this->json && isset($this->json['error'])) {
            $error = $this->json['error'];
            if (strpos($error, 'Unauthorized') !== false) return 401;
            if (strpos($error, 'not found') !== false || strpos($error, 'Not found') !== false) return 404;
            if (strpos($error, 'Invalid') !== false || strpos($error, 'Missing') !== false || strpos($error, 'required') !== false) return 400;
            if (strpos($error, 'Failed') !== false || strpos($error, 'failed') !== false || strpos($error, 'Database') !== false) return 500;
            return 400; // 默认客户端错误
        }

        // 有 id 字段且是 POST 创建，通常是 201
        if ($this->json && isset($this->json['id'])) {
            return 201;
        }

        return 200;
    }

    /**
     * 获取原始响应体
     */
    public function getBody(): string
    {
        return $this->body;
    }

    /**
     * 获取解析后的 JSON 数据
     */
    public function getJson(): ?array
    {
        return $this->json;
    }

    /**
     * 获取 JSON 中的某个字段
     */
    public function getData(string $key = null)
    {
        if ($key === null) {
            return $this->json;
        }
        return $this->json[$key] ?? null;
    }

    /**
     * 获取 HTTP 状态码
     * 
     * 注意：这是推断值，不是真正的 HTTP 状态码。
     * 因为 CLI 模式下没有 HTTP 响应。
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * 手动设置状态码（用于测试基类中更准确的判断）
     */
    public function setStatusCode(int $code): self
    {
        $this->statusCode = $code;
        return $this;
    }

    /**
     * 判断响应是否成功（2xx）
     */
    public function isSuccessful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }

    /**
     * 判断是否为 400 错误
     */
    public function isBadRequest(): bool
    {
        return $this->statusCode === 400;
    }

    /**
     * 判断是否为 401 错误
     */
    public function isUnauthorized(): bool
    {
        return $this->statusCode === 401;
    }

    /**
     * 判断是否为 404 错误
     */
    public function isNotFound(): bool
    {
        return $this->statusCode === 404;
    }

    /**
     * 判断是否为 500 错误
     */
    public function isServerError(): bool
    {
        return $this->statusCode >= 500;
    }

    /**
     * 获取错误信息
     */
    public function getError(): ?string
    {
        return $this->json['error'] ?? null;
    }

    /**
     * 获取 stderr 输出
     */
    public function getStderr(): string
    {
        return $this->stderr;
    }

    /**
     * 获取退出码
     */
    public function getExitCode(): int
    {
        return $this->exitCode;
    }

    /**
     * 判断响应是否是有效的 JSON
     */
    public function isJson(): bool
    {
        return $this->json !== null;
    }

    public function __toString(): string
    {
        return $this->body;
    }
}
