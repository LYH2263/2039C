#!/bin/bash

# 后端测试运行脚本
# 使用 Docker 运行 PHPUnit 测试
# 用法：./run-tests.sh [test-filter]

set -e

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

echo "🚀 Starting test environment..."

# 构建测试镜像
docker-compose -f docker-compose.test.yml build test_runner

# 运行测试
if [ -n "$1" ]; then
    echo "🧪 Running filtered tests: $1"
    docker-compose -f docker-compose.test.yml run --rm test_runner sh -c "cd /app && php vendor/bin/phpunit --testdox --filter '$1'"
else
    echo "🧪 Running all tests..."
    docker-compose -f docker-compose.test.yml run --rm test_runner sh -c "cd /app && php vendor/bin/phpunit --testdox"
fi

EXIT_CODE=$?

# 清理
docker-compose -f docker-compose.test.yml down

echo ""
if [ $EXIT_CODE -eq 0 ]; then
    echo "✅ All tests passed!"
else
    echo "❌ Some tests failed (exit code: $EXIT_CODE)"
fi

exit $EXIT_CODE
