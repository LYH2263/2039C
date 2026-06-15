<?php

namespace Tests;

/**
 * HTTP 客户端
 * 
 * 用于向测试服务器发送 HTTP 请求，支持：
 * - GET/POST/PUT/DELETE 方法
 * - JSON 请求体
 * - Cookie 管理（会话保持）
 * - 自定义请求头
 */
class HttpClient
{
    /** @var string 基础 URL */
    private $baseUrl;

    /** @var array Cookie 存储 */
    private $cookies = [];

    /** @var array 默认请求头 */
    private $defaultHeaders = [];

    public function __construct(string $baseUrl)
    {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * 设置默认请求头
     */
    public function setDefaultHeader(string $name, string $value): self
    {
        $this->defaultHeaders[$name] = $value;
        return $this;
    }

    /**
     * 设置 Cookie
     */
    public function setCookie(string $name, string $value): self
    {
        $this->cookies[$name] = $value;
        return $this;
    }

    /**
     * 获取所有 Cookie 字符串
     */
    private function getCookieString(): string
    {
        $parts = [];
        foreach ($this->cookies as $name => $value) {
            $parts[] = urlencode($name) . '=' . urlencode($value);
        }
        return implode('; ', $parts);
    }

    /**
     * 从响应头解析 Set-Cookie
     */
    private function parseSetCookie(array $headers): void
    {
        foreach ($headers as $header) {
            if (stripos($header, 'Set-Cookie:') === 0) {
                $cookieHeader = substr($header, 11);
                $parts = explode(';', $cookieHeader);
                $cookiePart = trim($parts[0]);
                if (strpos($cookiePart, '=') !== false) {
                    [$name, $value] = explode('=', $cookiePart, 2);
                    $this->cookies[trim($name)] = trim($value);
                }
            }
        }
    }

    /**
     * 发送 GET 请求
     */
    public function get(string $path, array $params = [], array $headers = []): HttpResponse
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        return $this->request('GET', $url, null, $headers);
    }

    /**
     * 发送 POST 请求（JSON）
     */
    public function postJson(string $path, array $data = [], array $headers = []): HttpResponse
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');
        $body = json_encode($data);

        $headers['Content-Type'] = 'application/json';
        $headers['Content-Length'] = strlen($body);

        return $this->request('POST', $url, $body, $headers);
    }

    /**
     * 发送 PUT 请求（JSON）
     */
    public function putJson(string $path, array $data = [], array $headers = []): HttpResponse
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');
        $body = json_encode($data);

        $headers['Content-Type'] = 'application/json';
        $headers['Content-Length'] = strlen($body);

        return $this->request('PUT', $url, $body, $headers);
    }

    /**
     * 发送 DELETE 请求
     */
    public function delete(string $path, array $params = [], array $headers = []): HttpResponse
    {
        $url = $this->baseUrl . '/' . ltrim($path, '/');
        if (!empty($params)) {
            $url .= '?' . http_build_query($params);
        }

        return $this->request('DELETE', $url, null, $headers);
    }

    /**
     * 发送请求
     */
    private function request(string $method, string $url, ?string $body = null, array $headers = []): HttpResponse
    {
        // 合并请求头
        $allHeaders = array_merge($this->defaultHeaders, $headers);

        // 构造 header 字符串
        $headerLines = [];
        foreach ($allHeaders as $name => $value) {
            $headerLines[] = "$name: $value";
        }

        // 添加 Cookie
        $cookieString = $this->getCookieString();
        if (!empty($cookieString)) {
            $headerLines[] = "Cookie: $cookieString";
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headerLines),
                'content' => $body,
                'timeout' => 10,
                'ignore_errors' => true, // 不因为 4xx/5xx 而报错
            ],
        ]);

        $responseBody = @file_get_contents($url, false, $context);

        // 获取响应头
        $responseHeaders = [];
        if (isset($http_response_header)) {
            $responseHeaders = $http_response_header;
        }

        // 解析状态码
        $statusCode = $this->parseStatusCode($responseHeaders);

        // 解析 Set-Cookie
        $this->parseSetCookie($responseHeaders);

        return new HttpResponse($statusCode, $responseBody, $responseHeaders);
    }

    /**
     * 从响应头解析 HTTP 状态码
     */
    private function parseStatusCode(array $headers): int
    {
        if (empty($headers)) {
            return 0;
        }

        foreach ($headers as $header) {
            if (preg_match('/^HTTP\/\d+\.\d+\s+(\d+)/', $header, $matches)) {
                return (int)$matches[1];
            }
        }

        return 0;
    }

    /**
     * 重置所有 Cookie（模拟新会话）
     */
    public function resetSession(): void
    {
        $this->cookies = [];
    }
}
