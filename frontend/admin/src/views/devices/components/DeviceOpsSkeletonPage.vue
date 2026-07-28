<script setup lang="ts">
interface MetricCard {
  title: string;
  value: string;
}

defineProps<{
  title: string;
  description: string;
  endpoint: string;
  permissions: string[];
  metrics: MetricCard[];
  filters?: string[];
  actions?: string[];
}>();
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>{{ title }}</h2>
          <p>{{ description }}</p>
        </div>

        <div class="section-tags">
          <el-tag type="info">{{ endpoint }}</el-tag>
          <el-tag type="warning">骨架页</el-tag>
        </div>
      </div>

      <div class="ops-metric-grid">
        <article v-for="metric in metrics" :key="`${metric.title}-${metric.value}`" class="ops-metric-card">
          <span>{{ metric.title }}</span>
          <strong>{{ metric.value }}</strong>
        </article>
      </div>

      <div class="ops-panels">
        <div class="content-panel">
          <h3>权限</h3>
          <div class="tag-list">
            <el-tag v-for="permission in permissions" :key="permission" effect="plain">
              {{ permission }}
            </el-tag>
          </div>
        </div>

        <div v-if="filters && filters.length" class="content-panel">
          <h3>筛选条件</h3>
          <div class="tag-list">
            <el-tag v-for="filter in filters" :key="filter" type="success" effect="plain">
              {{ filter }}
            </el-tag>
          </div>
        </div>

        <div v-if="actions && actions.length" class="content-panel">
          <h3>操作入口</h3>
          <div class="tag-list">
            <el-button v-for="action in actions" :key="action" text type="primary">
              {{ action }}
            </el-button>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.section-tags,
.tag-list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.ops-metric-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 12px;
}

.ops-metric-card {
  min-height: 88px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 8px;
  border: 1px solid var(--el-border-color-light);
  border-radius: 8px;
  background: var(--el-bg-color-page);
}

.ops-metric-card span {
  color: var(--el-text-color-secondary);
  font-size: 12px;
}

.ops-metric-card strong {
  font-size: 15px;
  line-height: 1.4;
}

.ops-panels {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 12px;
}
</style>
