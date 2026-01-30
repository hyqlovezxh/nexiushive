<template>
    <div class="cockpit-container" v-if="isVisible">
        <!-- 离线提示横幅 -->
        <OfflineBanner v-if="!isDeviceOnline" />

        <!-- 主内容区 -->
        <div class="cockpit-main">
            <!-- 左侧：视频区域 -->
            <div class="cockpit-left">
                <VideoPane />
            </div>

            <!-- 右侧：仪表盘和控制面板 -->
            <div class="cockpit-right">
                <!-- 设备选择器 -->
                <DeviceSelector />

                <!-- 仪表盘 -->
                <InstrumentPane />

                <!-- 控制面板 -->
                <ControlPane />
            </div>
        </div>

        <!-- 关闭按钮 -->
        <div class="cockpit-close">
            <el-button type="danger" :icon="Close" circle @click="closeCockpit" />
        </div>
    </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { Close } from '@element-plus/icons-vue'
import { useMqttStore } from '/@/stores/mqtt'
import { storeToRefs } from 'pinia'
import OfflineBanner from './components/OfflineBanner.vue'
import VideoPane from './components/VideoPane.vue'
import InstrumentPane from './components/InstrumentPane.vue'
import ControlPane from './components/ControlPane.vue'
import DeviceSelector from './components/DeviceSelector.vue'

const mqttStore = useMqttStore()
const { isConnected, gateway_sn, deviceOsds } = storeToRefs(mqttStore)

// 座舱是否可见
const isVisible = ref(false)

// 设备是否在线（离线也允许进入，只是功能受限）
const isDeviceOnline = computed(() => {
    return isConnected.value && gateway_sn.value && deviceOsds.value[gateway_sn.value]
})

// 打开座舱
const openCockpit = () => {
    isVisible.value = true
    console.log('🚁 虚拟座舱已打开')
}

// 关闭座舱
const closeCockpit = () => {
    isVisible.value = false
    console.log('🚁 虚拟座舱已关闭')
}

// 暴露方法给父组件
defineExpose({
    openCockpit,
    closeCockpit,
})

onMounted(() => {
    console.log('🚁 虚拟座舱组件已挂载')
})

onUnmounted(() => {
    console.log('🚁 虚拟座舱组件已卸载')
})
</script>

<style scoped lang="scss">
.cockpit-container {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 1000;
    background: rgba(0, 0, 0, 0.95);
    display: flex;
    flex-direction: column;
}

.cockpit-main {
    flex: 1;
    display: flex;
    gap: 20px;
    padding: 20px;
    overflow: hidden;
}

.cockpit-left {
    flex: 2;
    display: flex;
    flex-direction: column;
}

.cockpit-right {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 20px;
    overflow-y: auto;
}

.cockpit-close {
    position: absolute;
    top: 20px;
    right: 20px;
    z-index: 10;
}
</style>
