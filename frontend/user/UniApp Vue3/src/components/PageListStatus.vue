<script setup lang="ts">
import PageEmptyState from './PageEmptyState.vue';
import PageErrorState from './PageErrorState.vue';
import PageSkeletonList from './PageSkeletonList.vue';

withDefaults(
  defineProps<{
    loading?: boolean;
    error?: string;
    empty?: boolean;
    emptyTitle?: string;
    emptyDescription?: string;
    errorTitle?: string;
    retryText?: string;
    skeletonRows?: number;
  }>(),
  {
    loading: false,
    error: '',
    empty: false,
    emptyTitle: '暂无数据',
    emptyDescription: '当前筛选条件下还没有可展示的内容。',
    errorTitle: '加载失败',
    retryText: '重新加载',
    skeletonRows: 4,
  },
);

const emit = defineEmits<{
  (event: 'retry'): void;
}>();
</script>

<template>
  <PageSkeletonList v-if="loading" :rows="skeletonRows" />
  <view v-else-if="error" class="status-stack">
    <PageErrorState :title="errorTitle" :description="error" />
    <button class="status-button" @tap="emit('retry')">{{ retryText }}</button>
  </view>
  <PageEmptyState
    v-else-if="empty"
    :title="emptyTitle"
    :description="emptyDescription"
  />
</template>

<style scoped lang="scss">
.status-stack {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.status-button {
  padding: 18rpx 24rpx;
  border: none;
  border-radius: 16rpx;
  background: #0ea5e9;
  color: #ffffff;
  font-size: 24rpx;
  line-height: 1;
}
</style>
