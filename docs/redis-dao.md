# Redis 持久层

webman 集成包提供基于 `webman/redis`（Illuminate\Redis）的持久层实现：

```text
SaToken\Webman\Dao\SaTokenDaoForRedis
```

适用于 workerman **多进程 / 多实例分布式**场景 —— 所有 worker 共享同一份 Redis 数据，
保证会话一致（内存实现只对单进程有效）。

## 启用

在 `config/plugin/satoken/app.php`：

```php
'dao' => 'redis',
```

默认读取 `config/redis.php` 的 `default` 连接。

## 指定连接 / key 前缀

```php
use SaToken\Webman\Dao\SaTokenDaoForRedis;

'dao' => fn() => new SaTokenDaoForRedis('cache'),          // 指定连接名
'dao' => fn() => new SaTokenDaoForRedis('default', 'app:'), // key 统一前缀
```

也可以注入自定义客户端对象 / 工厂（便于测试）：

```php
'dao' => fn() => new SaTokenDaoForRedis(fn() => Redis::connection('cache')),
```

## 数据结构

所有 key 均带 `satoken:` 前缀，与账号体系、会话类型对应：

| Key | 说明 |
|---|---|
| `satoken:login:token:{tokenValue}` | 登录 token → 账号 id（`login` 体系） |
| `satoken:login:session:{sessionId}` | 账号 Session |
| `satoken:login:token-session:{tokenValue}` | Token Session |
| `satoken:admin:token:{tokenValue}` | `admin` 体系的 token |

设置 `keyPrefix` 后，以上 key 会统一追加前缀，例如 `app:satoken:login:token:...`。

## 实现说明

- **缺失 key 语义**：兼容 phpredis（`get` 返回 `false`、`ttl` 返回 `-2`）与 predis
  （`get` / `ttl` 返回 `null`）两种客户端，统一解析为「无此 key」（`get` → `null`，
  `getTimeout` → `-2`）。
- 连接对象从 `support\Redis::connection()` 获取，经由 webman/redis 连接池管理，协程安全。

## 其它框架

核心包 `SaToken\Dao\SaTokenDao` 为接口（契约），任意框架只需实现并注入即可：

```php
class MyDao implements SaToken\Dao\SaTokenDao
{
    // get / set / update / delete / getTimeout / updateTimeout ...
    // getObject / setObject / searchData / init / destroy ...
}
```

然后：

```php
SaManager::setSaTokenDao(new MyDao());
```

## 测试

`tests/RedisDaoModuleTest.php` 使用 FakeRedisClient 覆盖全部 DAO 方法；
`tests/RedisDaoRealRedisTest.php` 在本地 Redis 可用时（`redis-cli ping`）自动执行真实读写。
