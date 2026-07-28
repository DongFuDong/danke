<script setup lang="ts">
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import AdminStoreSelect from '@/components/common/AdminStoreSelect.vue';
import adminDeviceApi from '@/api/devices';

const loading = ref(false);
const dashboard = ref<{ summary?: Record<string, number> } | null>(null);
const reports = ref<{ hourly: Record<string, unknown>[]; daily: Record<string, unknown>[] }>({ hourly: [], daily: [] });

const filters = reactive({
  franchisee_id: '',
  store_id: '',
});

const cards = computed(() => {
  const summary = dashboard.value?.summary || {};
  return [
    { label: '设备总数', value: summary.total_devices ?? 0 },
    { label: '在线设备', value: summary.online_devices ?? 0 },
    { label: '离线设备', value: summary.offline_devices ?? 0 },
    { label: '未闭环告警', value: summary.open_alerts ?? 0 },
  ];
});

async function loadDashboard() {
  loading.value = true;
  try {
    const [dashboardResponse, reportsResponse] = await Promise.all([
      adminDeviceApi.healthDashboard({
        franchisee_id: filters.franchisee_id || undefined,
        store_id: filters.store_id || undefined,
      }),
      adminDeviceApi.healthReports({
        franchisee_id: filters.franchisee_id || undefined,
        store_id: filters.store_id || undefined,
      }),
    ]);
    dashboard.value = dashboardResponse as { summary?: Record<string, number> };
    reports.value = {
      hourly: reportsResponse.hourly,
      daily: reportsResponse.daily,
    };
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '设备健康看板加载失败');
  } finally {
    loading.value = false;
  }
}

function handleReset() {
  filters.franchisee_id = '';
  filters.store_id = '';
  void loadDashboard();
}

onMounted(() => {
  void loadDashboard();
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>设备健康看板</h2>
          <p>按加盟商和门店查看在线率、离线设备、未闭环告警和健康趋势。</p>
        </div>
      </div>

      <div class="content-panel">
        <el-form inline class="filter-form">
          <el-form-item label="??? ID"><el-input v-model="filters.franchisee_id" clearable /></el-form-item>
          <el-form-item label="门店">
  <AdminStoreSelect v-model="filters.store_id" placeholder="全部门店" />
</el-form-item>
          <el-form-item>
            <el-button type="primary" @click="loadDashboard">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="summary-grid">
        <article v-for="card in cards" :key="card.label" class="summary-card">
          <span>{{ card.label }}</span>
          <strong>{{ card.value }}</strong>
        </article>
      </div>

      <div class="content-panel">
        <h3>小时统计</h3>
        <el-table :data="reports.hourly" border stripe v-loading="loading">
          <el-table-column prop="stat_hour" label="统计小时" min-width="160" />
          <el-table-column prop="total_devices" label="设备总数" min-width="100" />
          <el-table-column prop="online_devices" label="在线设备" min-width="100" />
          <el-table-column prop="offline_devices" label="离线设备" min-width="100" />
          <el-table-column prop="open_alerts" label="告警数" min-width="100" />
          <el-table-column prop="online_rate" label="在线率" min-width="100" />
        </el-table>
      </div>

      <div class="content-panel">
        <h3>日统计</h3>
        <el-table :data="reports.daily" border stripe v-loading="loading">
          <el-table-column prop="stat_date" label="统计日期" min-width="140" />
          <el-table-column prop="total_devices" label="设备总数" min-width="100" />
          <el-table-column prop="online_devices" label="在线设备" min-width="100" />
          <el-table-column prop="offline_devices" label="离线设备" min-width="100" />
          <el-table-column prop="open_alerts" label="告警数" min-width="100" />
          <el-table-column prop="online_rate" label="在线率" min-width="100" />
        </el-table>
      </div>
    </section>
  </div>
</template>

<style scoped>
.filter-form {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}

.summary-card {
  padding: 16px;
  border: 1px solid #dbe3f0;
  border-radius: 8px;
  background: #f8fafc;
}

.summary-card span {
  color: #64748b;
  font-size: 12px;
}

.summary-card strong {
  display: block;
  margin-top: 8px;
  font-size: 24px;
}
</style>
