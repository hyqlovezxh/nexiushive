<template>
    <div class="control-pane">
        <el-card shadow="hover">
            <template #header>
                <div class="card-header">
                    <span>飞行控制</span>
                    <el-tag v-if="isDrcMode" type="success" size="small">DRC 已激活</el-tag>
                </div>
            </template>

            <div class="control-sections">
                <!-- DRC 模式控制 -->
                <div class="control-section">
                    <div class="section-title">远程控制</div>
                    <el-button-group class="control-buttons">
                        <el-button
                            v-if="!isDrcMode"
                            type="primary"
                            size="small"
                            @click="enterDrc"
                            :disabled="!canOperate"
                        >
                            进入 DRC
                        </el-button>
                        <el-button
                            v-else
                            type="danger"
                            size="small"
                            @click="exitDrc"
                        >
                            退出 DRC
                        </el-button>
                    </el-button-group>
                </div>

                <!-- 任务控制 -->
                <div class="control-section">
                    <div class="section-title">任务控制</div>
                    <el-button-group class="control-buttons">
                        <el-button
                            size="small"
                            @click="pauseTask"
                            :disabled="!canOperate"
                        >
                            暂停任务
                        </el-button>
                        <el-button
                            size="small"
                            @click="resumeTask"
                            :disabled="!canOperate"
                        >
                            恢复任务
                        </el-button>
                        <el-button
                            type="danger"
                            size="small"
                            @click="stopTask"
                            :disabled="!canOperate"
                        >
                            终止任务
                        </el-button>
                    </el-button-group>
                </div>

                <!-- 返航控制 -->
                <div class="control-section">
                    <div class="section-title">返航控制</div>
                    <el-button-group class="control-buttons">
                        <el-button
                            type="warning"
                            size="small"
                            @click="returnHome"
                            :disabled="!canOperate"
                        >
                            一键返航
                        </el-button>
                        <el-button
                            size="small"
                            @click="cancelReturnHome"
                            :disabled="!canOperate"
                        >
                            取消返航
                        </el-button>
                    </el-button-group>
                </div>

                <!-- 权限控制 -->
                <div class="control-section">
                    <div class="section-title">权限控制</div>
                    <el-button-group class="control-buttons">
                        <el-button
                            size="small"
                            @click="grabFlightAuthority"
                            :disabled="!canOperate"
                        >
                            抢夺飞行权
                        </el-button>
                        <el-button
                            size="small"
                            @click="grabPayloadAuthority"
                            :disabled="!canOperate"
                        >
                            抢夺负载权
                        </el-button>
                    </el-button-group>
                </div>

                <!-- 相机控制 -->
                <div class="control-section">
                    <div class="section-title">相机控制</div>
                    <el-button-group class="control-buttons">
                        <el-button
                            size="small"
                            @click="switchCamera"
                            :disabled="!canOperate"
                        >
                            切换相机
                        </el-button>
                    </el-button-group>
                </div>
            </div>
        </el-card>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useMqttStore } from '/@/stores/mqtt'
import { storeToRefs } from 'pinia'
import { DJIoperations } from '/@/utils/mqttSdk'
import { disposition } from '/@/config/disposition'

const mqttStore = useMqttStore()
const { isConnected, gateway_sn, isDrcMode } = storeToRefs(mqttStore)

// 是否可以操作
const canOperate = computed(() => {
    return isConnected.value && gateway_sn.value
})

// 进入 DRC 模式
const enterDrc = async () => {
    try {
        // 先发送进入 DRC 模式的服务命令
        await DJIoperations.sendServices(gateway_sn.value, 'drc_mode_enter', {})
        
        // 然后订阅 DRC 通道并启动心跳
        const success = await mqttStore.enterDrcMode()
        if (success) {
            ElMessage.success('已进入 DRC 模式')
        } else {
            ElMessage.error('进入 DRC 模式失败')
        }
    } catch (error) {
        console.error('进入 DRC 失败:', error)
        ElMessage.error('进入 DRC 模式失败')
    }
}

// 退出 DRC 模式
const exitDrc = async () => {
    try {
        await mqttStore.exitDrcMode()
        ElMessage.success('已退出 DRC 模式')
    } catch (error) {
        console.error('退出 DRC 失败:', error)
        ElMessage.error('退出 DRC 模式失败')
    }
}

// 暂停任务
const pauseTask = async () => {
    try {
        await DJIoperations.sendServices(gateway_sn.value, 'flighttask_pause', {})
        ElMessage.success('任务暂停指令已发送')
    } catch (error) {
        ElMessage.error('暂停任务失败')
    }
}

// 恢复任务
const resumeTask = async () => {
    try {
        await DJIoperations.sendServices(gateway_sn.value, 'flighttask_recovery', {})
        ElMessage.success('任务恢复指令已发送')
    } catch (error) {
        ElMessage.error('恢复任务失败')
    }
}

// 终止任务
const stopTask = async () => {
    try {
        await ElMessageBox.confirm('确定要终止当前任务吗？', '警告', {
            confirmButtonText: '确定',
            cancelButtonText: '取消',
            type: 'warning',
        })
        
        await DJIoperations.sendServices(gateway_sn.value, 'flighttask_stop', {})
        ElMessage.success('任务终止指令已发送')
    } catch (error) {
        if (error !== 'cancel') {
            ElMessage.error('终止任务失败')
        }
    }
}

// 一键返航
const returnHome = async () => {
    try {
        await ElMessageBox.confirm('确定要执行一键返航吗？', '警告', {
            confirmButtonText: '确定',
            cancelButtonText: '取消',
            type: 'warning',
        })
        
        await DJIoperations.sendServices(gateway_sn.value, 'return_home', {})
        ElMessage.success('返航指令已发送')
    } catch (error) {
        if (error !== 'cancel') {
            ElMessage.error('返航失败')
        }
    }
}

// 取消返航
const cancelReturnHome = async () => {
    try {
        await DJIoperations.sendServices(gateway_sn.value, 'return_home_cancel', {})
        ElMessage.success('取消返航指令已发送')
    } catch (error) {
        ElMessage.error('取消返航失败')
    }
}

// 抢夺飞行权限
const grabFlightAuthority = async () => {
    try {
        await DJIoperations.sendServices(gateway_sn.value, 'flight_authority_grab', {})
        ElMessage.success('飞行权限抢夺指令已发送')
    } catch (error) {
        ElMessage.error('抢夺飞行权限失败')
    }
}

// 抢夺负载权限
const grabPayloadAuthority = async () => {
    try {
        await DJIoperations.sendServices(gateway_sn.value, 'payload_authority_grab', {})
        ElMessage.success('负载权限抢夺指令已发送')
    } catch (error) {
        ElMessage.error('抢夺负载权限失败')
    }
}

// 切换相机
const switchCamera = async () => {
    try {
        await DJIoperations.sendServices(gateway_sn.value, 'live_camera_change', {
            video_id: disposition.djiDock.videoId,
            camera_position: 1,
        })
        ElMessage.success('切换相机指令已发送')
    } catch (error) {
        ElMessage.error('切换相机失败')
    }
}
</script>

<style scoped lang="scss">
.control-pane {
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .control-sections {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .control-section {
        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #606266;
            margin-bottom: 10px;
        }

        .control-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;

            :deep(.el-button) {
                flex: 1;
                min-width: 100px;
            }
        }
    }
}
</style>
