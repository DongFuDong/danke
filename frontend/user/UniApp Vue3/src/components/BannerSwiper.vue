<script setup lang="ts">
defineProps<{
  title: string;
  subtitle: string;
  items: string[];
  badge?: string;
  mascotText?: string;
}>();

const emit = defineEmits<{
  (event: 'tap'): void;
}>();
</script>

<template>
  <view class="page-hero-card banner-swiper" @tap="emit('tap')">
    <swiper
      v-if="items.length"
      class="banner-swiper__track"
      circular
      autoplay
      interval="3800"
      duration="500"
      indicator-dots
      indicator-color="rgba(255,255,255,0.24)"
      indicator-active-color="#ffffff"
    >
      <swiper-item v-for="item in items" :key="item">
        <image :src="item" class="banner-swiper__image" mode="aspectFill" />
      </swiper-item>
    </swiper>
    <view v-else class="banner-swiper__track banner-swiper__track--empty" />

    <view class="banner-swiper__overlay" />
    <view class="banner-swiper__content">
      <view v-if="badge" class="page-badge">{{ badge }}</view>
      <view class="banner-swiper__title">{{ title }}</view>
      <view class="banner-swiper__subtitle">{{ subtitle }}</view>
    </view>
    <view class="banner-swiper__mascot">{{ mascotText || '蛋壳' }}</view>
  </view>
</template>

<style scoped lang="scss">
.banner-swiper {
  min-height: 360rpx;
}

.banner-swiper__track,
.banner-swiper__overlay,
.banner-swiper__content {
  position: absolute;
  inset: 0;
}

.banner-swiper__track {
  width: 100%;
  height: 100%;
}

.banner-swiper__track--empty {
  background: transparent;
}

.banner-swiper__image {
  width: 100%;
  height: 100%;
}

.banner-swiper__overlay {
  background: linear-gradient(180deg, rgba(34, 16, 10, 0.08) 0%, rgba(34, 16, 10, 0.3) 100%);
}

.banner-swiper__content {
  z-index: 1;
  display: flex;
  flex-direction: column;
  justify-content: center;
  gap: 16rpx;
  padding: 40rpx 34rpx;
}

.banner-swiper__title {
  width: 62%;
  color: #ffffff;
  font-size: 62rpx;
  font-weight: 900;
  line-height: 1.14;
}

.banner-swiper__subtitle {
  width: 62%;
  color: rgba(255, 255, 255, 0.92);
  font-size: 26rpx;
  line-height: 1.6;
}

.banner-swiper__mascot {
  position: absolute;
  right: 30rpx;
  bottom: 26rpx;
  z-index: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  width: 210rpx;
  height: 210rpx;
  border-radius: 50%;
  background: radial-gradient(circle at 30% 30%, #fff7d2 0%, #ffe09f 40%, rgba(255, 126, 74, 0.92) 100%);
  color: rgba(255, 255, 255, 0.96);
  font-size: 38rpx;
  font-weight: 900;
}
</style>
