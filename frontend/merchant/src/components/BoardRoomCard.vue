<script setup lang="ts">
import { computed } from 'vue';
import roomWatermark from '@/assets/tab/room-watermark.png';
import type { BoardRoomCard } from '@/types';

const props = defineProps<{
  item: BoardRoomCard;
}>();

const emit = defineEmits<{
  (event: 'open', item: BoardRoomCard): void;
}>();

const actionSummary = computed(() => {
  if (props.item.availableActions.length > 0) {
    return `现场动作 ${props.item.availableActions.length} 项`;
  }

  if (props.item.currentOrderNo) {
    return '可继续查看订单与房态细节';
  }

  return '当前以房态查看为主';
});
</script>

<template>
  <view class="room-card page-panel" @tap="emit('open', item)">
    <view class="room-card__stripe" :class="`room-card__stripe--${item.roomStateTone}`"></view>
    <image class="room-card__watermark" :src="roomWatermark" mode="aspectFit" />
    <view class="room-card__head">
      <view class="room-card__identity">
        <view class="room-card__dot"></view>
        <view class="room-card__title-group">
          <text class="room-card__name">{{ item.roomName }}</text>
          <text class="room-card__category">{{ item.categoryName }}</text>
        </view>
      </view>
      <text class="status-tag" :class="`status-tag--${item.roomStateTone}`">{{ item.roomStateText }}</text>
    </view>
    <view class="room-card__summary-grid">
      <view class="room-card__summary-card">
        <text class="room-card__summary-label">当前情况</text>
        <text class="room-card__meta">{{ item.currentOrderText }}</text>
      </view>
      <view class="room-card__summary-card room-card__summary-card--soft">
        <text class="room-card__summary-label">关联订单</text>
        <text class="room-card__order-no">{{ item.currentOrderNo || '暂无订单号' }}</text>
      </view>
    </view>
    <view class="room-card__tags">
      <text
        v-for="action in item.availableActions.slice(0, 4)"
        :key="action"
        class="room-card__tag"
      >
        {{ action }}
      </text>
      <text v-if="item.availableActions.length === 0" class="room-card__empty">暂无可用动作</text>
    </view>
    <view class="room-card__footer">
      <view class="room-card__footer-copy">
        <text class="room-card__footer-label">现场摘要</text>
        <text class="room-card__footer-value">{{ actionSummary }}</text>
      </view>
      <view class="room-card__footer-cta">
        <text class="room-card__footer-cta-text">查看详情</text>
        <text class="room-card__footer-cta-arrow">></text>
      </view>
    </view>
  </view>
</template>

<style scoped lang="scss">
.room-card {
  position: relative;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  gap: 16rpx;
  min-height: 248rpx;
  padding: 24rpx 20rpx 22rpx 28rpx;
  background: linear-gradient(180deg, rgba(255, 249, 244, 0.98) 0%, #ffffff 100%);
}

.room-card__stripe {
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 10rpx;
  z-index: 2;
}

.room-card__stripe--success {
  background: #2ccf91;
}

.room-card__stripe--warning {
  background: #7c6cf7;
}

.room-card__stripe--danger {
  background: #ef6b6c;
}

.room-card__stripe--primary {
  background: #62a7ff;
}

.room-card__watermark {
  position: absolute;
  right: -10rpx;
  bottom: -10rpx;
  width: 220rpx;
  height: 160rpx;
  opacity: 0.1;
}

.room-card__head {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 16rpx;
  position: relative;
  z-index: 2;
}

.room-card__identity {
  display: flex;
  align-items: center;
  gap: 14rpx;
}

.room-card__dot {
  width: 28rpx;
  height: 28rpx;
  border-radius: 50%;
  background: linear-gradient(180deg, #ffdca8 0%, #ffbf68 100%);
}

.room-card__title-group {
  display: flex;
  align-items: baseline;
  gap: 12rpx;
  flex-wrap: wrap;
}

.room-card__name {
  font-size: 34rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.room-card__category {
  font-size: 24rpx;
  color: var(--merchant-muted);
}

.room-card__meta {
  font-size: 24rpx;
  color: var(--merchant-primary-strong);
  font-weight: 600;
  position: relative;
  z-index: 2;
  line-height: 1.5;
}

.room-card__summary {
  position: relative;
  z-index: 2;
}

.room-card__summary-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12rpx;
  position: relative;
  z-index: 2;
}

.room-card__summary-card {
  display: flex;
  flex-direction: column;
  gap: 6rpx;
  min-height: 100rpx;
  padding: 16rpx 18rpx;
  border-radius: 20rpx;
  background: rgba(255, 247, 240, 0.92);
}

.room-card__summary-card--soft {
  background: rgba(255, 252, 248, 0.96);
}

.room-card__summary-label {
  font-size: 20rpx;
  color: var(--merchant-muted);
}

.room-card__order-no {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
  line-height: 1.5;
}

.room-card__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 10rpx;
  position: relative;
  z-index: 2;
}

.room-card__footer {
  position: relative;
  z-index: 2;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16rpx;
  padding-top: 4rpx;
  border-top: 1rpx solid rgba(255, 163, 88, 0.12);
}

.room-card__footer-copy {
  min-width: 0;
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 6rpx;
}

.room-card__footer-label {
  font-size: 20rpx;
  color: var(--merchant-muted);
}

.room-card__footer-value,
.room-card__footer-cta-text {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
  line-height: 1.5;
}

.room-card__footer-cta {
  display: inline-flex;
  align-items: center;
  gap: 8rpx;
  flex-shrink: 0;
}

.room-card__footer-cta-arrow {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-primary);
}

.room-card__tag {
  padding: 8rpx 16rpx;
  border-radius: 999rpx;
  background: var(--merchant-primary-soft);
  color: var(--merchant-primary);
  font-size: 20rpx;
  font-weight: 600;
}

.room-card__empty {
  font-size: 22rpx;
  color: var(--merchant-muted);
}
</style>
