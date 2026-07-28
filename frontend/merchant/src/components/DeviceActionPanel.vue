<script setup lang="ts">
import { computed } from 'vue';
import type { DeviceActionItem } from '@/types';

type ActionLike = DeviceActionItem | string;

const props = withDefaults(
  defineProps<{
    actions: ActionLike[];
    disabled?: boolean;
    title?: string;
    emptyText?: string;
  }>(),
  {
    disabled: false,
    title: '设备动作面板',
    emptyText: '暂无可执行动作',
  },
);

const emit = defineEmits<{
  (event: 'select', action: DeviceActionItem): void;
}>();

const normalizedActions = computed<DeviceActionItem[]>(() =>
  (props.actions || []).map((action, index) => {
    if (typeof action === 'string') {
      return {
        key: action || `action_${index}`,
        label: action || `动作 ${index + 1}`,
        tone: 'primary',
      };
    }

    return {
      tone: 'primary',
      actionType: 'execute',
      ...action,
    };
  }),
);

function handleSelect(action: DeviceActionItem): void {
  if (props.disabled || action.disabled) {
    return;
  }

  emit('select', action);
}
</script>

<template>
  <view class="action-panel page-panel">
    <text class="action-panel__title">{{ props.title }}</text>
    <view class="action-panel__list">
      <button
        v-for="action in normalizedActions"
        :key="action.key"
        class="action-chip"
        :class="[
          `action-chip--${action.tone || 'primary'}`,
          { 'action-chip--disabled': props.disabled || action.disabled },
        ]"
        :disabled="props.disabled || action.disabled"
        @tap="handleSelect(action)"
      >
        <text class="action-chip__label">{{ action.label }}</text>
        <text v-if="action.description" class="action-chip__desc">{{ action.description }}</text>
      </button>
      <view v-if="normalizedActions.length === 0" class="action-chip action-chip--disabled action-chip--empty">
        {{ props.emptyText }}
      </view>
    </view>
  </view>
</template>

<style scoped lang="scss">
.action-panel {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
  padding: 24rpx;
  background: linear-gradient(180deg, rgba(255, 250, 246, 0.98) 0%, #ffffff 100%);
}

.action-panel__title {
  font-size: 28rpx;
  font-weight: 700;
  color: var(--merchant-text-strong);
}

.action-panel__list {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12rpx;
}

.action-chip {
  min-height: 96rpx;
  padding: 16rpx 20rpx;
  border-radius: 24rpx;
  border: 1rpx solid var(--merchant-border);
  background: #fffdfa;
  color: var(--merchant-text-strong);
  font-size: 22rpx;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  justify-content: center;
  gap: 6rpx;
  text-align: left;
  white-space: normal;
}

.action-chip__label {
  font-size: 24rpx;
  font-weight: 600;
}

.action-chip__desc {
  font-size: 20rpx;
  color: var(--merchant-muted);
}

.action-chip--primary,
.action-chip--success,
.action-chip--warning,
.action-chip--danger {
  border-color: var(--merchant-border);
  background: #fffdfa;
}

.action-chip--disabled {
  background: #f8f4ef;
  color: #b2a69a;
  border-color: #ede4da;
}

.action-chip--empty {
  display: flex;
  align-items: center;
  justify-content: center;
}
</style>
