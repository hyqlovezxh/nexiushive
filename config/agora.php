<?php

/**
 * 声网（Agora）配置
 * 用于虚拟座舱直播功能
 */
return [
    // 声网 App ID（从声网控制台获取）
    'app_id' => env('agora.app_id', ''),

    // 声网 App Certificate（从声网控制台获取，用于生成 Token）
    'app_certificate' => env('agora.app_certificate', ''),

    // 融合 CDN 直播 RESTful API 配置（可选）
    'customer_id' => env('agora.customer_id', ''),
    'customer_secret' => env('agora.customer_secret', ''),

    // Token 默认过期时间（秒）
    'token_expire_time' => 3600,

    // 权限默认过期时间（秒）
    'privilege_expire_time' => 3600,
];
