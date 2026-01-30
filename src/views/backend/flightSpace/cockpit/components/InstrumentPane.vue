<template>
    <div class="instrument-pane">
        <el-card shadow="hover">
            <template #header>
                <span>飞行仪表</span>
            </template>

            <div class="instruments-grid">
                <!-- 高度 -->
                <div class="instrument-item">
                    <div class="instrument-label">高度</div>
                    <div class="instrument-value">
                        {{ formatValue(droneData.height, 'm', '---') }}
                    </div>
                </div>

                <!-- 水平速度 -->
                <div class="instrument-item">
                    <div class="instrument-label">水平速度</div>
                    <div class="instrument-value">
                        {{ formatValue(droneData.horizontal_speed, 'm/s', '---') }}
                    </div>
                </div>

                <!-- 垂直速度 -->
                <div class="instrument-item">
                    <div class="instrument-label">垂直速度</div>
                    <div class="instrument-value">
                        {{ formatValue(droneData.vertical_speed, 'm/s', '---') }}
                    </div>
                </div>

                <!-- 航向角 -->
                <div class="instrument-item">
                    <div class="instrument-label">航向角</div>
                    <div class="instrument-value">
                        {{ formatValue(droneData.attitude_head, '°', '---') }}
                    </div>
                </div>

                <!-- 经度 -->
                <div class="instrument-item">
                    <div class="instrument-label">经度</div>
                    <div class="instrument-value small">
                        {{ formatCoordinate(droneData.longitude) }}
                    </div>
                </div>

                <!-- 纬度 -->
                <div class="instrument-item">
                    <div class="instrument-label">纬度</div>
                    <div class="instrument-value small">
                        {{ formatCoordinate(droneData.latitude) }}
                    </div>
                </div>

                <!-- 云台俯仰角 -->
                <div class="instrument-item">
                    <div class="instrument-label">云台俯仰</div>
                    <div class="instrument-value">
                        {{ formatValue(droneData.gimbal_pitch, '°', '---') }}
                    </div>
                </div>

                <!-- 云台偏航角 -->
                <div class="instrument-item">
                    <div class="instrument-label">云台偏航</div>
                    <div class="instrument-value">
                        {{ formatValue(droneData.gimbal_yaw, '°', '---') }}
                    </div>
                </div>

                <!-- 电池电量 -->
                <div class="instrument-item">
                    <div class="instrument-label">电池电量</div>
                    <div class="instrument-value">
                        {{ formatValue(droneData.battery_capacity_percent, '%', '---') }}
                    </div>
                </div>

                <!-- GPS 信号 -->
                <div class="instrument-item">
                    <div class="instrument-label">GPS 信号</div>
                    <div class="instrument-value">
                        {{ formatValue(droneData.total_satellite_number, '', '---') }}
                    </div>
                </div>

                <!-- 飞行模式 -->
                <div class="instrument-item">
                    <div class="instrument-label">飞行模式</div>
                    <div class="instrument-value small">
                        {{ getFlightMode(droneData.mode_code) }}
                    </div>
                </div>

                <!-- 相机模式 -->
                <div class="instrument-item">
                    <div class="instrument-label">相机模式</div>
                    <div class="instrument-value small">
                        {{ getCameraMode(droneData.cameras?.[0]?.camera_mode) }}
                    </div>
                </div>
            </div>

            <!-- 无数据提示 -->
            <el-empty
                v-if="!hasData"
                description="暂无飞行数据"
                :image-size="80"
            />
        </el-card>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useMqttStore } from '/@/stores/mqtt'
import { storeToRefs } from 'pinia'

const mqttStore = useMqttStore()
const { droneData } = storeToRefs(mqttStore)

// 是否有数据
const hasData = computed(() => {
    return droneData.value && Object.keys(droneData.value).length > 0
})

// 格式化数值
const formatValue = (value: any, unit: string = '', defaultValue: string = '---') => {
    if (value === undefined || value === null || value === '') {
        return defaultValue
    }
    const num = typeof value === 'number' ? value : parseFloat(value)
    if (isNaN(num)) {
        return defaultValue
    }
    return `${num.toFixed(2)}${unit}`
}

// 格式化坐标
const formatCoordinate = (value: any) => {
    if (value === undefined || value === null || value === '') {
        return '---'
    }
    const num = typeof value === 'number' ? value : parseFloat(value)
    if (isNaN(num)) {
        return '---'
    }
    return num.toFixed(6)
}

// 获取飞行模式
const getFlightMode = (modeCode: any) => {
    const modes: Record<number, string> = {
        0: '待机',
        1: '手动',
        2: '自动',
        3: '返航',
        4: '降落',
    }
    return modes[modeCode] || '未知'
}

// 获取相机模式
const getCameraMode = (cameraMode: any) => {
    const modes: Record<number, string> = {
        0: '拍照',
        1: '录像',
        2: '回放',
    }
    return modes[cameraMode] || '未知'
}
</script>

<style scoped lang="scss">
.instrument-pane {
    .instruments-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }

    .instrument-item {
        padding: 12px;
        background: rgba(255, 255, 255, 0.05);
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, 0.1);

        .instrument-label {
            font-size: 12px;
            color: #909399;
            margin-bottom: 8px;
        }

        .instrument-value {
            font-size: 20px;
            font-weight: bold;
            color: #409eff;

            &.small {
                font-size: 14px;
            }
        }
    }
}
</style>
