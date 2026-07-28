<script setup lang="ts">
withDefaults(
  defineProps<{
    title?: string;
    description?: string;
  }>(),
  {
    title: '暂无内容',
    description: '这里会根据当前业务数据展示内容。',
  },
);
</script>

<template>
  <view class="page-panel state-box">
    <view class="state-box__icon">空</view>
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
  min-height: 240rpx;
  padding: 32rpx;
  text-align: center;
}

.state-box__icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 72rpx;
  height: 72rpx;
  border-radius: 50%;
  background: #fff3e7;
  color: #d65a1f;
  font-size: 24rpx;
  font-weight: 800;
}

.state-box__title {
  color: #231815;
  font-size: 30rpx;
  font-weight: 700;
}

.state-box__desc {
  color: #64748b;
  font-size: 24rpx;
  line-height: 1.6;
}
</style>
