<script setup lang="ts">
import { ElMessage } from 'element-plus';
import { onMounted, reactive, ref } from 'vue';
import AdminStoreSelect from '@/components/common/AdminStoreSelect.vue';
import adminDeviceApi from '@/api/devices';
import { useAuthStore } from '@/stores/auth';
import type { AdminDeviceAlertWorkbenchItem } from '@/api/devices';
import { toChineseStatus } from '@/utils/statusText';

const authStore = useAuthStore();
const loading = ref(false);
const items = ref<AdminDeviceAlertWorkbenchItem[]>([]);
const summary = ref<Record<string, number>>({});

const filters = reactive({
  device_id: '',
  store_id: '',
  room_id: '',
  status: '',
  alert_code: '',
  alert_level: '',
});

async function loadWorkbench() {
  loading.value = true;
  try {
    const response = await adminDeviceApi.alertWorkbench({
      device_id: filters.device_id || undefined,
      store_id: filters.store_id || undefined,
      room_id: filters.room_id || undefined,
      status: filters.status || undefined,
      alert_code: filters.alert_code || undefined,
      alert_level: filters.alert_level || undefined,
      limit: 100,
    });
    items.value = response.items;
    summary.value = response.summary || {};
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '告警工作台加载失败');
  } finally {
    loading.value = false;
  }
}

async function claim(row: AdminDeviceAlertWorkbenchItem) {
  try {
    await adminDeviceApi.claimAlert(row.id ?? 0, {
      operator_id: authStore.user?.id ?? undefined,
      operator_name: authStore.user?.displayName ?? authStore.user?.username ?? 'system',
    });
    ElMessage.success('告警已认领');
    await loadWorkbench();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '告警认领失败');
  }
}

async function ignore(row: AdminDeviceAlertWorkbenchItem) {
  try {
    await adminDeviceApi.ignoreAlert(row.id ?? 0, {
      reason: 'manually ignored',
    });
    ElMessage.success('告警已忽略');
    await loadWorkbench();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '告警忽略失败');
  }
}

async function close(row: AdminDeviceAlertWorkbenchItem) {
  try {
    await adminDeviceApi.closeAlert(row.id ?? 0, {
      note: 'manually closed',
    });
    ElMessage.success('告警已关闭');
    await loadWorkbench();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '告警关闭失败');
  }
}

function handleReset() {
  filters.device_id = '';
  filters.store_id = '';
  filters.room_id = '';
  filters.status = '';
  filters.alert_code = '';
  filters.alert_level = '';
  void loadWorkbench();
}

onMounted(() => {
  void loadWorkbench();
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>设备告警工作台</h2>
          <p>统一认领、忽略、关闭告警，并保留门店/房间/设备维度的处置轨迹。</p>
        </div>
      </div>

      <div class="summary-grid">
        <article class="summary-card">
          <span>待处理</span>
          <strong>{{ summary.pending ?? 0 }}</strong>
        </article>
        <article class="summary-card">
          <span>处理中</span>
          <strong>{{ summary.processing ?? 0 }}</strong>
        </article>
        <article class="summary-card">
          <span>已恢复</span>
          <strong>{{ summary.recovered ?? 0 }}</strong>
        </article>
        <article class="summary-card">
          <span>已忽略</span>
          <strong>{{ summary.ignored ?? 0 }}</strong>
        </article>
      </div>

      <div class="content-panel">
        <el-form inline class="filter-form">
          <el-form-item label="?? ID"><el-input v-model="filters.device_id" clearable /></el-form-item>
          <el-form-item label="门店">
  <AdminStoreSelect v-model="filters.store_id" placeholder="全部门店" />
</el-form-item>
          <el-form-item label="房间 ID"><el-input v-model="filters.room_id" clearable /></el-form-item>
          <el-form-item label="状态"><el-input v-model="filters.status" clearable /></el-form-item>
          <el-form-item label="告警码"><el-input v-model="filters.alert_code" clearable /></el-form-item>
          <el-form-item label="级别"><el-input v-model="filters.alert_level" clearable /></el-form-item>
          <el-form-item>
            <el-button type="primary" @click="loadWorkbench">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="content-panel">
        <el-table :data="items" border stripe v-loading="loading">
          <el-table-column prop="id" label="工作项 ID" min-width="100" />
          <el-table-column prop="device_id" label="设备 ID" min-width="90" />
          <el-table-column prop="store_id" label="门店 ID" min-width="90" />
          <el-table-column prop="room_id" label="房间 ID" min-width="90" />
          <el-table-column prop="alert_code" label="告警码" min-width="140" />
          <el-table-column label="级别" min-width="100">
            <template #default="{ row }">{{ toChineseStatus(row.alert_level, row.alert_level || '-') }}</template>
          </el-table-column>
          <el-table-column label="状态" min-width="100">
            <template #default="{ row }">{{ toChineseStatus(row.status, row.status || '-') }}</template>
          </el-table-column>
          <el-table-column prop="summary" label="摘要" min-width="240" show-overflow-tooltip />
          <el-table-column label="操作" min-width="220">
            <template #default="{ row }">
              <div class="table-actions">
                <el-button text type="primary" @click="claim(row)">认领</el-button>
                <el-button text type="warning" @click="ignore(row)">忽略</el-button>
                <el-button text type="success" @click="close(row)">关闭</el-button>
              </div>
            </template>
          </el-table-column>
        </el-table>
      </div>
    </section>
  </div>
</template>

<style scoped>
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

.filter-form,
.table-actions {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}
</style>
