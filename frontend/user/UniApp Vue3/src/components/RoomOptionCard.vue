<script setup lang="ts">
import type { RoomCard as RoomCardModel } from '@/types';

defineProps<{
  card: RoomCardModel;
  active?: boolean;
}>();

defineEmits<{
  (event: 'select'): void;
}>();
</script>

<template>
  <view class="room-option" :class="{ 'room-option--active': active }" @tap="$emit('select')">
    <view class="room-option__head">
      <view>
        <view class="room-option__title">{{ card.title }}</view>
        <view class="room-option__sub">{{ card.subtitle || card.highlightText || '可预约包间' }}</view>
      </view>
      <text class="room-option__status">{{ card.statusText }}</text>
    </view>

    <view class="room-option__meta">
      <text v-if="card.capacityText" class="room-option__pill">{{ card.capacityText }}</text>
      <text v-for="feature in card.features.slice(0, 3)" :key="feature" class="room-option__pill">{{ feature }}</text>
    </view>

    <view class="room-option__foot">
      <text class="room-option__price">{{ card.priceText }}</text>
      <text class="room-option__cta">{{ active ? '当前已选' : '选这个房间' }}</text>
    </view>
  </view>
</template>

<style scoped lang="scss">
.room-option {
  padding: 24rpx;
  border: 2rpx solid #efe6db;
  border-radius: 24rpx;
  background: #ffffff;
}

.room-option--active {
  border-color: #ffb327;
  background: #fff8eb;
  box-shadow: 0 12rpx 24rpx rgba(255, 179, 39, 0.14);
}

.room-option__head,
.room-option__foot,
.room-option__meta {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14rpx;
}

.room-option__title {
  color: #231815;
  font-size: 30rpx;
  font-weight: 800;
}

.room-option__sub {
  margin-top: 8rpx;
  color: #8b8079;
  font-size: 22rpx;
  line-height: 1.5;
}

.room-option__status,
.room-option__pill {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  min-height: 40rpx;
  padding: 0 14rpx;
  border-radius: 999rpx;
  font-size: 20rpx;
  font-weight: 700;
}

.room-option__status {
  color: #ff9800;
  background: #fff2dd;
}

.room-option__meta {
  flex-wrap: wrap;
  justify-content: flex-start;
  margin-top: 18rpx;
}

.room-option__pill {
  color: #7b6453;
  background: #f6f1eb;
}

.room-option__foot {
  margin-top: 18rpx;
}

.room-option__price {
  color: #231815;
  font-size: 30rpx;
  font-weight: 900;
}

.room-option__cta {
  color: #ef5a36;
  font-size: 24rpx;
  font-weight: 800;
}
</style>
