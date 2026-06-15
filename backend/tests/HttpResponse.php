<?php

namespace Tests;

/**
 * HTTP 响应封装类
 */
class HttpResponse
{
    /** @var int HTTP 状态码 */
    private $statusCode;

    /** @var string 响应体 */
    private $body;

    /** @var array 响应头 */
    private $headers;

    /** @var array|null 解析后的 JSON */
    private $json;

    public function __construct(int $statusCode, string $body, array $headers = [])
    {
        $this->statusCode = $statusCode;
        $this->body = $body;
        $this->headers = $headers;

        // 尝试解析 JSON
        $this->json = json_decode($body, true);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getJson(): ?array
    {
        return $this->json;
    }

    /**
     * 获取 JSON 数据中的字段
     */
    public function getData(string $key = null)
    {
        if ($key === null) {
            return $this->json;
        }
        return $this->json[$key] ?? null;
    }

    /**
     * 获取错误信息
     */
    public function getError(): ?string
    {
        return $this->json['error'] ?? null;
    }

    public function isSuccessful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }

    public function isNotFound(): bool
    {
        return $this->statusCode === 404;
    }

    public function isBadRequest(): bool
    {
        return $this->statusCode === 400;
    }

    public function isUnauthorized(): bool
    {
        return $this->statusCode === 401;
    }

    public function isServerError(): bool
    {
        return $this->statusCode >= 500;
    }

    public function isJson(): bool
    {
        return $this->json !== null;
    }
}
