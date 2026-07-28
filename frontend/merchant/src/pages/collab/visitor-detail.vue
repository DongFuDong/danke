<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { onLoad, onPullDownRefresh, onReachBottom, onShow } from '@dcloudio/uni-app';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import { useCurrentStoreContext, usePermissionAccess } from '@/hooks';
import { useCollabStateStore } from '@/stores';
import { navigateBack, showToast } from '@/utils/navigation';

type VisitorPageMode = 'create' | 'edit';

const collabStore = useCollabStateStore();
const { currentStoreSummary } = useCurrentStoreContext();
const { hasPagePermission, hasActionPermission } = usePermissionAccess();

const visitorId = ref('');
const pageMode = ref<VisitorPageMode>('edit');

const form = reactive({
  name: '',
  mobile: '',
  note: '',
});

const canEditVisitors = computed(() => hasActionPermission('visitor.update') || hasActionPermission('member.update'));
const isCreateMode = computed(() => pageMode.value === 'create');
const pageTitle = computed(() => (isCreateMode.value ? '新增访客' : '访客详情'));
const pageSubtitle = computed(() => (
  isCreateMode.value
    ? '新增私域访客后可返回列表继续维护'
    : '访客维护、访问日志和管理员设置统一落在协同域'
));

const hasMoreLogs = computed(() => {
  const totalPages = Number(collabStore.visitorLogMeta.total_pages || 0);
  if (!totalPages) {
    return false;
  }

  return collabStore.visitorLogPage < totalPages;
});

const visitor = computed(() => {
  if (isCreateMode.value) {
    return null;
  }

  return collabStore.selectedVisitor || collabStore.visitorCards.find((item) => item.id === visitorId.value) || null;
});

const statusSummaryRows = computed(() => [
  { label: '门禁', value: visitor.value?.doorName || '-' },
  { label: '最近到店', value: visitor.value?.lastVisitAt || '-' },
  { label: '管理员', value: visitor.value?.isAdmin ? '是' : '否' },
  { label: '到店提醒', value: visitor.value?.isVisitPrompt ? '已开启' : '已关闭' },
]);

const visitorStatusText = computed(() => {
  if (isCreateMode.value) {
    return '新建访客默认加入当前门店，后续可在列表页继续维护状态。';
  }

  return [
    visitor.value?.adminStatusText || '普通访客',
    visitor.value?.isBlacklist ? '黑名单' : '正常访客',
    visitor.value?.isVisitPrompt ? '到店提醒已开启' : '到店提醒已关闭',
  ].join(' / ');
});

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

function resetForm(): void {
  form.name = '';
  form.mobile = '';
  form.note = '';
}

function syncFormFromVisitor(): void {
  form.name = visitor.value?.name || '';
  form.mobile = visitor.value?.mobile || '';
  form.note = visitor.value?.note || '';
}

async function refreshDetail(showSuccess = false): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    stopPullRefresh();
    return;
  }

  collabStore.setStoreId(storeId);

  try {
    if (isCreateMode.value || !visitorId.value) {
      collabStore.clearSelectedVisitorDetail();
      resetForm();
      if (showSuccess) {
        showToast('访客表单已刷新');
      }
      return;
    }

    await collabStore.loadVisitorDetail(visitorId.value);
    syncFormFromVisitor();
    if (showSuccess) {
      showToast('访客详情已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : (isCreateMode.value ? '访客创建页加载失败' : '访客详情加载失败'));
  } finally {
    stopPullRefresh();
  }
}

async function saveVisitor(): Promise<void> {
  if (!canEditVisitors.value) {
    showToast('当前账号没有修改访客权限');
    return;
  }

  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    showToast('当前门店信息缺失');
    return;
  }
  if (!form.name.trim()) {
    showToast('请输入访客姓名');
    return;
  }
  if (!form.mobile.trim()) {
    showToast('请输入访客手机号');
    return;
  }

  try {
    if (isCreateMode.value) {
      await collabStore.saveVisitor({
        name: form.name.trim(),
        mobile: form.mobile.trim(),
        note: form.note.trim(),
        store_id: storeId,
      });
      showToast('访客已创建');
      navigateBack();
      return;
    }

    await collabStore.updateVisitorRemark({
      id: visitorId.value || undefined,
      visitor_id: visitorId.value || undefined,
      name: form.name.trim(),
      mobile: form.mobile.trim(),
      note: form.note.trim(),
      store_id: storeId,
    });
    await refreshDetail();
    showToast('访客信息已保存');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '访客信息保存失败');
  }
}

async function saveVisitorName(): Promise<void> {
  if (isCreateMode.value) {
    await saveVisitor();
    return;
  }
  if (!visitorId.value) {
    return;
  }
  if (!canEditVisitors.value) {
    showToast('当前账号没有修改访客权限');
    return;
  }
  if (!form.name.trim()) {
    showToast('请输入访客姓名');
    return;
  }

  try {
    await collabStore.updateVisitorRemark({
      visitor_id: visitorId.value,
      name: form.name.trim(),
      store_id: currentStoreSummary.value.storeId,
    });
    await refreshDetail();
    showToast('访客名称已更新');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '访客名称更新失败');
  }
}

async function toggleAdmin(): Promise<void> {
  if (!visitor.value) {
    return;
  }
  if (!canEditVisitors.value) {
    showToast('当前账号没有修改访客权限');
    return;
  }

  try {
    await collabStore.updateVisitorAdmin({
      visitor_id: visitor.value.id,
      is_admin: visitor.value.isAdmin ? 0 : 1,
      store_id: currentStoreSummary.value.storeId,
    });
    await refreshDetail();
    showToast('访客管理状态已更新');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '访客管理状态更新失败');
  }
}

async function toggleVisitorFlag(field: 'isBlacklist' | 'isVisitPrompt'): Promise<void> {
  if (!visitor.value) {
    return;
  }
  if (!canEditVisitors.value) {
    showToast('当前账号没有修改访客权限');
    return;
  }

  try {
    await collabStore.saveVisitor({
      visitor_id: visitor.value.id,
      store_id: currentStoreSummary.value.storeId,
      isBlacklist: field === 'isBlacklist' ? (visitor.value.isBlacklist ? 0 : 1) : Number(visitor.value.isBlacklist),
      isVisitPrompt: field === 'isVisitPrompt' ? (visitor.value.isVisitPrompt ? 0 : 1) : Number(visitor.value.isVisitPrompt),
    });
    await refreshDetail();
    showToast(field === 'isBlacklist' ? '黑名单状态已更新' : '到店提醒状态已更新');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '访客状态更新失败');
  }
}

async function loadMoreLogs(): Promise<void> {
  if (!visitorId.value) {
    return;
  }

  try {
    await collabStore.loadMoreVisitorLogs(visitorId.value);
  } catch (error) {
    showToast(error instanceof Error ? error.message : '更多访客日志加载失败');
  }
}

onLoad((query) => {
  const mode = typeof query.mode === 'string' ? query.mode : '';
  pageMode.value = mode === 'create' ? 'create' : 'edit';
  visitorId.value = typeof query.visitor_id === 'string' ? query.visitor_id : '';

  if (pageMode.value === 'create') {
    collabStore.clearSelectedVisitorDetail();
    resetForm();
  }
});

onShow(() => {
  void refreshDetail();
});

onPullDownRefresh(() => {
  void refreshDetail(true);
});

onReachBottom(() => {
  if (isCreateMode.value || !hasMoreLogs.value || collabStore.loadingMoreVisitorLogs) {
    return;
  }

  void loadMoreLogs();
});
</script>

<template>
  <MerchantPageShell :title="pageTitle" :subtitle="pageSubtitle">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.member')"
      title="无法访问访客详情"
      description="当前账号没有查看访客详情页面的权限。"
    />
    <PermissionEmptyState
      v-else-if="!canEditVisitors && isCreateMode"
      title="无法新增访客"
      description="当前账号没有创建或编辑访客的权限。"
    />
    <template v-else>
      <SectionCard :title="isCreateMode ? '访客信息' : '访客信息'" :subtitle="isCreateMode ? '创建后会自动返回访客列表' : undefined">
        <view v-if="visitor?.recognitionPhoto" class="photo-wrap">
          <image :src="visitor.recognitionPhoto" mode="aspectFill" class="photo-image" />
        </view>
        <view class="form-list">
          <view class="form-item">
            <text class="form-item__label">姓名</text>
            <view class="inline-form">
              <input v-model="form.name" class="text-input" placeholder="请输入访客姓名" />
              <button class="ghost-btn inline-form__action" :disabled="collabStore.saving || !canEditVisitors" @tap="saveVisitorName">
                {{ isCreateMode ? '保存信息' : '更新名称' }}
              </button>
            </view>
          </view>
          <view class="form-item">
            <text class="form-item__label">手机号</text>
            <input v-model="form.mobile" class="text-input" placeholder="请输入访客手机号" />
          </view>
          <view class="form-item">
            <text class="form-item__label">备注</text>
            <textarea v-model="form.note" class="textarea-input" placeholder="请输入备注" />
          </view>
        </view>
        <view class="action-row" :class="{ 'action-row--single': isCreateMode }">
          <button class="primary-btn" :disabled="collabStore.saving || !canEditVisitors" @tap="saveVisitor">
            {{ isCreateMode ? '创建访客' : '保存访客' }}
          </button>
          <button v-if="!isCreateMode" class="ghost-btn" :disabled="collabStore.saving || !canEditVisitors" @tap="toggleAdmin">
            {{ visitor?.isAdmin ? '设为普通访客' : '设为管理员' }}
          </button>
        </view>
      </SectionCard>

      <SectionCard v-if="!isCreateMode" title="访客状态" :subtitle="visitorStatusText">
        <view class="kv-list">
          <view v-for="item in statusSummaryRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text class="kv-row__value">{{ item.value }}</text>
          </view>
        </view>
        <view class="action-row action-row--stacked">
          <button class="ghost-btn" :disabled="collabStore.saving || !canEditVisitors" @tap="toggleVisitorFlag('isBlacklist')">
            {{ visitor?.isBlacklist ? '移出黑名单' : '加入黑名单' }}
          </button>
          <button class="ghost-btn" :disabled="collabStore.saving || !canEditVisitors" @tap="toggleVisitorFlag('isVisitPrompt')">
            {{ visitor?.isVisitPrompt ? '关闭到店提醒' : '开启到店提醒' }}
          </button>
        </view>
      </SectionCard>

      <SectionCard v-if="!isCreateMode" title="访客日志">
        <view v-if="collabStore.visitorLogs.length === 0" class="placeholder-text">暂无访客日志。</view>
        <view v-else class="log-list">
          <view v-for="item in collabStore.visitorLogs" :key="item.key" class="log-card page-panel">
            <view class="log-card__head">
              <text class="log-card__title">{{ item.visitorName }}</text>
              <text class="log-card__time">{{ item.occurredAt }}</text>
            </view>
            <image v-if="item.recognitionPhoto" :src="item.recognitionPhoto" mode="aspectFill" class="log-card__photo" />
            <text class="log-card__meta">门禁：{{ item.doorName || '-' }}</text>
            <text class="log-card__meta">备注：{{ item.note || '无备注' }}</text>
            <text class="log-card__meta">
              状态：{{ item.isBlacklist ? '黑名单' : '正常访客' }} / {{ item.isVisitPrompt ? '到店提醒开启' : '到店提醒关闭' }}
            </text>
          </view>
          <button class="ghost-btn" :disabled="!hasMoreLogs || collabStore.loadingMoreVisitorLogs" @tap="loadMoreLogs">
            {{ collabStore.loadingMoreVisitorLogs ? '加载中...' : hasMoreLogs ? '加载更多日志' : '没有更多日志了' }}
          </button>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.form-list {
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

.inline-form {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 220rpx;
  gap: 16rpx;
  align-items: center;
}

.inline-form__action {
  min-width: 0;
}

.photo-wrap {
  display: flex;
  justify-content: center;
}

.photo-image {
  width: 220rpx;
  height: 220rpx;
  border-radius: 20rpx;
  background: #e2e8f0;
}

.action-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.action-row--single {
  grid-template-columns: minmax(0, 1fr);
}

.action-row--stacked {
  margin-top: 8rpx;
}

.log-list {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.log-card {
  display: flex;
  flex-direction: column;
  gap: 10rpx;
  padding: 20rpx;
}

.log-card__head {
  display: flex;
  justify-content: space-between;
  gap: 16rpx;
}

.log-card__title,
.log-card__time {
  font-size: 24rpx;
  font-weight: 600;
  color: var(--merchant-text);
}

.log-card__photo {
  width: 200rpx;
  height: 200rpx;
  border-radius: 16rpx;
  background: #e2e8f0;
}

.log-card__meta {
  font-size: 22rpx;
  color: var(--merchant-muted);
  word-break: break-all;
}
</style>
