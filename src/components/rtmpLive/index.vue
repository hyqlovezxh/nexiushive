<template>
    <div class="rtmp-live-container">
        <video ref="videoRef" class="live-video"></video>
        <!-- 加载状态 -->
        <!-- <div v-if="loading" class="loading-overlay">
            <div class="loading-spinner"></div>
            <p>视频加载中...</p>
        </div> -->
        <!-- 错误提示 -->
        <div v-if="error" class="error-overlay">
            <div class="error-content">
                <p class="error-message">{{ errorMessage }}</p>
                <button @click="retryPlay" class="retry-button">重试</button>
            </div>
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, onMounted, inject, watch, onBeforeUnmount } from 'vue'
import Hls from 'hls.js'

import { useMapStore } from '/@/stores/map'
import { storeToRefs } from 'pinia'
import { useMqttStore } from '/@/stores/mqtt'

// ------------------------- 生命周期 -------------------------
onMounted(() => {
    // 组件挂载时的初始化
})

onBeforeUnmount(() => {
    // 组件卸载时清理资源
    stop()
})

// ------------------------- 计算属性 -------------------------

// ------------------------- 变量 -------------------------
const mapStore = useMapStore()
const { isShowCabinLive } = storeToRefs(mapStore)

// 直播的状态
const streamStatus = inject('streamStatus')

// 视频流地址
const videoUrl = ref('')

// 视频元素引用
const videoRef = ref<HTMLVideoElement | null>(null)

// 加载状态
const loading = ref(false)

// 错误状态
const error = ref(false)
const errorMessage = ref('')

// 重试计数器
const retryCount = ref(0)
const maxRetries = 3
const retryDelay = 5000 // 5秒

// HLS实例
let hls: Hls | null = null

// ------------------------- 监听 -------------------------
// 监听视频地址变化，自动重新加载
watch(videoUrl, (newUrl) => {
    if (newUrl) {
        initVideoPlayer()
    }
})

// ------------------------- 方法 -------------------------
// 初始化HLS实例
const initHlsInstance = () => {
    // 销毁旧实例
    if (hls) {
        hls.destroy()
    }

    // 创建新的HLS实例，添加更多优化配置
    hls = new Hls({
        enableWorker: true, // 启用Web Worker提高性能
        lowLatencyMode: true, // 启用低延迟模式
        liveSyncDurationCount: 2, // 从最近的几个片段开始播放
        liveMaxLatencyDurationCount: 5, // 允许的最大延迟
        maxBufferLength: 3, // 最大缓冲长度（秒）
        maxMaxBufferLength: 5, // 最大最大缓冲长度（秒）
        maxLiveSyncPlaybackRate: 1.2, // 如果延迟较大，提高播放速度追赶
        liveDurationInfinity: true, // 覆盖当前Media Source的持续时间为无限
        startPosition: -1, // 从最新的片段开始播放
        fragLoadingTimeOut: 20000, // 片段加载超时时间
        fragLoadingMaxRetry: 3, // 片段加载最大重试次数
        fragLoadingRetryDelay: 1000, // 片段加载重试延迟
        manifestLoadingMaxRetry: 3, // 清单加载最大重试次数
        manifestLoadingRetryDelay: 1000, // 清单加载重试延迟
        maxBufferSize: 100 * 1024 * 1024, // 最大缓冲大小（100MB）
        enableSoftwareAES: false, // 优先使用硬件加速AES解密
    })

    // 设置事件监听器
    setupHlsEventListeners()
}

// 设置HLS事件监听器
const setupHlsEventListeners = () => {
    if (!hls) return

    // 清单解析成功
    hls.on(Hls.Events.MANIFEST_PARSED, () => {
        console.log('视频流加载完成，开始播放')
        loading.value = false
        error.value = false
        streamStatus.value = '直播中'

        // 自动播放
        videoRef.value?.play().catch((error) => {
            console.error('自动播放失败:', error)
            error.value = true
            errorMessage.value = '自动播放失败，请点击视频重试'
        })
    })

    // 加载错误
    hls.on(Hls.Events.ERROR, (event, data) => {
        if (data.fatal) {
            switch (data.type) {
                case Hls.ErrorTypes.NETWORK_ERROR:
                    error.value = true
                    errorMessage.value = '网络错误，无法加载视频流'
                    // 网络错误时自动重试
                    handleRetry()
                    break
                case Hls.ErrorTypes.MEDIA_ERROR:
                    error.value = true
                    errorMessage.value = '媒体错误，视频格式不支持'
                    break
                default:
                    error.value = true
                    errorMessage.value = '播放错误，请重试'
                    break
            }
        }

        loading.value = false
    })

    // 缓冲状态
    hls.on(Hls.Events.BUFFER_APPENDING, () => {
        loading.value = true
    })

    hls.on(Hls.Events.BUFFER_EOS, () => {
        loading.value = false
    })

    // 质量切换
    hls.on(Hls.Events.LEVEL_SWITCHED, (event, data) => {
        console.log(`视频质量已切换到: ${data.level} (${hls?.levels[data.level].height}p)`)
    })
}

// 初始化视频播放器
const initVideoPlayer = () => {
    if (!videoRef.value || !videoUrl.value) return

    // 重置状态
    loading.value = true
    error.value = false
    errorMessage.value = ''
    retryCount.value = 0

    // 检查浏览器是否支持 HLS
    if (Hls.isSupported()) {
        initHlsInstance()

        if (hls) {
            hls.loadSource(videoUrl.value)
            hls.attachMedia(videoRef.value)
        }
    } else if (videoRef.value.canPlayType('application/vnd.apple.mpegurl')) {
        // Safari 浏览器原生支持 HLS
        videoRef.value.src = videoUrl.value

        videoRef.value.addEventListener('loadedmetadata', () => {
            loading.value = false
            streamStatus.value = '直播中'
            videoRef.value?.play().catch((error) => {
                console.error('自动播放失败:', error)
                error.value = true
                errorMessage.value = '自动播放失败，请点击视频重试'
            })
        })

        videoRef.value.addEventListener('error', () => {
            loading.value = false
            error.value = true
            errorMessage.value = '播放错误，请重试'
            handleRetry()
        })
    }
}

// 处理重试逻辑
const handleRetry = () => {
    if (retryCount.value < maxRetries) {
        retryCount.value++
        console.log(`第 ${retryCount.value} 次重试...`)
        console.log(useMqttStore().deviceData)

        setTimeout(() => {
            initVideoPlayer()
        }, retryDelay)
    } else {
        errorMessage.value = '多次尝试失败，请检查网络连接'
    }
}

// 手动重试
const retryPlay = () => {
    initVideoPlayer()
}

// 开始直播
const play = (url: string) => {
    videoUrl.value = url
    initVideoPlayer()
}

// 停止直播
const stop = () => {
    if (hls) {
        hls.destroy()
        hls = null
    }

    if (videoRef.value) {
        videoRef.value.pause()
        videoRef.value.src = ''
    }

    loading.value = false
    error.value = false
    streamStatus.value = '未直播'
}

defineExpose({
    stop,
    play,
})
</script>

<style scoped lang="scss">
.rtmp-live-container {
    width: 100%;
    height: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    background-color: #000;
    position: relative;
    overflow: hidden;
}

.live-video {
    width: 100%;
    height: 100%;
    object-fit: contain;
    background-color: #000;
}

/* 加载状态样式 */
.loading-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    background-color: rgba(0, 0, 0, 0.7);
    color: #fff;
    z-index: 10;
}

.loading-spinner {
    width: 40px;
    height: 40px;
    border: 4px solid rgba(255, 255, 255, 0.3);
    border-radius: 50%;
    border-top-color: #fff;
    animation: spin 1s ease-in-out infinite;
    margin-bottom: 16px;
}

@keyframes spin {
    to {
        transform: rotate(360deg);
    }
}

/* 错误提示样式 */
.error-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    background-color: rgba(0, 0, 0, 0.7);
    color: #fff;
    z-index: 10;
}

.error-content {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 20px;
    background-color: rgba(0, 0, 0, 0.8);
    border-radius: 8px;
    max-width: 80%;
}

.error-message {
    margin-bottom: 16px;
    font-size: 16px;
    text-align: center;
}

.retry-button {
    padding: 8px 16px;
    background-color: #409eff;
    color: #fff;
    border: none;
    border-radius: 4px;
    cursor: pointer;
    font-size: 14px;
    transition: background-color 0.3s;

    &:hover {
        background-color: #66b1ff;
    }

    &:active {
        background-color: #3a8ee6;
    }
}
</style>
