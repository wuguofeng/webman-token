# Packagist 发布检查清单

`satoken/satoken` 与 `satoken/webman` 是两个独立的 Composer 包，托管在同一个 monorepo
（根 `composer.json` 名为 `satoken/satoken-monorepo`，type=project，不发布）。由于 Packagist
按「仓库根 composer.json」识别包，两个库包需要**拆分到各自独立的 Git 仓库**后再注册到 Packagist。

## 0. 发布前检查（当前全部通过）

- [x] 三个 `composer.json` 均通过 `composer validate --strict`（根 / 核心包 / webman 包）
- [x] `satoken/webman` 正确声明依赖：`satoken/satoken: ^1.0`、`webman/redis: ^1.0 || ^2.0`、
      `workerman/webman-framework: ^1.5 || ^2.0`
- [x] 两包均声明 branch-alias：`dev-main` → `1.0.x-dev`（开发期用 `^1.0` 即可解析）
- [x] `LICENSE`（Apache-2.0 全文）位于仓库根
- [x] `CHANGELOG.md` 存在
- [x] PHPUnit：237 tests / 861 assertions 通过（行覆盖 57.09%）
- [x] 在 webman-demo 中实测集成通过

## 1. 拆分独立仓库（subtree split）

在发布机上（需有 GitHub 仓库与写权限）执行：

```bash
# 核心包
git subtree split -P packages/satoken -b split-satoken
git push -f <github:satoken/satoken> split-satoken:main

# webman 包
git subtree split -P packages/satoken-webman -b split-webman
git push -f <github:satoken/webman> split-webman:main
```

拆分后清理本地分支：

```bash
git branch -D split-satoken split-webman
```

### 已执行（2026-08-06）

- [x] 核心包拆分并推送至 `https://github.com/wuguofeng/satoken`（main 含 README/LICENSE，分支-alias 生效）
- [x] webman 包拆分并推送至 `https://github.com/wuguofeng/satoken-webman`
- [x] 两个仓库均已打 `v1.0.0` tag
- [ ] Packagist 注册（见第 3 节，需人工在 packagist.org 完成）

## 2. 打 tag

两个仓库各自打一致的语义化版本（1:1 对齐，缺一不可）：

```bash
git tag v1.0.0
git push origin v1.0.0
```

> 打 tag 前确认 `satoken/webman` 对 `satoken/satoken` 的约束 `^1.0` 与目标版本匹配。

## 3. 注册 Packagist

1. 在 [packagist.org](https://packagist.org) 登录 GitHub 账号
2. 分别 Submit：`satoken/satoken`、`satoken/webman` 两个仓库 URL
3. 为两个包都开启 GitHub Hook / Webhook（Packagist 自动更新）

## 4. 发布后验证

```bash
composer create-project --prefer-dist  # 或直接在空项目：
composer require satoken/satoken        # 验证核心包可安装
composer require satoken/webman         # 验证集成包可安装（自动带出核心包 + webman 依赖）
```

在测试项目里运行一个最小登录/校验冒烟用例。

## 5. 收尾

- [ ] 更新 `ROADMAP.md`：v1.0.0 标记 ✅，M6 全部勾选
- [ ] 更新 `docs/install.md`：安装命令由 path 仓库改为 `composer require satoken/webman`
- [ ] 更新 `CHANGELOG.md`：将 `[1.0.0] - 待发布` 改为实际发布日期
