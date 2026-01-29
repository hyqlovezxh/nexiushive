# 虚拟座舱文件清单

## 📁 新增文件列表

### 前端组件（7个文件）

```
src/views/backend/flightSpace/cockpit/
├── index.vue                          # 座舱主容器（全屏界面）
└── components/
    ├── OfflineBanner.vue              # 离线提示横幅
    ├── DeviceSelector.vue             # 设备选择器（机场/无人机）
    ├── VideoPane.vue                  # 视频播放面板（声网 RTC）
    ├── InstrumentPane.vue             # 飞行仪表盘（12项数据）
    └── ControlPane.vue                # 飞行控制面板（DRC/任务/返航）
```

### 后端服务（2个文件）

```
app/api/controller/
└── AgoraToken.php                     # Token 生成服务（单个/批量）

config/
└── agora.php                          # 声网配置文件
```

### 文档（7个文件）

```
docs/
├── 虚拟座舱部署指南.md                 # 详细部署步骤、配置说明、故障排查
├── 声网SDK安装指南.md                  # PHP SDK 安装和使用
├── 虚拟座舱开发总结.md                 # 技术架构、已完成工作、后续计划
└── 虚拟座舱验收清单.md                 # 完整测试清单（10大类、100+测试项）

根目录/
├── README_COCKPIT.md                  # 快速开始指南
├── COCKPIT_START.md                   # 5分钟快速部署
├── COCKPIT_FILES.md                   # 本文件（文件清单）
└── .env.cockpit.example               # 环境变量配置示例
```

### 修改的文件（1个文件）

```
src/views/backend/flightSpace/
└── index.vue                          # 增加虚拟座舱入口按钮
```

## 📊 统计信息

- **新增文件**：17 个
- **修改文件**：1 个
- **代码行数**：约 2500+ 行
- **文档字数**：约 15000+ 字

## 🎯 核心功能

### 前端功能

1. **座舱 UI**（index.vue）
   - 全屏显示
   - 离线可进入
   - 响应式布局

2. **设备管理**（DeviceSelector.vue）
   - 机场选择
   - 无人机检测
   - 在线状态显示

3. **视频回传**（VideoPane.vue）
   - 声网 RTC 集成
   - 机舱/飞行器双模式
   - 自动重连
   - 错误处理

4. **飞行仪表**（InstrumentPane.vue）
   - 12 项实时数据
   - 高度、速度、姿态
   - 经纬度、云台角度
   - 电池、GPS、模式

5. **飞行控制**（ControlPane.vue）
   - DRC 模式（进入/退出）
   - 任务控制（暂停/恢复/终止）
   - 返航控制（一键返航/取消）
   - 权限控制（抢夺飞行权/负载权）
   - 相机控制（切换相机）

### 后端功能

1. **Token 生成**（AgoraToken.php）
   - 单个 Token 生成
   - 批量 Token 生成
   - 错误处理
   - 参数验证

2. **配置管理**（agora.php）
   - App ID 配置
   - App Certificate 配置
   - 融合 CDN 配置（可选）
   - 默认过期时间

## 🔗 依赖关系

### 前端依赖（已存在）

- Vue 3
- TypeScript
- Pinia
- Element Plus
- Agora RTC SDK
- MQTT.js

### 后端依赖（需安装）

```bash
composer require agora/rtc-token-builder
```

### 复用的现有模块

- `src/services/liveService.ts` - 直播服务
- `src/stores/mqtt.ts` - MQTT Store
- `src/config/disposition.ts` - 配置管理
- `src/utils/mqttSdk.ts` - MQTT 操作封装

## 📝 配置文件

### 后端配置（.env）

```ini
agora.app_id = "你的AppID"
agora.app_certificate = "你的AppCertificate"
agora.customer_id = ""
agora.customer_secret = ""
```

### 前端配置（.env.production）

```ini
VITE_AXIOS_AGORA_URL=http://your-domain.com/api/agora_token/generate
VITE_AGORA_CABIN_APPID=你的AppID
VITE_AGORA_DRONE_APPID=你的AppID
VITE_AGORA_CABIN_CHANNEL=cabin
VITE_AGORA_DRONE_CHANNEL=drone
```

## 🚀 部署步骤

1. **安装依赖**
   ```bash
   composer require agora/rtc-token-builder
   ```

2. **配置环境**
   - 编辑 `.env`（后端）
   - 编辑 `.env.production`（前端）

3. **构建前端**
   ```bash
   npm run build
   ```

4. **测试验证**
   ```bash
   curl -X POST http://your-domain.com/api/agora_token/generate \
     -H "Content-Type: application/json" \
     -d '{"channelName":"cabin","uid":"12345","tokenExpireTs":3600,"privilegeExpireTs":3600,"serviceRtc":{"enable":true,"role":1}}'
   ```

## 📖 文档导航

### 快速开始
- [COCKPIT_START.md](COCKPIT_START.md) - 5分钟快速部署

### 详细文档
- [虚拟座舱部署指南](docs/虚拟座舱部署指南.md) - 完整部署步骤
- [声网SDK安装指南](docs/声网SDK安装指南.md) - SDK 安装说明
- [虚拟座舱开发总结](docs/虚拟座舱开发总结.md) - 技术架构和总结

### 测试验收
- [虚拟座舱验收清单](docs/虚拟座舱验收清单.md) - 完整测试清单

### 技术方案
- [虚拟座舱二次开发完整方案](虚拟座舱二次开发完整方案.md) - 完整技术方案
- [声网与大疆上云API调用清单](声网与大疆上云API调用清单.md) - API 调用清单

## ✅ 验收标准

- [ ] 所有文件已创建
- [ ] 后端 Token 服务可用
- [ ] 前端座舱可打开
- [ ] 视频直播可正常播放
- [ ] 仪表盘数据实时更新
- [ ] DRC 模式可正常进入
- [ ] 所有控制按钮可用
- [ ] 文档完整准确

## 🎯 后续扩展

### M5：RTSP 接入（可选）
- 流媒体网关部署
- RTSP 源管理
- 浏览器播放支持

### M6：融合 CDN（可选）
- 录制回放
- 域名管理
- Webhook 事件
- 统计分析

### M7：UI 增强
- 虚拟摇杆
- 云台控制滑杆
- 姿态球组件
- 地图小窗

---

**文件清单生成时间**：2026-01-29  
**版本**：v1.0.0  
**状态**：已完成 M1-M4，待扩展 M5-M7
