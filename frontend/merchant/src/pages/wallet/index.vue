<script setup lang="ts">
import { computed } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useWalletStateStore } from '@/stores';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import type { Store } from '@/api';

const walletStore = useWalletStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();

const latestLedgerRows = computed(() => walletStore.ledgerItems.slice(0, 5));
const hasWalletData = computed(() =>
  walletStore.balanceText !== '0.00'
  || walletStore.withdrawBalanceText !== '0.00'
  || latestLedgerRows.value.length > 0,
);

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function loadWallet(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    return;
  }

  walletStore.setStoreId(storeId);
  await walletStore.loadWalletBundle();
}

async function refreshWallet(showSuccess = false): Promise<void> {
  try {
    await loadWallet();
    if (showSuccess && !walletStore.error) {
      showToast('余额信息已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '钱包加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshWallet();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

onShow(() => {
  void refreshWallet();
});

onPullDownRefresh(() => {
  void refreshWallet(true);
});
</script>

<template>
  <MerchantPageShell title="余额管理">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.wallet')"
      title="无法访问钱包"
      description="当前账号没有查看钱包页面的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <view v-if="walletStore.error && hasWalletData" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">钱包数据未完全同步</text>
          <text class="soft-alert__desc">{{ walletStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="refreshWallet(true)" @click="refreshWallet(true)">重新同步</button>
          <button class="ghost-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.walletLedger)" @click="navigateTo(MERCHANT_APP_ROUTES.walletLedger)">查看流水</button>
        </view>
      </view>

      <view v-if="walletStore.loading && !hasWalletData" class="state-card page-panel">钱包数据加载中...</view>
      <view v-else-if="walletStore.error && !hasWalletData" class="state-card page-panel state-card--block">
        <text class="placeholder-text">{{ walletStore.error }}</text>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="refreshWallet(true)" @click="refreshWallet(true)">重新加载</button>
          <button class="ghost-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.walletWithdraw)" @click="navigateTo(MERCHANT_APP_ROUTES.walletWithdraw)">提现申请</button>
        </view>
      </view>

      <view class="balance-card page-panel">
        <text class="balance-card__title">我的余额</text>
        <text class="balance-card__amount">¥ {{ walletStore.balanceText }}</text>
        <text class="balance-card__sub">可提现余额：¥ {{ walletStore.withdrawBalanceText }}</text>
      </view>

      <SectionCard title="账户摘要">
        <view class="summary-grid">
          <view class="summary-item page-panel">
            <text class="summary-item__label">当前门店</text>
            <text class="summary-item__value">{{ currentStoreSummary.storeName || '未选择门店' }}</text>
          </view>
          <view class="summary-item page-panel">
            <text class="summary-item__label">提现范围</text>
            <text class="summary-item__value">¥{{ walletStore.withdrawMinText }} - ¥{{ walletStore.withdrawMaxText }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="余额流水">
        <view v-if="walletStore.loading && latestLedgerRows.length === 0 && !walletStore.error" class="placeholder-text">流水加载中...</view>
        <view v-else-if="latestLedgerRows.length === 0" class="placeholder-text">暂无余额流水记录。</view>
        <view v-else class="ledger-table">
          <view class="ledger-table__head">
            <text>日期</text>
            <text>类型</text>
            <text>金额</text>
          </view>
          <view v-for="item in latestLedgerRows" :key="item.id" class="ledger-table__row">
            <text>{{ item.createdAt }}</text>
            <text>{{ item.typeText }}</text>
            <text class="ledger-table__amount">{{ item.amountText }}</text>
          </view>
        </view>
      </SectionCard>

      <view class="action-grid">
        <button class="ghost-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.walletWithdraw)">提现申请</button>
        <button class="ghost-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.walletLedger)">余额流水</button>
        <button class="ghost-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.walletWithdrawRecords)">提现记录</button>
      </view>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.balance-card {
  min-height: 220rpx;
  padding: 30rpx 24rpx;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 16rpx;
}

.balance-card__title {
  font-size: 44rpx;
  font-weight: 700;
}

.balance-card__amount {
  font-size: 78rpx;
  font-weight: 700;
  color: var(--merchant-primary);
}

.balance-card__sub {
  font-size: 26rpx;
  color: #666666;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18rpx;
}

.summary-item {
  padding: 20rpx;
  display: flex;
  flex-direction: column;
  gap: 8rpx;
}

.summary-item__label {
  font-size: 22rpx;
  color: #888888;
}

.summary-item__value {
  font-size: 28rpx;
  font-weight: 700;
}

.ledger-table {
  display: flex;
  flex-direction: column;
  gap: 0;
}

.ledger-table__head,
.ledger-table__row {
  display: grid;
  grid-template-columns: 1.5fr 1fr 1fr;
  gap: 16rpx;
  padding: 18rpx 0;
  font-size: 22rpx;
}

.ledger-table__head {
  color: var(--merchant-muted);
  font-weight: 600;
}

.ledger-table__row {
  border-top: 1rpx solid var(--merchant-line);
  color: var(--merchant-text-strong);
}

.ledger-table__amount {
  color: var(--merchant-primary);
  font-weight: 700;
}

.action-grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 18rpx;
}

.state-card {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
  padding: 28rpx 24rpx;
}

.state-card--block {
  align-items: flex-start;
}
</style>
