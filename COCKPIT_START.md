# 🚁 虚拟座舱 - 立即开始

> 5 分钟快速部署类似大疆司空2的虚拟座舱系统

## 📋 前置条件

- ✅ PHP 7.4+
- ✅ Composer
- ✅ Node.js 16+
- ✅ 声网账号（免费注册：https://console.agora.io/）

## 🎯 三步部署

### 第一步：安装依赖（2分钟）

```bash
# 后端：安装声网 PHP SDK
composer require agora/rtc-token-builder

# 前端：已包含在项目中，无需额外安装
```

### 第二步：配置环境（2分钟）

**后端配置**（编辑 `.env`）：

```ini
agora.app_id = "你的声网AppID"
agora.app_certificate = "你的声网AppCertificate"
```

**前端配置**（编辑 `.env.production`）：

```ini
VITE_AXIOS_AGORA_URL=http://your-domain.com/api/agora_token/generate
VITE_AGORA_CABIN_APPID=你的声网AppID
VITE_AGORA_DRONE_APPID=你的声网AppID
VITE_AGORA_CABIN_CHANNEL=cabin
VITE_AGORA_DRONE_CHANNEL=drone
```

> 💡 提示：从声网控制台获取 App ID 和 App Certificate

### 第三步：构建部署（1分钟）

```bash
# 构建前端
npm run build

# 前端产物已自动部署到 public/ 目录
# 后端无需额外操作，直接可用
```

## ✅ 验证部署

### 测试 Token 服务

```bash
curl -X POST http://your-domain.com/api/agora_token/generate \
  -H "Content-Type: application/json" \
  -d '{"channelName":"cabin","uid":"12345","tokenExpireTs":3600,"privilegeExpireTs":3600,"serviceRtc":{"enable":true,"role":1}}'
```

**预期响应**：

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

### 打开虚拟座舱

1. 访问飞行空间页面
2. 点击右下角蓝色圆形按钮
3. 虚拟座舱全屏打开 ✨

## 🎮 功能演示

### 1. 选择设备

在"设备选择"卡片中：
- 选择机场
- 查看无人机连接状态

### 2. 开始直播

在"视频回传"卡片中：
- 选择"机舱"或"飞行器"
- 点击"开始直播"
- 等待 3-10 秒，视频画面出现

### 3. 查看仪表

在"飞行仪表"卡片中：
- 实时查看高度、速度、姿态
- 查看经纬度、云台角度
- 查看电池、GPS、飞行模式

### 4. 远程控制

在"飞行控制"卡片中：
- 点击"进入 DRC"激活远程控制
- 使用任务控制（暂停/恢复/终止）
- 使用返航控制（一键返航/取消）
- 使用权限控制（抢夺飞行权/负载权）

## 🐛 常见问题

### Q1: Token 生成失败

**解决方案**：
```bash
# 检查 SDK 是否安装
composer show agora/rtc-token-builder

# 检查配置
cat .env | grep agora

# 重新安装
composer require agora/rtc-token-builder --ignore-platform-reqs
```

### Q2: 视频流无法连接

**解决方案**：
1. 检查 MQTT 是否已连接（浏览器控制台）
2. 检查设备是否在线（设备选择卡片）
3. 检查 Token 是否有效（控制台 Agora 日志）
4. 重启直播

### Q3: 仪表盘无数据

**解决方案**：
1. 等待 3-5 秒（OSD 数据有延迟）
2. 检查是否已订阅无人机 OSD
3. 检查无人机是否正在推送数据

### Q4: DRC 无法进入

**解决方案**：
1. 检查无人机是否已连接
2. 检查 MQTT 是否已连接
3. 查看浏览器控制台错误信息

## 📚 完整文档

- [虚拟座舱部署指南](docs/虚拟座舱部署指南.md) - 详细部署步骤
- [声网SDK安装指南](docs/声网SDK安装指南.md) - SDK 安装说明
- [虚拟座舱开发总结](docs/虚拟座舱开发总结.md) - 技术架构
- [虚拟座舱验收清单](docs/虚拟座舱验收清单.md) - 测试清单
- [虚拟座舱二次开发完整方案](虚拟座舱二次开发完整方案.md) - 完整方案
- [声网与大疆上云API调用清单](声网与大疆上云API调用清单.md) - API 清单

## 🎯 下一步

### 短期优化（1-2 周）
- [ ] 增加虚拟摇杆（DRC 飞行控制）
- [ ] 增加云台控制滑杆
- [ ] 增加视频录制功能
- [ ] 增加截图功能

### 中期优化（1-2 月）
- [ ] RTSP 接入
- [ ] 多机位切换
- [ ] 姿态球组件
- [ ] 地图小窗

### 长期优化（3-6 月）
- [ ] 录制回放
- [ ] 多用户协同
- [ ] AI 分析
- [ ] 移动端适配

## 💡 开发提示

### 查看 MQTT 消息

```javascript
// 浏览器控制台
mqttStore.isConnected        // 连接状态
mqttStore.subscribedTopics   // 已订阅主题
mqttStore.deviceOsds         // 设备 OSD
mqttStore.droneOsds          // 无人机 OSD
```

### 查看声网状态

```javascript
// 浏览器控制台
liveService.getStatus()      // 直播状态
liveService.getRetryInfo()   // 重试信息
```

### 手动测试 API

```bash
# 生成 Token
curl -X POST http://localhost/api/agora_token/generate \
  -H "Content-Type: application/json" \
  -d '{"channelName":"test","uid":"123","tokenExpireTs":3600,"privilegeExpireTs":3600,"serviceRtc":{"enable":true,"role":1}}'
```

## 🔐 安全提醒

1. ⚠️ **不要在前端暴露 App Certificate**
2. ⚠️ **生产环境必须使用 HTTPS**
3. ⚠️ **Token 过期时间建议 1-2 小时**
4. ⚠️ **增加用户权限验证**

## 📞 获取帮助

遇到问题？请提供：
1. 浏览器控制台完整日志
2. 后端日志（`runtime/log/`）
3. MQTT 连接状态
4. 声网 App ID（不要提供 Certificate）

---

**祝你使用愉快！** 🎉

如有问题，请查阅完整文档或联系技术支持。
