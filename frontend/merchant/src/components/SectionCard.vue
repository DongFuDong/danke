<script setup lang="ts">
import { useSlots } from 'vue';

defineProps<{
  title: string;
  subtitle?: string;
}>();

const slots = useSlots();
</script>

<template>
  <view class="section-card page-panel">
    <view class="section-card__head">
      <view class="section-card__head-main">
        <view class="section-card__accent"></view>
        <view class="section-card__copy">
          <text class="section-title">{{ title }}</text>
          <text v-if="subtitle" class="section-desc">{{ subtitle }}</text>
        </view>
      </view>
      <view v-if="slots.extra" class="section-card__extra">
        <slot name="extra" />
      </view>
    </view>
    <slot />
  </view>
</template>

<style scoped lang="scss">
.section-card {
  display: flex;
  flex-direction: column;
  gap: 22rpx;
  padding: 30rpx 24rpx;
  background: linear-gradient(180deg, rgba(255, 250, 247, 0.98) 0%, #ffffff 100%);
}

.section-card__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 14rpx;
}

.section-card__head-main {
  min-width: 0;
  display: flex;
  flex: 1;
  gap: 14rpx;
}

.section-card__accent {
  width: 10rpx;
  min-height: 44rpx;
  border-radius: 999rpx;
  background: linear-gradient(180deg, #ffbd62 0%, #ff8a19 100%);
  box-shadow: 0 8rpx 18rpx rgba(255, 138, 25, 0.18);
}

.section-card__copy {
  min-width: 0;
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 8rpx;
}

.section-card__extra {
  flex-shrink: 0;
}
</style>
