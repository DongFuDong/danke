<script setup lang="ts">
import { computed } from 'vue';

interface DonutSegment {
  key: string;
  label: string;
  value: number;
  color: string;
}

const props = defineProps<{
  title: string;
  subtitle?: string;
  segments: DonutSegment[];
  centerLabel?: string;
}>();

const total = computed(() => props.segments.reduce((sum, item) => sum + item.value, 0));

const normalizedSegments = computed(() => {
  let offset = 0;

  return props.segments.map((item) => {
    const ratio = total.value > 0 ? item.value / total.value : 0;
    const dash = ratio * 282.6;
    const result = {
      ...item,
      dashArray: `${dash} ${282.6 - dash}`,
      dashOffset: -offset,
      percentage: total.value > 0 ? `${(ratio * 100).toFixed(1)}%` : '0%',
    };
    offset += dash;
    return result;
  });
});
</script>

<template>
  <div class="donut-card">
    <div class="donut-card__head">
      <div>
        <h3>{{ title }}</h3>
        <p v-if="subtitle">{{ subtitle }}</p>
      </div>
    </div>

    <div class="donut-card__body">
      <div class="donut-chart">
        <svg viewBox="0 0 120 120" role="img" :aria-label="title">
          <circle cx="60" cy="60" r="45" fill="none" stroke="#e0f2fe" stroke-width="14" />
          <circle
            v-for="segment in normalizedSegments"
            :key="segment.key"
            cx="60"
            cy="60"
            r="45"
            fill="none"
            :stroke="segment.color"
            stroke-width="14"
            stroke-linecap="round"
            :stroke-dasharray="segment.dashArray"
            :stroke-dashoffset="segment.dashOffset"
            transform="rotate(-90 60 60)"
          />
        </svg>
        <div class="donut-chart__center">
          <strong>{{ total }}</strong>
          <span>{{ centerLabel || '门店' }}</span>
        </div>
      </div>

      <div class="donut-legend">
        <div v-for="segment in normalizedSegments" :key="segment.key" class="donut-legend__item">
          <span class="donut-legend__dot" :style="{ backgroundColor: segment.color }" />
          <div class="donut-legend__copy">
            <strong>{{ segment.label }}</strong>
            <span>{{ segment.value }} 个 · {{ segment.percentage }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<style scoped>
.donut-card {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.donut-card__head h3 {
  margin: 0;
  font-size: 17px;
  font-weight: 700;
}

.donut-card__head p {
  margin: 6px 0 0;
  color: #64748b;
  font-size: 13px;
}

.donut-card__body {
  display: grid;
  grid-template-columns: 220px 1fr;
  gap: 18px;
  align-items: center;
}

.donut-chart {
  position: relative;
  width: 220px;
  height: 220px;
}

.donut-chart svg {
  width: 100%;
  height: 100%;
}

.donut-chart__center {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 4px;
}

.donut-chart__center strong {
  color: #0f172a;
  font-size: 36px;
  font-weight: 700;
}

.donut-chart__center span {
  color: #64748b;
  font-size: 13px;
}

.donut-legend {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.donut-legend__item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 12px 14px;
  border-radius: 14px;
  background: rgba(248, 251, 255, 0.86);
}

.donut-legend__dot {
  width: 10px;
  height: 10px;
  border-radius: 999px;
}

.donut-legend__copy {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.donut-legend__copy strong {
  font-size: 14px;
}

.donut-legend__copy span {
  color: #64748b;
  font-size: 12px;
}

@media (max-width: 900px) {
  .donut-card__body {
    grid-template-columns: 1fr;
  }

  .donut-chart {
    margin: 0 auto;
  }
}
</style>
