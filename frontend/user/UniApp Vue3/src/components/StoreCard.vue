<script setup lang="ts">
import { computed } from 'vue';
import type { StoreCard as StoreCardModel } from '@/types';

const props = defineProps<{
  card: StoreCardModel;
}>();

const emit = defineEmits<{
  (event: 'select'): void;
}>();

const statusTag = computed(() => {
  if (props.card.businessStatus === 'OPEN') {
    return '营业中';
  }
  if (props.card.businessStatus === 'PAUSED') {
    return '暂停营业';
  }
  if (props.card.businessStatus === 'MAINTENANCE_UPGRADE') {
    return '装修中';
  }
  return props.card.businessStatusText || '待确认';
});
</script>

<template>
  <view class="page-panel store-card" @tap="emit('select')">
    <view class="store-card__media">
      <image v-if="card.cover" :src="card.cover" class="store-card__image" mode="aspectFill" />
      <view v-else class="store-card__placeholder">
        <view class="store-card__placeholder-title">自助式社交娱乐空间</view>
        <view class="store-card__placeholder-subtitle">私密 · 沉浸 · 随时开局</view>
        <view class="store-card__cta">咨询了解</view>
      </view>
    </view>

    <view class="store-card__content">
      <view class="store-card__top">
        <text class="store-card__status">{{ statusTag }}</text>
        <view class="store-card__title">{{ card.title }}</view>
      </view>

      <view class="store-card__line">{{ card.address || '地址待补充' }}</view>
      <view class="store-card__tags">
        <text v-for="tag in card.authTags.slice(0, 3)" :key="tag" class="store-card__tag">{{ tag }}</text>
      </view>

      <view class="store-card__bottom">
        <view class="store-card__distance">距我{{ card.distanceText || '--' }}</view>
        <view class="store-card__link">查看门店</view>
      </view>
    </view>
  </view>
</template>

<style scoped lang="scss">
.store-card {
  display: flex;
  align-items: stretch;
  gap: 22rpx;
  padding: 22rpx;
}

.store-card__media {
  position: relative;
  flex-shrink: 0;
  width: 232rpx;
  height: 208rpx;
  overflow: hidden;
  border-radius: 28rpx;
  background: linear-gradient(135deg, #e8e2d9 0%, #f4f2ee 100%);
}

.store-card__image {
  width: 100%;
  height: 100%;
}

.store-card__placeholder {
  display: flex;
  flex-direction: column;
  justify-content: flex-end;
  width: 100%;
  height: 100%;
  padding: 22rpx;
  background:
    linear-gradient(180deg, rgba(38, 30, 28, 0) 0%, rgba(38, 30, 28, 0.48) 100%),
    linear-gradient(135deg, #d7d1c5 0%, #eff1ef 100%);
}

.store-card__placeholder-title {
  color: #ffffff;
  font-size: 26rpx;
  font-weight: 800;
  line-height: 1.4;
}

.store-card__placeholder-subtitle {
  margin-top: 8rpx;
  color: rgba(255, 255, 255, 0.92);
  font-size: 22rpx;
}

.store-card__cta {
  width: 140rpx;
  min-height: 54rpx;
  margin: 16rpx 0 0;
  border: none;
  border-radius: 999rpx;
  background: rgba(255, 255, 255, 0.95);
  color: #31323c;
  font-size: 24rpx;
  font-weight: 700;
}

.store-card__content {
  display: flex;
  flex: 1;
  min-width: 0;
  flex-direction: column;
  gap: 12rpx;
}

.store-card__top {
  display: flex;
  flex-direction: column;
  gap: 10rpx;
}

.store-card__status {
  width: fit-content;
  min-width: 112rpx;
  padding: 10rpx 18rpx;
  border-radius: 18rpx;
  background: linear-gradient(135deg, #ff9f0f 0%, #ff7c00 100%);
  color: #ffffff;
  font-size: 24rpx;
  font-weight: 700;
}

.store-card__title {
  color: #23324a;
  font-size: 38rpx;
  font-weight: 800;
  line-height: 1.35;
}

.store-card__line {
  color: #8a807a;
  font-size: 24rpx;
  line-height: 1.6;
}

.store-card__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 10rpx;
}

.store-card__tag {
  min-height: 36rpx;
  padding: 0 12rpx;
  border-radius: 999rpx;
  background: #fff4e4;
  color: #ff9800;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20rpx;
  font-weight: 700;
}

.store-card__bottom {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20rpx;
  margin-top: auto;
}

.store-card__distance {
  min-width: 148rpx;
  padding: 12rpx 16rpx;
  border: 2rpx solid #ffd188;
  border-radius: 16rpx;
  color: #ff9a00;
  font-size: 24rpx;
  text-align: center;
}

.store-card__link {
  color: #ef5a36;
  font-size: 24rpx;
  font-weight: 800;
}
</style>
