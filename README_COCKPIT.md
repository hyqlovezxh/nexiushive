# 虚拟座舱快速开始

> 类似大疆司空2的无人机远程控制和直播回传系统

## 🚀 快速开始（5分钟）

### 1. 安装声网 PHP SDK

```bash
composer require agora/rtc-token-builder
```

### 2. 配置环境变量

编辑 `.env` 文件：

```ini
# 声网配置（必填）
agora.app_id = "你的声网AppID"
agora.app_certificate = "你的声网AppCertificate"
```

编辑 `.env.production` 文件：

```ini
# Token 服务地址（指向本项目后端）
VITE_AXIOS_AGORA_URL=http://your-domain.com/api/agora_token/generate

# 声网 App ID
VITE_AGORA_CABIN_APPID=你的声网AppID
VITE_AGORA_DRONE_APPID=你的声网AppID

# 频道名
VITE_AGORA_CABIN_CHANNEL=cabin
VITE_AGORA_DRONE_CHANNEL=drone
```

### 3. 构建前端

```bash
npm run build
# 或
pnpm build
```

### 4. 测试 Token 服务

```bash
curl -X POST http://your-domain.com/api/agora_token/generate \
  -H "Content-Type: application/json" \
  -d '{
    "channelName": "cabin",
    "uid": "12345",
    "tokenExpireTs": 3600,
    "privilegeExpireTs": 3600,
    "serviceRtc": {"enable": true, "role": 1}
  }'
```

预期响应：

```json
{
  "code": 0,
  "data": {
    "token": "007eJx...",
    "channelName": "cabin",
    "uid": "12345",
    "expireAt": 1234567890
  }
}
```

### 5. 打开虚拟座舱

1. 访问飞行空间页面
2. 点击右下角蓝色圆形按钮（Monitor 图标）
3. 虚拟座舱全屏打开

## ✨ 核心功能

### 📹 直播回传
- 支持机舱和飞行器双模式
- 声网 RTC 低延迟（< 500ms）
- 自动重连和错误恢复

### 📊 飞行仪表
- 实时显示 12 项飞行数据
- 高度、速度、姿态、GPS
- 云台角度、电池电量

### 🎮 远程控制（DRC）
- 任务控制：暂停/恢复/终止
- 返航控制：一键返航/取消
- 权限控制：抢夺飞行权/负载权
- 相机控制：切换相机

### 🔌 离线可进入
- 设备未连接也能打开座舱
- 适合开发调试和 UI 预览
- 所有控制按钮自动禁用

## 📁 项目结构

```
src/views/backend/flightSpace/cockpit/
├── index.vue                          # 座舱主容器
└── components/
    ├── OfflineBanner.vue              # 离线提示
    ├── DeviceSelector.vue             # 设备选择
    ├── VideoPane.vue                  # 视频播放
    ├── InstrumentPane.vue             # 飞行仪表
    └── ControlPane.vue                # 飞行控制

app/api/controller/
└── AgoraToken.php                     # Token 生成服务

config/
└── agora.php                          # 声网配置

docs/
├── 虚拟座舱部署指南.md                 # 详细部署步骤
├── 声网SDK安装指南.md                  # SDK 安装说明
└── 虚拟座舱开发总结.md                 # 开发总结
```

## 🔧 故障排查

### Token 生成失败

```bash
# 检查 SDK 是否安装
composer show agora/rtc-token-builder

# 检查配置
cat .env | grep agora

# 查看日志
tail -f runtime/log/*.log
```

### 视频流无法连接

1. 检查 MQTT 是否已连接（浏览器控制台）
2. 检查设备是否在线（设备选择卡片）
3. 检查声网 Token 是否有效（控制台 Agora 日志）

### DRC 无法进入

1. 检查无人机是否已连接
2. 检查 MQTT 是否已连接
3. 查看浏览器控制台错误信息

## 📚 详细文档

- [虚拟座舱部署指南](docs/虚拟座舱部署指南.md) - 完整部署步骤
- [声网SDK安装指南](docs/声网SDK安装指南.md) - SDK 安装说明
- [虚拟座舱开发总结](docs/虚拟座舱开发总结.md) - 技术架构和开发总结
- [虚拟座舱二次开发完整方案](虚拟座舱二次开发完整方案.md) - 完整技术方案
- [声网与大疆上云API调用清单](声网与大疆上云API调用清单.md) - API 调用清单

## 🎯 后续扩展

### 短期（1-2 周）
- [ ] 虚拟摇杆（DRC 飞行控制）
- [ ] 云台控制滑杆
- [ ] 视频录制功能
- [ ] 截图功能

### 中期（1-2 月）
- [ ] RTSP 接入
- [ ] 多机位切换
- [ ] 姿态球组件
- [ ] 地图小窗

### 长期（3-6 月）
- [ ] 录制回放
- [ ] 多用户协同
- [ ] AI 分析
- [ ] 移动端适配

## 🔐 安全建议

1. **不要在前端暴露 App Certificate**
2. **生产环境必须使用 HTTPS**
3. **Token 过期时间建议 1-2 小时**
4. **增加用户权限验证**

## 📞 技术支持

如遇到问题，请提供：
1. 浏览器控制台完整日志
2. 后端日志（`runtime/log/`）
3. MQTT 连接状态和订阅主题
4. 声网 App ID（不要提供 Certificate）

## 📄 许可证

本项目遵循原项目许可证。
