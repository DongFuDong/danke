<script setup lang="ts">
import { computed } from 'vue';
import { useRoute } from 'vue-router';

interface SkeletonCard {
  title: string;
  value: string;
}

const props = defineProps<{
  title: string;
  description: string;
  endpoint: string;
  permissions: string[];
  cards: SkeletonCard[];
  filters?: string[];
  sections?: string[];
}>();

const route = useRoute();

const orderNo = computed(() => {
  const value = route.params.orderNo;
  return typeof value === 'string' && value !== '' ? value : null;
});

const pageCards = computed(() => {
  const cards = [...props.cards];

  if (orderNo.value) {
    cards.unshift({
      title: '订单号',
      value: orderNo.value,
    });
  }

  return cards;
});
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

      <div class="skeleton-grid">
        <article
          v-for="card in pageCards"
          :key="`${card.title}-${card.value}`"
          class="skeleton-card"
        >
          <span>{{ card.title }}</span>
          <strong>{{ card.value }}</strong>
        </article>
      </div>

      <div class="content-panel">
        <div class="panel-row">
          <div>
            <h3>权限说明</h3>
            <p>列表页与详情页的展示权限、操作权限保持独立隔离。</p>
          </div>
          <div class="tag-list">
            <el-tag
              v-for="permission in permissions"
              :key="permission"
              effect="plain"
            >
              {{ permission }}
            </el-tag>
          </div>
        </div>

        <div
          v-if="filters && filters.length"
          class="panel-row"
        >
          <div>
            <h3>筛选条件</h3>
            <p>商户端与平台端的订单查询共用同一套筛选口径。</p>
          </div>
          <div class="tag-list">
            <el-tag
              v-for="filter in filters"
              :key="filter"
              type="success"
              effect="plain"
            >
              {{ filter }}
            </el-tag>
          </div>
        </div>

        <div
          v-if="sections && sections.length"
          class="panel-row"
        >
          <div>
            <h3>详情分区</h3>
            <p>详情接口已经预留这些数据分区，便于后续页面继续补齐。</p>
          </div>
          <div class="tag-list">
            <el-tag
              v-for="section in sections"
              :key="section"
              type="primary"
              effect="plain"
            >
              {{ section }}
            </el-tag>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.page-shell {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.page-section {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.section-heading {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 16px;
}

.section-heading h2,
.content-panel h3 {
  margin: 0;
}

.section-heading p,
.content-panel p {
  margin: 6px 0 0;
  color: var(--el-text-color-secondary);
}

.section-tags,
.tag-list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.skeleton-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 12px;
}

.skeleton-card,
.content-panel {
  border: 1px solid var(--el-border-color-light);
  border-radius: 8px;
  background: var(--el-bg-color);
}

.skeleton-card {
  min-height: 88px;
  padding: 16px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 8px;
}

.skeleton-card span {
  color: var(--el-text-color-secondary);
  font-size: 12px;
}

.skeleton-card strong {
  font-size: 15px;
  line-height: 1.4;
}

.content-panel {
  padding: 20px;
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.panel-row {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

@media (max-width: 768px) {
  .section-heading {
    flex-direction: column;
  }
}
</style>
