<script setup lang="ts">
defineProps<{
  title?: string;
  description?: string;
}>();
</script>

<template>
  <view class="empty-card page-panel">
    <view class="empty-card__badge">权限受限</view>
    <text class="empty-card__title">{{ title || '暂无权限' }}</text>
    <text class="empty-card__desc">{{ description || '当前账号没有访问这个页面或执行该动作的权限。' }}</text>
  </view>
</template>

<style scoped lang="scss">
.empty-card {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
  padding: 40rpx 24rpx;
  align-items: center;
  text-align: center;
  background: linear-gradient(180deg, #fff9f4 0%, #ffffff 100%);
}

.empty-card__badge {
  min-width: 128rpx;
  min-height: 52rpx;
  padding: 0 20rpx;
  border-radius: 999rpx;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  background: var(--merchant-primary-soft);
  color: var(--merchant-primary);
  font-size: 24rpx;
  font-weight: 700;
}

.empty-card__title {
  font-size: 34rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.empty-card__desc {
  font-size: 24rpx;
  color: var(--merchant-muted);
  line-height: 1.6;
}
</style>
