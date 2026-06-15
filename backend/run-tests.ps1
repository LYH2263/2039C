# 后端测试运行脚本 (Windows PowerShell)
# 使用 Docker 运行 PHPUnit 测试
# 用法：.\run-tests.ps1 [test-filter]

param(
    [string]$Filter = ""
)

$ErrorActionPreference = "Stop"
$ScriptDir = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $ScriptDir

Write-Host "🚀 Starting test environment..." -ForegroundColor Cyan

# 构建测试镜像
docker-compose -f docker-compose.test.yml build test_runner

# 运行测试
if ($Filter) {
    Write-Host "🧪 Running filtered tests: $Filter" -ForegroundColor Yellow
    docker-compose -f docker-compose.test.yml run --rm test_runner sh -c "cd /app && php vendor/bin/phpunit --testdox --filter '$Filter'"
} else {
    Write-Host "🧪 Running all tests..." -ForegroundColor Yellow
    docker-compose -f docker-compose.test.yml run --rm test_runner sh -c "cd /app && php vendor/bin/phpunit --testdox"
}

$ExitCode = $LASTEXITCODE

# 清理
docker-compose -f docker-compose.test.yml down

Write-Host ""
if ($ExitCode -eq 0) {
    Write-Host "✅ All tests passed!" -ForegroundColor Green
} else {
    Write-Host "❌ Some tests failed (exit code: $ExitCode)" -ForegroundColor Red
}

exit $ExitCode
