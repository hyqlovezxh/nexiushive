# 声网API & 大疆上云（上云机场直播API）调用清单（虚拟座舱）

面向本项目“虚拟座舱 / 直播回传 / 远程控制”的实际代码实现，整理需要用到的：
- 声网（Agora）RTC Token 与 Web SDK 调用
- 声网融合 CDN 直播 RESTful API（如需域名/录制/回调等能力）
- 大疆上云（Dock/机场/飞行器）MQTT：直播启动/停止、DRC 远控、OSD/状态订阅、航线任务下发

本文件会把“调用哪个 API、怎么拼参数、从哪里发、在哪接收、对应项目文件在哪里”写清楚，并给出可直接复制的请求/报文模板。

---

## 0. 快速定位：项目里现成的相关实现在哪里

### 0.1 前端（Web 端直接 MQTT + Agora 观看）
- 直播总控（启动/停止/订阅 Agora 轨道/错误处理/重试）：[liveService.ts](file:///www/wwwroot/jzfj.xyz/src/services/liveService.ts)
- 声网频道与 Token 刷新、把 Token 注入到 DJI 直播启动参数：[disposition.ts](file:///www/wwwroot/jzfj.xyz/src/config/disposition.ts)
- MQTT 操作封装（发布 services、订阅 services_reply/osd/state/drc）：[mqttSdk.ts](file:///www/wwwroot/jzfj.xyz/src/utils/mqttSdk.ts)
- MQTT Store（连接/订阅管理/DRC 心跳/DRC 控制报文/OSD 合并）：[mqtt.ts](file:///www/wwwroot/jzfj.xyz/src/stores/mqtt.ts)
- 应用启动时刷新声网 Token、初始化 MQTT：[App.vue](file:///www/wwwroot/jzfj.xyz/src/App.vue)

### 0.2 后端（ThinkPHP：航线任务/设备管理/接收上云 MQTT 回调）
- DJI MQTT 消息路由（events/osd/status 等）：[Main.php](file:///www/wwwroot/jzfj.xyz/extend/dji/Main.php)
- 航线任务下发（flighttask_prepare 等服务消息构建与 publish）：[Airline.php](file:///www/wwwroot/jzfj.xyz/extend/dji/Airline.php)
- publish() 本地发布通道（tcp://127.0.0.1:1884）：[common.php](file:///www/wwwroot/jzfj.xyz/app/common.php)

---

## 1. 名词与关键字段（必须统一）

### 1.1 DJI 设备标识
- `gateway_sn`：机场（Dock）SN，本项目常用字段名（例如 `disposition.djiDock.gateway_sn`）
- `device_sn` / `drone_sn`：飞行器 SN（例如 `disposition.device.device_sn`、`mqttStore.drone_sn`）

### 1.2 直播标识：video_id（非常重要）
本项目里 video_id 的拼法：
- 机场：`{gateway_sn}/{camera_index}/{video_index}`  
  例：`7CTXN3S00B08GE/165-0-7/normal-0`（见 [disposition.ts](file:///www/wwwroot/jzfj.xyz/src/config/disposition.ts#L106-L151)）
- 飞行器：`{device_sn}/{camera_index}/{video_index}`  
  例：`1581F6QAD247P00GJZWY/80-0-0/normal-0`

### 1.3 声网 RTC 关键字段
- `appId`：声网项目 App ID（前端通过 `VITE_AGORA_*_APPID` 注入）
- `channel`：频道名（本项目默认固定 `cabin` / `drone`，也支持按 SN 切换）
- `uid`：用户 ID（本项目默认固定 `12345`/`54321`，见 [disposition.ts](file:///www/wwwroot/jzfj.xyz/src/config/disposition.ts#L5-L57)）
- `token`：动态令牌（必须由“Token 服务”生成；本项目用 `VITE_AXIOS_AGORA_URL` 获取）

---

## 2. 声网（Agora）API：Token 服务 + Web RTC SDK（本项目必用）

> 现状：本项目前端会在启动时调用 `VITE_AXIOS_AGORA_URL` 来获取 token（见 [App.vue](file:///www/wwwroot/jzfj.xyz/src/App.vue#L63-L90)、[disposition.ts](file:///www/wwwroot/jzfj.xyz/src/config/disposition.ts#L59-L98)）。  
> 也就是说：你必须提供一个可用的 Token HTTP 服务（可以是本项目后端新增接口，也可以是独立服务）。

### 2.1 Token HTTP 服务（你需要提供的接口）

> 校对结论：这一节描述的是“本项目自定义 Token 服务协议”，不属于声网官方 RESTful API。声网官方只规定“Token 的生成算法/凭证（App ID + App Certificate）”，并不规定你 Token Server 的 HTTP 入参/出参格式。

#### 2.1.1 请求（前端发起）
- **URL**：`POST ${VITE_AXIOS_AGORA_URL}`
- **Content-Type**：`application/json`
- **Body（本项目当前发法）**：

```json
{
  "channelName": "cabin",
  "uid": "12345",
  "tokenExpireTs": 3600,
  "privilegeExpireTs": 3600,
  "serviceRtc": { "enable": true, "role": 1 }
}
```

字段解释：
- `channelName`：声网频道名
- `uid`：用户 ID（字符串/数字都可，但你 Token 服务需一致处理）
- `tokenExpireTs`：Token 过期秒数（本项目用 3600）
- `privilegeExpireTs`：权限过期秒数（本项目用 3600）
- `serviceRtc.role`：
  - 推流端（无人机/机场侧）通常是“主播/发布者”
  - 观看端（浏览器虚拟座舱）是“观众/订阅者”
  - 本项目 Token 里 role=1，但观看端会在 join 前执行 `setClientRole('audience')`（见 [liveService.ts](file:///www/wwwroot/jzfj.xyz/src/services/liveService.ts#L159-L180)）

#### 2.1.2 响应（Token 服务返回）
前端期待的结构（从 [disposition.ts](file:///www/wwwroot/jzfj.xyz/src/config/disposition.ts#L70-L95) 可见取值路径为 `response.data.data.token`）：

```json
{
  "code": 0,
  "data": {
    "token": "007eJx..."
  }
}
```

#### 2.1.3 Token 服务内部要做什么（算法层面）
Token 服务需用：
- `APP_ID` + `APP_CERTIFICATE`
- `channelName`
- `uid`
- 过期时间戳
生成 RTC Token 并返回。

项目中目前没有 PHP 版 Token 生成实现（后端 app/ 下 grep 不到 agora/RtcTokenBuilder），所以这里把它作为“必须补齐的外部依赖”写清楚：你只要保证接口与响应格式匹配，上层就能工作。

### 2.2 前端观看端：Agora Web SDK 调用链（本项目已实现）

#### 2.2.1 初始化 Agora Client
位置：[liveService.ts](file:///www/wwwroot/jzfj.xyz/src/services/liveService.ts#L74-L90)

核心调用：
- `AgoraRTC.createClient({ mode: 'live', codec: 'h264' })`
- 绑定事件：
  - `connection-state-change`
  - `user-published` / `user-unpublished`
  - `network-quality`
  - `exception`

#### 2.2.2 加入频道（观看端必须设 audience）
位置：[liveService.ts](file:///www/wwwroot/jzfj.xyz/src/services/liveService.ts#L159-L179)

关键点：
- 先 `await client.setClientRole('audience')`
- 再 `await client.join(appId, channel, token, uid)`

#### 2.2.3 订阅无人机视频轨道
位置：同文件中 `handleUserPublished`（你可在文件内继续查找事件处理函数，入口在 `userPublished` 事件绑定处）

典型流程：
- `await client.subscribe(user, mediaType)`
- `user.videoTrack.play(domElement)`
- `user.audioTrack.play()`

---

## 3. 上云机场直播API（DJI 上云 MQTT）：直播启动/停止/切相机（本项目必用）

> 本项目“启动直播”不是走声网融合 CDN 的 RESTful API，而是走 DJI 上云 MQTT 的 `live_start_push`。  
> Web 端通过 MQTT 发布 `thing/product/{sn}/services` 指令，让 Dock/飞行器去推流；Web 端自己作为 Agora 观众加入频道观看。

### 3.1 MQTT Topic 规则（本项目用到的）
由 [mqttSdk.ts](file:///www/wwwroot/jzfj.xyz/src/utils/mqttSdk.ts#L19-L77) 与 [mqtt.ts](file:///www/wwwroot/jzfj.xyz/src/stores/mqtt.ts#L415-L427) 可归纳如下：

#### 3.1.1 服务下发与回复
- 下发服务：`thing/product/{sn}/services`
- 服务回复：`thing/product/{sn}/services_reply`

#### 3.1.2 事件与回复
- 事件上报：`thing/product/{sn}/events`
- 事件回复：`thing/product/{sn}/events_reply`

#### 3.1.3 OSD / State / 系统状态
- 属性（OSD）：`thing/product/{sn}/osd`
- 状态：`thing/product/{sn}/state`
- 系统拓扑状态：`sys/product/{sn}/status`

#### 3.1.4 DRC 远控通道
- 上行（设备 -> 云端）：`thing/product/{sn}/drc/up`
- 下行（云端 -> 设备）：`thing/product/{sn}/drc/down`

### 3.2 MQTT 报文“外层信封”格式（Web 端）
Web 端发 services 的统一格式（见 [mqttSdk.ts](file:///www/wwwroot/jzfj.xyz/src/utils/mqttSdk.ts#L19-L33)）：

```json
{
  "method": "live_start_push",
  "data": { "...": "..." },
  "timestamp": 1730000000000,
  "tid": "uuid",
  "bid": "uuid"
}
```

说明：
- `method`：DJI 服务名
- `data`：服务参数
- `timestamp`：毫秒
- `tid`：请求标识（后续在 `services_reply` 里用来匹配）
- `bid`：业务标识（项目里固定一次生成并复用也可）

### 3.3 直播启动：live_start_push（Agora 模式 / RTMP 模式）
调用入口：`DJIoperations.sendServices(sn, 'live_start_push', data)`  
位置：[liveService.ts](file:///www/wwwroot/jzfj.xyz/src/services/liveService.ts#L145-L155)

#### 3.3.1 Agora 模式（本项目默认）
数据构建位置：[disposition.ts](file:///www/wwwroot/jzfj.xyz/src/config/disposition.ts#L118-L173)

```json
{
  "url_type": 0,
  "url": "channel=cabin&sn=7CTXN3S00B08GE&token=ENCODED_TOKEN&uid=12345",
  "video_id": "7CTXN3S00B08GE/165-0-7/normal-0",
  "video_quality": 4
}
```

字段解释：
- `url_type`：直播协议类型（与 DJI Cloud API 文档一致）：
  - `0`：声网 Agora
  - `1`：RTMP
  - `3`：GB28181
  - `4`：WebRTC（仅部分文档版本/设备支持，且 WebRTC 只支持 WHIP 信令交互）
- `url`：一个 querystring 字符串，至少包含：
  - `channel`：Agora channel
  - `sn`：设备 SN
  - `token`：Agora token（必须 URL encode）
  - `uid`：Agora uid
- `video_id`：见本文 1.2
- `video_quality`：0=自适应，1=流畅，2=标清，3=高清，4=超清（本项目设置 0 或 4）

#### 3.3.2 RTMP 模式（可选：使用外部流媒体平台）
本项目也保留了 RTMP 路径（例如机舱流媒体直播），构建函数：
- `disposition.getDjiDockRtmpData(url)`：[disposition.ts](file:///www/wwwroot/jzfj.xyz/src/config/disposition.ts#L142-L162)

```json
{
  "url_type": 1,
  "url": "rtmp://example/live/xxx",
  "video_id": "7CTXN3S00B08GE/165-0-7/normal-0",
  "video_quality": 4
}
```

### 3.4 直播停止：live_stop_push
调用入口：`DJIoperations.sendServices(sn, 'live_stop_push', { video_id })`  
位置：[liveService.ts](file:///www/wwwroot/jzfj.xyz/src/services/liveService.ts#L218-L244)

请求 data：
```json
{ "video_id": "7CTXN3S00B08GE/165-0-7/normal-0" }
```

### 3.5 切相机：live_camera_change
调用入口：[liveService.ts](file:///www/wwwroot/jzfj.xyz/src/services/liveService.ts#L251-L258)  
底层命令模板（老版本示例）：[live.ts](file:///www/wwwroot/jzfj.xyz/src/config/live.ts#L161-L173)

```json
{
  "video_id": "7CTXN3S00B08GE/165-0-7/normal-0",
  "camera_position": 1
}
```

### 3.6 服务回复订阅：services_reply（你必须订阅，否则无法确认是否成功）
在启动直播时，本项目会：
- 订阅：`thing/product/{sn}/services_reply`（见 [mqttSdk.ts](file:///www/wwwroot/jzfj.xyz/src/utils/mqttSdk.ts#L62-L69)）
- 用 `tid` 匹配回复（见前端构造 tid）

你在排障时应重点看：
- `services_reply` 是否收到
- 回复里 `data.result` 是否为 0（成功）
- 回复里 `method` 与请求是否一致

---

## 4. 上云远程控制（DRC）：进入、心跳、下发控制、接收回传（本项目必用）

DRC 相关逻辑集中在 [mqtt.ts](file:///www/wwwroot/jzfj.xyz/src/stores/mqtt.ts)（约 540 行以后）。

### 4.1 进入 DRC 模式（Web 端准备阶段）
校对结论（重要）：DJI Cloud API 的 DRC 进入流程，通常需要先下发服务 `drc_mode_enter`，由设备侧返回“中继 MQTT Broker 的连接信息/鉴权信息”等（也允许你指定），然后再走 `drc/up`、`drc/down` 通道传输控制与高频 OSD。  
本项目当前的 `enterDrcMode` 只做了两件事（见 [mqtt.ts](file:///www/wwwroot/jzfj.xyz/src/stores/mqtt.ts#L543-L577)）：
- 订阅上行：`thing/product/{sn}/drc/up`
- 启动心跳：每 5 秒往 `thing/product/{sn}/drc/down` 发一次 `heart_beat`

你在二次开发时，建议把“进入 DRC 模式”补齐为三步：
- 第一步（服务下发）：`thing/product/{gateway_sn}/services`，`method=drc_mode_enter`（本项目已有封装但尚未调用：[mqttSdk.ts](file:///www/wwwroot/jzfj.xyz/src/utils/mqttSdk.ts#L120-L126)）
- 第二步（订阅通道）：订阅 `thing/product/{gateway_sn}/drc/up`
- 第三步（心跳保活）：向 `thing/product/{gateway_sn}/drc/down` 周期发送 `heart_beat`

注意：DJI 文档中 DRC 的 topic 占位符通常写作 `{gateway_sn}`。而本项目生成 topic 时使用的是变量 `drone_sn`（见 [mqtt.ts](file:///www/wwwroot/jzfj.xyz/src/stores/mqtt.ts#L553-L568) 与 [TopicPatterns](file:///www/wwwroot/jzfj.xyz/src/utils/mqtt/types.ts#L346-L368)）。请确保这里传入的 `sn` 实际上等于“文档意义上的 gateway_sn”，否则会出现“能连 MQTT 但 DRC 不通”的情况。

### 4.2 DRC 心跳（必须保持，否则设备可能退出 DRC）
心跳报文（见 [mqtt.ts](file:///www/wwwroot/jzfj.xyz/src/stores/mqtt.ts#L611-L639)）：

Topic：`thing/product/{sn}/drc/down`

```json
{
  "method": "heart_beat",
  "data": { "timestamp": 1730000000000 },
  "seq": 1
}
```

校对结论：DJI Cloud API 文档中 `heart_beat` 的 `seq` 标记为“废弃”，但带上通常也能兼容。本项目目前会递增 `seq` 发送（实现层面无冲突）。

### 4.3 下发 DRC 控制命令（摇杆/速度/云台等）
统一发送函数：`sendDrcCommand(method, data)`（见 [mqtt.ts](file:///www/wwwroot/jzfj.xyz/src/stores/mqtt.ts#L653-L676)）

Topic：`thing/product/{sn}/drc/down`

统一格式：
```json
{
  "method": "xxxx",
  "data": { "...": "..." },
  "seq": 2
}
```

你需要根据 DJI DRC 协议定义 `method` 与 `data` 的具体结构（例如：速度控制、姿态控制、云台控制）。项目已把“通道、序号、心跳、订阅”搭好。

### 4.4 接收 DRC 上行 OSD（设备回传的姿态/位置/速度）
消息处理入口：`handleDrcMessage`（见 [mqtt.ts](file:///www/wwwroot/jzfj.xyz/src/stores/mqtt.ts#L381-L410)）

当前实现会在收到 `drc/up` 且 `parsed.method === 'osd_info_push'` 时，把 `parsed.data` 合并进 `droneOsds[droneSn]`，字段映射包括：
- `latitude/longitude/height`
- `attitude_head`
- `speed_x/speed_y/speed_z`（合成水平/垂直速度）
- `gimbal_pitch/roll/yaw`

这意味着：虚拟座舱 UI 的仪表盘/姿态球/速度高度/云台角度，都应优先读 `mqttStore.droneOsds[droneSn]`。

---

## 5. 其他 DJI 上云服务（本项目已有封装，虚拟座舱常用）

这些服务均走 `thing/product/{sn}/services`，调用方式统一：  
`DJIoperations.sendServices(sn, '<method>', data)`

对应封装见：[mqttSdk.ts](file:///www/wwwroot/jzfj.xyz/src/utils/mqttSdk.ts#L78-L145)

### 5.1 航线/任务控制
- 终止任务：`flighttask_stop`（terminateMission）
- 航线暂停：`flighttask_pause`
- 航线恢复：`flighttask_recovery`
- 取消任务：`flighttask_undo`

### 5.2 返航控制
- 一键返航：`return_home`
- 取消返航：`return_home_cancel`

### 5.3 权限控制（远控前通常需要）
- 飞行控制权抢夺：`flight_authority_grab`
- 负载控制权抢夺：`payload_authority_grab`

### 5.4 进入指令飞行（与 DRC 体系相关）
- `drc_mode_enter`

---

## 6. 后端（ThinkPHP）侧：航线任务下发（flighttask_prepare）与 MQTT 发布信道

虚拟座舱通常会与“航线任务/自动飞行/任务状态”联动，因此把后端现有的“上云任务下发”也列在此处，方便你在座舱内做“任务一键下发/暂停/终止/返航”等按钮。

### 6.1 flighttask_prepare（后端构建并发布到 services）
构建位置：[Airline.php](file:///www/wwwroot/jzfj.xyz/extend/dji/Airline.php#L109-L145)

后端发布 topic：
- `thing/product/{equipment.sn}/services`

后端发布的消息结构（注意：后端的 message 里显式携带 `topic` 字段给本地网关）：
```json
{
  "bid": "flight_id",
  "tid": "tid",
  "timestamp": 1730000000000,
  "method": "flighttask_prepare",
  "topic": "thing/product/{sn}/services",
  "data": {
    "flight_id": "bid",
    "task_type": 0,
    "file": {
      "url": "https://.../xxx.kmz",
      "fingerprint": "md5..."
    },
    "execute_time": 1730000000000,
    "rth_altitude": 100,
    "rth_mode": 1,
    "out_of_control_action": 0,
    "exit_wayline_when_rc_lost": 0,
    "wayline_precision_type": 1
  }
}
```

### 6.2 publish()：后端如何把消息发给 MQTT
函数位置：[common.php](file:///www/wwwroot/jzfj.xyz/app/common.php#L21-L111)

关键点：
- 后端不是直接连公网 MQTT，而是写入 `tcp://127.0.0.1:1884`
- 写入内容是 `json_encode($message) . \"\\n\"`
- 默认异步（不等 ok）

这意味着你部署环境里通常会有一个“本地 MQTT 网关/转发服务”在 1884 端口，把消息真正推到 DJI 上云 MQTT。

---

## 7. 声网融合 CDN 直播 RESTful API（可选：域名/录制/Webhook/调度）

如果你只做“无人机通过 DJI live_start_push 推到 Agora RTC，Web 端观看”，这一节可以不做。  
但如果你要补齐类似“司空2”的平台能力（域名管理、录制回放、水印截图、Webhook 事件、线路调度），则需要用声网融合 CDN 直播 RESTful API。

### 7.1 鉴权方式（文档已明确）
- 声网 RESTful API 常见接口使用 **HTTP Basic Auth**：`Authorization: Basic base64(customerId:customerSecret)`
- 具体限速、域名、接口路径以你所使用的声网产品线（如 FLS/录制/Webhook 等）的官方文档为准
- Webhook 回调接收端必须 **HTTPS**，推荐 keep-alive（外部文档“接收 Webhook 事件”）

### 7.2 域名管理：获取域名列表（示例）
接口（示例，需以声网官方文档为准）：
- `GET https://api.sd-rtn.com/v1/projects/{appid}/fls/domains`

示例（curl）：
```bash
curl -u "$CUSTOMER_ID:$CUSTOMER_SECRET" \
  "https://api.sd-rtn.com/v1/projects/$APPID/fls/domains"
```

你会得到类似：
```json
{
  "appid": "xxx",
  "cname": "xxx",
  "region": "cn-hz",
  "type": "publish",
  "authKey": "..."
}
```

### 7.3 域名属性：获取域名属性（示例）
接口（外部文档）：
- `GET /v1/projects/{appid}/fls/domains/{domain}?entry_point={entry_point}&region={region}`

用途：
- 查询某个推流/播流域名的配置与 `authKey` 等信息

### 7.4 录制（示例：标准录制/自定义录制）
文档中存在：
- 开启/关闭发布点的标准录制
- 开启/关闭发布点的自定义录制
- 开启单条流的标准录制/自定义录制

建议你在平台侧把“录制能力”做成：
- 管理端：选择 entry_point + region + 录制模板
- 虚拟座舱：对当前 channel/stream 一键开启录制并回显任务状态

### 7.5 Webhook（NCS）：事件回调与 NCS IP 白名单
文档要点：
- 回调服务器必须 HTTPS
- 如果你的服务器有防火墙限制，需要定期查询消息通知服务器 IP 并加入白名单：
  - `GET https://api.sd-rtn.com/v2/ncs/ip`
- 官方建议至少每 24 小时查询一次并自动更新

---

## 8. RTSP 观看（补充说明：浏览器无法直接播 RTSP）

你提出“同时支持 RTSP 视频流让我也可以用其他设备远程连接观看 rtsp://...”——这是可行的，但要区分两件事：

校对结论：DJI Cloud API 的“直播能力概述”文档里会提到支持 RTSP，但在 `live_start_push` 的 `url_type` 枚举定义（本项目已对齐的版本）中并未出现 RTSP。若你的目标是“让机场/无人机主动推 RTSP 码流到某个 RTSP Server”，请以你所接入版本的 DJI 官方 live API 文档为准（不同设备/版本支持集合可能不同）。

### 8.1 其他设备（如 VLC/监控平台）观看 RTSP
- 只要你有 RTSP 服务端（摄像头/编码器/媒体服务器），其他设备直接用 RTSP 地址即可。

### 8.2 浏览器虚拟座舱直接播 RTSP（不能原生播放）
浏览器不能直接播放 `rtsp://...`，必须加一层“流媒体网关”把 RTSP 转为：
- WebRTC（低延迟，适合座舱）
- HTTP-FLV / HLS（兼容性好，但延迟较高）

因此在虚拟座舱里支持“RTSP”通常的落地是：
- 配一个网关（例如把 RTSP 转 HLS/WebRTC）
- 座舱里填写 RTSP 源地址，平台侧自动生成可播的 HLS/WebRTC 播放 URL

---

## 9. 本项目最小闭环清单（你实现/联调时按这个逐项打钩）

### 9.1 声网 Token 服务
- [ ] 提供 `VITE_AXIOS_AGORA_URL` 指向的可用 HTTP Token 接口（请求/响应结构匹配 2.1）
- [ ] `.env*` 或部署环境注入 `VITE_AXIOS_AGORA_URL`、`VITE_AGORA_*_APPID`、`VITE_AGORA_*_CHANNEL`

### 9.2 DJI 上云 MQTT（Web 直连）
- [ ] MQTT broker/用户名/密码可用（项目默认在 [live.ts](file:///www/wwwroot/jzfj.xyz/src/config/live.ts#L93-L98)）
- [ ] 能订阅到 `thing/product/{sn}/osd` 与 `services_reply`
- [ ] `live_start_push` 下发后，设备端确实开始推声网 RTC（你能在 Web 端收到 `user-published`）

### 9.3 DRC
- [ ] 进入 DRC 后订阅到 `drc/up`，并能持续发送 `heart_beat`
- [ ] 发送控制命令后设备有反馈或 OSD 发生变化
