<script setup lang="ts">
import { computed, ref } from 'vue';
import { onShow } from '@dcloudio/uni-app';
import { storeApi, type Store } from '@/api';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext } from '@/hooks';
import { useMerchantSessionStore, useMerchantStoreContextStore } from '@/stores';
import { showToast } from '@/utils/navigation';

const sessionStore = useMerchantSessionStore();
const storeContextStore = useMerchantStoreContextStore();
const { currentStoreSummary, visibleStores, currentStore } = useCurrentStoreContext();
const { syncStore, refreshWorkbench } = useMerchantOperationContext();
const loading = ref(false);

const storeCountText = computed(() => `${visibleStores.value.length} 家门店`);

async function ensureVisibleStores(): Promise<void> {
  if (loading.value || visibleStores.value.length > 1) {
    return;
  }

  loading.value = true;
  try {
    const result = await storeApi.list({ page_size: 200 });
    if (Array.isArray(result.items) && result.items.length > 0) {
      sessionStore.visibleStores = result.items;
      storeContextStore.setVisibleStores(result.items);
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '门店列表加载失败');
  } finally {
    loading.value = false;
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshWorkbench(store);
    showToast(`已切换到${store.storeName || store.store_name || '当前门店'}`);

    if (typeof uni !== 'undefined' && typeof uni.navigateBack === 'function') {
      uni.navigateBack({ delta: 1 });
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

onShow(() => {
  void ensureVisibleStores();

  if (!currentStore.value && visibleStores.value.length > 0) {
    void handleSelectStore(visibleStores.value[0]);
  }
});
</script>

<template>
  <MerchantPageShell title="切换门店" subtitle="选择当前账号下的门店工作上下文">
    <view class="switch-page-intro page-panel">
      <text class="switch-page-intro__title">{{ currentStoreSummary.storeName || '未选择门店' }}</text>
      <text class="switch-page-intro__meta">当前可管理 {{ storeCountText }}</text>
    </view>

    <view v-if="loading" class="switch-page-loading page-panel">门店列表加载中...</view>

    <StoreSwitchBar
      :current-store-id="currentStoreSummary.storeId"
      :visible-stores="visibleStores"
      variant="inline"
      @select="handleSelectStore"
    />
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.switch-page-intro {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  padding: 24rpx;
}

.switch-page-intro__title {
  font-size: 32rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.switch-page-intro__meta {
  font-size: 24rpx;
  color: var(--merchant-muted);
}

.switch-page-loading {
  padding: 24rpx;
  font-size: 24rpx;
  color: var(--merchant-muted);
}
</style>
