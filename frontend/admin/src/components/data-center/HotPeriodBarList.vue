<script setup lang="ts">
import { computed } from 'vue';

interface HotPeriodRow {
  label: string;
  order_count: number;
  revenue_amount?: string | null;
}

const props = defineProps<{
  items: HotPeriodRow[];
  loading?: boolean;
}>();

const maxValue = computed(() => Math.max(...props.items.map((item) => item.order_count), 0));

function percentWidth(value: number): string {
  if (maxValue.value <= 0) {
    return '0%';
  }

  return `${Math.max(8, Math.round((value / maxValue.value) * 100))}%`;
}

function formatRevenue(value?: string | null): string {
  return value ? `￥${value}` : '--';
}
</script>

<template>
  <div class="content-panel hot-period-card">
    <div class="hot-period-card__head">
      <div>
        <h3>热门时段</h3>
        <p>按下单高峰展示当日最活跃的预约和消费时间段。</p>
      </div>
    </div>

    <el-skeleton :loading="loading && items.length === 0" animated :rows="5">
      <template #default>
        <div v-if="items.length > 0" class="hot-period-list">
          <div v-for="item in items" :key="item.label" class="hot-period-row">
            <div class="hot-period-row__meta">
              <strong>{{ item.label }}</strong>
              <span>{{ item.order_count }} 单</span>
            </div>
            <div class="hot-period-row__bar">
              <div class="hot-period-row__fill" :style="{ width: percentWidth(item.order_count) }" />
            </div>
            <span class="hot-period-row__value">
              {{ formatRevenue(item.revenue_amount) }}
            </span>
          </div>
        </div>
        <el-empty v-else description="暂无热门时段数据" />
      </template>
    </el-skeleton>
  </div>
</template>

<style scoped>
.hot-period-card {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.hot-period-card__head h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 700;
}

.hot-period-card__head p {
  margin: 6px 0 0;
  color: #64748b;
  font-size: 13px;
}

.hot-period-list {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.hot-period-row {
  display: grid;
  gap: 12px;
  grid-template-columns: minmax(120px, 140px) minmax(0, 1fr) minmax(96px, 120px);
  align-items: center;
}

.hot-period-row__meta {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.hot-period-row__meta strong {
  color: #0f172a;
  font-size: 13px;
}

.hot-period-row__meta span,
.hot-period-row__value {
  color: #64748b;
  font-size: 12px;
}

.hot-period-row__bar {
  height: 10px;
  overflow: hidden;
  border-radius: 999px;
  background: #e2e8f0;
}

.hot-period-row__fill {
  height: 100%;
  border-radius: 999px;
  background: linear-gradient(90deg, #2563eb, #7c3aed);
}

@media (max-width: 900px) {
  .hot-period-row {
    grid-template-columns: 1fr;
  }
}
</style>
