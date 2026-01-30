# 声网 PHP SDK 安装指南

## 快速安装

在项目根目录执行：

```bash
composer require agora/rtc-token-builder
```

## 验证安装

```bash
composer show agora/rtc-token-builder
```

预期输出：

```
name     : agora/rtc-token-builder
descrip. : Agora RTC Token Builder
versions : * 1.0.0
...
```

## 使用示例

```php
<?php

use Agora\RtcTokenBuilder;

$appId = "你的AppID";
$appCertificate = "你的AppCertificate";
$channelName = "cabin";
$uid = 12345;
$role = 1; // 1=主播, 2=观众
$privilegeExpiredTs = time() + 3600; // 1小时后过期

$token = RtcTokenBuilder::buildTokenWithUid(
    $appId,
    $appCertificate,
    $channelName,
    $uid,
    $role,
    $privilegeExpiredTs
);

echo "Token: " . $token;
```

## 常见问题

### Q1: composer 安装失败

**症状**：`composer require` 报错

**解决方案**：
1. 检查 PHP 版本（需要 PHP 7.0+）：`php -v`
2. 更新 composer：`composer self-update`
3. 清除缓存：`composer clear-cache`
4. 重试安装

### Q2: 找不到 Agora 命名空间

**症状**：`Class 'Agora\RtcTokenBuilder' not found`

**解决方案**：
1. 确认已安装：`composer show agora/rtc-token-builder`
2. 重新生成 autoload：`composer dump-autoload`
3. 检查 `vendor/autoload.php` 是否被正确引入

### Q3: Token 生成失败

**症状**：生成的 Token 无法使用

**解决方案**：
1. 检查 App ID 和 App Certificate 是否正确
2. 检查 uid 类型（必须是整数）
3. 检查过期时间戳（必须是未来时间）

## 官方文档

- GitHub: https://github.com/AgoraIO/Tools/tree/master/DynamicKey/AgoraDynamicKey/php
- 声网文档: https://docs.agora.io/cn/video-calling/develop/authentication-workflow
