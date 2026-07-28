<script setup lang="ts">
import { ElMessage } from 'element-plus';
import { onMounted, reactive, ref } from 'vue';
import AdminStoreSelect from '@/components/common/AdminStoreSelect.vue';
import adminDeviceApi from '@/api/devices';
import type { AdminDeviceLogItem } from '@/api/devices';

const loading = ref(false);
const items = ref<AdminDeviceLogItem[]>([]);
const summary = ref<Record<string, unknown>>({});

const filters = reactive({
  device_id: '',
  store_id: '',
  room_id: '',
  order_no: '',
  log_type: '',
  source_type: '',
  status_code: '',
});

async function loadLogs() {
  loading.value = true;
  try {
    const response = await adminDeviceApi.logs({
      ...filters,
      device_id: filters.device_id || undefined,
      store_id: filters.store_id || undefined,
      room_id: filters.room_id || undefined,
      order_no: filters.order_no || undefined,
      log_type: filters.log_type || undefined,
      source_type: filters.source_type || undefined,
      status_code: filters.status_code || undefined,
      limit: 100,
    });
    items.value = response.items;
    summary.value = response.summary || {};
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '设备日志加载失败');
  } finally {
    loading.value = false;
  }
}

function handleReset() {
  filters.device_id = '';
  filters.store_id = '';
  filters.room_id = '';
  filters.order_no = '';
  filters.log_type = '';
  filters.source_type = '';
  filters.status_code = '';
  void loadLogs();
}

onMounted(() => {
  void loadLogs();
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>设备日志中心</h2>
          <p>统一查看设备指令、回执、状态投影、告警投影、证据挂载和出入记录。</p>
        </div>
      </div>

      <div class="content-panel">
        <el-form inline class="filter-form">
          <el-form-item label="?? ID"><el-input v-model="filters.device_id" clearable /></el-form-item>
          <el-form-item label="门店">
  <AdminStoreSelect v-model="filters.store_id" placeholder="全部门店" />
</el-form-item>
          <el-form-item label="房间 ID"><el-input v-model="filters.room_id" clearable /></el-form-item>
          <el-form-item label="订单号"><el-input v-model="filters.order_no" clearable /></el-form-item>
          <el-form-item label="日志类型"><el-input v-model="filters.log_type" clearable /></el-form-item>
          <el-form-item label="来源类型"><el-input v-model="filters.source_type" clearable /></el-form-item>
          <el-form-item label="状态码"><el-input v-model="filters.status_code" clearable /></el-form-item>
          <el-form-item>
            <el-button type="primary" @click="loadLogs">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="summary-grid">
        <article class="summary-card">
          <span>日志总数</span>
          <strong>{{ summary.total || items.length }}</strong>
        </article>
        <article class="summary-card">
          <span>设备范围</span>
          <strong>{{ summary.device_id || '全部' }}</strong>
        </article>
        <article class="summary-card">
          <span>门店范围</span>
          <strong>{{ summary.store_id || '全部' }}</strong>
        </article>
        <article class="summary-card">
          <span>日志类型</span>
          <strong>{{ summary.log_type || '全部' }}</strong>
        </article>
      </div>

      <div class="content-panel">
        <el-table :data="items" border stripe v-loading="loading">
          <el-table-column prop="occurred_at" label="时间" min-width="170" />
          <el-table-column prop="device_id" label="设备 ID" min-width="90" />
          <el-table-column prop="log_type" label="日志类型" min-width="160" />
          <el-table-column prop="source_type" label="来源" min-width="140" />
          <el-table-column prop="status_code" label="状态码" min-width="120" />
          <el-table-column prop="order_no" label="订单号" min-width="160" />
          <el-table-column prop="message" label="说明" min-width="280" show-overflow-tooltip />
          <el-table-column prop="projection_key" label="投影键" min-width="220" show-overflow-tooltip />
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
  display: block;
  color: #64748b;
  font-size: 12px;
}

.summary-card strong {
  display: block;
  margin-top: 8px;
  font-size: 24px;
}

@media (max-width: 1200px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
