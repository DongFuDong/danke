<script setup lang="ts">
import { ArrowRightBold, CircleCheckFilled, Monitor, Money, Tickets, WarningFilled } from '@element-plus/icons-vue';
import { computed } from 'vue';
import type { AdminDashboardAlertItem } from '@/api/types/dashboard';

const props = defineProps<{
  item: AdminDashboardAlertItem;
  hint: string;
  actionLabel?: string;
}>();

const emit = defineEmits<{
  open: [item: AdminDashboardAlertItem];
}>();

const cardTone = computed(() => {
  if (!props.item.has_items) {
    return 'stable';
  }

  return props.item.code === 'pending_review_withdrawals' ? 'attention' : 'danger';
});

const statusText = computed(() => (props.item.has_items ? '待处理' : '正常'));
const statusType = computed(() => (props.item.has_items ? 'danger' : 'success'));

const iconComponent = computed(() => {
  switch (props.item.code) {
    case 'exception_orders':
      return Tickets;
    case 'offline_devices':
      return Monitor;
    case 'pending_review_withdrawals':
    case 'pending_refunds':
      return Money;
    default:
      return props.item.has_items ? WarningFilled : CircleCheckFilled;
  }
});

function handleOpen() {
  emit('open', props.item);
}
</script>

<template>
  <article class="alert-card" :class="`alert-card--${cardTone}`">
    <div class="alert-card__head">
      <div class="alert-card__icon">
        <el-icon><component :is="iconComponent" /></el-icon>
      </div>
      <el-tag size="small" :type="statusType" effect="light">
        {{ statusText }}
      </el-tag>
    </div>

    <div class="alert-card__body">
      <span class="alert-card__label">{{ item.label }}</span>
      <strong class="alert-card__value">{{ item.count }}</strong>
      <p class="alert-card__hint">{{ hint }}</p>
    </div>

    <el-button text type="primary" class="alert-card__action" @click="handleOpen">
      <el-icon><ArrowRightBold /></el-icon>
      <span>{{ actionLabel || '查看明细' }}</span>
    </el-button>
  </article>
</template>

<style scoped>
.alert-card {
  display: flex;
  min-height: 188px;
  flex-direction: column;
  justify-content: space-between;
  gap: 18px;
  padding: 18px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #ffffff;
  transition:
    transform 0.2s ease,
    box-shadow 0.2s ease,
    border-color 0.2s ease;
}

.alert-card:hover {
  transform: translateY(-1px);
  box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
}

.alert-card--danger {
  border-color: #fecaca;
  background:
    linear-gradient(180deg, rgba(254, 242, 242, 0.92), rgba(255, 255, 255, 0.98)),
    #ffffff;
}

.alert-card--attention {
  border-color: #fed7aa;
  background:
    linear-gradient(180deg, rgba(255, 247, 237, 0.95), rgba(255, 255, 255, 0.98)),
    #ffffff;
}

.alert-card--stable {
  border-color: #cbd5e1;
  background:
    linear-gradient(180deg, rgba(248, 250, 252, 0.96), rgba(255, 255, 255, 0.98)),
    #ffffff;
}

.alert-card__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.alert-card__icon {
  display: grid;
  width: 40px;
  height: 40px;
  place-items: center;
  border-radius: 8px;
  background: rgba(15, 23, 42, 0.06);
  color: #0f172a;
  font-size: 18px;
}

.alert-card--danger .alert-card__icon {
  background: rgba(220, 38, 38, 0.12);
  color: #b91c1c;
}

.alert-card--attention .alert-card__icon {
  background: rgba(249, 115, 22, 0.14);
  color: #c2410c;
}

.alert-card__body {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 10px;
}

.alert-card__label {
  color: #475569;
  font-size: 13px;
}

.alert-card__value {
  color: #0f172a;
  font-size: 34px;
  font-weight: 700;
  line-height: 1;
}

.alert-card--danger .alert-card__value {
  color: #b91c1c;
}

.alert-card--attention .alert-card__value {
  color: #c2410c;
}

.alert-card__hint {
  margin: 0;
  color: #64748b;
  font-size: 13px;
  line-height: 1.6;
}

.alert-card__action {
  justify-content: flex-start;
  padding: 0;
}
</style>
