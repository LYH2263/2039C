<?php

namespace Tests\Integration;

use Tests\IntegrationTestCase;

/**
 * 管理员评论管理接口集成测试
 * 
 * 测试 api/admin/comments.php 的 GET（列表）和 DELETE（删除）功能。
 * 
 * 覆盖场景：
 * - 未登录返回 401
 * - 获取评论列表
 * - 删除评论
 */
class AdminCommentsTest extends IntegrationTestCase
{
    /**
     * 测试未登录访问评论管理接口 - 返回 401
     */
    public function testAdminCommentsWithoutLoginReturns401(): void
    {
        $response = $this->apiGet('admin/comments.php');

        $this->assertEquals(401, $response->getStatusCode());
        $this->assertEquals('Unauthorized', $response->getError());
    }

    /**
     * 测试未登录删除评论 - 返回 401
     */
    public function testAdminDeleteCommentWithoutLoginReturns401(): void
    {
        $response = $this->apiDelete('admin/comments.php', ['id' => 1]);

        $this->assertEquals(401, $response->getStatusCode());
        $this->assertEquals('Unauthorized', $response->getError());
    }

    /**
     * 测试获取评论列表成功
     */
    public function testGetCommentsListSuccess(): void
    {
        $this->loginAsAdmin();

        $postId = $this->createPost('测试帖子', '内容', '作者');
        $this->createComment($postId, '评论者1', '评论内容1');
        $this->createComment($postId, '评论者2', '评论内容2');

        $response = $this->apiGet('admin/comments.php');

        $this->assertTrue($response->isSuccessful());
        $comments = $response->getData('comments');
        $this->assertCount(2, $comments);

        // 验证评论包含帖子标题（联表查询）
        $this->assertEquals('测试帖子', $comments[0]['post_title']);
    }

    /**
     * 测试空评论列表
     */
    public function testGetEmptyCommentsList(): void
    {
        $this->loginAsAdmin();

        $response = $this->apiGet('admin/comments.php');

        $this->assertTrue($response->isSuccessful());
        $this->assertEmpty($response->getData('comments'));
    }

    /**
     * 测试删除评论成功
     */
    public function testDeleteCommentSuccess(): void
    {
        $this->loginAsAdmin();

        $postId = $this->createPost('测试帖子', '内容', '作者');
        $commentId = $this->createComment($postId, '评论者', '评论内容');

        $this->assertEquals(1, $this->getCommentCount());

        $response = $this->apiDelete('admin/comments.php', ['id' => $commentId]);

        $this->assertTrue($response->isSuccessful());
        $this->assertEquals('Comment deleted', $response->getData('message'));
        $this->assertEquals(0, $this->getCommentCount());
    }

    /**
     * 测试删除评论 - 缺少 ID - 返回 400
     */
    public function testDeleteCommentMissingId(): void
    {
        $this->loginAsAdmin();

        $response = $this->apiDelete('admin/comments.php');

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('Missing ID', $response->getError());
    }

    /**
     * 测试删除不存在的评论
     */
    public function testDeleteNonExistentComment(): void
    {
        $this->loginAsAdmin();

        $response = $this->apiDelete('admin/comments.php', ['id' => 99999]);

        // 当前实现会返回成功，即使评论不存在
        $this->assertTrue($response->isSuccessful());
    }

    /**
     * 测试删除评论不影响帖子
     */
    public function testDeleteCommentDoesNotDeletePost(): void
    {
        $this->loginAsAdmin();

        $postId = $this->createPost('测试帖子', '内容', '作者');
        $commentId = $this->createComment($postId, '评论者', '评论内容');

        $this->apiDelete('admin/comments.php', ['id' => $commentId]);

        // 帖子应该还在
        $this->assertEquals(1, $this->getPostCount());
        // 评论被删除
        $this->assertEquals(0, $this->getCommentCount());
    }

    /**
     * 测试评论列表按时间倒序排列
     */
    public function testCommentsOrderedByCreatedAtDesc(): void
    {
        $this->loginAsAdmin();

        $postId = $this->createPost('测试帖子', '内容', '作者');

        $this->createComment($postId, '评论者1', '评论1');
        usleep(10000);
        $this->createComment($postId, '评论者2', '评论2');
        usleep(10000);
        $this->createComment($postId, '评论者3', '评论3');

        $response = $this->apiGet('admin/comments.php');
        $comments = $response->getData('comments');

        $this->assertCount(3, $comments);
        // 最新的在最前面
        $this->assertEquals('评论3', $comments[0]['content']);
        $this->assertEquals('评论2', $comments[1]['content']);
        $this->assertEquals('评论1', $comments[2]['content']);
    }
}
