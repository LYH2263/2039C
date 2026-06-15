<?php

namespace Tests\Integration;

use Tests\IntegrationTestCase;

/**
 * 帖子列表与发布接口集成测试
 * 
 * 测试 api/posts.php 的 GET（列表）和 POST（发布）功能。
 * 
 * 覆盖场景：
 * - 发帖必填校验（缺字段返回 400）
 * - 正常发帖
 * - 分页参数非法（非数字、小于1）
 * - 分页越界（超过总页数）
 * - 空数据时的分页
 */
class PostsTest extends IntegrationTestCase
{
    /**
     * 测试发帖成功
     */
    public function testCreatePostSuccess(): void
    {
        $response = $this->apiPost('posts.php', [
            'title' => '测试帖子标题',
            'author' => '测试作者',
            'content' => '测试帖子内容',
        ]);

        $this->assertTrue($response->isSuccessful());
        $this->assertEquals(201, $response->getStatusCode());
        $this->assertNotNull($response->getData('id'));
        $this->assertEquals('Post created', $response->getData('message'));

        // 验证数据库中确实有这条记录
        $this->assertEquals(1, $this->getPostCount());
    }

    /**
     * 测试发帖缺少 title 字段 - 返回 400
     */
    public function testCreatePostMissingTitle(): void
    {
        $response = $this->apiPost('posts.php', [
            'author' => '测试作者',
            'content' => '测试帖子内容',
        ]);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('All fields are required', $response->getError());
    }

    /**
     * 测试发帖缺少 author 字段 - 返回 400
     */
    public function testCreatePostMissingAuthor(): void
    {
        $response = $this->apiPost('posts.php', [
            'title' => '测试帖子标题',
            'content' => '测试帖子内容',
        ]);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('All fields are required', $response->getError());
    }

    /**
     * 测试发帖缺少 content 字段 - 返回 400
     */
    public function testCreatePostMissingContent(): void
    {
        $response = $this->apiPost('posts.php', [
            'title' => '测试帖子标题',
            'author' => '测试作者',
        ]);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('All fields are required', $response->getError());
    }

    /**
     * 测试发帖所有字段都为空 - 返回 400
     */
    public function testCreatePostAllEmpty(): void
    {
        $response = $this->apiPost('posts.php', [
            'title' => '',
            'author' => '',
            'content' => '',
        ]);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('All fields are required', $response->getError());
    }

    /**
     * 测试发帖空白字符（trim 后为空）- 返回 400
     */
    public function testCreatePostWhitespaceOnly(): void
    {
        $response = $this->apiPost('posts.php', [
            'title' => '   ',
            'author' => '   ',
            'content' => '   ',
        ]);

        $this->assertEquals(400, $response->getStatusCode());
        $this->assertEquals('All fields are required', $response->getError());
    }

    /**
     * 测试获取帖子列表（默认分页）
     */
    public function testGetPostsList(): void
    {
        // 先创建一些帖子
        for ($i = 1; $i <= 5; $i++) {
            $this->createPost("帖子 {$i}", "内容 {$i}", "作者 {$i}");
        }

        $response = $this->apiGet('posts.php');

        $this->assertTrue($response->isSuccessful());
        $this->assertIsArray($response->getData('posts'));
        $this->assertCount(5, $response->getData('posts'));

        // 验证分页信息
        $pagination = $response->getData('pagination');
        $this->assertEquals(1, $pagination['current_page']);
        $this->assertEquals(1, $pagination['total_pages']);
        $this->assertEquals(5, $pagination['total_posts']);
    }

    /**
     * 测试分页 - 第二页
     */
    public function testGetPostsSecondPage(): void
    {
        // 创建 15 个帖子（每页 10 个，共 2 页）
        for ($i = 1; $i <= 15; $i++) {
            $this->createPost("帖子 {$i}", "内容 {$i}", "作者 {$i}");
        }

        $response = $this->apiGet('posts.php', ['page' => 2]);

        $this->assertTrue($response->isSuccessful());
        $posts = $response->getData('posts');
        $this->assertCount(5, $posts);

        $pagination = $response->getData('pagination');
        $this->assertEquals(2, $pagination['current_page']);
        $this->assertEquals(2, $pagination['total_pages']);
        $this->assertEquals(15, $pagination['total_posts']);
    }

    /**
     * 测试分页参数为非法值（非数字）
     * 预期：自动修正为 1
     */
    public function testGetPostsInvalidPageNonNumeric(): void
    {
        $this->createPost('测试帖子', '内容', '作者');

        $response = $this->apiGet('posts.php', ['page' => 'abc']);

        $this->assertTrue($response->isSuccessful());
        $pagination = $response->getData('pagination');
        // 非法的 page 参数会被当作 isset 但 is_numeric 返回 false，所以用默认值 1
        $this->assertEquals(1, $pagination['current_page']);
    }

    /**
     * 测试分页参数为 0
     * 预期：自动修正为 1
     */
    public function testGetPostsPageZero(): void
    {
        $this->createPost('测试帖子', '内容', '作者');

        $response = $this->apiGet('posts.php', ['page' => 0]);

        $this->assertTrue($response->isSuccessful());
        $pagination = $response->getData('pagination');
        $this->assertEquals(1, $pagination['current_page']);
    }

    /**
     * 测试分页参数为负数
     * 预期：自动修正为 1
     */
    public function testGetPostsNegativePage(): void
    {
        $this->createPost('测试帖子', '内容', '作者');

        $response = $this->apiGet('posts.php', ['page' => -5]);

        $this->assertTrue($response->isSuccessful());
        $pagination = $response->getData('pagination');
        $this->assertEquals(1, $pagination['current_page']);
    }

    /**
     * 测试分页越界（超过总页数）
     * 预期：返回空数组，当前页可能还是请求的页
     */
    public function testGetPostsPageOutOfRange(): void
    {
        // 创建 5 个帖子
        for ($i = 1; $i <= 5; $i++) {
            $this->createPost("帖子 {$i}", "内容 {$i}", "作者 {$i}");
        }

        // 请求第 10 页（远超过实际页数）
        $response = $this->apiGet('posts.php', ['page' => 10]);

        $this->assertTrue($response->isSuccessful());
        $posts = $response->getData('posts');
        $this->assertIsArray($posts);
        $this->assertEmpty($posts); // 应该是空数组

        $pagination = $response->getData('pagination');
        $this->assertEquals(10, $pagination['current_page']); // 代码不会修正越界的 page
        $this->assertEquals(1, $pagination['total_pages']);
    }

    /**
     * 测试空列表（没有帖子）
     */
    public function testGetPostsEmptyList(): void
    {
        $response = $this->apiGet('posts.php');

        $this->assertTrue($response->isSuccessful());
        $this->assertEmpty($response->getData('posts'));

        $pagination = $response->getData('pagination');
        $this->assertEquals(1, $pagination['current_page']);
        $this->assertEquals(0, $pagination['total_pages']); // ceil(0 / 10) = 0
        $this->assertEquals(0, $pagination['total_posts']);
    }

    /**
     * 测试帖子包含评论数量
     */
    public function testPostIncludesCommentCount(): void
    {
        $postId = $this->createPost('测试帖子', '内容', '作者');
        $this->createComment($postId, '评论者1', '评论内容1');
        $this->createComment($postId, '评论者2', '评论内容2');

        $response = $this->apiGet('posts.php');
        $posts = $response->getData('posts');

        $this->assertCount(1, $posts);
        $this->assertEquals(2, $posts[0]['comment_count']);
    }

    /**
     * 测试帖子按时间倒序排列
     */
    public function testPostsOrderedByCreatedAtDesc(): void
    {
        // 延迟一点确保时间戳不同
        $this->createPost('帖子 1', '内容 1', '作者 1');
        usleep(10000); // 10ms
        $this->createPost('帖子 2', '内容 2', '作者 2');
        usleep(10000);
        $this->createPost('帖子 3', '内容 3', '作者 3');

        $response = $this->apiGet('posts.php');
        $posts = $response->getData('posts');

        $this->assertCount(3, $posts);
        // 最新的应该在最前面
        $this->assertEquals('帖子 3', $posts[0]['title']);
        $this->assertEquals('帖子 2', $posts[1]['title']);
        $this->assertEquals('帖子 1', $posts[2]['title']);
    }
}
