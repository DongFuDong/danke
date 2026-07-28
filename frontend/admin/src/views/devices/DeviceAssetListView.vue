<script setup lang="ts">
import { RefreshRight, Search } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import AdminStoreSelect from '@/components/common/AdminStoreSelect.vue';
import adminDeviceApi from '@/api/devices';
import { useAuthStore } from '@/stores/auth';
import type { AdminDeviceDetailResponse, AdminDeviceListItem } from '@/api/devices';
import { toChineseStatus } from '@/utils/statusText';

const route = useRoute();
const authStore = useAuthStore();
const loading = ref(false);
const items = ref<AdminDeviceListItem[]>([]);
const total = ref(0);
const detailVisible = ref(false);
const detailLoading = ref(false);
const actionLoading = ref<string | null>(null);
const activeDetail = ref<AdminDeviceDetailResponse | null>(null);

const filters = reactive({
  store_id: '',
  online_status: '',
  device_type_code: '',
  status: '',
});

const scopedStoreId = computed(() => {
  const raw = route.query.store_id;
  const value = Array.isArray(raw) ? raw[0] : raw;
  return value ? String(value) : '';
});

async function loadList() {
  loading.value = true;

  try {
    const response = await adminDeviceApi.list({
      store_id: filters.store_id || undefined,
      online_status: filters.online_status || undefined,
      device_type_code: filters.device_type_code || undefined,
      status: filters.status || undefined,
    });

    items.value = response.items;
    total.value = response.total;
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '设备列表加载失败。');
  } finally {
    loading.value = false;
  }
}

function handleReset() {
  filters.store_id = scopedStoreId.value;
  filters.online_status = '';
  filters.device_type_code = '';
  filters.status = '';
  void loadList();
}

function statusTagType(value?: string | null): 'success' | 'warning' | 'info' | 'danger' {
  if (value === 'online' || value === 'active') {
    return 'success';
  }
  if (value === 'offline' || value === 'disabled') {
    return 'danger';
  }
  if (value === 'warning') {
    return 'warning';
  }
  return 'info';
}

async function openDetail(row: AdminDeviceListItem) {
  detailVisible.value = true;
  detailLoading.value = true;

  try {
    activeDetail.value = await adminDeviceApi.detail(row.id);
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '设备详情加载失败');
  } finally {
    detailLoading.value = false;
  }
}

async function refreshState(row: AdminDeviceListItem) {
  actionLoading.value = `refresh:${row.id}`;
  try {
    await adminDeviceApi.refreshState(row.id, {
      device_id: row.id,
      store_id: row.store_id,
      room_id: row.current_room_id,
      operator_type: 'admin',
      operator_id: authStore.user?.id ?? undefined,
      operator_name: authStore.user?.displayName ?? authStore.user?.username ?? 'system',
    });
    ElMessage.success(`已提交设备 ${row.device_no} 状态刷新`);
    await loadList();
    if (activeDetail.value?.device.id === row.id) {
      activeDetail.value = await adminDeviceApi.detail(row.id);
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '设备状态刷新失败');
  } finally {
    actionLoading.value = null;
  }
}

watch(
  scopedStoreId,
  (value) => {
    filters.store_id = value;
    void loadList();
  },
  { immediate: true },
);

onMounted(() => {
  filters.store_id = scopedStoreId.value;
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>设备列表</h2>
          <p>承接门店 360 页面跳转的门店设备资产列表。</p>
        </div>
        <div class="section-actions">
          <el-button :icon="RefreshRight" @click="loadList">刷新</el-button>
        </div>
      </div>

      <div class="content-panel">
        <el-form :inline="true" class="toolbar">
          <el-form-item label="门店">
  <AdminStoreSelect v-model="filters.store_id" placeholder="全部门店" />
</el-form-item>
          <el-form-item label="在线状态">
            <el-select v-model="filters.online_status" clearable placeholder="全部" style="width: 160px">
              <el-option label="在线" value="online" />
              <el-option label="离线" value="offline" />
              <el-option label="未知" value="unknown" />
            </el-select>
          </el-form-item>
          <el-form-item label="设备类型">
            <el-input v-model="filters.device_type_code" placeholder="例如：door_lock" clearable />
          </el-form-item>
          <el-form-item label="设备状态">
            <el-select v-model="filters.status" clearable placeholder="全部" style="width: 160px">
              <el-option label="启用" value="active" />
              <el-option label="停用" value="disabled" />
              <el-option label="告警" value="warning" />
            </el-select>
          </el-form-item>
          <el-form-item>
            <el-button type="primary" :icon="Search" @click="loadList">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="content-panel">
        <div class="summary-line">匹配设备数：{{ total }}</div>
        <el-table v-loading="loading" :data="items" border stripe>
          <el-table-column prop="name" label="设备名称" min-width="180" />
          <el-table-column prop="device_no" label="设备编号" min-width="160" />
          <el-table-column label="所属门店" min-width="180">
            <template #default="{ row }">
              {{ row.store_name || (row.store_id ? `门店 #${row.store_id}` : '-') }}
            </template>
          </el-table-column>
          <el-table-column prop="online_status" label="在线状态" min-width="120">
            <template #default="{ row }">
              <el-tag :type="statusTagType(row.online_status)">{{ toChineseStatus(row.online_status, '-') }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="status" label="设备状态" min-width="120">
            <template #default="{ row }">
              <el-tag :type="statusTagType(row.status)">{{ toChineseStatus(row.status, '-') }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="房间名称" min-width="140">
            <template #default="{ row }">
              {{ row.current_room_name || (row.current_room_id ? `房间 #${row.current_room_id}` : '-') }}
            </template>
          </el-table-column>
          <el-table-column label="协议 / 网关" min-width="180">
            <template #default="{ row }">
              <div class="cell-stack">
                <strong>{{ row.protocol?.protocol_type || '-' }}</strong>
                <span>{{ row.protocol?.protocol_profile_code || row.protocol?.gateway_type_code || '-' }}</span>
              </div>
            </template>
          </el-table-column>
          <el-table-column label="操作" min-width="180">
            <template #default="{ row }">
              <div class="table-actions">
                <el-button text type="primary" @click="openDetail(row)">详情</el-button>
                <el-button
                  text
                  type="warning"
                  :loading="actionLoading === `refresh:${row.id}`"
                  @click="refreshState(row)"
                >
                  刷新状态
                </el-button>
              </div>
            </template>
          </el-table-column>
        </el-table>
      </div>
    </section>

    <el-drawer v-model="detailVisible" title="设备详情" size="760px">
      <div v-loading="detailLoading" class="drawer-body">
        <template v-if="activeDetail">
          <section class="content-panel compact-panel">
            <div class="detail-header">
              <div>
                <h3>{{ activeDetail.device.name }}</h3>
                <p>{{ activeDetail.device.device_no }} / {{ activeDetail.device.store_name || (activeDetail.device.store_id ? `门店 #${activeDetail.device.store_id}` : '-') }}</p>
              </div>
              <div class="tag-list">
                <el-tag :type="statusTagType(activeDetail.device.online_status)">{{ toChineseStatus(activeDetail.device.online_status, '-') }}</el-tag>
                <el-tag :type="statusTagType(activeDetail.device.status)">{{ toChineseStatus(activeDetail.device.status, '-') }}</el-tag>
              </div>
            </div>

            <div class="detail-grid">
              <div><span>所属门店</span><strong>{{ activeDetail.device.store_name || (activeDetail.device.store_id ? `门店 #${activeDetail.device.store_id}` : '-') }}</strong></div>
              <div><span>房间名称</span><strong>{{ activeDetail.device.current_room_name || (activeDetail.device.current_room_id ? `房间 #${activeDetail.device.current_room_id}` : '-') }}</strong></div>
              <div><span>协议</span><strong>{{ activeDetail.device.protocol?.protocol_type || '-' }}</strong></div>
              <div><span>协议画像</span><strong>{{ activeDetail.device.protocol?.protocol_profile_code || '-' }}</strong></div>
              <div><span>序列号</span><strong>{{ activeDetail.device.serial_no || '-' }}</strong></div>
              <div><span>外部设备 ID</span><strong>{{ activeDetail.device.external_device_id || '-' }}</strong></div>
            </div>
          </section>

          <section class="content-panel compact-panel">
            <div class="panel-heading">
              <div>
                <h3>最近日志</h3>
                <p>统一设备日志、状态日志和运维动作汇总。</p>
              </div>
            </div>
            <el-table :data="activeDetail.recent_logs" size="small" border>
              <el-table-column prop="occurred_at" label="时间" min-width="160" />
              <el-table-column prop="log_type" label="类型" min-width="140" />
              <el-table-column prop="status_code" label="状态" min-width="120" />
              <el-table-column prop="message" label="说明" min-width="240" show-overflow-tooltip />
            </el-table>
          </section>

          <section class="content-panel compact-panel">
            <div class="panel-heading">
              <div>
                <h3>绑定与快照</h3>
                <p>当前房间绑定、历史绑定和最近状态快照。</p>
              </div>
            </div>
            <div class="snapshot-shell">
              <pre>{{ JSON.stringify(activeDetail.device.snapshot || {}, null, 2) }}</pre>
            </div>
            <el-table :data="activeDetail.device.bindings || []" size="small" border>
              <el-table-column prop="binding_type" label="绑定类型" min-width="100" />
              <el-table-column label="门店" min-width="140">
                <template #default="{ row }">
                  {{ row.store_name || (row.store_id ? `门店 #${row.store_id}` : '-') }}
                </template>
              </el-table-column>
              <el-table-column label="房间" min-width="140">
                <template #default="{ row }">
                  {{ row.room_name || (row.room_id ? `房间 #${row.room_id}` : '-') }}
                </template>
              </el-table-column>
              <el-table-column prop="active_flag" label="是否生效" min-width="100">
                <template #default="{ row }">
                  <el-tag :type="row.active_flag ? 'success' : 'info'">{{ row.active_flag ? '生效中' : '已解绑' }}</el-tag>
                </template>
              </el-table-column>
              <el-table-column prop="bound_at" label="绑定时间" min-width="160" />
              <el-table-column prop="unbound_at" label="解绑时间" min-width="160" />
            </el-table>
          </section>
        </template>
        <div v-else class="empty-copy">暂无设备详情</div>
      </div>
    </el-drawer>
  </div>
</template>

<style scoped>
.toolbar {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.summary-line {
  font-size: 14px;
  color: #475569;
}

.table-actions,
.tag-list {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.cell-stack,
.drawer-body {
  display: flex;
  flex-direction: column;
}

.cell-stack strong {
  font-size: 13px;
}

.cell-stack span,
.detail-header p,
.empty-copy {
  color: #64748b;
  font-size: 12px;
}

.drawer-body {
  gap: 16px;
}

.compact-panel {
  min-height: auto;
}

.detail-header,
.detail-grid {
  display: grid;
  gap: 12px 16px;
}

.detail-header {
  grid-template-columns: minmax(0, 1fr) auto;
  align-items: start;
}

.detail-grid {
  grid-template-columns: repeat(3, minmax(0, 1fr));
  margin-top: 16px;
}

.detail-grid span {
  display: block;
  color: #64748b;
  font-size: 12px;
}

.detail-grid strong {
  display: block;
  margin-top: 6px;
}

.snapshot-shell pre {
  margin: 0 0 12px;
  padding: 12px;
  border-radius: 8px;
  background: #f8fafc;
  white-space: pre-wrap;
  word-break: break-word;
  font-size: 12px;
}

@media (max-width: 960px) {
  .detail-header,
  .detail-grid {
    grid-template-columns: 1fr;
  }
}
</style>
