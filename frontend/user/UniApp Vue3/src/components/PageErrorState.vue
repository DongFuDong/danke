<script setup lang="ts">
withDefaults(
  defineProps<{
    title?: string;
    description?: string;
  }>(),
  {
    title: '加载失败',
    description: '请检查网络或稍后重试。',
  },
);
</script>

<template>
  <view class="page-panel state-box state-box--error">
    <view class="state-box__icon">!</view>
    <view class="state-box__title">{{ title }}</view>
    <view class="state-box__desc">{{ description }}</view>
  </view>
</template>

<style scoped lang="scss">
.state-box {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
  align-items: center;
  justify-content: center;
  min-height: 220rpx;
  padding: 32rpx;
  text-align: center;
}

.state-box--error {
  border-color: #fecaca;
  background: #fff1f2;
}

.state-box__icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 72rpx;
  height: 72rpx;
  border-radius: 50%;
  background: #fee2e2;
  color: #b91c1c;
  font-size: 32rpx;
  font-weight: 900;
}

.state-box__title {
  color: #b91c1c;
  font-size: 30rpx;
  font-weight: 700;
}

.state-box__desc {
  color: #7f1d1d;
  font-size: 24rpx;
  line-height: 1.6;
}
</style>
