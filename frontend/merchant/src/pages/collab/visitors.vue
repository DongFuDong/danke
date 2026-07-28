<script setup lang="ts">
import { computed, reactive } from 'vue';
import { onPullDownRefresh, onReachBottom, onShow } from '@dcloudio/uni-app';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useCollabStateStore } from '@/stores';
import { buildVisitorDetailRoute } from '@/utils/merchantRoutes';
import { navigateTo, showConfirm, showToast } from '@/utils/navigation';
import type { Store } from '@/api';
import type { VisitorCard } from '@/types';

const collabStore = useCollabStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasPagePermission, hasActionPermission } = usePermissionAccess();

const filters = reactive({
  keyword: '',
  scope: 'all' as 'all' | 'blacklist' | 'prompt',
});

const hasMore = computed(() => {
  const totalPages = Number(collabStore.visitorMeta.total_pages || 0);
  if (!totalPages) {
    return false;
  }

  return collabStore.visitorPage < totalPages;
});

const canEditVisitors = computed(() => hasActionPermission('visitor.update') || hasActionPermission('member.update'));

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function refreshVisitors(showSuccess = false): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    stopPullRefresh();
    return;
  }

  collabStore.setStoreId(storeId);
  collabStore.setVisitorKeyword(filters.keyword);
  collabStore.setVisitorScope(filters.scope);

  try {
    await collabStore.loadVisitors();
    if (showSuccess) {
      showToast('访客列表已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '访客列表加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshVisitors();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

async function applyFilters(): Promise<void> {
  await refreshVisitors();
}

function setScope(scope: 'all' | 'blacklist' | 'prompt'): void {
  filters.scope = scope;
  void refreshVisitors().catch((error) => {
    showToast(error instanceof Error ? error.message : '访客筛选更新失败');
  });
}

async function loadMore(): Promise<void> {
  try {
    await collabStore.loadMoreVisitors();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '更多访客加载失败');
  }
}

function openDetail(id: string): void {
  navigateTo(buildVisitorDetailRoute(id, 'edit'));
}

function createVisitor(): void {
  collabStore.clearSelectedVisitorDetail();
  navigateTo(buildVisitorDetailRoute(undefined, 'create'));
}

async function toggleAdmin(item: VisitorCard): Promise<void> {
  if (!canEditVisitors.value) {
    showToast('当前账号没有修改访客权限');
    return;
  }

  const confirmed = await showConfirm(
    item.isAdmin ? '取消管理员' : '设为管理员',
    item.isAdmin ? '确认将当前访客调整为普通访客吗？' : '确认将当前访客调整为管理员吗？',
  );
  if (!confirmed) {
    return;
  }

  try {
    await collabStore.updateVisitorAdmin({
      visitor_id: item.id,
      is_admin: item.isAdmin ? 0 : 1,
      store_id: currentStoreSummary.value.storeId,
    });
    showToast(item.isAdmin ? '已取消管理员' : '已设为管理员');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '管理员状态更新失败');
  }
}

async function toggleFlag(item: VisitorCard, field: 'isBlacklist' | 'isVisitPrompt'): Promise<void> {
  if (!canEditVisitors.value) {
    showToast('当前账号没有修改访客状态');
    return;
  }

  const title = field === 'isBlacklist'
    ? (item.isBlacklist ? '移出黑名单' : '加入黑名单')
    : (item.isVisitPrompt ? '关闭到店提醒' : '开启到店提醒');
  const content = field === 'isBlacklist'
    ? (item.isBlacklist ? '确认将当前访客移出黑名单吗？' : '确认将当前访客加入黑名单吗？')
    : (item.isVisitPrompt ? '确认关闭当前访客的到店提醒吗？' : '确认开启当前访客的到店提醒吗？');
  const confirmed = await showConfirm(title, content);
  if (!confirmed) {
    return;
  }

  try {
    await collabStore.saveVisitor({
      visitor_id: item.id,
      store_id: currentStoreSummary.value.storeId,
      isBlacklist: field === 'isBlacklist' ? (item.isBlacklist ? 0 : 1) : Number(item.isBlacklist),
      isVisitPrompt: field === 'isVisitPrompt' ? (item.isVisitPrompt ? 0 : 1) : Number(item.isVisitPrompt),
    });
    showToast(field === 'isBlacklist' ? '黑名单状态已更新' : '到店提醒状态已更新');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '访客状态更新失败');
  }
}

onShow(() => {
  void refreshVisitors();
});

onPullDownRefresh(() => {
  void refreshVisitors(true);
});

onReachBottom(() => {
  if (!hasMore.value || collabStore.loading || collabStore.loadingMoreVisitors) {
    return;
  }

  void loadMore();
});
</script>

<template>
  <MerchantPageShell title="访客维护" subtitle="私域客户与访客入口统一收口到协同域，并支持筛选和分页加载">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.member')"
      title="无法访问访客维护"
      description="当前账号没有查看访客维护页面的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <SectionCard title="筛选条件" subtitle="支持关键词、黑名单和到店提醒维度过滤">
        <view class="filter-list">
          <view class="form-item">
            <text class="form-item__label">关键词</text>
            <input v-model="filters.keyword" class="text-input" placeholder="姓名 / 手机号 / 门禁 / 备注" @confirm="applyFilters" />
          </view>
          <view class="scope-row">
            <button class="ghost-btn" :class="{ 'ghost-btn--active': filters.scope === 'all' }" @tap="setScope('all')">全部</button>
            <button class="ghost-btn" :class="{ 'ghost-btn--active': filters.scope === 'blacklist' }" @tap="setScope('blacklist')">黑名单</button>
            <button class="ghost-btn" :class="{ 'ghost-btn--active': filters.scope === 'prompt' }" @tap="setScope('prompt')">到店提醒</button>
          </view>
          <button class="primary-btn" :disabled="collabStore.loading" @tap="applyFilters">刷新列表</button>
        </view>
      </SectionCard>

      <SectionCard title="访客列表" :subtitle="currentStoreSummary.storeName || '当前门店'">
        <view v-if="canEditVisitors" class="section-action-row">
          <button class="primary-btn" :disabled="collabStore.loading" @tap="createVisitor">新增访客</button>
        </view>
        <view v-if="collabStore.loading" class="placeholder-text">访客列表加载中...</view>
        <view v-else-if="collabStore.error" class="state-block">
          <text class="placeholder-text">{{ collabStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="applyFilters">重新加载</button>
        </view>
        <view v-else-if="collabStore.filteredVisitorCards.length === 0" class="placeholder-text">当前筛选条件下暂无访客数据。</view>
        <view v-else class="visitor-list">
          <view v-for="item in collabStore.filteredVisitorCards" :key="item.id" class="visitor-card page-panel">
            <button class="visitor-card__content" @tap="openDetail(item.id)">
              <text class="visitor-card__title">{{ item.name }} / {{ item.mobile }}</text>
              <text class="visitor-card__meta">{{ item.adminStatusText }} / {{ item.isBlacklist ? '黑名单' : '正常访客' }}</text>
              <text class="visitor-card__meta">到店提醒：{{ item.isVisitPrompt ? '已开启' : '已关闭' }}</text>
              <text class="visitor-card__meta">门禁：{{ item.doorName || '-' }}</text>
              <text class="visitor-card__meta">{{ item.note || '无备注' }}</text>
              <text class="visitor-card__meta">{{ item.lastVisitAt }}</text>
            </button>
            <view class="quick-action-row">
              <button class="ghost-btn" @tap="openDetail(item.id)">查看详情</button>
              <button class="ghost-btn" :disabled="!canEditVisitors" @tap="toggleAdmin(item)">{{ item.isAdmin ? '取消管理员' : '设为管理员' }}</button>
              <button class="ghost-btn" :disabled="!canEditVisitors" @tap="toggleFlag(item, 'isBlacklist')">{{ item.isBlacklist ? '移出黑名单' : '加入黑名单' }}</button>
              <button class="ghost-btn" :disabled="!canEditVisitors" @tap="toggleFlag(item, 'isVisitPrompt')">{{ item.isVisitPrompt ? '关闭提醒' : '开启提醒' }}</button>
            </view>
          </view>
          <button class="ghost-btn" :disabled="!hasMore || collabStore.loadingMoreVisitors" @tap="loadMore">
            {{ collabStore.loadingMoreVisitors ? '加载中...' : hasMore ? '加载更多' : '没有更多了' }}
          </button>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.filter-list,
.visitor-list,
.state-block {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.form-item {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}

.form-item__label {
  font-size: 24rpx;
  color: var(--merchant-text);
}

.scope-row {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16rpx;
}

.section-action-row {
  display: flex;
  justify-content: flex-end;
}

.visitor-card {
  display: flex;
  flex-direction: column;
  padding: 20rpx;
  gap: 16rpx;
}

.visitor-card__content {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  text-align: left;
  padding: 0;
  background: transparent;
  border: none;
}

.quick-action-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12rpx;
}

.visitor-card__title {
  font-size: 26rpx;
  font-weight: 600;
}

.visitor-card__meta {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.ghost-btn--active {
  border-color: rgba(14, 165, 233, 0.35);
  background: rgba(14, 165, 233, 0.08);
  color: var(--merchant-primary);
}

.state-block__action {
  align-self: flex-start;
}
</style>
