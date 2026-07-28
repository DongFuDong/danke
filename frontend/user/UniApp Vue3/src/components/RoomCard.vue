<script setup lang="ts">
import { computed } from 'vue';
import type { RoomCard as RoomCardModel } from '@/types';

const props = defineProps<{
  card: RoomCardModel;
}>();

const emit = defineEmits<{
  (event: 'select'): void;
}>();

const normalizedStatus = computed(() => (props.card.status || '').trim().toUpperCase());

const toneClass = computed(() => {
  if (normalizedStatus.value === 'IN_USE') {
    return 'room-card--using';
  }
  if (normalizedStatus.value === 'RESERVED' || normalizedStatus.value === 'WAIT_USE') {
    return 'room-card--reserved';
  }
  if (normalizedStatus.value === 'MAINTENANCE' || normalizedStatus.value === 'RENOVATION') {
    return 'room-card--maintenance';
  }
  if (normalizedStatus.value === 'CLEANING' || normalizedStatus.value === 'WAIT_CLEAN') {
    return 'room-card--cleaning';
  }
  return 'room-card--idle';
});

const statusText = computed(() => props.card.statusText || '空闲中');
const actionText = computed(() => {
  if (normalizedStatus.value === 'IN_USE') return '查看';
  if (normalizedStatus.value === 'RESERVED' || normalizedStatus.value === 'WAIT_USE') return '看时段';
  if (normalizedStatus.value === 'CLEANING' || normalizedStatus.value === 'WAIT_CLEAN') return '稍后约';
  if (normalizedStatus.value === 'MAINTENANCE' || normalizedStatus.value === 'RENOVATION') return '暂不可约';
  return '选择';
});
</script>

<template>
  <view class="room-card" :class="toneClass" @tap="emit('select')">
    <view class="room-card__status-bar">
      <text>{{ statusText }}</text>
    </view>

    <view class="room-card__media">
      <image v-if="card.cover" :src="card.cover" class="room-card__image" mode="aspectFill" />
      <view v-else class="room-card__placeholder" />
    </view>

    <view class="room-card__content">
      <view class="room-card__title">{{ card.title }}</view>
      <view v-if="card.subtitle" class="room-card__subtitle">{{ card.subtitle }}</view>

      <view v-if="card.features.length" class="room-card__features">
        <text v-for="feature in card.features.slice(0, 3)" :key="feature" class="room-card__feature">
          {{ feature }}
        </text>
      </view>

      <view class="room-card__footer">
        <view class="room-card__price">{{ card.priceText || '价格待确认' }}</view>
        <button class="room-card__button" @tap.stop="emit('select')">{{ actionText }}</button>
      </view>
    </view>
  </view>
</template>

<style scoped lang="scss">
.room-card {
  overflow: hidden;
  border-radius: 24rpx;
  background: #ffffff;
  border: 2rpx solid rgba(240, 234, 228, 0.88);
}

.room-card__status-bar {
  display: flex;
  align-items: center;
  min-height: 56rpx;
  padding: 0 18rpx;
  color: #ffffff;
  font-size: 24rpx;
  font-weight: 700;
}

.room-card--using .room-card__status-bar {
  background: #e46a68;
}

.room-card--reserved .room-card__status-bar {
  background: #41c08c;
}

.room-card--maintenance .room-card__status-bar {
  background: #68a0db;
}

.room-card--cleaning .room-card__status-bar {
  background: #6f68cc;
}

.room-card--idle .room-card__status-bar {
  background: #ffb948;
}

.room-card__media {
  height: 220rpx;
  background: linear-gradient(135deg, #eee6dc 0%, #f9f5ef 100%);
}

.room-card__image,
.room-card__placeholder {
  width: 100%;
  height: 100%;
}

.room-card__placeholder {
  background:
    linear-gradient(180deg, rgba(255, 255, 255, 0.1) 0%, rgba(224, 209, 194, 0.45) 100%),
    linear-gradient(135deg, #e5d8cb 0%, #f6f4f1 100%);
}

.room-card__content {
  padding: 20rpx 18rpx 18rpx;
}

.room-card__title {
  color: #141414;
  font-size: 32rpx;
  font-weight: 800;
}

.room-card__subtitle {
  margin-top: 10rpx;
  color: #9b8e86;
  font-size: 24rpx;
}

.room-card__features {
  display: flex;
  flex-wrap: wrap;
  gap: 10rpx;
  margin-top: 14rpx;
}

.room-card__feature {
  padding: 8rpx 14rpx;
  border-radius: 999rpx;
  background: #fff4e5;
  color: #ff9500;
  font-size: 22rpx;
}

.room-card__footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 18rpx;
  margin-top: 18rpx;
}

.room-card__price {
  color: #231815;
  font-size: 28rpx;
  font-weight: 800;
}

.room-card__button {
  min-width: 120rpx;
  min-height: 60rpx;
  border: none;
  border-radius: 16rpx;
  background: #eb4f2c;
  color: #ffffff;
  font-size: 24rpx;
  font-weight: 700;
}
</style>
