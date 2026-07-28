<script setup lang="ts">
export interface QuickActionItem {
  key: string;
  title: string;
  subtitle?: string;
  badge?: string;
  iconText: string;
}

defineProps<{
  items: QuickActionItem[];
  columns?: number;
  compact?: boolean;
}>();

const emit = defineEmits<{
  (event: 'select', item: QuickActionItem): void;
}>();
</script>

<template>
  <view
    class="quick-grid"
    :class="{ 'quick-grid--compact': compact }"
    :style="{ gridTemplateColumns: `repeat(${columns || 4}, minmax(0, 1fr))` }"
  >
    <view
      v-for="item in items"
      :key="item.key"
      class="quick-grid__item"
      @tap="emit('select', item)"
    >
      <view v-if="item.badge" class="quick-grid__badge">{{ item.badge }}</view>
      <view class="quick-grid__icon">{{ item.iconText }}</view>
      <view class="quick-grid__title">{{ item.title }}</view>
      <view v-if="item.subtitle" class="quick-grid__subtitle">{{ item.subtitle }}</view>
    </view>
  </view>
</template>

<style scoped lang="scss">
.quick-grid {
  display: grid;
  gap: 16rpx;
}

.quick-grid__item {
  position: relative;
  display: flex;
  min-height: 144rpx;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 8rpx;
  padding: 18rpx 10rpx;
  border-radius: 24rpx;
  background: #ffffff;
  border: 1rpx solid #f1e7db;
}

.quick-grid--compact .quick-grid__item {
  min-height: 126rpx;
  border-radius: 20rpx;
}

.quick-grid__badge {
  position: absolute;
  top: 10rpx;
  left: 14rpx;
  min-height: 34rpx;
  padding: 0 10rpx;
  border-radius: 999rpx;
  background: #ef5a36;
  color: #ffffff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18rpx;
  font-weight: 700;
}

.quick-grid__icon {
  color: #2a211d;
  font-size: 42rpx;
  font-weight: 900;
}

.quick-grid__title {
  color: #231815;
  font-size: 24rpx;
  font-weight: 800;
  text-align: center;
}

.quick-grid__subtitle {
  color: #9a8f87;
  font-size: 20rpx;
  text-align: center;
}
</style>
