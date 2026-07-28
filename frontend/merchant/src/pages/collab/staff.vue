<script setup lang="ts">
import { computed, reactive, ref } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useCollabStateStore } from '@/stores';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateTo, showToast } from '@/utils/navigation';
import type { Store } from '@/api';

const collabStore = useCollabStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasActionPermission, hasPagePermission } = usePermissionAccess();

const statusOptions = [
  { key: 'all', label: '全部' },
  { key: '1', label: '正常' },
  { key: '2', label: '冻结' },
] as const;

const dialogVisible = ref(false);
const editingStaffId = ref('');

const form = reactive({
  cleaningName: '',
  userName: '',
  sex: '1',
  password: '',
  status: '1',
});

const canEditStaff = computed(() => hasActionPermission('member.update') || hasActionPermission('cleaning.task.assign'));
const filteredStaffCards = computed(() => collabStore.filteredStaffCards);
const selectedStaffSummary = computed(() => {
  const detail = collabStore.selectedStaffDetail || {};
  return {
    cleaningName: String(detail.cleaningName || detail.name || ''),
    userName: String(detail.userName || detail.mobile || ''),
    sex: String(detail.sex || '1'),
    password: '',
    status: String(detail.status || '1'),
  };
});

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function loadBundle(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    return;
  }

  collabStore.setStoreId(storeId);
  await collabStore.loadBundle();
}

async function refreshBundle(showSuccess = false): Promise<void> {
  try {
    await loadBundle();
    if (showSuccess && !collabStore.error) {
      showToast('员工协同已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '员工协同加载失败');
  } finally {
    stopPullRefresh();
  }
}

function handleKeywordInput(event: Event): void {
  const inputEvent = event as Event & { detail?: { value?: string } };
  collabStore.setStaffKeyword(inputEvent.detail?.value || '');
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshBundle();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

function resetForm(): void {
  form.cleaningName = '';
  form.userName = '';
  form.sex = '1';
  form.password = '';
  form.status = '1';
}

async function startCreate(): Promise<void> {
  editingStaffId.value = '';
  collabStore.selectedStaffDetail = null;
  resetForm();
  dialogVisible.value = true;
}

async function editStaff(id: string): Promise<void> {
  try {
    editingStaffId.value = id;
    await collabStore.loadStaffDetail(id);
    Object.assign(form, selectedStaffSummary.value);
    dialogVisible.value = true;
  } catch (error) {
    showToast(error instanceof Error ? error.message : '员工详情加载失败');
  }
}

async function toggleStaffStatus(id: string, currentStatusText: string): Promise<void> {
  try {
    await collabStore.loadStaffDetail(id);
    const detail = collabStore.selectedStaffDetail || {};
    const nextStatus = currentStatusText.includes('冻结') ? '1' : '2';
    await collabStore.saveStaff({
      ...detail,
      id,
      status: nextStatus,
      storeId: currentStoreSummary.value.storeId,
      store_id: currentStoreSummary.value.storeId,
    });
    showToast(nextStatus === '1' ? '员工已恢复正常' : '员工已冻结');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '员工状态更新失败');
  }
}

async function saveStaff(): Promise<void> {
  try {
    await collabStore.saveStaff({
      id: editingStaffId.value || undefined,
      cleaningName: form.cleaningName,
      userName: form.userName,
      sex: form.sex,
      password: form.password || undefined,
      status: form.status,
      storeId: currentStoreSummary.value.storeId,
      store_id: currentStoreSummary.value.storeId,
    });
    dialogVisible.value = false;
    showToast(editingStaffId.value ? '员工信息已更新' : '员工账号已创建');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '员工保存失败');
  }
}

function closeDialog(): void {
  dialogVisible.value = false;
}

onShow(() => {
  void refreshBundle();
});

onPullDownRefresh(() => {
  void refreshBundle(true);
});
</script>

<template>
  <MerchantPageShell title="员工协同" subtitle="员工账号、筛选、编辑和协同入口统一跟随当前门店">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.member')"
      title="无法访问员工协同"
      description="当前账号没有查看员工协同页的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <SectionCard title="员工筛选" :subtitle="currentStoreSummary.storeName || '当前门店'">
        <view class="form-list">
          <input
            :value="collabStore.staffFilters.keyword"
            class="text-input"
            placeholder="按姓名或账号搜索"
            @input="handleKeywordInput"
          />
          <view class="chip-row">
            <button
              v-for="item in statusOptions"
              :key="item.key"
              class="ghost-btn"
              :class="{ 'ghost-btn--active': collabStore.staffFilters.status === item.key }"
              @tap="collabStore.setStaffStatus(item.key)"
            >
              {{ item.label }}
            </button>
          </view>
        </view>
      </SectionCard>

      <SectionCard title="员工账号">
        <view class="action-bar">
          <button class="ghost-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.collabVisitors)">访客维护</button>
          <button class="ghost-btn" @tap="navigateTo(MERCHANT_APP_ROUTES.collabReminders)">提醒设置</button>
          <button v-if="canEditStaff" class="primary-btn" @tap="startCreate">新增员工</button>
        </view>

        <view v-if="collabStore.loading" class="placeholder-text">员工账号加载中...</view>
        <view v-else-if="collabStore.error" class="state-block">
          <text class="placeholder-text">{{ collabStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="refreshBundle()">重新加载</button>
        </view>
        <view v-else-if="filteredStaffCards.length === 0" class="placeholder-text">当前筛选条件下暂无员工账号数据。</view>
        <view v-else class="staff-list">
          <view v-for="item in filteredStaffCards" :key="item.id" class="staff-card page-panel">
            <view class="staff-card__head">
              <text class="staff-card__title">{{ item.name }}</text>
              <text class="status-tag" :class="item.statusText.includes('冻结') ? 'status-tag--warning' : 'status-tag--success'">
                {{ item.statusText }}
              </text>
            </view>
            <text class="staff-card__meta">{{ item.roleText }} / {{ item.accountName }}</text>
            <text class="staff-card__meta">手机号：{{ item.mobile }}</text>
            <text class="staff-card__meta">{{ item.permissionSummary }}</text>
            <view v-if="canEditStaff" class="staff-card__actions">
              <button class="ghost-btn" @tap="editStaff(item.id)">编辑</button>
              <button class="ghost-btn" @tap="toggleStaffStatus(item.id, item.statusText)">
                {{ item.statusText.includes('冻结') ? '恢复' : '冻结' }}
              </button>
            </view>
          </view>
        </view>
      </SectionCard>

      <SectionCard v-if="dialogVisible" :title="editingStaffId ? '编辑员工' : '新增员工'">
        <view class="form-list">
          <view class="form-item">
            <text class="form-item__label">姓名</text>
            <input v-model="form.cleaningName" class="text-input" placeholder="请输入员工姓名" />
          </view>
          <view class="form-item">
            <text class="form-item__label">账号</text>
            <input v-model="form.userName" class="text-input" placeholder="请输入登录账号" />
          </view>
          <view class="form-item">
            <text class="form-item__label">性别</text>
            <view class="chip-row">
              <button class="ghost-btn" :class="{ 'ghost-btn--active': form.sex === '1' }" @tap="form.sex = '1'">男</button>
              <button class="ghost-btn" :class="{ 'ghost-btn--active': form.sex === '2' }" @tap="form.sex = '2'">女</button>
            </view>
          </view>
          <view class="form-item">
            <text class="form-item__label">密码</text>
            <input v-model="form.password" class="text-input" password placeholder="编辑时留空表示不修改" />
          </view>
          <view class="form-item">
            <text class="form-item__label">状态</text>
            <view class="chip-row">
              <button class="ghost-btn" :class="{ 'ghost-btn--active': form.status === '1' }" @tap="form.status = '1'">正常</button>
              <button class="ghost-btn" :class="{ 'ghost-btn--active': form.status === '2' }" @tap="form.status = '2'">冻结</button>
            </view>
          </view>
        </view>
        <view class="dialog-actions">
          <button class="ghost-btn" :disabled="collabStore.saving" @tap="closeDialog">取消</button>
          <button class="primary-btn" :disabled="collabStore.saving" @tap="saveStaff">保存</button>
        </view>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.form-list,
.staff-list,
.state-block {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.state-block__action {
  align-self: flex-start;
}

.chip-row,
.action-bar,
.dialog-actions,
.staff-card__actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.action-bar {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.ghost-btn--active {
  border-color: rgba(14, 165, 233, 0.35);
  background: rgba(14, 165, 233, 0.08);
  color: var(--merchant-primary);
}

.staff-card {
  display: flex;
  flex-direction: column;
  gap: 10rpx;
  padding: 20rpx;
}

.staff-card__head {
  display: flex;
  justify-content: space-between;
  gap: 16rpx;
}

.staff-card__title {
  font-size: 26rpx;
  font-weight: 600;
}

.staff-card__meta,
.form-item__label {
  font-size: 22rpx;
  color: var(--merchant-muted);
}

.form-item {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}
</style>
