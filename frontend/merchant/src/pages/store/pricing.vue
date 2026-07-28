<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import LegacyBizIcon from '@/components/LegacyBizIcon.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreModuleTabs from '@/components/StoreModuleTabs.vue';
import StoreSubpageHero from '@/components/StoreSubpageHero.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useStoreConfigStateStore } from '@/stores';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, redirectTo, showToast } from '@/utils/navigation';
import type { PriceRuleSummaryCard } from '@/types';
import type { Store } from '@/api';

type RuleKindFilter = 'all' | 'package' | 'segment';

const storeConfigStore = useStoreConfigStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();
const hasBootstrapped = ref(false);

const filters = reactive<{
  ruleKind: RuleKindFilter;
  categoryId: string;
}>({
  ruleKind: 'all',
  categoryId: 'all',
});

const ruleTypeOptions: Array<{ key: RuleKindFilter; label: string }> = [
  { key: 'all', label: '全部规则' },
  { key: 'package', label: '套餐价' },
  { key: 'segment', label: '分时规则' },
];

const categoryOptions = computed(() => {
  const items = storeConfigStore.roomCategories
    .map((item) => ({
      key: String(item.categoryId ?? item.category_id ?? item.id ?? ''),
      label: item.categoryName || item.category_name || item.cateName || item.cate_name || '未命名房型',
    }))
    .filter((item, index, list) => item.key && list.findIndex((candidate) => candidate.key === item.key) === index);

  return [{ key: 'all', label: '全部房型' }, ...items];
});

const filterSummaryText = computed(() => {
  const ruleLabel = ruleTypeOptions.find((item) => item.key === filters.ruleKind)?.label || '全部规则';
  if (filters.ruleKind === 'package') {
    return ruleLabel;
  }

  const categoryLabel = categoryOptions.value.find((item) => item.key === filters.categoryId)?.label || '全部房型';
  return `${ruleLabel} / ${categoryLabel}`;
});

const overviewCards = computed(() => [
  {
    key: 'package',
    label: '套餐规则',
    value: `${storeConfigStore.packagePricingCards.length} 条`,
    hint: '适合固定时长的快速开台方案',
  },
  {
    key: 'segment',
    label: '分时规则',
    value: `${storeConfigStore.segmentPricingCards.length} 条`,
    hint: '按时段、低消、押金进行差异计费',
  },
  {
    key: 'filter',
    label: '当前筛选',
    value: filterSummaryText.value,
    hint: '支持按规则类型和房型收窄范围',
  },
]);

const filteredCards = computed(() => {
  if (filters.ruleKind === 'package') {
    return storeConfigStore.packagePricingCards;
  }

  if (filters.ruleKind === 'segment') {
    return storeConfigStore.segmentPricingCards.filter((item) =>
      filters.categoryId === 'all' || item.categoryId === filters.categoryId,
    );
  }

  return storeConfigStore.pricingCards.filter((item) =>
    item.kind === 'package' || filters.categoryId === 'all' || item.categoryId === filters.categoryId,
  );
});
const hasPricingData = computed(() => filteredCards.value.length > 0);
const hasPartialSyncError = computed(() => Boolean(storeConfigStore.error) && hasPricingData.value);

const overviewRows = computed(() => [
  {
    label: '当前门店',
    value: currentStoreSummary.value.storeName || '未选择门店',
  },
  {
    label: '套餐规则',
    value: `${storeConfigStore.packagePricingCards.length} 条`,
  },
  {
    label: '分时规则',
    value: `${storeConfigStore.segmentPricingCards.length} 条`,
  },
  {
    label: '覆盖房型',
    value: `${Math.max(storeConfigStore.pricingCategoryCount, storeConfigStore.roomCategories.length)} 类`,
  },
  {
    label: '当前筛选',
    value: filterSummaryText.value,
  },
]);

const emptyText = computed(() => {
  if (filters.ruleKind === 'segment' && filters.categoryId !== 'all') {
    const categoryLabel = categoryOptions.value.find((item) => item.key === filters.categoryId)?.label || '当前房型';
    return `${categoryLabel} 暂无分时规则。`;
  }

  if (filters.ruleKind === 'package') {
    return '当前门店暂无套餐价规则。';
  }

  if (filters.ruleKind === 'segment') {
    return '当前门店暂无分时规则。';
  }

  return '当前门店暂无套餐价或分时规则。';
});

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function loadPricing(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    return;
  }

  storeConfigStore.setStoreId(storeId);
  await storeConfigStore.loadStoreBundle(storeId);
}

async function refreshPricing(showSuccess = false): Promise<void> {
  try {
    await loadPricing();
    if (showSuccess && !storeConfigStore.error) {
      showToast('价格规则已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '价格规则加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    filters.ruleKind = 'all';
    filters.categoryId = 'all';
    await refreshPricing();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

function selectRuleKind(ruleKind: RuleKindFilter): void {
  filters.ruleKind = ruleKind;
  if (ruleKind === 'package') {
    filters.categoryId = 'all';
  }
}

function isSegmentRule(item: PriceRuleSummaryCard): boolean {
  return item.kind === 'segment';
}

function goToStoreOverview(): void {
  redirectTo(MERCHANT_APP_ROUTES.storeIndex);
}

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshPricing();
});

onPullDownRefresh(() => {
  void refreshPricing(true);
});
</script>

<template>
  <MerchantPageShell
    title="价格规则"
    subtitle="套餐价、分时规则和房型适用范围统一跟随当前门店"
    :fallback-route="MERCHANT_APP_ROUTES.storeIndex"
  >
    <PermissionEmptyState
      v-if="!hasPagePermission('page.pricing') && !hasPagePermission('page.store')"
      title="无法访问价格规则"
      description="当前账号没有查看价格规则页的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <StoreModuleTabs />

      <StoreSubpageHero
        icon-title="价格规则"
        :title="currentStoreSummary.storeName || '价格规则'"
        description="统一管理套餐价、分时规则和房型适用范围，避免价格口径分散。"
        :cards="overviewCards"
      >
        <template #aside>
          <text class="overview-panel__filter">{{ filterSummaryText }}</text>
        </template>
        <template #actions>
          <view class="shortcut-grid">
            <button class="ghost-btn shortcut-btn" @tap="refreshPricing(true)" @click="refreshPricing(true)">
              <view class="shortcut-btn__copy">
                <text class="shortcut-btn__title">刷新规则</text>
                <text class="shortcut-btn__desc">重新拉取套餐价与分时规则列表</text>
              </view>
            </button>
            <button class="ghost-btn shortcut-btn" @tap="goToStoreOverview" @click="goToStoreOverview">
              <view class="shortcut-btn__copy">
                <text class="shortcut-btn__title">返回总览</text>
                <text class="shortcut-btn__desc">回到门店总览继续查看其他配置</text>
              </view>
            </button>
          </view>
        </template>
      </StoreSubpageHero>

      <view v-if="hasPartialSyncError" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">规则已展示，但同步仍有异常</text>
          <text class="soft-alert__desc">{{ storeConfigStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="refreshPricing(true)" @click="refreshPricing(true)">重新同步</button>
          <button class="ghost-btn" @tap="goToStoreOverview" @click="goToStoreOverview">返回总览</button>
        </view>
      </view>

      <SectionCard title="规则总览" subtitle="门店套餐价和分时规则统一跟随当前门店切换">
        <view class="kv-list">
          <view v-for="item in overviewRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text class="kv-row__value">{{ item.value }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="当前上下文" subtitle="确认规则列表属于当前门店和当前筛选">
        <view class="kv-list">
          <view class="kv-row">
            <text class="kv-row__label">当前门店</text>
            <text class="kv-row__value">{{ currentStoreSummary.storeName || '未选择门店' }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">规则筛选</text>
            <text class="kv-row__value">{{ filterSummaryText }}</text>
          </view>
          <view class="kv-row">
            <text class="kv-row__label">同步状态</text>
            <text class="kv-row__value">{{ hasPartialSyncError ? '已回显，但同步异常' : '已正常同步' }}</text>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="规则筛选" subtitle="先按规则类型查看，再按房型收窄分时规则范围">
        <view class="filter-grid">
          <button
            v-for="item in ruleTypeOptions"
            :key="item.key"
            class="ghost-btn"
            :class="{ 'ghost-btn--active': filters.ruleKind === item.key }"
            @tap="selectRuleKind(item.key)"
          >
            {{ item.label }}
          </button>
        </view>

        <view v-if="filters.ruleKind !== 'package'" class="filter-grid">
          <button
            v-for="item in categoryOptions"
            :key="item.key"
            class="ghost-btn"
            :class="{ 'ghost-btn--active': filters.categoryId === item.key }"
            @tap="filters.categoryId = item.key"
          >
            {{ item.label }}
          </button>
        </view>
      </SectionCard>

      <SectionCard title="价格规则列表" :subtitle="filterSummaryText">
        <view v-if="storeConfigStore.loading" class="placeholder-text">价格规则加载中...</view>
        <view v-else-if="storeConfigStore.error && !hasPricingData" class="state-block">
          <text class="placeholder-text">{{ storeConfigStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="refreshPricing()">重新加载</button>
        </view>
        <view v-else-if="filteredCards.length === 0" class="placeholder-text">{{ emptyText }}</view>
        <view v-else class="pricing-list">
          <view v-for="item in filteredCards" :key="item.key" class="pricing-card page-panel" :class="`pricing-card--${item.kind}`">
            <view class="pricing-card__head">
              <view class="pricing-card__title-wrap">
                <text class="pricing-card__title">{{ item.title }}</text>
                <text class="pricing-card__subtitle">{{ item.subtitle }}</text>
              </view>
              <text class="rule-chip" :class="`rule-chip--${item.kind}`">{{ item.kindText }}</text>
            </view>

            <view class="pricing-card__amount-row">
              <text class="pricing-card__amount">{{ item.amountText }}</text>
              <text class="pricing-card__duration">{{ item.durationText }}</text>
            </view>

            <view v-if="item.badgeTexts.length > 0" class="pricing-badge-list">
              <text v-for="badge in item.badgeTexts" :key="`${item.key}-${badge}`" class="pricing-badge">{{ badge }}</text>
            </view>

            <view class="kv-list">
              <view class="kv-row">
                <text class="kv-row__label">适用范围</text>
                <text class="kv-row__value">{{ item.categoryName }}</text>
              </view>
              <view v-if="isSegmentRule(item)" class="kv-row">
                <text class="kv-row__label">规则摘要</text>
                <text class="kv-row__value">{{ item.depositText }} / {{ item.minimumChargeText }}</text>
              </view>
              <view v-if="isSegmentRule(item)" class="kv-row">
                <text class="kv-row__label">时段数量</text>
                <text class="kv-row__value">{{ item.segmentCount }} 段</text>
              </view>
            </view>

            <view v-if="item.segments.length > 0" class="segment-list">
              <view v-for="segment in item.segments" :key="segment.key" class="segment-row">
                <view class="segment-row__head">
                  <text class="segment-row__time">{{ segment.timeRangeText }}</text>
                  <text class="segment-row__price">{{ segment.priceText }}</text>
                </view>
                <text class="segment-row__meta">{{ segment.depositText }} / {{ segment.minimumChargeText }}</text>
                <text class="segment-row__meta">{{ segment.cadenceText }}</text>
              </view>
            </view>
          </view>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.filter-grid,
.state-block,
.pricing-badge-list {
  display: flex;
  flex-wrap: wrap;
  gap: 16rpx;
}

.overview-panel__filter {
  display: inline-flex;
  align-items: center;
  min-height: 52rpx;
  padding: 0 18rpx;
  border-radius: 999rpx;
  background: rgba(255, 245, 236, 0.98);
  color: var(--merchant-primary);
  font-size: 22rpx;
  font-weight: 600;
}

.state-block {
  flex-direction: column;
}

.state-block__action {
  align-self: flex-start;
}

.ghost-btn--active {
  border-color: rgba(255, 138, 25, 0.22);
  background: rgba(255, 244, 227, 0.96);
  color: var(--merchant-primary);
}

.pricing-list {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.pricing-card {
  position: relative;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  gap: 16rpx;
  padding: 20rpx;
}

.pricing-card::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  bottom: 0;
  width: 8rpx;
}

.pricing-card--package::before {
  background: #ff9a3f;
}

.pricing-card--segment::before {
  background: #ffbf47;
}

.pricing-card__head,
.pricing-card__amount-row,
.segment-row__head {
  display: flex;
  justify-content: space-between;
  gap: 16rpx;
}

.pricing-card__head {
  align-items: flex-start;
}

.pricing-card__title-wrap {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 8rpx;
}

.pricing-card__title {
  font-size: 28rpx;
  font-weight: 600;
  color: var(--merchant-text);
}

.pricing-card__subtitle,
.pricing-card__duration,
.segment-row__meta {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.pricing-card__amount {
  font-size: 34rpx;
  font-weight: 700;
  color: var(--merchant-text);
}

.pricing-card__amount-row {
  align-items: baseline;
}

.rule-chip,
.pricing-badge {
  display: inline-flex;
  align-items: center;
  border-radius: 999rpx;
  font-size: 22rpx;
}

.rule-chip {
  padding: 8rpx 16rpx;
}

.rule-chip--package {
  background: rgba(14, 165, 233, 0.12);
  color: var(--merchant-primary);
}

.rule-chip--segment {
  background: rgba(245, 158, 11, 0.14);
  color: var(--merchant-warning);
}

.pricing-badge {
  padding: 6rpx 14rpx;
  background: rgba(15, 23, 42, 0.06);
  color: var(--merchant-muted);
}

.segment-list {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}

.segment-row {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  padding: 16rpx;
  border-radius: 18rpx;
  background: rgba(255, 249, 243, 0.98);
}

.segment-row__time,
.segment-row__price {
  font-size: 24rpx;
  font-weight: 600;
  color: var(--merchant-text);
}

.shortcut-btn {
  min-height: 124rpx;
  padding: 20rpx 22rpx;
  justify-content: flex-start;
  border-radius: 24rpx;
}

.shortcut-btn__copy {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  align-items: flex-start;
  text-align: left;
}

.shortcut-btn__title {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.shortcut-btn__desc {
  font-size: 22rpx;
  line-height: 1.5;
  color: var(--merchant-muted);
}
</style>
