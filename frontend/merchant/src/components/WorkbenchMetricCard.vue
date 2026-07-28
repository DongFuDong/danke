<script setup lang="ts">
defineProps<{
  title: string;
  value: string;
  subtitle: string;
  trend?: string;
  tone?: 'primary' | 'success' | 'warning' | 'danger';
}>();
</script>

<template>
  <view class="metric-card page-panel" :class="tone ? `metric-card--${tone}` : 'metric-card--primary'">
    <view class="metric-card__head">
      <text class="metric-title">{{ title }}</text>
      <text v-if="trend" class="metric-trend">{{ trend }}</text>
    </view>
    <text class="metric-value">{{ value }}</text>
    <text class="metric-subtitle">{{ subtitle }}</text>
  </view>
</template>

<style scoped lang="scss">
.metric-card {
  display: flex;
  flex-direction: column;
  gap: 14rpx;
  min-height: 180rpx;
  padding: 26rpx 24rpx;
  border-width: 1rpx;
  border-style: solid;
  background: linear-gradient(180deg, #fffaf6 0%, #ffffff 100%);
}

.metric-card__head {
  display: flex;
  justify-content: space-between;
  gap: 16rpx;
  align-items: center;
}

.metric-title {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.metric-trend {
  font-size: 22rpx;
  color: var(--merchant-primary);
  font-weight: 700;
}

.metric-value {
  font-size: 50rpx;
  font-weight: 700;
  color: var(--merchant-primary-strong);
}

.metric-subtitle {
  font-size: 22rpx;
  color: var(--merchant-muted);
  line-height: 1.5;
}

.metric-card--success {
  border-color: rgba(34, 197, 94, 0.16);
}

.metric-card--warning {
  border-color: rgba(124, 108, 247, 0.16);
}

.metric-card--danger {
  border-color: rgba(240, 93, 94, 0.16);
}

.metric-card--primary {
  border-color: rgba(255, 122, 26, 0.16);
}
</style>
