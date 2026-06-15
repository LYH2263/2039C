<?php

namespace Tests\Integration;

use Tests\IntegrationTestCase;

/**
 * 管理员帖子管理接口集成测试
 * 
 * 测试 api/admin/posts.php 的 DELETE（删除）和 PUT（更新）功能。
 * 
 * 覆盖场景：
 * - 未登录返回 401
 * - 删除帖子成功
 * - 删除帖子级联删除评论
 * - 更新帖子成功
 * - 更新帖子缺少字段
 */
class AdminPostsTest extends IntegrationTestCase
{
    /**
     * 测试未登录访问管理员接口 - 返回 401
     */
    public function testAdminPostsWithoutLoginReturns401(): void
    {
        $response = $this->apiDelete('admin/posts.php', ['id' => 1]);

        $this->assertEquals(401, $response->getStatusCode());
        $this->assertEquals('Unauthorized', $response->getError());
    }

    /**
     * 测试未登录访问 PUT 接口 - 返回 401
     */
    public function testAdminPutWithoutLoginReturns401(): void
    {
        $response = $this->apiPut('admin/posts.php', [
            'id' => 1,
            'title' => '新标题',
            'content' => '新内容',
        ]);

        $this->assertEquals(401, $response->getStatusCode());
        $this->assertEquals('Unauthorized', $response->getError());
    }

    /**
     * 测试删除帖子成功
     */
    public function testDeletePostSuccess(): void
    {
        $this->loginAsAdmin();

        $postId = $this->createPost('要删除的帖子', '内容', '作者');
        $this->assertEquals(1, $this->getPostCount());

        $response = $this->apiDelete('admin/posts.php', ['id' => $postId]);

        $this->assertTrue($response->isSuccessful());
        $this->assertEquals('Post deleted', $response->getData('message'));
        $this->assertEquals(0, $this->getPostCount());
    }

    /**
     * 测试删除帖子 - 级联删除评论
     * 
     * 验证数据库的 ON DELETE CASCADE 外键约束是否生效。
     */
    public function testDeletePostCascadesComments(): void
    {
        $this->loginAsAdmin();

        // 创建帖子和评论
        $postId = $this->createPost('测试帖子', '内容', '作者');
        $this->createComment($postId, '评论者1', '评论1');
        $this->createComment($postId, '评论者2', '评论2');
        $this->createComment($postId, '评论者3', '评论3');

        $this->assertEquals(1, $this->getPostCount());
        $this->assertEquals(3, $this->getCommentCount());

        // 删除帖子
        $response = $this->apiDelete('admin/posts.php', ['id' => $postId]);

        $this->assertTrue($response->isSuccessful());

        // 验证帖子和评论都被删除了
        $this->assertEquals(0, $this->getPostCount());
        $this->assertEquals(0, $this->getCommentCount());
    }

    /**
     * 测试删除帖子 - 缺少 ID 参数 - 返回 400
     */
    public function testDeletePostMissingId(): void
    {
        $this->loginAsAdmin();

        $response = $this->apiDelete('admin/posts.php');

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('Missing ID', $response->getError());
    }

    /**
     * 测试删除不存在的帖子
     * 
     * 注意：DELETE 语句即使没有匹配的行也会成功（只是影响行数为 0）
     * 当前实现不会区分这种情况
     */
    public function testDeleteNonExistentPost(): void
    {
        $this->loginAsAdmin();

        $response = $this->apiDelete('admin/posts.php', ['id' => 99999]);

        // 当前实现会返回成功，即使帖子不存在
        $this->assertTrue($response->isSuccessful());
    }

    /**
     * 测试更新帖子成功
     */
    public function testUpdatePostSuccess(): void
    {
        $this->loginAsAdmin();

        $postId = $this->createPost('原标题', '原内容', '原作者');

        $response = $this->apiPut('admin/posts.php', [
            'id' => $postId,
            'title' => '新标题',
            'content' => '新内容',
        ]);

        $this->assertTrue($response->isSuccessful());
        $this->assertEquals('Post updated', $response->getData('message'));

        // 验证更新
        $stmt = $this->conn->prepare('SELECT * FROM posts WHERE id = ?');
        $stmt->bind_param('i', $postId);
        $stmt->execute();
        $post = $stmt->get_result()->fetch_assoc();

        $this->assertEquals('新标题', $post['title']);
        $this->assertEquals('新内容', $post['content']);
        // 作者不应改变
        $this->assertEquals('原作者', $post['author_name']);
    }

    /**
     * 测试更新帖子 - 缺少 ID - 返回 400
     */
    public function testUpdatePostMissingId(): void
    {
        $this->loginAsAdmin();

        $response = $this->apiPut('admin/posts.php', [
            'title' => '新标题',
            'content' => '新内容',
        ]);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('Missing ID', $response->getError());
    }

    /**
     * 测试更新帖子 - 标题为空 - 返回 400
     */
    public function testUpdatePostEmptyTitle(): void
    {
        $this->loginAsAdmin();

        $postId = $this->createPost('原标题', '原内容', '原作者');

        $response = $this->apiPut('admin/posts.php', [
            'id' => $postId,
            'title' => '',
            'content' => '新内容',
        ]);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('Title and Content required', $response->getError());
    }

    /**
     * 测试更新帖子 - 内容为空 - 返回 400
     */
    public function testUpdatePostEmptyContent(): void
    {
        $this->loginAsAdmin();

        $postId = $this->createPost('原标题', '原内容', '原作者');

        $response = $this->apiPut('admin/posts.php', [
            'id' => $postId,
            'title' => '新标题',
            'content' => '',
        ]);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('Title and Content required', $response->getError());
    }

    /**
     * 测试更新帖子 - 空白字符标题 - 返回 400
     */
    public function testUpdatePostWhitespaceTitle(): void
    {
        $this->loginAsAdmin();

        $postId = $this->createPost('原标题', '原内容', '原作者');

        $response = $this->apiPut('admin/posts.php', [
            'id' => $postId,
            'title' => '   ',
            'content' => '新内容',
        ]);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('Title and Content required', $response->getError());
    }

    /**
     * 测试更新不存在的帖子
     */
    public function testUpdateNonExistentPost(): void
    {
        $this->loginAsAdmin();

        $response = $this->apiPut('admin/posts.php', [
            'id' => 99999,
            'title' => '新标题',
            'content' => '新内容',
        ]);

        // 没有匹配行时 UPDATE 也会成功（只是影响行数为 0）
        $this->assertTrue($response->isSuccessful());
    }

    /**
     * 测试删除多个帖子，评论只删除对应帖子的
     */
    public function testDeletePostOnlyCascadesItsOwnComments(): void
    {
        $this->loginAsAdmin();

        $post1Id = $this->createPost('帖子1', '内容1', '作者1');
        $post2Id = $this->createPost('帖子2', '内容2', '作者2');

        $this->createComment($post1Id, '评论者', '评论1-1');
        $this->createComment($post1Id, '评论者', '评论1-2');
        $this->createComment($post2Id, '评论者', '评论2-1');

        $this->assertEquals(2, $this->getPostCount());
        $this->assertEquals(3, $this->getCommentCount());

        // 删除帖子 1
        $this->apiDelete('admin/posts.php', ['id' => $post1Id]);

        // 验证帖子 2 及其评论仍然存在
        $this->assertEquals(1, $this->getPostCount());
        $this->assertEquals(1, $this->getCommentCount());
        $this->assertEquals(1, $this->getCommentCountForPost($post2Id));
    }
}
