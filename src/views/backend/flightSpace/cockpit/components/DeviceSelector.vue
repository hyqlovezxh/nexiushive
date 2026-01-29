<template>
    <div class="device-selector">
        <el-card shadow="hover">
            <template #header>
                <div class="card-header">
                    <span>设备选择</span>
                    <el-tag :type="isOnline ? 'success' : 'info'" size="small">
                        {{ isOnline ? '在线' : '离线' }}
                    </el-tag>
                </div>
            </template>

            <el-form label-width="80px" size="small">
                <el-form-item label="机场">
                    <el-select
                        v-model="selectedGatewaySn"
                        placeholder="请选择机场"
                        :disabled="!mqttStore.isConnected"
                        @change="handleGatewayChange"
                    >
                        <el-option
                            v-for="device in allDevice"
                            :key="device.sn"
                            :label="device.name || device.sn"
                            :value="device.sn"
                        />
                    </el-select>
                </el-form-item>

                <el-form-item label="无人机">
                    <el-input
                        :value="droneSn || '未连接'"
                        readonly
                        placeholder="等待无人机连接"
                    >
                        <template #suffix>
                            <el-icon v-if="droneSn" color="#67c23a"><CircleCheck /></el-icon>
                            <el-icon v-else color="#909399"><CircleClose /></el-icon>
                        </template>
                    </el-input>
                </el-form-item>
            </el-form>
        </el-card>
    </div>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { CircleCheck, CircleClose } from '@element-plus/icons-vue'
import { useMqttStore } from '/@/stores/mqtt'
import { storeToRefs } from 'pinia'
import { disposition } from '/@/config/disposition'

const mqttStore = useMqttStore()
const { gateway_sn, allDevice, deviceOsds, drone_sn } = storeToRefs(mqttStore)

const selectedGatewaySn = ref(gateway_sn.value)

const droneSn = computed(() => drone_sn.value)

const isOnline = computed(() => {
    return mqttStore.isConnected && selectedGatewaySn.value && deviceOsds.value[selectedGatewaySn.value]
})

// 切换机场
const handleGatewayChange = async (sn: string) => {
    gateway_sn.value = sn
    disposition.djiDock.gateway_sn = sn
    
    // 刷新 Token 和频道
    await disposition.setChannelBySn(sn)
    
    // 订阅无人机 OSD
    mqttStore.checkAndSubscribeDroneOsd()
    
    console.log('已切换机场:', sn)
}

// 同步外部变化
watch(gateway_sn, (newVal) => {
    selectedGatewaySn.value = newVal
})
</script>

<style scoped lang="scss">
.device-selector {
    .card-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
}
</style>
