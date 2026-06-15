<?php

namespace Tests\Integration;

use Tests\IntegrationTestCase;

/**
 * 管理员统计接口集成测试
 * 
 * 测试 api/admin/stats.php 的统计功能。
 * 
 * 覆盖场景：
 * - 未登录返回 401
 * - 正常获取统计数据
 */
class AdminStatsTest extends IntegrationTestCase
{
    /**
     * 测试未登录访问统计接口 - 返回 401
     */
    public function testAdminStatsWithoutLoginReturns401(): void
    {
        $response = $this->apiGet('admin/stats.php');

        $this->assertEquals(401, $response->getStatusCode());
        $this->assertEquals('Unauthorized', $response->getError());
    }

    /**
     * 测试获取统计数据成功
     */
    public function testGetStatsSuccess(): void
    {
        $this->loginAsAdmin();

        $postId = $this->createPost('测试帖子', '内容', '作者');
        $this->createComment($postId, '评论者1', '评论1');
        $this->createComment($postId, '评论者2', '评论2');
        $this->createPost('另一篇帖子', '内容', '作者');

        $response = $this->apiGet('admin/stats.php');

        $this->assertTrue($response->isSuccessful());
        $this->assertEquals(2, $response->getData('post_count'));
        $this->assertEquals(2, $response->getData('comment_count'));
    }

    /**
     * 测试空数据时的统计
     */
    public function testGetStatsEmpty(): void
    {
        $this->loginAsAdmin();

        $response = $this->apiGet('admin/stats.php');

        $this->assertTrue($response->isSuccessful());
        $this->assertEquals(0, $response->getData('post_count'));
        $this->assertEquals(0, $response->getData('comment_count'));
    }
}
