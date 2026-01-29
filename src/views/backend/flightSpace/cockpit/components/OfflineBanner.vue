<template>
    <div class="offline-banner">
        <el-alert
            title="设备离线或未连接"
            type="warning"
            :closable="false"
            show-icon
        >
            <template #default>
                <p>当前设备未在线，部分功能不可用。你仍可以查看座舱界面进行开发调试。</p>
                <p class="hint">提示：连接设备后，所有功能将自动启用。</p>
            </template>
        </el-alert>
    </div>
</template>

<script setup lang="ts">
</script>

<style scoped lang="scss">
.offline-banner {
    padding: 10px 20px;
    background: rgba(255, 255, 255, 0.05);

    .hint {
        margin-top: 8px;
        font-size: 12px;
        opacity: 0.8;
    }
}
</style>
