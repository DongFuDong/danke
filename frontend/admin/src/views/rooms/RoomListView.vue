<script setup lang="ts">
import {
  CirclePlus,
  EditPen,
  Link,
  RefreshRight,
  Search,
  View,
} from '@element-plus/icons-vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import AdminStoreSelect from '@/components/common/AdminStoreSelect.vue';
import adminDeviceApi from '@/api/devices';
import type { AdminDeviceListItem } from '@/api/devices';
import adminRoomApi from '@/api/rooms';
import type {
  AdminRoomBindingCheckResponse,
  AdminRoomDetail,
  AdminRoomImageItem,
  AdminRoomInspectionItem,
  AdminRoomListItem,
  AdminRoomTagItem,
  AdminRoomTypeItem,
  AdminRoomUpsertPayload,
} from '@/api/rooms';

type RoomFormState = AdminRoomUpsertPayload & {
  display_meta: {
    space_type: string;
    floor: string;
    area_label: string;
    public_area_code: string;
    is_public_area: boolean;
  };
  decision_meta: {
    reservation_notice: string;
  };
  tag_ids: number[];
};

const route = useRoute();
const loading = ref(false);
const detailLoading = ref(false);
const saving = ref(false);
const imageSaving = ref(false);
const bindingLoading = ref(false);
const inspectionLoading = ref(false);
const drawerVisible = ref(false);
const formVisible = ref(false);
const items = ref<AdminRoomListItem[]>([]);
const total = ref(0);
const detail = ref<AdminRoomDetail | null>(null);
const roomTypes = ref<AdminRoomTypeItem[]>([]);
const tags = ref<AdminRoomTagItem[]>([]);
const devices = ref<AdminDeviceListItem[]>([]);
const imageDraft = ref<AdminRoomImageItem[]>([]);
const inspectionItems = ref<AdminRoomInspectionItem[]>([]);
const bindingCheck = ref<AdminRoomBindingCheckResponse | null>(null);
const selectedDeviceId = ref<number | null>(null);
const activeTab = ref('overview');

const filters = reactive({
  store_id: '',
  current_state: '',
  enabled_flag: '',
});

const form = reactive<RoomFormState>({
  store_id: 0,
  room_type_id: 0,
  name: '',
  code: '',
  capacity: 1,
  status: 'active',
  sort: 0,
  enabled_flag: true,
  legacy_carport_id: null,
  display_meta: {
    space_type: 'room',
    floor: '',
    area_label: '',
    public_area_code: '',
    is_public_area: false,
  },
  decision_meta: {
    reservation_notice: '',
  },
  tag_ids: [],
});

const scopedStoreId = computed(() => {
  const raw = route.query.store_id;
  const value = Array.isArray(raw) ? raw[0] : raw;
  return value ? String(value) : '';
});

const summaryCards = computed(() => [
  { label: '房间总数', value: total.value, hint: '当前筛选结果' },
  { label: '使用中', value: items.value.filter((item) => item.current_state?.status === 'IN_USE').length, hint: '来自房态投影' },
  { label: '待清洁', value: items.value.filter((item) => item.current_state?.status === 'WAIT_CLEAN').length, hint: '需保洁处理' },
  { label: '异常项', value: inspectionItems.value.length, hint: '设备绑定巡检' },
]);

const stateLabelMap: Record<string, string> = {
  IDLE: '空闲',
  RESERVED: '已预约',
  IN_USE: '使用中',
  WAIT_CLEAN: '待清洁',
  CLEANING: '清洁中',
  MAINTENANCE: '维护中',
  LOCKED: '已锁定',
};

function stateLabel(value?: string | null): string {
  return value ? stateLabelMap[value] || value : '-';
}

function stateType(value?: string | null): 'success' | 'warning' | 'info' | 'danger' {
  if (value === 'IDLE') return 'success';
  if (value === 'IN_USE' || value === 'RESERVED') return 'warning';
  if (value === 'WAIT_CLEAN' || value === 'CLEANING') return 'info';
  if (value === 'MAINTENANCE' || value === 'LOCKED' || value === 'offline') return 'danger';
  return 'info';
}

function deviceStatusType(value?: string | null): 'success' | 'warning' | 'info' | 'danger' {
  if (value === 'online') return 'success';
  if (value === 'offline') return 'danger';
  return 'info';
}

function roomTypeName(roomTypeId?: number): string {
  return roomTypes.value.find((item) => item.id === roomTypeId)?.name || '-';
}

async function loadRoomTypes(): Promise<void> {
  const response = await adminRoomApi.roomTypes({ store_id: filters.store_id || undefined });
  roomTypes.value = response.items;
}

async function loadTags(): Promise<void> {
  const response = await adminRoomApi.tags();
  tags.value = response.items;
}

async function loadList(): Promise<void> {
  loading.value = true;
  try {
    await loadRoomTypes();
    const response = await adminRoomApi.list({
      store_id: filters.store_id || undefined,
      current_state: filters.current_state || undefined,
      enabled_flag: filters.enabled_flag === '' ? undefined : filters.enabled_flag === '1',
    });
    items.value = response.items;
    total.value = response.total;
    await loadInspection();
  } catch (error) {
    console.error(error);
    ElMessage.error('房间列表加载失败。');
  } finally {
    loading.value = false;
  }
}

async function loadInspection(): Promise<void> {
  inspectionLoading.value = true;
  try {
    const response = await adminRoomApi.inspection({ store_id: filters.store_id || undefined });
    inspectionItems.value = response.items;
  } catch (error) {
    console.error(error);
    inspectionItems.value = [];
  } finally {
    inspectionLoading.value = false;
  }
}

async function loadDetail(roomId: number): Promise<void> {
  drawerVisible.value = true;
  detailLoading.value = true;
  activeTab.value = 'overview';
  bindingCheck.value = null;
  try {
    const response = await adminRoomApi.detail(roomId);
    detail.value = response;
    imageDraft.value = response.images.map((item) => ({ ...item }));
    selectedDeviceId.value = null;
    await loadDevices(response.store_id);
  } catch (error) {
    console.error(error);
    ElMessage.error('房间详情加载失败。');
  } finally {
    detailLoading.value = false;
  }
}

async function loadDevices(storeId: number): Promise<void> {
  const response = await adminDeviceApi.list({ store_id: storeId });
  devices.value = response.items;
}

function resetForm(row?: AdminRoomDetail | AdminRoomListItem): void {
  Object.assign(form, {
    id: row?.id,
    store_id: row?.store_id ? Number(row.store_id) : Number(filters.store_id || 0),
    room_type_id: row?.room_type?.id || 0,
    name: row?.name || '',
    code: row?.code || '',
    capacity: row?.capacity || 1,
    status: row?.status || 'active',
    sort: row?.sort || 0,
    enabled_flag: row?.enabled_flag ?? true,
    legacy_carport_id: 'legacy_carport_id' in (row || {}) ? (row as AdminRoomDetail).legacy_carport_id ?? null : null,
    display_meta: {
      space_type: (row as AdminRoomDetail | undefined)?.display_meta?.space_type || 'room',
      floor: (row as AdminRoomDetail | undefined)?.display_meta?.floor || '',
      area_label: (row as AdminRoomDetail | undefined)?.display_meta?.area_label || '',
      public_area_code: (row as AdminRoomDetail | undefined)?.display_meta?.public_area_code || '',
      is_public_area: Boolean((row as AdminRoomDetail | undefined)?.display_meta?.is_public_area),
    },
    decision_meta: {
      reservation_notice: (row as AdminRoomDetail | undefined)?.decision_meta?.reservation_notice || '',
    },
    tag_ids: (row as AdminRoomDetail | undefined)?.tags?.map((item) => item.id) || [],
  });
}

async function openCreate(): Promise<void> {
  await loadRoomTypes();
  await loadTags();
  resetForm();
  formVisible.value = true;
}

async function openEdit(): Promise<void> {
  if (!detail.value) return;
  await loadRoomTypes();
  await loadTags();
  resetForm(detail.value);
  formVisible.value = true;
}

function validateForm(): boolean {
  if (!form.store_id) {
    ElMessage.warning('请填写门店 ID。');
    return false;
  }
  if (!form.room_type_id) {
    ElMessage.warning('请选择房型。');
    return false;
  }
  if (!form.name.trim() || !form.code.trim()) {
    ElMessage.warning('请填写房间名称和编码。');
    return false;
  }
  return true;
}

async function submitForm(): Promise<void> {
  if (!validateForm()) return;
  saving.value = true;
  try {
    const payload = { ...form };
    const response = payload.id
      ? await adminRoomApi.update(payload.id, payload)
      : await adminRoomApi.create(payload);
    ElMessage.success(payload.id ? '房间资料已保存。' : '房间已创建。');
    formVisible.value = false;
    await loadList();
    await loadDetail(response.id);
  } catch (error) {
    console.error(error);
    ElMessage.error('房间保存失败，请检查编码、房型和门店是否有效。');
  } finally {
    saving.value = false;
  }
}

function addImage(): void {
  imageDraft.value.push({
    image_type: imageDraft.value.length === 0 ? 'cover' : 'gallery',
    image_url: '',
    sort_order: imageDraft.value.length,
    is_primary: imageDraft.value.length === 0,
  });
}

function removeImage(index: number): void {
  imageDraft.value.splice(index, 1);
}

async function saveImages(): Promise<void> {
  if (!detail.value) return;
  imageSaving.value = true;
  try {
    imageDraft.value = await adminRoomApi.updateImages(detail.value.id, imageDraft.value);
    ElMessage.success('房间图片已保存。');
    await loadDetail(detail.value.id);
  } catch (error) {
    console.error(error);
    ElMessage.error('房间图片保存失败。');
  } finally {
    imageSaving.value = false;
  }
}

async function bindDevice(): Promise<void> {
  if (!detail.value || !selectedDeviceId.value) {
    ElMessage.warning('请选择要绑定的设备。');
    return;
  }
  bindingLoading.value = true;
  try {
    detail.value.device_binding_summary = await adminRoomApi.bindDevice(detail.value.id, {
      device_id: selectedDeviceId.value,
      metadata: { source: 'admin_room_center' },
    });
    ElMessage.success('设备已绑定到房间。');
    await loadDevices(detail.value.store_id);
    await loadInspection();
  } catch (error) {
    console.error(error);
    ElMessage.error('设备绑定失败，请确认设备与房间属于同一门店。');
  } finally {
    bindingLoading.value = false;
  }
}

async function unbindDevice(deviceId: number): Promise<void> {
  if (!detail.value) return;
  try {
    await ElMessageBox.confirm('确认解绑该设备？', '解绑设备', {
      type: 'warning',
      confirmButtonText: '解绑',
      cancelButtonText: '取消',
    });
    detail.value.device_binding_summary = await adminRoomApi.unbindDevice(detail.value.id, deviceId);
    ElMessage.success('设备已解绑。');
    await loadDevices(detail.value.store_id);
    await loadInspection();
  } catch (error) {
    if (error !== 'cancel') console.error(error);
  }
}

async function runBindingCheck(): Promise<void> {
  if (!detail.value) return;
  bindingLoading.value = true;
  try {
    bindingCheck.value = await adminRoomApi.bindingCheck(detail.value.id);
    ElMessage.success('绑定检查已完成。');
  } catch (error) {
    console.error(error);
    ElMessage.error('绑定检查失败。');
  } finally {
    bindingLoading.value = false;
  }
}

function handleReset(): void {
  filters.store_id = scopedStoreId.value;
  filters.current_state = '';
  filters.enabled_flag = '';
  void loadList();
}

watch(
  scopedStoreId,
  (value) => {
    filters.store_id = value;
    void loadList();
  },
  { immediate: true },
);

onMounted(async () => {
  filters.store_id = scopedStoreId.value;
  await loadTags();
});
</script>

<template>
  <div class="room-page">
    <section class="page-hero">
      <div>
        <h1>房间与设备绑定中心</h1>
        <p>统一维护房间资料、空间属性、房态摘要、未来预约标记和设备绑定关系。</p>
      </div>
      <div class="hero-actions">
        <el-button :icon="RefreshRight" @click="loadList">刷新</el-button>
        <el-button type="primary" :icon="CirclePlus" @click="openCreate">新增房间</el-button>
      </div>
    </section>

    <div class="summary-grid">
      <article v-for="card in summaryCards" :key="card.label" class="summary-card">
        <span>{{ card.label }}</span>
        <strong>{{ card.value }}</strong>
        <small>{{ card.hint }}</small>
      </article>
    </div>

    <el-card shadow="never" class="panel-card">
      <el-form :inline="true" class="toolbar">
        <el-form-item label="门店">
  <AdminStoreSelect v-model="filters.store_id" placeholder="全部门店" />
</el-form-item>
        <el-form-item label="当前房态">
          <el-select v-model="filters.current_state" clearable placeholder="全部" style="width: 160px">
            <el-option label="空闲" value="IDLE" />
            <el-option label="已预约" value="RESERVED" />
            <el-option label="使用中" value="IN_USE" />
            <el-option label="待清洁" value="WAIT_CLEAN" />
            <el-option label="维护中" value="MAINTENANCE" />
            <el-option label="已锁定" value="LOCKED" />
          </el-select>
        </el-form-item>
        <el-form-item label="启用状态">
          <el-select v-model="filters.enabled_flag" clearable placeholder="全部" style="width: 140px">
            <el-option label="已启用" value="1" />
            <el-option label="已停用" value="0" />
          </el-select>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" :loading="loading" @click="loadList">查询</el-button>
          <el-button @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>

      <el-table :data="items" border stripe v-loading="loading">
        <el-table-column prop="name" label="房间名称" min-width="180">
          <template #default="{ row }">
            <div class="room-name">
              <strong>{{ row.name }}</strong>
              <span>{{ row.code }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="门店 / 房型" min-width="180">
          <template #default="{ row }">
            <div class="room-name">
              <strong>门店 {{ row.store_id }}</strong>
              <span>{{ row.room_type?.name || '-' }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="房态" width="130">
          <template #default="{ row }">
            <el-tag :type="stateType(row.current_state?.status)">{{ stateLabel(row.current_state?.status) }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="未来预约" width="120">
          <template #default="{ row }">
            <el-tag v-if="row.current_state?.status === 'RESERVED'" type="warning">有预约</el-tag>
            <span v-else>-</span>
          </template>
        </el-table-column>
        <el-table-column label="容量" width="90" prop="capacity" />
        <el-table-column label="启用" width="100">
          <template #default="{ row }">
            <el-tag :type="row.enabled_flag ? 'success' : 'info'">{{ row.enabled_flag ? '已启用' : '已停用' }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="190">
          <template #default="{ row }">
            <el-button size="small" :icon="View" @click="loadDetail(row.id)">详情</el-button>
            <el-button size="small" :icon="EditPen" @click="loadDetail(row.id).then(openEdit)">编辑</el-button>
          </template>
        </el-table-column>
      </el-table>
    </el-card>

    <el-card shadow="never" class="panel-card">
      <template #header>
        <div class="section-heading">
          <span>房态异常巡检</span>
          <el-button size="small" :loading="inspectionLoading" @click="loadInspection">重新巡检</el-button>
        </div>
      </template>
      <el-table :data="inspectionItems" border>
        <el-table-column prop="room_name" label="房间" min-width="160" />
        <el-table-column label="房态" width="120"><template #default="{ row }">{{ stateLabel(row.current_state) }}</template></el-table-column>
        <el-table-column prop="device_count" label="设备数" width="100" />
        <el-table-column prop="offline_device_count" label="离线设备" width="110" />
        <el-table-column label="异常" min-width="220">
          <template #default="{ row }">
            <el-tag v-for="code in row.issue_codes" :key="code" type="warning" class="issue-tag">{{ code }}</el-tag>
          </template>
        </el-table-column>
      </el-table>
    </el-card>

    <el-drawer v-model="drawerVisible" size="72%" title="房间详情">
      <el-skeleton v-if="detailLoading" :rows="8" animated />
      <template v-else-if="detail">
        <section class="detail-head">
          <div>
            <h2>{{ detail.name }}</h2>
            <p>{{ detail.code }} · {{ roomTypeName(detail.room_type?.id) }}</p>
          </div>
          <div class="tag-row">
            <el-tag :type="stateType(detail.current_state?.status)">{{ stateLabel(detail.current_state?.status) }}</el-tag>
            <el-tag :type="detail.enabled_flag ? 'success' : 'info'">{{ detail.enabled_flag ? '已启用' : '已停用' }}</el-tag>
            <el-button :icon="EditPen" @click="openEdit">编辑资料</el-button>
          </div>
        </section>

        <el-tabs v-model="activeTab">
          <el-tab-pane label="概览" name="overview">
            <el-descriptions border :column="2">
              <el-descriptions-item label="门店 ID">{{ detail.store_id }}</el-descriptions-item>
              <el-descriptions-item label="容量">{{ detail.capacity || 1 }}</el-descriptions-item>
              <el-descriptions-item label="当前订单">{{ detail.current_state?.current_order_id || '-' }}</el-descriptions-item>
              <el-descriptions-item label="未来预约">{{ detail.future_reservation_summary.future_count }}</el-descriptions-item>
              <el-descriptions-item label="空间类型">{{ detail.space_summary?.space_type || 'room' }}</el-descriptions-item>
              <el-descriptions-item label="公共区域">{{ detail.space_summary?.public_area_code || '-' }}</el-descriptions-item>
            </el-descriptions>
            <div class="tag-row tag-list">
              <el-tag v-for="tag in detail.tags" :key="tag.id">{{ tag.name }}</el-tag>
              <span v-if="detail.tags.length === 0" class="muted">暂无标签</span>
            </div>
          </el-tab-pane>

          <el-tab-pane label="图片" name="images">
            <div class="section-heading">
              <span>房间图片</span>
              <el-button size="small" :icon="CirclePlus" @click="addImage">添加图片</el-button>
            </div>
            <el-table :data="imageDraft" border>
              <el-table-column label="类型" width="140"><template #default="{ row }"><el-input v-model="row.image_type" /></template></el-table-column>
              <el-table-column label="图片地址" min-width="280"><template #default="{ row }"><el-input v-model="row.image_url" /></template></el-table-column>
              <el-table-column label="排序" width="120"><template #default="{ row }"><el-input-number v-model="row.sort_order" :min="0" controls-position="right" /></template></el-table-column>
              <el-table-column label="主图" width="100"><template #default="{ row }"><el-switch v-model="row.is_primary" /></template></el-table-column>
              <el-table-column label="操作" width="90"><template #default="{ $index }"><el-button text type="danger" @click="removeImage($index)">删除</el-button></template></el-table-column>
            </el-table>
            <div class="form-actions">
              <el-button type="primary" :loading="imageSaving" @click="saveImages">保存图片</el-button>
            </div>
          </el-tab-pane>

          <el-tab-pane label="设备绑定" name="devices">
            <div class="binding-summary">
              <span>已绑定 {{ detail.device_binding_summary.total }} 台设备，在线 {{ detail.device_binding_summary.online_count }} 台，离线 {{ detail.device_binding_summary.offline_count }} 台</span>
              <el-button :loading="bindingLoading" @click="runBindingCheck">批量检查</el-button>
            </div>
            <el-alert v-if="bindingCheck" :type="bindingCheck.status === 'pass' ? 'success' : 'warning'" show-icon :closable="false" :title="bindingCheck.status === 'pass' ? '绑定检查通过' : '绑定检查发现问题'" />
            <div class="bind-row">
              <el-select v-model="selectedDeviceId" filterable clearable placeholder="选择同门店设备" style="width: 320px">
                <el-option
                  v-for="device in devices"
                  :key="device.id"
                  :label="`${device.name} / ${device.device_no}`"
                  :value="device.id"
                />
              </el-select>
              <el-button type="primary" :icon="Link" :loading="bindingLoading" @click="bindDevice">绑定设备</el-button>
            </div>
            <el-table :data="detail.device_binding_summary.items" border>
              <el-table-column prop="name" label="设备名称" min-width="160" />
              <el-table-column prop="device_no" label="设备编号" min-width="160" />
              <el-table-column prop="device_type_code" label="类型" width="130" />
              <el-table-column label="在线" width="100">
                <template #default="{ row }"><el-tag :type="deviceStatusType(row.online_status)">{{ row.online_status || 'unknown' }}</el-tag></template>
              </el-table-column>
              <el-table-column prop="bound_at" label="绑定时间" min-width="170" />
              <el-table-column label="操作" width="100"><template #default="{ row }"><el-button text type="danger" @click="unbindDevice(row.device_id)">解绑</el-button></template></el-table-column>
            </el-table>
          </el-tab-pane>

          <el-tab-pane label="房态日志" name="logs">
            <el-table :data="detail.recent_state_logs" border>
              <el-table-column prop="occurred_at" label="时间" width="180" />
              <el-table-column prop="from_status" label="原状态" width="110" />
              <el-table-column prop="to_status" label="新状态" width="110" />
              <el-table-column prop="action" label="动作" min-width="170" />
              <el-table-column prop="reason" label="原因" min-width="180" />
            </el-table>
          </el-tab-pane>
        </el-tabs>
      </template>
    </el-drawer>

    <el-dialog v-model="formVisible" title="房间资料" width="760px">
      <el-form :model="form" label-width="100px" class="room-form">
        <el-row :gutter="16">
          <el-col :span="12"><el-form-item label="门店 ID"><el-input-number v-model="form.store_id" :min="1" controls-position="right" /></el-form-item></el-col>
          <el-col :span="12"><el-form-item label="房型"><el-select v-model="form.room_type_id" filterable><el-option v-for="item in roomTypes" :key="item.id" :label="item.name" :value="item.id" /></el-select></el-form-item></el-col>
          <el-col :span="12"><el-form-item label="房间名称"><el-input v-model="form.name" /></el-form-item></el-col>
          <el-col :span="12"><el-form-item label="房间编码"><el-input v-model="form.code" /></el-form-item></el-col>
          <el-col :span="12"><el-form-item label="容量"><el-input-number v-model="form.capacity" :min="1" controls-position="right" /></el-form-item></el-col>
          <el-col :span="12"><el-form-item label="排序"><el-input-number v-model="form.sort" :min="0" controls-position="right" /></el-form-item></el-col>
          <el-col :span="12"><el-form-item label="启用"><el-switch v-model="form.enabled_flag" /></el-form-item></el-col>
          <el-col :span="12"><el-form-item label="生命周期"><el-select v-model="form.status"><el-option label="草稿" value="draft" /><el-option label="启用" value="active" /><el-option label="维护" value="maintenance" /><el-option label="停用" value="paused" /></el-select></el-form-item></el-col>
          <el-col :span="12"><el-form-item label="空间类型"><el-select v-model="form.display_meta.space_type"><el-option label="房间" value="room" /><el-option label="公共区域" value="public_area" /></el-select></el-form-item></el-col>
          <el-col :span="12"><el-form-item label="楼层"><el-input v-model="form.display_meta.floor" /></el-form-item></el-col>
          <el-col :span="12"><el-form-item label="区域"><el-input v-model="form.display_meta.area_label" /></el-form-item></el-col>
          <el-col :span="12"><el-form-item label="公共区编码"><el-input v-model="form.display_meta.public_area_code" /></el-form-item></el-col>
          <el-col :span="24"><el-form-item label="标签"><el-select v-model="form.tag_ids" multiple filterable><el-option v-for="tag in tags" :key="tag.id" :label="tag.name" :value="tag.id" /></el-select></el-form-item></el-col>
          <el-col :span="24"><el-form-item label="预约提示"><el-input v-model="form.decision_meta.reservation_notice" type="textarea" :rows="3" /></el-form-item></el-col>
        </el-row>
      </el-form>
      <template #footer>
        <el-button @click="formVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="submitForm">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped>
.room-page {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.page-hero,
.section-heading,
.binding-summary,
.bind-row,
.detail-head,
.tag-row,
.hero-actions,
.form-actions {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.page-hero h1,
.detail-head h2 {
  margin: 0;
  color: #111827;
}

.page-hero p,
.detail-head p,
.muted {
  margin: 6px 0 0;
  color: #667085;
}

.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 12px;
}

.summary-card {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  background: #fff;
  padding: 16px;
}

.summary-card span {
  color: #667085;
  font-size: 13px;
}

.summary-card strong {
  display: block;
  margin-top: 8px;
  font-size: 26px;
  color: #111827;
}

.summary-card small {
  display: block;
  margin-top: 6px;
  color: #98a2b3;
}

.panel-card {
  border-radius: 8px;
}

.toolbar {
  margin-bottom: 12px;
}

.room-name {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.room-name span {
  color: #98a2b3;
  font-size: 12px;
}

.issue-tag,
.tag-list .el-tag {
  margin-right: 6px;
}

.form-actions {
  justify-content: flex-end;
  margin-top: 14px;
}

.bind-row {
  justify-content: flex-start;
  margin: 14px 0;
}

.binding-summary {
  margin-bottom: 10px;
}

.room-form :deep(.el-select) {
  width: 100%;
}

@media (max-width: 960px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .page-hero,
  .detail-head {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
