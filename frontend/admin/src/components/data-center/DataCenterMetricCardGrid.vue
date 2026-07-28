<script setup lang="ts">
type MetricCardTone = 'normal' | 'warning' | 'danger';

interface MetricCardItem {
  key: string;
  label: string;
  value: string | number;
  hint?: string;
  tone?: MetricCardTone;
}

defineProps<{
  items: MetricCardItem[];
}>();
</script>

<template>
  <div class="metric-grid">
    <article
      v-for="item in items"
      :key="item.key"
      class="metric-card"
      :class="item.tone ? `metric-card--${item.tone}` : ''"
    >
      <span class="metric-card__label">{{ item.label }}</span>
      <strong class="metric-card__value">{{ item.value }}</strong>
      <small v-if="item.hint" class="metric-card__hint">{{ item.hint }}</small>
    </article>
  </div>
</template>

<style scoped>
.metric-grid {
  display: grid;
  gap: 12px;
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.metric-card {
  display: flex;
  min-height: 132px;
  flex-direction: column;
  gap: 12px;
  padding: 18px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #ffffff;
}

.metric-card--warning {
  border-color: #fed7aa;
  background: linear-gradient(180deg, rgba(255, 247, 237, 0.95), #ffffff);
}

.metric-card--danger {
  border-color: #fecaca;
  background: linear-gradient(180deg, rgba(254, 242, 242, 0.95), #ffffff);
}

.metric-card__label {
  color: #475569;
  font-size: 13px;
}

.metric-card__value {
  color: #0f172a;
  font-size: 30px;
  font-weight: 700;
  line-height: 1.1;
}

.metric-card__hint {
  color: #64748b;
  font-size: 12px;
  line-height: 1.6;
}

@media (max-width: 1100px) {
  .metric-grid {
    grid-template-columns: 1fr;
  }
}
</style>
