<script setup lang="ts">
import type { StoreCard as StoreCardModel } from '@/types';

defineProps<{
  card: StoreCardModel;
  selectedTag?: string;
}>();

defineEmits<{
  (event: 'route'): void;
  (event: 'wifi'): void;
}>();
</script>

<template>
  <view class="page-hero-card store-hero">
    <image v-if="card.cover" :src="card.cover" class="store-hero__cover" mode="aspectFill" />
    <view class="store-hero__overlay" />
    <view class="store-hero__content">
      <view class="store-hero__head">
        <text class="page-badge">{{ card.businessStatusText }}</text>
        <text v-if="selectedTag" class="page-badge page-badge--soft">{{ selectedTag }}</text>
      </view>

      <view class="store-hero__title">{{ card.title }}</view>
      <view class="store-hero__address">{{ card.address || '门店地址待补充' }}</view>

      <view class="store-hero__tags">
        <text v-for="tag in card.authTags.slice(0, 4)" :key="tag" class="store-hero__tag">{{ tag }}</text>
      </view>

      <view class="store-hero__foot">
        <view class="store-hero__hint">
          <view>{{ card.distanceText || '距离待确认' }}</view>
          <view>{{ card.memberHint || '优惠信息在结算页核算' }}</view>
        </view>
        <view class="store-hero__actions">
          <button class="store-hero__button store-hero__button--ghost" @tap.stop="$emit('wifi')">门店 WiFi</button>
          <button class="store-hero__button" @tap.stop="$emit('route')">到店路线</button>
        </view>
      </view>
    </view>
  </view>
</template>

<style scoped lang="scss">
.store-hero {
  min-height: 360rpx;
  margin-bottom: 20rpx;
}

.store-hero__cover,
.store-hero__overlay {
  position: absolute;
  inset: 0;
}

.store-hero__cover {
  width: 100%;
  height: 100%;
}

.store-hero__overlay {
  background:
    linear-gradient(180deg, rgba(33, 23, 18, 0.08) 0%, rgba(33, 23, 18, 0.72) 100%),
    linear-gradient(120deg, rgba(255, 188, 88, 0.48) 0%, rgba(238, 92, 54, 0.38) 100%);
}

.store-hero__content {
  position: relative;
  z-index: 1;
  display: flex;
  min-height: 360rpx;
  flex-direction: column;
  justify-content: space-between;
  padding: 30rpx 28rpx;
  color: #fffdf8;
}

.store-hero__head,
.store-hero__actions,
.store-hero__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 12rpx;
}

.page-badge--soft {
  background: rgba(255, 255, 255, 0.24);
}

.store-hero__title {
  margin-top: 24rpx;
  font-size: 46rpx;
  font-weight: 900;
  line-height: 1.22;
}

.store-hero__address {
  margin-top: 12rpx;
  font-size: 24rpx;
  line-height: 1.6;
  color: rgba(255, 253, 248, 0.92);
}

.store-hero__tags {
  margin-top: 20rpx;
}

.store-hero__tag {
  min-height: 40rpx;
  padding: 0 14rpx;
  border-radius: 999rpx;
  background: rgba(255, 255, 255, 0.16);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 20rpx;
  font-weight: 700;
}

.store-hero__foot {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 18rpx;
  margin-top: 26rpx;
}

.store-hero__hint {
  display: flex;
  flex-direction: column;
  gap: 10rpx;
  font-size: 22rpx;
  line-height: 1.5;
  color: rgba(255, 253, 248, 0.88);
}

.store-hero__button {
  min-width: 140rpx;
  min-height: 64rpx;
  padding: 0 22rpx;
  border: none;
  border-radius: 999rpx;
  background: rgba(255, 255, 255, 0.96);
  color: #2a211d;
  font-size: 22rpx;
  font-weight: 800;
}

.store-hero__button::after {
  border: none;
}

.store-hero__button--ghost {
  background: rgba(255, 255, 255, 0.16);
  color: #fffdf8;
}
</style>
