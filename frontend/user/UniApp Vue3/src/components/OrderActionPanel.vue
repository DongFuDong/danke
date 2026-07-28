<script setup lang="ts">
defineProps<{
  actions: Array<{ key: string; label: string }>;
}>();

defineEmits<{
  (event: 'action', key: string): void;
}>();
</script>

<template>
  <view class="page-panel action-panel">
    <view class="page-divider-title">订单操作</view>
    <view v-if="actions.length" class="action-panel__grid">
      <button
        v-for="item in actions"
        :key="item.key"
        class="action-panel__button"
        @tap="$emit('action', item.key)"
      >
        {{ item.label }}
      </button>
    </view>
    <view v-else class="action-panel__empty">当前订单暂无可执行动作</view>
  </view>
</template>

<style scoped lang="scss">
.action-panel {
  margin-bottom: 18rpx;
  padding: 26rpx 24rpx;
}

.action-panel__grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14rpx;
}

.action-panel__button {
  min-height: 84rpx;
  border: 1rpx solid #ece4d8;
  border-radius: 22rpx;
  background: #fffaf5;
  color: #3b2b22;
  font-size: 26rpx;
  font-weight: 700;
}

.action-panel__button::after {
  border: none;
}

.action-panel__empty {
  color: #8b8079;
  font-size: 24rpx;
  line-height: 1.6;
}
</style>
