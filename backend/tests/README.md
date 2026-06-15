# 后端 PHPUnit 测试体系

## 目录结构

```
backend/
├── composer.json              # Composer 依赖配置
├── phpunit.xml                # PHPUnit 配置
├── Dockerfile.test            # 测试环境 Docker 镜像
├── docker-compose.test.yml    # 测试环境 Docker Compose
├── run-tests.sh               # Linux/Mac 一键运行脚本
├── run-tests.ps1              # Windows 一键运行脚本
├── tests/
│   ├── bootstrap.php          # 测试引导文件
│   ├── TestCase.php           # 基础测试类（数据库操作）
│   ├── IntegrationTestCase.php # 集成测试基类（HTTP 测试）
│   ├── PhpServer.php          # PHP 内置服务器管理器
│   ├── HttpClient.php         # HTTP 客户端
│   ├── HttpResponse.php       # HTTP 响应封装
│   ├── ApiCaller.php          # API 调用器（备用方案）
│   ├── ApiResponse.php        # API 响应封装（备用方案）
│   ├── Unit/                  # 单元测试目录
│   │   ├── JsonResponseTest.php
│   │   └── CheckAdminAuthTest.php
│   └── Integration/           # 集成测试目录
│       ├── PostsTest.php
│       ├── PostTest.php
│       ├── CommentsTest.php
│       ├── LoginTest.php
│       ├── AdminPostsTest.php
│       ├── AdminCommentsTest.php
│       └── AdminStatsTest.php
```

## 快速开始

### 方式一：Docker 运行（推荐）

**Linux/Mac:**
```bash
cd backend
./run-tests.sh
```

**Windows PowerShell:**
```powershell
cd backend
.\run-tests.ps1
```

**运行指定测试：**
```bash
./run-tests.sh PostsTest
./run-tests.sh testCreatePostSuccess
```

### 方式二：本地运行

需要 PHP 8.2+、Composer、MySQL：

```bash
cd backend
composer install
vendor/bin/phpunit --testdox
```

### 方式三：Composer 脚本

```bash
composer test           # 运行所有测试
composer test:unit      # 只运行单元测试
composer test:integration  # 只运行集成测试
```

## 测试隔离机制

### 数据库隔离

采用**独立测试数据库 + 每个测试前清空表**的方案：

1. **独立数据库**：使用 `forum_test` 数据库，与开发数据库完全隔离
2. **表结构初始化**：测试开始前执行 `database.sql` 创建表结构
3. **每测试清空**：每个测试方法执行前调用 `truncateAllTables()` 清空所有表
4. **外键约束处理**：清空前临时禁用外键约束，避免级联删除顺序问题

```php
protected function truncateAllTables(): void
{
    $this->conn->query('SET FOREIGN_KEY_CHECKS = 0');
    $this->conn->query('TRUNCATE TABLE comments');
    $this->conn->query('TRUNCATE TABLE posts');
    $this->conn->query('SET FOREIGN_KEY_CHECKS = 1');
}
```

> **为什么不用事务回滚？**  
> 由于集成测试通过 HTTP 请求调用接口，每个请求是独立的 PHP 进程，
> 无法共享数据库连接的事务。因此采用清空表的方案。
> 
> 如果后续重构为单入口架构，可以改用事务回滚提升性能。

### 测试间隔离

- **单元测试**：使用 `@runInSeparateProcess` 注解，确保 `exit` 不影响其他测试
- **集成测试**：每个测试前重置 HTTP 客户端状态（Cookie 等），清空数据库

## 会话鉴权 Mock 方法

### 方案一：真实登录（推荐用于集成测试）

通过调用登录接口建立真实会话，HTTP 客户端自动维护 Cookie：

```php
// 在测试中调用
$this->loginAsAdmin();

// 之后的请求会自动携带会话 Cookie
$response = $this->apiGet('admin/stats.php');
$this->assertTrue($response->isSuccessful());
```

**实现原理**：
1. `HttpClient` 类自动管理 Cookie Jar
2. 调用 `login.php` 接口获取 Session Cookie
3. 后续请求自动携带 Cookie
4. `logout()` 方法重置 Cookie

**优点**：
- 最接近真实场景
- 测试完整的登录流程
- 不需要修改生产代码

**缺点**：
- 依赖登录接口的正确性
- 每个测试需要登录（但可以复用）

### 方案二：直接设置 Session（单元测试用）

在单元测试中，可以直接设置 `$_SESSION` 变量：

```php
/**
 * @runInSeparateProcess
 */
public function testAdminAccess(): void
{
    session_start();
    $_SESSION['is_admin'] = true;
    
    // 调用受保护的函数
    check_admin_auth(); // 不会返回 401
}
```

### 方案三：伪造 Session Cookie（高级）

如果需要更精细的控制，可以手动构造 Session ID Cookie：

```php
// 在测试中设置指定的 Session ID
$this->http->setCookie('PHPSESSID', 'test-session-id');
```

然后在服务器端通过 Session 存储验证权限。

## 测试基类详解

### TestCase（基础测试类）

提供数据库操作能力：

- `$this->conn`：数据库连接
- `$this->createPost()`：创建测试帖子
- `$this->createComment()`：创建测试评论
- `$this->getPostCount()`：获取帖子数量
- `$this->getCommentCount()`：获取评论数量
- `$this->truncateAllTables()`：清空所有表

### IntegrationTestCase（集成测试基类）

继承自 TestCase，额外提供 HTTP 测试能力：

- `$this->http`：HTTP 客户端实例
- `$this->apiGet()`：发送 GET 请求
- `$this->apiPost()`：发送 POST 请求（JSON）
- `$this->apiPut()`：发送 PUT 请求（JSON）
- `$this->apiDelete()`：发送 DELETE 请求
- `$this->loginAsAdmin()`：模拟管理员登录
- `$this->logout()`：登出

**生命周期**：
1. `setUpBeforeClass()`：启动 PHP 内置服务器、初始化数据库表
2. `setUp()`：清空数据表、创建 HTTP 客户端
3. 执行测试方法
4. `tearDown()`：关闭数据库连接
5. `tearDownAfterClass()`：停止 PHP 服务器

## 关键测试场景说明

### 1. 发帖必填校验（PostsTest）

```php
public function testCreatePostMissingTitle(): void
{
    $response = $this->apiPost('posts.php', [
        'author' => '测试作者',
        'content' => '测试帖子内容',
    ]);
    
    $this->assertEquals(400, $response->getStatusCode());
    $this->assertEquals('All fields are required', $response->getError());
}
```

覆盖场景：缺 title、缺 author、缺 content、全空、空白字符。

### 2. 分页参数非法/越界（PostsTest）

- 非法值（非数字）→ 自动修正为 1
- 0 / 负数 → 自动修正为 1
- 超过总页数 → 返回空数组（不修正页码）

### 3. 帖子详情 ID 非法/不存在（PostTest）

- 缺失 ID → 400 Invalid ID
- 非数字 ID → 400 Invalid ID
- 不存在的 ID → 404 Post not found
- SQL 注入字符串 → 400（is_numeric 过滤）

### 4. 评论 post_id 无效（CommentsTest）

- post_id = 0 → 400 Invalid input
- post_id 负数 → 400 Invalid input
- 缺少 post_id → 400 Invalid input
- post_id 对应帖子不存在 → 500（外键约束失败，可改进为 400）

### 5. 管理员接口未登录（Admin*Test）

所有管理员接口都验证了未登录返回 401：

```php
public function testAdminPostsWithoutLoginReturns401(): void
{
    $response = $this->apiDelete('admin/posts.php', ['id' => 1]);
    
    $this->assertEquals(401, $response->getStatusCode());
    $this->assertEquals('Unauthorized', $response->getError());
}
```

### 6. 删帖级联删除评论（AdminPostsTest）

```php
public function testDeletePostCascadesComments(): void
{
    $postId = $this->createPost('测试帖子', '内容', '作者');
    $this->createComment($postId, '评论者1', '评论1');
    $this->createComment($postId, '评论者2', '评论2');
    
    $this->apiDelete('admin/posts.php', ['id' => $postId]);
    
    $this->assertEquals(0, $this->getPostCount());
    $this->assertEquals(0, $this->getCommentCount());
}
```

验证数据库的 `ON DELETE CASCADE` 外键约束生效。

## CI 集成方案

### GitHub Actions 示例

在 `.github/workflows/ci.yml` 中添加后端测试 Job：

```yaml
jobs:
  backend-test:
    name: Backend Tests
    runs-on: ubuntu-latest
    
    services:
      mysql:
        image: mysql:5.7
        env:
          MYSQL_DATABASE: forum_test
          MYSQL_ROOT_PASSWORD: root_password_secure
        ports:
          - 3306:3306
        options: >-
          --health-cmd="mysqladmin ping -h localhost"
          --health-interval=10s
          --health-timeout=5s
          --health-retries=3
    
    steps:
      - uses: actions/checkout@v4
      
      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'
          extensions: mysqli
          tools: composer
      
      - name: Install dependencies
        run: composer install --prefer-dist --no-progress
        working-directory: backend
      
      - name: Run tests
        run: vendor/bin/phpunit --testdox
        working-directory: backend
        env:
          DB_HOST: 127.0.0.1
          DB_NAME: forum_test
          DB_USER: root
          DB_PASS: root_password_secure
```

### Docker 方式 CI

```yaml
jobs:
  backend-test:
    name: Backend Tests (Docker)
    runs-on: ubuntu-latest
    
    steps:
      - uses: actions/checkout@v4
      
      - name: Run tests in Docker
        run: |
          cd backend
          docker-compose -f docker-compose.test.yml up --exit-code-from test_runner
          docker-compose -f docker-compose.test.yml down
```

### 测试报告

可以生成 JUnit 格式的测试报告用于 CI 展示：

```bash
vendor/bin/phpunit --log-junit test-results.xml
```

在 GitHub Actions 中可以配合 ` EnricoMi/publish-unit-test-result-action` 使用。

## 扩展测试的最佳实践

### 添加新的集成测试

1. 在 `tests/Integration/` 下创建测试类
2. 继承 `IntegrationTestCase`
3. 测试方法以 `test` 开头
4. 每个测试独立准备数据，不依赖其他测试的状态

```php
namespace Tests\Integration;

use Tests\IntegrationTestCase;

class NewFeatureTest extends IntegrationTestCase
{
    public function testSomething(): void
    {
        // 准备数据
        $postId = $this->createPost();
        
        // 执行操作
        $response = $this->apiGet('some-endpoint.php', ['id' => $postId]);
        
        // 断言结果
        $this->assertTrue($response->isSuccessful());
    }
}
```

### 添加新的单元测试

1. 在 `tests/Unit/` 下创建测试类
2. 继承 `PHPUnit\Framework\TestCase`
3. 如果测试的函数会调用 `exit`，使用 `@runInSeparateProcess` 注解

### 测试数据准备

使用测试基类提供的辅助方法创建测试数据，不要硬编码 ID：

```php
// ✅ 好的做法
$postId = $this->createPost('标题', '内容', '作者');
$response = $this->apiGet('post.php', ['id' => $postId]);

// ❌ 不好的做法
$response = $this->apiGet('post.php', ['id' => 1]); // 可能因为自增 ID 变化而失败
```

## 常见问题

### Q: 为什么不直接 include PHP 文件进行测试？

A: 因为现有代码是过程式的，直接调用 `exit` 终止脚本执行。
如果在 PHPUnit 主进程中 include，会导致整个测试进程退出。
使用独立进程（HTTP 方式）可以隔离每个请求的执行环境。

### Q: 测试速度慢怎么办？

A: 当前方案的瓶颈主要是每个测试前清空表。可以考虑：
1. 使用内存数据库（SQLite），但需要确保 SQL 语法兼容
2. 改用事务回滚（需要重构为单入口架构）
3. 合并相关测试，减少清空次数

### Q: 如何调试测试失败？

A: 
1. 查看响应体：`echo $response->getBody();`
2. 查看 stderr：`echo $response->getStderr();`
3. 使用 `--filter` 只运行单个测试
4. 在接口代码中临时添加 `error_log()` 输出

### Q: 可以在 Windows 上运行吗？

A: 可以。推荐使用 Docker 方式运行，已提供 `run-tests.ps1` 脚本。
也可以安装 WSL2 + PHP 本地运行。

## 配置说明

### 环境变量

所有配置都支持通过环境变量覆盖：

| 变量名 | 默认值 | 说明 |
|--------|--------|------|
| `DB_HOST` | `127.0.0.1` | 数据库主机 |
| `DB_NAME` | `forum_test` | 数据库名 |
| `DB_USER` | `root` | 数据库用户名 |
| `DB_PASS` | `root_password_secure` | 数据库密码 |
| `ADMIN_USER` | `admin` | 管理员用户名 |
| `ADMIN_PASS` | `123456` | 管理员密码 |

### phpunit.xml 配置

- `bootstrap="tests/bootstrap.php"`：指定引导文件
- `backupGlobals="false"`：不备份全局变量（提升性能）
- `colors="true"`：彩色输出
- `testdox="true"`：以可读格式显示测试名称

## 生产代码改动说明

为了支持测试，对 `config.php` 做了最小改动：

**改动前**：
```php
define('DB_HOST', 'db');
define('DB_NAME', 'www.17speed.vip');
```

**改动后**：
```php
define('DB_HOST', getenv('DB_HOST') ?: 'db');
define('DB_NAME', getenv('DB_NAME') ?: 'www.17speed.vip');
```

这样测试环境可以通过环境变量切换数据库，而生产环境行为保持不变。
