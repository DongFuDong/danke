<script setup lang="ts">
defineProps<{
  title: string;
  description?: string;
  compact?: boolean;
}>();
</script>

<template>
  <view class="page-panel section-card" :class="{ 'section-card--compact': compact }">
    <view class="section-card__header">
      <view class="section-card__title">{{ title }}</view>
      <view v-if="description" class="section-card__description">{{ description }}</view>
    </view>
    <slot />
  </view>
</template>

<style scoped lang="scss">
.section-card {
  display: flex;
  flex-direction: column;
  gap: 20rpx;
  padding: 30rpx 28rpx;
}

.section-card--compact {
  gap: 16rpx;
}

.section-card__header {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
}

.section-card__title {
  position: relative;
  padding-left: 18rpx;
  font-size: 34rpx;
  font-weight: 900;
  color: #231815;
}

.section-card__title::before {
  content: '';
  position: absolute;
  left: 0;
  top: 8rpx;
  width: 8rpx;
  height: 36rpx;
  border-radius: 999rpx;
  background: linear-gradient(180deg, #ffb327 0%, #ff9800 100%);
}

.section-card__description {
  font-size: 24rpx;
  line-height: 1.6;
  color: #8b8079;
}
</style>
