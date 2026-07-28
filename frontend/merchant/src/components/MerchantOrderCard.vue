<script setup lang="ts">
import { computed } from 'vue';
import type { MerchantOrderCard } from '@/types';

const props = defineProps<{
  item: MerchantOrderCard;
}>();

const emit = defineEmits<{
  (event: 'open', item: MerchantOrderCard): void;
}>();

const actionCount = computed(() =>
  [
    props.item.canRenew,
    props.item.canChangeRoom,
    props.item.canCancelReservation,
    props.item.canFinish,
  ].filter(Boolean).length,
);

const footerHint = computed(() => {
  if (actionCount.value > 0) {
    return `当前可处理 ${actionCount.value} 项现场动作`;
  }

  return '当前订单以详情查看为主';
});
</script>

<template>
  <view class="order-card page-panel" @tap="emit('open', item)" @click="emit('open', item)">
    <view class="order-card__stripe" :class="`order-card__stripe--${item.statusTone}`"></view>
    <view class="order-card__head">
      <view class="order-card__head-main">
        <text class="order-card__no">{{ item.orderNo }}</text>
        <text class="order-card__meta order-card__meta--sub">{{ item.orderTypeText }}</text>
      </view>
      <text class="status-tag" :class="`status-tag--${item.statusTone}`">{{ item.statusText }}</text>
    </view>
    <view class="order-card__summary">
      <view class="order-card__summary-main">
        <text class="order-card__amount">{{ item.amountText }}</text>
        <text class="order-card__time">{{ item.createdAt }}</text>
      </view>
      <view class="order-card__summary-side">
        <text class="order-card__summary-label">支付/退款</text>
        <text class="order-card__summary-value">{{ item.paymentStatusText }} / {{ item.refundStatusText }}</text>
      </view>
    </view>
    <view class="order-card__info-grid">
      <view class="order-card__info-item">
        <text class="order-card__info-label">包间</text>
        <text class="order-card__info-value">{{ item.roomName }}</text>
      </view>
      <view class="order-card__info-item">
        <text class="order-card__info-label">门店</text>
        <text class="order-card__info-value">{{ item.storeName }}</text>
      </view>
    </view>
    <view class="order-card__tags">
      <text class="order-card__tag order-card__tag--soft">{{ item.paymentStatusText }}</text>
      <text class="order-card__tag order-card__tag--soft">{{ item.refundStatusText }}</text>
      <text v-if="item.canRenew" class="order-card__tag">可续时</text>
      <text v-if="item.canChangeRoom" class="order-card__tag">可换房</text>
      <text v-if="item.canCancelReservation" class="order-card__tag">可取消预约</text>
      <text v-if="item.canFinish" class="order-card__tag">可结束</text>
    </view>
    <view class="order-card__footer">
      <view class="order-card__footer-copy">
        <text class="order-card__footer-label">现场处理</text>
        <text class="order-card__footer-value">{{ footerHint }}</text>
      </view>
      <view class="order-card__footer-cta">
        <text class="order-card__footer-cta-text">查看详情</text>
        <text class="order-card__footer-cta-arrow">></text>
      </view>
    </view>
  </view>
</template>

<style scoped lang="scss">
.order-card {
  position: relative;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  gap: 16rpx;
  padding: 24rpx;
  background: linear-gradient(180deg, rgba(255, 249, 243, 0.98) 0%, rgba(255, 255, 255, 0.98) 100%);
}

.order-card__head,
.order-card__summary {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 16rpx;
}

.order-card__stripe {
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 10rpx;
}

.order-card__stripe--success {
  background: #2ccf91;
}

.order-card__stripe--warning {
  background: #7c6cf7;
}

.order-card__stripe--danger {
  background: #ef6b6c;
}

.order-card__stripe--primary {
  background: #62a7ff;
}

.order-card__head-main {
  min-width: 0;
  display: flex;
  flex-direction: column;
  gap: 8rpx;
}

.order-card__no,
.order-card__amount {
  font-size: 30rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.order-card__meta,
.order-card__time {
  font-size: 24rpx;
  color: var(--merchant-muted);
  line-height: 1.5;
}

.order-card__meta--sub {
  font-size: 22rpx;
}

.order-card__summary {
  align-items: stretch;
}

.order-card__summary-main,
.order-card__summary-side {
  min-width: 0;
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 6rpx;
  padding: 16rpx 18rpx;
  border-radius: 20rpx;
  background: rgba(255, 247, 240, 0.92);
}

.order-card__summary-side {
  flex: 0.95;
  align-items: flex-end;
  text-align: right;
  background: rgba(255, 252, 248, 0.96);
}

.order-card__summary-label {
  font-size: 20rpx;
  color: var(--merchant-muted);
}

.order-card__summary-value {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
  line-height: 1.5;
}

.order-card__info-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12rpx;
}

.order-card__info-item {
  display: flex;
  flex-direction: column;
  gap: 6rpx;
  padding: 14rpx 16rpx;
  border-radius: 18rpx;
  background: rgba(255, 247, 240, 0.9);
}

.order-card__info-label {
  font-size: 20rpx;
  color: var(--merchant-muted);
}

.order-card__info-value {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
  line-height: 1.4;
}

.order-card__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 12rpx;
}

.order-card__footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16rpx;
  padding-top: 4rpx;
  border-top: 1rpx solid rgba(255, 163, 88, 0.12);
}

.order-card__footer-copy {
  min-width: 0;
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 6rpx;
}

.order-card__footer-label {
  font-size: 20rpx;
  color: var(--merchant-muted);
}

.order-card__footer-value,
.order-card__footer-cta-text {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
  line-height: 1.5;
}

.order-card__footer-cta {
  display: inline-flex;
  align-items: center;
  gap: 8rpx;
  flex-shrink: 0;
}

.order-card__footer-cta-arrow {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-primary);
}

.order-card__tag {
  font-size: 22rpx;
  padding: 8rpx 16rpx;
  border-radius: 999rpx;
  background: var(--merchant-primary-soft);
  color: var(--merchant-primary);
}

.order-card__tag--soft {
  background: rgba(255, 247, 240, 0.92);
  color: var(--merchant-text);
}
</style>
