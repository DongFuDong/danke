<script setup lang="ts">
import { computed, reactive, ref, watchEffect } from 'vue';
import { onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import StoreSwitchBar from '@/components/StoreSwitchBar.vue';
import { useCurrentStoreContext, useMerchantOperationContext, usePermissionAccess } from '@/hooks';
import { useCollabStateStore } from '@/stores';
import { showConfirm, showToast } from '@/utils/navigation';
import type { Store } from '@/api';
import type { ReminderSettingCard } from '@/types';

const collabStore = useCollabStateStore();
const { currentStoreSummary, visibleStores } = useCurrentStoreContext();
const { syncStore } = useMerchantOperationContext();
const { hasPagePermission } = usePermissionAccess();
const loading = ref(false);
const errorMessage = ref('');

const form = reactive({
  target_room_id: '',
  target_room_name: '',
  remind_enabled: '1',
  used_hours: '0',
  threshold_hours: '0',
});

const roomTypeOptions = [
  { key: 'all', label: '全部桌台' },
  { key: '1', label: '台球桌台' },
  { key: '2', label: '棋牌桌台' },
] as const;

const quickThresholdOptions = [
  { key: '1', label: '1 小时' },
  { key: '2', label: '2 小时' },
  { key: '4', label: '4 小时' },
  { key: '8', label: '8 小时' },
] as const;

const filters = reactive({
  roomType: 'all' as 'all' | '1' | '2',
  attentionOnly: false,
});

const filteredReminderItems = computed(() =>
  collabStore.reminderItems.filter((item) => {
    const matchesType = filters.roomType === 'all' || item.roomTypeCode === filters.roomType;
    const matchesAttention = !filters.attentionOnly || item.needsAttention;
    return matchesType && matchesAttention;
  }),
);

const currentReminder = computed(() => collabStore.selectedReminder);

const reminderSummaryRows = computed(() => {
  const reminder = currentReminder.value;
  if (!reminder) {
    return [];
  }

  return [
    { label: '桌台类型', value: reminder.roomTypeText || '-' },
    { label: '当前状态', value: reminder.enabledText },
    { label: '已用时长', value: reminder.usedHoursText },
    { label: '提醒阈值', value: reminder.thresholdHoursText },
    { label: '提醒标记', value: reminder.remindFlag ? '已触发' : '未触发' },
    { label: '更新时间', value: reminder.updatedAt || '-' },
  ];
});

function applyCurrentReminder(item: ReminderSettingCard | null): void {
  if (!item) {
    form.target_room_id = '';
    form.target_room_name = '';
    form.remind_enabled = '1';
    form.used_hours = '0';
    form.threshold_hours = '0';
    return;
  }

  form.target_room_id = item.roomId;
  form.target_room_name = item.roomName;
  form.remind_enabled = item.enabled ? '1' : '0';
  form.used_hours = String(item.usedHours);
  form.threshold_hours = String(item.thresholdHours);
}

watchEffect(() => {
  applyCurrentReminder(currentReminder.value);
});

async function loadReminders(): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    errorMessage.value = '';
    return;
  }

  collabStore.setStoreId(storeId);
  await collabStore.loadReminderItems();
}

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function refreshReminders(showSuccess = false): Promise<void> {
  loading.value = true;
  errorMessage.value = '';
  try {
    await loadReminders();
    if (showSuccess) {
      showToast('提醒设置已刷新');
    }
  } catch (error) {
    errorMessage.value = error instanceof Error ? error.message : '提醒设置加载失败';
    showToast(errorMessage.value);
  } finally {
    loading.value = false;
    stopPullRefresh();
  }
}

async function handleSelectStore(store: Store): Promise<void> {
  try {
    await syncStore(store);
    await refreshReminders();
  } catch (error) {
    showToast(error instanceof Error ? error.message : '切换门店失败');
  }
}

function selectReminderItem(item: ReminderSettingCard): void {
  collabStore.selectReminder(item.roomId);
}

async function resetReminder(item: ReminderSettingCard): Promise<void> {
  const confirmed = await showConfirm('重置提醒', `确定重置 ${item.roomName} 的已用时长和提醒标记吗？`);
  if (!confirmed) {
    return;
  }

  try {
    await collabStore.resetReminderUsageByRoomId(item.roomId);
    errorMessage.value = '';
    showToast('提醒数据已重置');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '提醒重置失败');
  }
}

async function saveReminder(): Promise<void> {
  if (!form.target_room_id) {
    showToast('请先选择一个提醒桌台');
    return;
  }

  const thresholdHours = Number(form.threshold_hours);
  if (!Number.isFinite(thresholdHours) || thresholdHours < 0) {
    showToast('请输入有效的提醒阈值');
    return;
  }

  try {
    await collabStore.saveReminderSetting({
      roomId: form.target_room_id,
      enabled: form.remind_enabled === '1',
      thresholdHours,
    });
    errorMessage.value = '';
    showToast('提醒设置已保存');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '提醒设置保存失败');
  }
}

function setReminderEnabled(value: '1' | '0'): void {
  form.remind_enabled = value;
}

function applyQuickThreshold(hours: string): void {
  form.threshold_hours = hours;
}

function retryLoad(): void {
  void refreshReminders();
}

onShow(() => {
  void refreshReminders();
});

onPullDownRefresh(() => {
  void refreshReminders(true);
});
</script>

<template>
  <MerchantPageShell title="协同提醒" subtitle="提醒设置首版继续对接旧端已验证的提醒配置能力">
    <PermissionEmptyState
      v-if="!hasPagePermission('page.member')"
      title="无法访问协同提醒"
      description="当前账号没有查看协同提醒页的权限。"
    />
    <template v-else>
      <StoreSwitchBar
        :current-store-id="currentStoreSummary.storeId"
        :visible-stores="visibleStores"
        @select="handleSelectStore"
      />

      <SectionCard v-if="loading" title="提醒数据">
        <text class="placeholder-text">提醒设置加载中...</text>
      </SectionCard>
      <SectionCard v-else-if="errorMessage" title="提醒数据">
        <view class="state-block">
          <text class="placeholder-text">{{ errorMessage }}</text>
          <button class="ghost-btn state-block__action" @tap="retryLoad">重新加载</button>
        </view>
      </SectionCard>

      <view v-else class="reminders-body">
        <SectionCard title="筛选条件" subtitle="按桌台类型和是否超阈值筛选提醒项">
          <view class="form-list">
            <view class="switch-row switch-row--triple">
              <button
                v-for="item in roomTypeOptions"
                :key="item.key"
                class="ghost-btn"
                :class="{ 'ghost-btn--active': filters.roomType === item.key }"
                @tap="filters.roomType = item.key"
              >
                {{ item.label }}
              </button>
            </view>
            <button class="ghost-btn" :class="{ 'ghost-btn--active': filters.attentionOnly }" @tap="filters.attentionOnly = !filters.attentionOnly">
              {{ filters.attentionOnly ? '只看超阈值中' : '只看超阈值' }}
            </button>
          </view>
        </SectionCard>

        <SectionCard title="提醒设置" :subtitle="form.target_room_name || currentStoreSummary.storeName || '当前门店'">
          <view class="form-list">
            <view class="form-item">
              <text class="form-item__label">桌台 ID</text>
              <input v-model="form.target_room_id" class="text-input" disabled placeholder="请选择提醒桌台" />
            </view>
            <view class="form-item">
              <text class="form-item__label">桌台名称</text>
              <input v-model="form.target_room_name" class="text-input" disabled placeholder="请选择提醒桌台" />
            </view>
            <view class="form-item">
              <text class="form-item__label">提醒状态</text>
              <view class="switch-row">
                <button
                  class="ghost-btn"
                  :class="{ 'ghost-btn--active': form.remind_enabled === '1' }"
                  @tap="setReminderEnabled('1')"
                >
                  启用
                </button>
                <button
                  class="ghost-btn"
                  :class="{ 'ghost-btn--active': form.remind_enabled === '0' }"
                  @tap="setReminderEnabled('0')"
                >
                  停用
                </button>
              </view>
            </view>
            <view class="form-item">
              <text class="form-item__label">当前已用时长</text>
              <input v-model="form.used_hours" class="text-input" disabled placeholder="当前已用时长（小时）" />
            </view>
            <view class="form-item">
              <text class="form-item__label">提醒阈值</text>
              <input v-model="form.threshold_hours" class="text-input" type="number" placeholder="请输入提醒阈值（小时）" />
            </view>
            <view class="form-item">
              <text class="form-item__label">快捷阈值</text>
              <view class="switch-row switch-row--quad">
                <button
                  v-for="item in quickThresholdOptions"
                  :key="item.key"
                  class="ghost-btn"
                  :class="{ 'ghost-btn--active': form.threshold_hours === item.key }"
                  @tap="applyQuickThreshold(item.key)"
                >
                  {{ item.label }}
                </button>
              </view>
            </view>
          </view>
          <view class="action-row">
            <button class="primary-btn" :disabled="collabStore.saving" @tap="saveReminder">保存提醒设置</button>
            <button
              class="ghost-btn"
              :disabled="collabStore.saving || !form.target_room_id"
              @tap="currentReminder && resetReminder(currentReminder)"
            >
              重置提醒数据
            </button>
          </view>
        </SectionCard>

        <SectionCard v-if="reminderSummaryRows.length > 0" title="当前选中桌台" :subtitle="form.target_room_name || '提醒桌台'">
          <view class="kv-list">
            <view v-for="item in reminderSummaryRows" :key="item.label" class="kv-row">
              <text class="kv-row__label">{{ item.label }}</text>
              <text class="kv-row__value">{{ item.value }}</text>
            </view>
          </view>
        </SectionCard>

        <SectionCard title="提醒桌台列表">
          <view v-if="collabStore.reminderItems.length === 0" class="placeholder-text">暂无提醒桌台数据。</view>
          <view v-else-if="filteredReminderItems.length === 0" class="placeholder-text">当前筛选条件下暂无提醒桌台。</view>
          <view v-else class="log-list">
            <button v-for="item in filteredReminderItems" :key="item.key" class="log-card page-panel log-card--button" @tap="selectReminderItem(item)">
              <view class="log-card__head">
                <text class="log-card__title">{{ item.roomName }}</text>
                <text class="status-tag" :class="item.needsAttention ? 'status-tag--danger' : item.enabled ? 'status-tag--success' : 'status-tag--warning'">
                  {{ item.needsAttention ? '已超阈值' : item.enabledText }}
                </text>
              </view>
              <text class="log-card__meta">{{ item.storeName }} / {{ item.roomTypeText }}</text>
              <text class="log-card__meta">桌台 ID：{{ item.roomId || '-' }}</text>
              <text class="log-card__meta">已用：{{ item.usedHoursText }} / 阈值：{{ item.thresholdHoursText }}</text>
              <text class="log-card__meta">提醒标记：{{ item.remindFlag ? '已触发' : '未触发' }}</text>
              <text class="log-card__meta">{{ item.summary }}</text>
              <text class="log-card__meta">更新时间：{{ item.updatedAt }}</text>
              <view class="inline-actions">
                <button class="ghost-btn" @tap.stop="selectReminderItem(item)">编辑</button>
                <button class="ghost-btn" @tap.stop="resetReminder(item)">重置</button>
              </view>
            </button>
          </view>
        </SectionCard>
      </view>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.reminders-body,
.form-list,
.state-block {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.state-block__action {
  align-self: flex-start;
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

.switch-row {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
}

.switch-row--triple {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.switch-row--quad {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.action-row,
.inline-actions {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16rpx;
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

.log-card--button {
  text-align: left;
}

.log-card__head {
  display: flex;
  justify-content: space-between;
  gap: 16rpx;
}

.log-card__title {
  font-size: 24rpx;
  font-weight: 600;
  color: var(--merchant-text);
}

.log-card__meta {
  font-size: 22rpx;
  color: var(--merchant-muted);
  word-break: break-all;
}

.ghost-btn--active {
  border-color: rgba(14, 165, 233, 0.35);
  background: rgba(14, 165, 233, 0.08);
  color: var(--merchant-primary);
}
</style>
