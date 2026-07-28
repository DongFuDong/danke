<script setup lang="ts">
defineProps<{
  status: 'success' | 'failed' | 'cancelled' | 'pending';
  title: string;
  description: string;
  amountText?: string;
}>();
</script>

<template>
  <view class="page-hero-card result-hero" :class="`result-hero--${status}`">
    <view class="result-hero__icon">
      <text v-if="status === 'success'">✓</text>
      <text v-else-if="status === 'pending'">…</text>
      <text v-else>!</text>
    </view>
    <view class="result-hero__title">{{ title }}</view>
    <view class="result-hero__desc">{{ description }}</view>
    <view v-if="amountText" class="result-hero__amount">本次金额 {{ amountText }}</view>
  </view>
</template>

<style scoped lang="scss">
.result-hero {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 14rpx;
  padding: 34rpx 28rpx;
  text-align: center;
}

.result-hero--failed,
.result-hero--cancelled {
  background: linear-gradient(135deg, #f1745c 0%, #f7a070 100%);
}

.result-hero--pending {
  background: linear-gradient(135deg, #f2a33a 0%, #ffcb5a 100%);
}

.result-hero__icon {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 100rpx;
  height: 100rpx;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.16);
  color: #fffdf8;
  font-size: 52rpx;
  font-weight: 900;
}

.result-hero__title {
  color: #fffdf8;
  font-size: 40rpx;
  font-weight: 900;
}

.result-hero__desc,
.result-hero__amount {
  color: rgba(255, 253, 248, 0.92);
  font-size: 24rpx;
  line-height: 1.6;
}
</style>
