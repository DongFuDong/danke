<script setup lang="ts">
import { computed, ref } from 'vue';
import { onLoad, onPullDownRefresh, onShow } from '@dcloudio/uni-app';
import DeviceActionPanel from '@/components/DeviceActionPanel.vue';
import MerchantPageShell from '@/components/app/MerchantPageShell.vue';
import PermissionEmptyState from '@/components/PermissionEmptyState.vue';
import SectionCard from '@/components/SectionCard.vue';
import { useCurrentStoreContext, usePermissionAccess } from '@/hooks';
import { useCleaningStateStore } from '@/stores';
import { MERCHANT_APP_ROUTES } from '@/utils/merchantRoutes';
import { navigateBackOrTo, navigateTo, showToast } from '@/utils/navigation';
import type { DeviceActionItem } from '@/types';

const cleaningStore = useCleaningStateStore();
const { currentStoreSummary } = useCurrentStoreContext();
const { hasPagePermission } = usePermissionAccess();

const taskId = ref('');
const hasBootstrapped = ref(false);

const task = computed(() => cleaningStore.tasks.find((item) => item.id === taskId.value) || null);
const taskDetail = computed<Record<string, unknown>>(() => cleaningStore.selectedTaskDetail || {});
const hasDetailData = computed(() => Boolean(task.value) || Object.keys(taskDetail.value).length > 0);
const hasPartialSyncError = computed(() => Boolean(cleaningStore.error) && hasDetailData.value);
const detailRoomName = computed(() =>
  String(taskDetail.value.room_name || taskDetail.value.carport_name || task.value?.roomName || '清洁任务'),
);
const detailSubtitle = computed(() => {
  const statusText = String(taskDetail.value.status_text || taskDetail.value.room_state_text || task.value?.statusText || '待清洁');
  const durationText = String(taskDetail.value.duration_text || task.value?.durationText || '待同步');
  return `${statusText} / ${durationText}`;
});
const taskSummaryRows = computed(() => {
  const detailRecord = taskDetail.value;
  return [
    { label: '门店', value: currentStoreSummary.value.storeName || '-' },
    { label: '房间', value: String(detailRecord.room_name || detailRecord.carport_name || task.value?.roomName || '-') },
    { label: '房型', value: String(detailRecord.category_name || detailRecord.carport_cate_name || task.value?.categoryName || '-') },
    { label: '房间状态', value: String(detailRecord.status_text || detailRecord.room_state_text || task.value?.statusText || '待清洁') },
    { label: '提醒', value: String(detailRecord.reminder_text || detailRecord.remark || task.value?.reminderText || '待处理清洁任务') },
    { label: '任务时长', value: String(detailRecord.duration_text || task.value?.durationText || '待同步') },
    { label: '房间 ID', value: String(detailRecord.room_id || detailRecord.carport_id || task.value?.roomId || '-') },
    { label: '灯光状态', value: task.value?.lightOn ? '已开启' : '已关闭' },
    { label: '门控状态', value: task.value?.doorOpen ? '已打开' : '已关闭' },
    { label: '最近更新', value: String(detailRecord.updated_at || detailRecord.update_time || task.value?.lastActionAt || '-') },
    { label: '任务详情', value: String(detailRecord.remark || detailRecord.note || detailRecord.desc || '暂无补充信息') },
  ];
});

function stopPullRefresh(): void {
  const runtime = (globalThis as { uni?: { stopPullDownRefresh?: () => void } }).uni;
  runtime?.stopPullDownRefresh?.();
}

async function refreshTask(showSuccess = false): Promise<void> {
  const storeId = currentStoreSummary.value.storeId;
  if (!storeId) {
    stopPullRefresh();
    return;
  }

  cleaningStore.setStoreId(storeId);

  try {
    await cleaningStore.loadTasks();
    if (taskId.value) {
      await cleaningStore.loadTaskDetail(taskId.value);
    }
    if (showSuccess) {
      showToast('清洁详情已刷新');
    }
  } catch (error) {
    showToast(error instanceof Error ? error.message : '清洁详情加载失败');
  } finally {
    stopPullRefresh();
  }
}

async function handleDeviceAction(action: DeviceActionItem): Promise<void> {
  try {
    await cleaningStore.runDeviceAction(action);
    await cleaningStore.loadTasks();
    if (taskId.value) {
      await cleaningStore.loadTaskDetail(taskId.value);
    }
    showToast('辅助设备动作已执行');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '辅助设备动作失败');
  }
}

async function handleTaskAction(action: DeviceActionItem): Promise<void> {
  try {
    if (!task.value) {
      return;
    }

    if (action.key === 'start-cleaning') {
      await cleaningStore.startTask(task.value.roomId);
    } else if (action.key === 'finish-cleaning') {
      await cleaningStore.finishTask(task.value.roomId);
    } else {
      return;
    }

    if (taskId.value) {
      await cleaningStore.loadTaskDetail(taskId.value);
    }
    showToast('清洁任务已更新');
  } catch (error) {
    showToast(error instanceof Error ? error.message : '清洁任务处理失败');
  }
}

function retryLoad(): void {
  void refreshTask();
}

onLoad((query) => {
  taskId.value = typeof query.task_id === 'string' ? query.task_id : '';
});

onShow(() => {
  if (!hasBootstrapped.value) {
    hasBootstrapped.value = true;
  }

  void refreshTask();
});

onPullDownRefresh(() => {
  void refreshTask(true);
});
</script>

<template>
  <MerchantPageShell
    title="清洁详情"
    subtitle="房间清洁动作、任务上下文和辅助设备统一复用动作面板"
    :fallback-route="MERCHANT_APP_ROUTES.cleaning"
  >
    <PermissionEmptyState
      v-if="!hasPagePermission('page.cleaning')"
      title="无法访问清洁详情"
      description="当前账号没有查看清洁详情页面的权限。"
    />
    <template v-else>
      <view v-if="hasPartialSyncError" class="soft-alert soft-alert--warning">
        <view class="soft-alert__copy">
          <text class="soft-alert__title">清洁详情已回显，但本次同步失败</text>
          <text class="soft-alert__desc">{{ cleaningStore.error }}</text>
        </view>
        <view class="soft-alert__actions">
          <button class="ghost-btn" @tap="retryLoad" @click="retryLoad">重新同步</button>
          <button class="ghost-btn" @tap="navigateBackOrTo(MERCHANT_APP_ROUTES.cleaning, 'redirect')" @click="navigateBackOrTo(MERCHANT_APP_ROUTES.cleaning, 'redirect')">返回保洁列表</button>
        </view>
      </view>

      <SectionCard v-if="task || Object.keys(taskDetail).length > 0" :title="detailRoomName" :subtitle="detailSubtitle">
        <view class="kv-list">
          <view v-for="item in taskSummaryRows" :key="item.label" class="kv-row">
            <text class="kv-row__label">{{ item.label }}</text>
            <text class="kv-row__value">{{ item.value }}</text>
          </view>
        </view>
        <view class="context-note">
          <text class="context-note__title">联动说明</text>
          <text class="context-note__desc">开始保洁、完成保洁和辅助设备动作都会联动刷新任务详情与任务列表，必要时也会同步房态。</text>
        </view>
        <DeviceActionPanel title="辅助设备" :actions="task?.deviceActions || []" @select="handleDeviceAction" />
        <DeviceActionPanel title="任务动作" :actions="task?.taskActions || []" @select="handleTaskAction" />
        <view class="shortcut-grid">
          <button class="ghost-btn shortcut-btn" @tap="navigateBackOrTo(MERCHANT_APP_ROUTES.cleaning, 'redirect')" @click="navigateBackOrTo(MERCHANT_APP_ROUTES.cleaning, 'redirect')">
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">返回列表</text>
              <text class="shortcut-btn__desc">回到保洁列表继续处理其他任务</text>
            </view>
          </button>
          <button
            v-if="task?.roomId"
            class="ghost-btn shortcut-btn"
            @tap="navigateTo(`/pages/board/detail?room_id=${encodeURIComponent(task.roomId)}`)"
            @click="navigateTo(`/pages/board/detail?room_id=${encodeURIComponent(task.roomId)}`)"
          >
            <view class="shortcut-btn__copy">
              <text class="shortcut-btn__title">查看房态</text>
              <text class="shortcut-btn__desc">回到房间现场继续查看房态和订单</text>
            </view>
          </button>
        </view>
      </SectionCard>
      <SectionCard v-else title="清洁任务">
        <view v-if="cleaningStore.loading && !hasDetailData" class="placeholder-text">清洁详情加载中...</view>
        <view v-else-if="cleaningStore.error && !hasDetailData" class="state-block">
          <text class="placeholder-text">{{ cleaningStore.error }}</text>
          <button class="ghost-btn state-block__action" @tap="retryLoad">重新加载</button>
        </view>
        <text v-else class="placeholder-text">未找到清洁任务详情。</text>
      </SectionCard>
    </template>
  </MerchantPageShell>
</template>

<style scoped lang="scss">
.state-block {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.context-note {
  display: flex;
  flex-direction: column;
  gap: 8rpx;
  padding: 18rpx;
  border-radius: 22rpx;
  background: rgba(255, 249, 244, 0.96);
  border: 1rpx solid rgba(255, 163, 88, 0.12);
}

.context-note__title {
  font-size: 24rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.context-note__desc {
  font-size: 22rpx;
  line-height: 1.6;
  color: var(--merchant-muted);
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

.state-block__action {
  align-self: flex-start;
}
</style>
