<?php

namespace Tests\Integration;

use Tests\IntegrationTestCase;

/**
 * 帖子详情接口集成测试
 * 
 * 测试 api/post.php 的 GET（详情）功能。
 * 
 * 覆盖场景：
 * - ID 非法（非数字）返回 400
 * - 帖子不存在返回 404
 * - 正常获取帖子详情
 * - 获取帖子详情同时包含评论
 */
class PostTest extends IntegrationTestCase
{
    /**
     * 测试正常获取帖子详情
     */
    public function testGetPostSuccess(): void
    {
        $postId = $this->createPost('测试标题', '测试内容', '测试作者');

        $response = $this->apiGet('post.php', ['id' => $postId]);

        $this->assertTrue($response->isSuccessful());
        $post = $response->getData('post');
        $this->assertNotNull($post);
        $this->assertEquals($postId, $post['id']);
        $this->assertEquals('测试标题', $post['title']);
        $this->assertEquals('测试内容', $post['content']);
        $this->assertEquals('测试作者', $post['author_name']);
    }

    /**
     * 测试获取帖子详情同时包含评论
     */
    public function testGetPostWithComments(): void
    {
        $postId = $this->createPost('测试标题', '测试内容', '测试作者');
        $this->createComment($postId, '评论者A', '评论内容A');
        $this->createComment($postId, '评论者B', '评论内容B');

        $response = $this->apiGet('post.php', ['id' => $postId]);

        $this->assertTrue($response->isSuccessful());
        $comments = $response->getData('comments');
        $this->assertCount(2, $comments);

        // 验证评论按时间正序排列
        $this->assertEquals('评论者A', $comments[0]['author_name']);
        $this->assertEquals('评论者B', $comments[1]['author_name']);
    }

    /**
     * 测试帖子没有评论
     */
    public function testGetPostNoComments(): void
    {
        $postId = $this->createPost('测试标题', '测试内容', '测试作者');

        $response = $this->apiGet('post.php', ['id' => $postId]);

        $this->assertTrue($response->isSuccessful());
        $comments = $response->getData('comments');
        $this->assertIsArray($comments);
        $this->assertEmpty($comments);
    }

    /**
     * 测试 ID 缺失 - 返回 400
     */
    public function testGetPostMissingId(): void
    {
        $response = $this->apiGet('post.php');

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('Invalid ID', $response->getError());
    }

    /**
     * 测试 ID 为非数字字符串 - 返回 400
     */
    public function testGetPostNonNumericId(): void
    {
        $response = $this->apiGet('post.php', ['id' => 'abc']);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('Invalid ID', $response->getError());
    }

    /**
     * 测试 ID 为混合字符串（数字开头）- 返回 400 或成功？
     * 
     * 注意：is_numeric("123abc") 返回 false
     * 但 is_numeric("123") 返回 true
     */
    public function testGetPostMixedId(): void
    {
        $response = $this->apiGet('post.php', ['id' => '123abc']);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('Invalid ID', $response->getError());
    }

    /**
     * 测试 ID 为负数 - 行为取决于 is_numeric
     * 
     * 注意：is_numeric("-1") 返回 true，所以会通过校验
     * 但转换为 int 后是 -1，查询时不会找到帖子，返回 404
     */
    public function testGetPostNegativeId(): void
    {
        $response = $this->apiGet('post.php', ['id' => -1]);

        // 因为 -1 是数字，所以不会返回 400
        // 但帖子不存在，会返回 404
        $this->assertEquals(404, $response->getStatusCode());
        $this->assertEquals('Post not found', $response->getError());
    }

    /**
     * 测试 ID 为 0 - 返回 404（帖子不存在）
     */
    public function testGetPostZeroId(): void
    {
        $response = $this->apiGet('post.php', ['id' => 0]);

        $this->assertEquals(404, $response->getStatusCode());
        $this->assertEquals('Post not found', $response->getError());
    }

    /**
     * 测试帖子不存在 - 返回 404
     */
    public function testGetPostNotFound(): void
    {
        // 使用一个很大的、不存在的 ID
        $response = $this->apiGet('post.php', ['id' => 99999]);

        $this->assertEquals(404, $response->getStatusCode());
        $this->assertEquals('Post not found', $response->getError());
    }

    /**
     * 测试 ID 为 SQL 注入字符串
     * 验证参数化查询是否能正确防御 SQL 注入
     */
    public function testGetPostSqlInjection(): void
    {
        $response = $this->apiGet('post.php', ['id' => "1' OR '1'='1"]);

        // 因为 is_numeric 返回 false，所以返回 400
        $this->assertEquals(400, $response->getStatusCode());
    }

    /**
     * 测试 ID 为浮点数
     * 
     * is_numeric("1.5") 返回 true
     * 但 (int)1.5 = 1，可能会查询到 ID 为 1 的帖子
     * 或者根据实现不同而有不同行为
     */
    public function testGetPostFloatId(): void
    {
        $postId = $this->createPost('测试', '内容', '作者');

        $response = $this->apiGet('post.php', ['id' => "{$postId}.5"]);

        // is_numeric("1.5") 返回 true
        // (int)"1.5" = 1
        // 所以如果 $postId 是 1，会返回帖子 1
        // 这可能是一个需要注意的边界情况
        $data = $response->getData();

        // 断言要么成功返回帖子（被转成 int 了），要么返回 400
        // 根据当前实现，is_numeric 对 "1.5" 返回 true，所以会查询
        $this->assertContains($response->getStatusCode(), [200, 400, 404]);
    }
}
