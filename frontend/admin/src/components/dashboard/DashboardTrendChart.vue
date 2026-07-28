<script setup lang="ts">
import { computed } from 'vue';

interface TrendLine {
  key: string;
  label: string;
  color: string;
}

const props = withDefaults(
  defineProps<{
    title: string;
    subtitle: string;
    series: Array<Record<string, string | number>>;
    lines: TrendLine[];
    valueMode?: 'currency' | 'count';
  }>(),
  {
    valueMode: 'count',
  },
);

const viewWidth = 640;
const viewHeight = 248;
const chartPadding = {
  top: 16,
  right: 18,
  bottom: 34,
  left: 48,
};

const normalizedSeries = computed(() =>
  props.series.map((item) => ({
    date: String(item.date ?? ''),
    values: props.lines.map((line) => Number(item[line.key] ?? 0)),
  })),
);

const maxValue = computed(() => {
  const values = normalizedSeries.value.flatMap((item) => item.values);
  const highest = Math.max(...values, 0);

  if (highest <= 5) {
    return 5;
  }

  if (props.valueMode === 'currency') {
    return Math.ceil(highest / 10) * 10;
  }

  return Math.ceil(highest);
});

const plotWidth = computed(() => viewWidth - chartPadding.left - chartPadding.right);
const plotHeight = computed(() => viewHeight - chartPadding.top - chartPadding.bottom);
const tickCount = 4;

const yTicks = computed(() =>
  Array.from({ length: tickCount + 1 }, (_, index) => {
    const ratio = index / tickCount;
    const value = maxValue.value * (1 - ratio);

    return {
      y: chartPadding.top + plotHeight.value * ratio,
      value,
    };
  }),
);

function getX(index: number) {
  if (normalizedSeries.value.length <= 1) {
    return chartPadding.left + plotWidth.value / 2;
  }

  return chartPadding.left + (plotWidth.value / (normalizedSeries.value.length - 1)) * index;
}

function getY(value: number) {
  const safeMax = maxValue.value || 1;
  const ratio = value / safeMax;

  return chartPadding.top + plotHeight.value - ratio * plotHeight.value;
}

function formatAxisValue(value: number) {
  if (props.valueMode === 'currency') {
    return `CNY ${value.toFixed(0)}`;
  }

  return value.toFixed(0);
}

function formatBadgeValue(value: number) {
  if (props.valueMode === 'currency') {
    return `CNY ${value.toFixed(2)}`;
  }

  return value.toFixed(0);
}

function formatDateLabel(date: string) {
  const parts = date.split('-');

  return parts.length >= 3 ? `${parts[1]}-${parts[2]}` : date;
}

const lineMeta = computed(() =>
  props.lines.map((line, lineIndex) => {
    const points = normalizedSeries.value
      .map((item, index) => `${getX(index)},${getY(item.values[lineIndex] ?? 0)}`)
      .join(' ');

    const latestPoint = normalizedSeries.value[normalizedSeries.value.length - 1];
    const latestValue = latestPoint?.values[lineIndex] ?? 0;

    return {
      ...line,
      points,
      latestValue,
    };
  }),
);
</script>

<template>
  <div class="trend-panel">
    <div class="trend-panel__head">
      <div>
        <h3>{{ title }}</h3>
        <p>{{ subtitle }}</p>
      </div>

      <div class="trend-panel__legend">
        <div
          v-for="line in lineMeta"
          :key="line.key"
          class="trend-chip"
        >
          <span
            class="trend-chip__dot"
            :style="{ backgroundColor: line.color }"
          />
          <span class="trend-chip__label">{{ line.label }}</span>
          <strong class="trend-chip__value">{{ formatBadgeValue(line.latestValue) }}</strong>
        </div>
      </div>
    </div>

    <div class="trend-chart">
      <svg
        :viewBox="`0 0 ${viewWidth} ${viewHeight}`"
        role="img"
        :aria-label="title"
      >
        <g>
          <line
            v-for="tick in yTicks"
            :key="tick.y"
            :x1="chartPadding.left"
            :x2="viewWidth - chartPadding.right"
            :y1="tick.y"
            :y2="tick.y"
            class="trend-grid-line"
          />

          <text
            v-for="tick in yTicks"
            :key="`${tick.y}-label`"
            :x="chartPadding.left - 8"
            :y="tick.y + 4"
            class="trend-axis-label"
            text-anchor="end"
          >
            {{ formatAxisValue(tick.value) }}
          </text>
        </g>

        <g
          v-for="(line, lineIndex) in lineMeta"
          :key="line.key"
        >
          <polyline
            :points="line.points"
            fill="none"
            :stroke="line.color"
            stroke-width="3"
            stroke-linecap="round"
            stroke-linejoin="round"
          />

          <circle
            v-for="(item, pointIndex) in normalizedSeries"
            :key="`${line.key}-${item.date}`"
            :cx="getX(pointIndex)"
            :cy="getY(item.values[lineIndex] ?? 0)"
            r="4"
            :fill="line.color"
            stroke="#ffffff"
            stroke-width="2"
          />
        </g>

        <g>
          <text
            v-for="(item, index) in normalizedSeries"
            :key="`${item.date}-x`"
            :x="getX(index)"
            :y="viewHeight - 8"
            class="trend-axis-label"
            text-anchor="middle"
          >
            {{ formatDateLabel(item.date) }}
          </text>
        </g>
      </svg>
    </div>
  </div>
</template>

<style scoped>
.trend-panel {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.trend-panel__head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.trend-panel__head h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 700;
}

.trend-panel__head p {
  margin: 6px 0 0;
  color: #64748b;
  font-size: 13px;
}

.trend-panel__legend {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 10px;
}

.trend-chip {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  min-height: 32px;
  padding: 6px 10px;
  border: 1px solid #e2e8f0;
  border-radius: 999px;
  background: #f8fafc;
}

.trend-chip__dot {
  width: 8px;
  height: 8px;
  border-radius: 999px;
}

.trend-chip__label {
  color: #475569;
  font-size: 12px;
}

.trend-chip__value {
  color: #0f172a;
  font-size: 12px;
}

.trend-chart {
  width: 100%;
  overflow-x: auto;
}

.trend-chart svg {
  display: block;
  width: 100%;
  min-width: 540px;
  height: auto;
}

.trend-grid-line {
  stroke: #e2e8f0;
  stroke-width: 1;
}

.trend-axis-label {
  fill: #64748b;
  font-size: 11px;
}

@media (max-width: 900px) {
  .trend-panel__head {
    flex-direction: column;
  }

  .trend-panel__legend {
    justify-content: flex-start;
  }
}
</style>
