<template>
    <div class="video-pane">
        <el-card shadow="hover" :body-style="{ padding: '0', height: '100%' }">
            <template #header>
                <div class="video-header">
                    <div class="live-indicator" v-if="isLive">
                        <span class="live-dot"></span>
                        <span>LIVE</span>
                    </div>
                    <span v-else>视频回传</span>
                    
                    <div class="video-controls">
                        <el-button-group size="small">
                            <el-button
                                :type="liveType === 'cabin' ? 'primary' : ''"
                                @click="switchLiveType('cabin')"
                                :disabled="!canOperate"
                            >
                                机舱
                            </el-button>
                            <el-button
                                :type="liveType === 'drone' ? 'primary' : ''"
                                @click="switchLiveType('drone')"
                                :disabled="!canOperate || !drone_sn"
                            >
                                飞行器
                            </el-button>
                        </el-button-group>
                        
                        <el-button
                            v-if="!isLive"
                            type="success"
                            size="small"
                            :icon="VideoPlay"
                            @click="startLive"
                            :disabled="!canOperate"
                            :loading="isStarting"
                        >
                            开始直播
                        </el-button>
                        <el-button
                            v-else
                            type="danger"
                            size="small"
                            :icon="VideoPause"
                            @click="stopLive"
                            :loading="isStopping"
                        >
                            停止直播
                        </el-button>
                    </div>
                </div>
            </template>

            <!-- 视频播放区域 -->
            <div class="video-container" ref="videoContainer">
                <div v-if="!isLive" class="video-placeholder">
                    <el-empty description="未开始直播">
                        <template #image>
                            <el-icon :size="100" color="#909399"><VideoCamera /></el-icon>
                        </template>
                    </el-empty>
                </div>
                <div v-else class="video-player" ref="videoPlayer"></div>
                
                <!-- 状态信息叠加层 -->
                <div class="video-overlay" v-if="isLive">
                    <div class="stream-status">{{ streamStatus }}</div>
                </div>
            </div>
        </el-card>
    </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { VideoPlay, VideoPause, VideoCamera } from '@element-plus/icons-vue'
import { ElMessage } from 'element-plus'
import { useMqttStore } from '/@/stores/mqtt'
import { storeToRefs } from 'pinia'
import { LiveService } from '/@/services/liveService'
import { disposition } from '/@/config/disposition'
import { DJIoperations } from '/@/utils/mqttSdk'

const mqttStore = useMqttStore()
const { isConnected, gateway_sn, drone_sn } = storeToRefs(mqttStore)

// 创建独立的 LiveService 实例
const liveService = new LiveService()

// 状态
const liveType = ref<'cabin' | 'drone'>('cabin')
const isLive = ref(false)
const isStarting = ref(false)
const isStopping = ref(false)
const streamStatus = ref('等待连接...')

// DOM 引用
const videoContainer = ref<HTMLDivElement>()
const videoPlayer = ref<HTMLDivElement>()

// 是否可以操作
const canOperate = computed(() => {
    return isConnected.value && gateway_sn.value
})

// 切换直播类型
const switchLiveType = (type: 'cabin' | 'drone') => {
    if (isLive.value) {
        ElMessage.warning('请先停止当前直播')
        return
    }
    liveType.value = type
    console.log('切换直播类型:', type)
}

// 开始直播
const startLive = async () => {
    if (!canOperate.value) {
        ElMessage.warning('设备未连接，无法开始直播')
        return
    }

    if (liveType.value === 'drone' && !drone_sn.value) {
        ElMessage.warning('无人机未连接')
        return
    }

    isStarting.value = true
    streamStatus.value = '正在启动...'

    try {
        // 设置重试配置
        liveService.setRetryConfig(5, 3000)
        
        // 启动直播
        await liveService.startLive(liveType.value)
        
        ElMessage.success('直播启动成功')
    } catch (error) {
        console.error('启动直播失败:', error)
        ElMessage.error('启动直播失败')
        streamStatus.value = '启动失败'
    } finally {
        isStarting.value = false
    }
}

// 停止直播
const stopLive = async () => {
    isStopping.value = true
    streamStatus.value = '正在停止...'

    try {
        await liveService.stopLive(liveType.value)
        
        // 发送停止推流命令
        await DJIoperations.sendServices(
            disposition.djiDock.gateway_sn,
            'live_stop_push',
            disposition.stopLive(liveType.value)
        )
        
        isLive.value = false
        streamStatus.value = '等待连接...'
        ElMessage.success('直播已停止')
    } catch (error) {
        console.error('停止直播失败:', error)
        ElMessage.error('停止直播失败')
    } finally {
        isStopping.value = false
    }
}

// 设置事件监听
const setupEventListeners = () => {
    // 视频轨道已订阅
    liveService.on('agora:videoTrack', (data: any) => {
        if (videoPlayer.value && data.track) {
            data.track.play(videoPlayer.value)
            isLive.value = true
            streamStatus.value = '视频流已连接'
            console.log('视频流已订阅并播放')
        }
    })

    // 连接状态变化
    liveService.on('agora:connectionState', (data: any) => {
        console.log('连接状态:', data.current)
        if (data.current === 'CONNECTED') {
            streamStatus.value = '已连接，等待视频流...'
        } else if (data.current === 'DISCONNECTED') {
            streamStatus.value = '连接断开'
            isLive.value = false
        }
    })

    // 错误事件
    liveService.on('live:error', (data: any) => {
        console.error('直播错误:', data)
        streamStatus.value = `错误: ${data.error}`
        ElMessage.error(`直播错误: ${data.operation}`)
    })

    // 重试事件
    liveService.on('live:retry_attempt', (data: any) => {
        streamStatus.value = `第${data.retryCount}次重试...`
    })
}

onMounted(() => {
    setupEventListeners()
    console.log('视频面板已挂载')
})

onUnmounted(() => {
    // 清理
    if (isLive.value) {
        stopLive()
    }
    liveService.destroy()
    console.log('视频面板已卸载')
})
</script>

<style scoped lang="scss">
.video-pane {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 0;

    :deep(.el-card) {
        height: 100%;
        display: flex;
        flex-direction: column;

        .el-card__body {
            flex: 1;
            min-height: 0;
        }
    }
}

.video-header {
    display: flex;
    justify-content: space-between;
    align-items: center;

    .live-indicator {
        display: flex;
        align-items: center;
        gap: 8px;
        color: #f56c6c;
        font-weight: bold;

        .live-dot {
            width: 8px;
            height: 8px;
            background-color: #f56c6c;
            border-radius: 50%;
            animation: pulse 1.5s infinite;
        }
    }

    .video-controls {
        display: flex;
        gap: 10px;
        align-items: center;
    }
}

.video-container {
    position: relative;
    width: 100%;
    height: 100%;
    background: #000;
    border-radius: 4px;
    overflow: hidden;
}

.video-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
}

.video-player {
    width: 100%;
    height: 100%;
}

.video-overlay {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 10px;
    background: linear-gradient(transparent, rgba(0, 0, 0, 0.7));
    color: #fff;
    font-size: 12px;

    .stream-status {
        text-align: center;
    }
}

@keyframes pulse {
    0%, 100% {
        opacity: 1;
    }
    50% {
        opacity: 0.5;
    }
}
</style>
