<script setup lang="ts">
defineProps<{
  title: string;
  rows: Array<{ label: string; value: string }>;
}>();
</script>

<template>
  <view class="page-panel info-list">
    <view class="page-divider-title">{{ title }}</view>
    <view class="info-list__rows">
      <view v-for="row in rows" :key="`${title}-${row.label}`" class="info-list__row">
        <text class="info-list__label">{{ row.label }}</text>
        <text class="info-list__value">{{ row.value }}</text>
      </view>
    </view>
  </view>
</template>

<style scoped lang="scss">
.info-list {
  margin-bottom: 18rpx;
  padding: 26rpx 24rpx;
}

.info-list__rows {
  display: flex;
  flex-direction: column;
  gap: 14rpx;
}

.info-list__row {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 20rpx;
  padding: 18rpx 0;
  border-bottom: 1rpx solid #f1ebe4;
}

.info-list__row:last-child {
  border-bottom: none;
  padding-bottom: 0;
}

.info-list__label,
.info-list__value {
  font-size: 24rpx;
  line-height: 1.6;
}

.info-list__label {
  color: #8b8079;
}

.info-list__value {
  color: #231815;
  font-weight: 700;
  text-align: right;
}
</style>
