<script setup lang="ts">
import { computed } from 'vue';
import type { Store } from '@/api';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, showToast } from '@/utils/navigation';

const props = withDefaults(defineProps<{
  currentStoreId: string;
  visibleStores: Store[];
  variant?: 'link' | 'inline';
}>(), {
  variant: 'link',
});

const emit = defineEmits<{
  (event: 'select', store: Store): void;
  (event: 'open-switch'): void;
}>();

const normalizedStores = computed(() =>
  props.visibleStores.map((store) => ({
    raw: store,
    id: String(store.storeId || store.store_id || store.id || ''),
    name: store.storeName || store.store_name || '当前门店',
  })),
);

const currentStoreLabel = computed(() => {
  const matched = normalizedStores.value.find((store) => store.id === props.currentStoreId);
  return matched?.name || '当前门店';
});

const selectableStores = computed(() => normalizedStores.value.filter((store) => store.id));
const switchableStores = computed(() => selectableStores.value.filter((store) => store.id !== props.currentStoreId));
const switchButtonText = computed(() => (switchableStores.value.length > 0 ? '切换门店' : '当前账号仅 1 家门店'));
const switchSummaryText = computed(() => {
  if (selectableStores.value.length === 0) {
    return '当前账号下暂无可用门店';
  }

  if (switchableStores.value.length === 0) {
    return `当前账号绑定 ${selectableStores.value.length} 家门店，正在使用当前门店`;
  }

  return `当前账号共绑定 ${selectableStores.value.length} 家门店，支持免登录切换`;
});
const storeModeLabel = computed(() => (switchableStores.value.length > 0 ? '多店账号' : '当前门店'));
const isInline = computed(() => props.variant === 'inline');
const canOpenSwitchPage = computed(() => !isInline.value && selectableStores.value.length > 0);

function handleOpenSwitch(): void {
  if (selectableStores.value.length === 0) {
    showToast('当前账号下暂无可切换门店');
    return;
  }

  if (switchableStores.value.length === 0) {
    showToast('当前账号仅绑定 1 家门店');
    return;
  }

  emit('open-switch');

  if (!isInline.value) {
    navigateTo(MERCHANT_APP_ROUTES.storeSwitch);
  }
}

function handleSelect(store: Store): void {
  emit('select', store);
}
</script>

<template>
  <view class="switch-wrap page-panel">
    <view class="switch-head">
      <view class="switch-meta">
        <view class="soft-pill store-status-pill">{{ storeModeLabel }}</view>
        <view class="switch-copy">
          <text class="switch-title">{{ currentStoreLabel }}</text>
          <text class="switch-subtitle">{{ switchSummaryText }}</text>
        </view>
      </view>

      <view
        v-if="canOpenSwitchPage"
        class="switch-link"
        hover-class="switch-link--active"
        @tap="handleOpenSwitch"
        @click="handleOpenSwitch"
      >
        {{ switchButtonText }}
      </view>

      <view v-else class="switch-link switch-link--disabled">
        {{ switchButtonText }}
      </view>
    </view>

    <view v-if="isInline && selectableStores.length > 0" class="switch-list">
      <button
        v-for="item in selectableStores"
        :key="item.id"
        class="switch-item"
        :class="{ 'switch-item--active': item.id === currentStoreId }"
        :disabled="item.id === currentStoreId"
        @tap="handleSelect(item.raw)"
        @click="handleSelect(item.raw)"
      >
        <text class="switch-item__name">{{ item.name }}</text>
        <text class="switch-item__meta">{{ item.id === currentStoreId ? '当前门店' : '点击切换' }}</text>
      </button>
    </view>
  </view>
</template>

<style scoped lang="scss">
.switch-wrap {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
  padding: 22rpx 24rpx;
}

.switch-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 20rpx;
}

.switch-meta {
  display: flex;
  align-items: flex-start;
  gap: 14rpx;
  min-width: 0;
}

.store-status-pill {
  min-width: 94rpx;
  min-height: 44rpx;
  font-size: 22rpx;
  flex-shrink: 0;
}

.switch-copy {
  min-width: 0;
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 6rpx;
}

.switch-title {
  min-width: 0;
  font-size: 28rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.switch-subtitle {
  font-size: 22rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}

.switch-link {
  min-height: 56rpx;
  padding: 0 18rpx;
  border-radius: 18rpx;
  border: 1rpx solid rgba(255, 154, 31, 0.18);
  background: rgba(255, 255, 255, 0.92);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 22rpx;
  font-weight: 700;
  color: var(--merchant-primary);
  flex-shrink: 0;
}

.switch-link--active {
  background: rgba(255, 244, 227, 0.96);
}

.switch-link--disabled {
  color: var(--merchant-muted);
  border-color: var(--merchant-border);
  background: rgba(248, 244, 239, 0.96);
}

.switch-list {
  display: grid;
  gap: 12rpx;
}

.switch-item {
  width: 100%;
  padding: 20rpx 24rpx;
  border-radius: 24rpx;
  border: 1rpx solid rgba(217, 119, 6, 0.18);
  background: rgba(255, 249, 244, 0.92);
  color: var(--merchant-text-strong);
  font-size: 24rpx;
  line-height: 1.4;
  display: flex;
  align-items: center;
  justify-content: space-between;
  text-align: left;
}

.switch-item--active {
  border-color: rgba(245, 158, 11, 0.4);
  background: rgba(255, 244, 227, 0.96);
}

.switch-item__name {
  font-weight: 700;
}

.switch-item__meta {
  font-size: 22rpx;
  color: var(--merchant-muted);
}
</style>
