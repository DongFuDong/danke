<script setup lang="ts">
import { ArrowRightBold } from '@element-plus/icons-vue';

interface RankingItem {
  store_id?: number | null;
  store_name?: string;
  franchisee_id?: number | null;
  franchisee_name?: string | null;
  revenue_amount?: string;
  order_count?: number | null;
  refund_count?: number | null;
  context_text?: string | null;
}

const props = withDefaults(
  defineProps<{
    title: string;
    subtitle?: string;
    entityLabel: string;
    items: RankingItem[];
    loading?: boolean;
  }>(),
  {
    subtitle: '',
    loading: false,
  },
);

const emit = defineEmits<{
  open: [item: RankingItem];
}>();

function displayName(item: RankingItem): string {
  return item.store_name || item.franchisee_name || props.entityLabel;
}

function formatRevenue(value?: string): string {
  return value && value !== '' ? `￥${value}` : '￥0.00';
}

function formatCount(value?: number | null): string {
  return value === null || value === undefined ? '--' : String(value);
}
</script>

<template>
  <div class="content-panel ranking-card">
    <div class="ranking-card__head">
      <div>
        <h3>{{ title }}</h3>
        <p v-if="subtitle">{{ subtitle }}</p>
      </div>
    </div>

    <el-table
      :data="items"
      :loading="loading"
      size="small"
      empty-text="暂无排行数据"
    >
      <el-table-column :label="entityLabel" min-width="220">
        <template #default="{ row }">
          <div class="ranking-entity">
            <strong>{{ displayName(row) }}</strong>
            <span v-if="row.context_text">{{ row.context_text }}</span>
          </div>
        </template>
      </el-table-column>

      <el-table-column label="营收" min-width="120">
        <template #default="{ row }">
          {{ formatRevenue(row.revenue_amount) }}
        </template>
      </el-table-column>

      <el-table-column label="订单数" width="90">
        <template #default="{ row }">
          {{ formatCount(row.order_count) }}
        </template>
      </el-table-column>

      <el-table-column label="退款数" width="90">
        <template #default="{ row }">
          {{ formatCount(row.refund_count) }}
        </template>
      </el-table-column>

      <el-table-column label="操作" width="90">
        <template #default="{ row }">
          <el-button text type="primary" @click="emit('open', row)">
            <el-icon><ArrowRightBold /></el-icon>
            查看
          </el-button>
        </template>
      </el-table-column>
    </el-table>
  </div>
</template>

<style scoped>
.ranking-card {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.ranking-card__head h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 700;
}

.ranking-card__head p {
  margin: 6px 0 0;
  color: #64748b;
  font-size: 13px;
}

.ranking-entity {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.ranking-entity strong {
  color: #0f172a;
  font-size: 13px;
}

.ranking-entity span {
  color: #64748b;
  font-size: 12px;
}
</style>
