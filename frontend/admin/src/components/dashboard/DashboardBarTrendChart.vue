<script setup lang="ts">
import { computed } from 'vue';

interface TrendItem {
  date: string;
  value: number | string;
}

const props = defineProps<{
  title: string;
  subtitle?: string;
  items: TrendItem[];
  valuePrefix?: string;
}>();

const normalizedItems = computed(() =>
  props.items.map((item) => {
    const date = String(item.date || '');
    const numericValue = Number(item.value || 0);
    const parsed = new Date(date);
    const weekDay = Number.isNaN(parsed.getTime()) ? -1 : parsed.getDay();

    return {
      ...item,
      numericValue,
      dateLabel: date.slice(5) || date,
      isSunday: weekDay === 0,
    };
  }),
);

const maxValue = computed(() => Math.max(...normalizedItems.value.map((item) => item.numericValue), 1));

function barHeight(value: number) {
  return `${Math.max((value / maxValue.value) * 100, 6)}%`;
}

function formatValue(value: number) {
  return `${props.valuePrefix || ''}${value.toLocaleString('zh-CN')}`;
}
</script>

<template>
  <div class="trend-card">
    <div class="trend-card__head">
      <div>
        <h3>{{ title }}</h3>
        <p v-if="subtitle">{{ subtitle }}</p>
      </div>
    </div>

    <div v-if="normalizedItems.length > 0" class="trend-bars">
      <div v-for="item in normalizedItems" :key="item.date" class="trend-bars__item">
        <span class="trend-bars__value">{{ formatValue(item.numericValue) }}</span>
        <div class="trend-bars__track">
          <div
            class="trend-bars__fill"
            :class="{ 'trend-bars__fill--sunday': item.isSunday }"
            :style="{ height: barHeight(item.numericValue) }"
          />
        </div>
        <span class="trend-bars__label" :class="{ 'trend-bars__label--sunday': item.isSunday }">
          {{ item.dateLabel }}
        </span>
      </div>
    </div>
    <el-empty v-else description="暂无趋势数据" />
  </div>
</template>

<style scoped>
.trend-card {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.trend-card__head h3 {
  margin: 0;
  font-size: 17px;
  font-weight: 700;
}

.trend-card__head p {
  margin: 6px 0 0;
  color: #64748b;
  font-size: 13px;
}

.trend-bars {
  display: grid;
  grid-template-columns: repeat(7, minmax(0, 1fr));
  gap: 12px;
  min-height: 260px;
  align-items: end;
}

.trend-bars__item {
  display: flex;
  min-width: 0;
  flex-direction: column;
  align-items: center;
  gap: 10px;
}

.trend-bars__value {
  color: #0f172a;
  font-size: 12px;
  font-weight: 700;
}

.trend-bars__track {
  display: flex;
  align-items: flex-end;
  justify-content: center;
  width: 100%;
  height: 190px;
  padding: 8px 0;
  border-radius: 18px;
  background: linear-gradient(180deg, rgba(14, 165, 233, 0.04), rgba(14, 165, 233, 0.12));
}

.trend-bars__fill {
  width: 100%;
  max-width: 46px;
  min-height: 12px;
  border-radius: 16px 16px 10px 10px;
  background: linear-gradient(180deg, #38bdf8, #0ea5e9);
  box-shadow: 0 14px 26px rgba(14, 165, 233, 0.24);
}

.trend-bars__fill--sunday {
  background: linear-gradient(180deg, #818cf8, #6366f1);
  box-shadow: 0 14px 26px rgba(99, 102, 241, 0.22);
}

.trend-bars__label {
  color: #64748b;
  font-size: 12px;
}

.trend-bars__label--sunday {
  color: #4338ca;
  font-weight: 700;
}

@media (max-width: 900px) {
  .trend-bars {
    grid-template-columns: repeat(4, minmax(0, 1fr));
  }
}
</style>
