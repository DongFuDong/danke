<script setup lang="ts">
import { CirclePlus, RefreshRight, Search, UploadFilled } from '@element-plus/icons-vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import adminContentApi from '@/api/content';
import type {
  ContentCatalog,
  ContentItemDetail,
  ContentItemSummary,
  ContentListFilter,
  ContentOperationLogRecord,
  ContentUpsertPayload,
} from '@/api/types/content';
import { useAuthStore } from '@/stores/auth';

const authStore = useAuthStore();
const loading = ref(false);
const overviewLoading = ref(false);
const submitting = ref(false);
const publishing = ref(false);
const detailVisible = ref(false);
const formVisible = ref(false);
const formMode = ref<'create' | 'edit'>('create');
const items = ref<ContentItemSummary[]>([]);
const total = ref(0);
const activeItem = ref<ContentItemDetail | null>(null);
const operationLogs = ref<ContentOperationLogRecord[]>([]);
const catalog = ref<ContentCatalog>({
  content_types: [],
  placement_codes: [],
  statuses: [],
  display_scope_types: [],
});
const summary = ref({
  total_items: 0,
  published_count: 0,
  scheduled_count: 0,
  offline_count: 0,
  recent_publish_count: 0,
});
const summaryByType = ref<Array<{ code: string; label: string; count: number }>>([]);

const filters = reactive<
  Required<Pick<ContentListFilter, 'page' | 'page_size'>> & Omit<ContentListFilter, 'page' | 'page_size'>
>({
  page: 1,
  page_size: 10,
  keyword: '',
  content_type: '',
  placement_code: '',
  status: '',
  display_scope_type: '',
});

const formState = reactive<ContentUpsertPayload>({
  content_type: 'banner',
  placement_code: 'home_banner',
  title: '',
  slug: '',
  summary: '',
  cover_image_url: '',
  link_url: '',
  link_label: '',
  body: '',
  sort_order: 0,
  display_scope_type: 'platform',
  display_scope_store_ids: [],
  tags: [],
  payload: {},
  publish_at: '',
  offline_at: '',
});
const rawTags = ref('');
const rawStoreIds = ref('');
const rawPayload = ref('{}');

const canPublish = computed(() => authStore.hasPermission('action.content.publish'));
const summaryCards = computed(() => [
  { label: '内容总数', value: summary.value.total_items },
  { label: '已发布', value: summary.value.published_count },
  { label: '待发布', value: summary.value.scheduled_count },
  { label: '近 7 天发布', value: summary.value.recent_publish_count },
]);

function resetForm() {
  formState.content_type = catalog.value.content_types[0]?.code || 'banner';
  formState.placement_code = catalog.value.placement_codes[0]?.code || 'home_banner';
  formState.title = '';
  formState.slug = '';
  formState.summary = '';
  formState.cover_image_url = '';
  formState.link_url = '';
  formState.link_label = '';
  formState.body = '';
  formState.sort_order = 0;
  formState.display_scope_type = catalog.value.display_scope_types[0]?.code || 'platform';
  formState.display_scope_store_ids = [];
  formState.tags = [];
  formState.payload = {};
  formState.publish_at = '';
  formState.offline_at = '';
  rawTags.value = '';
  rawStoreIds.value = '';
  rawPayload.value = '{}';
}

function hydrateForm(item: ContentItemDetail) {
  formState.content_type = item.content_type;
  formState.placement_code = item.placement_code;
  formState.title = item.title;
  formState.slug = item.slug || '';
  formState.summary = item.summary || '';
  formState.cover_image_url = item.cover_image_url || '';
  formState.link_url = item.link_url || '';
  formState.link_label = item.link_label || '';
  formState.body = item.body || '';
  formState.sort_order = item.sort_order;
  formState.display_scope_type = item.display_scope_type;
  formState.display_scope_store_ids = [...item.display_scope_store_ids];
  formState.tags = [...item.tags];
  formState.payload = { ...(item.payload || {}) };
  formState.publish_at = item.publish_at || '';
  formState.offline_at = item.offline_at || '';
  rawTags.value = item.tags.join(', ');
  rawStoreIds.value = item.display_scope_store_ids.join(', ');
  rawPayload.value = JSON.stringify(item.payload || {}, null, 2);
}

function normalizePayload(): ContentUpsertPayload {
  const tags = rawTags.value.split(',').map((item) => item.trim()).filter(Boolean);
  const displayScopeStoreIds = rawStoreIds.value
    .split(',')
    .map((item) => Number(item.trim()))
    .filter((item) => Number.isFinite(item) && item > 0);

  let payload: Record<string, unknown> = {};
  if (rawPayload.value.trim() !== '') {
    payload = JSON.parse(rawPayload.value) as Record<string, unknown>;
  }

  return {
    content_type: formState.content_type,
    placement_code: formState.placement_code,
    title: formState.title.trim(),
    slug: formState.slug?.trim() || null,
    summary: formState.summary?.trim() || null,
    cover_image_url: formState.cover_image_url?.trim() || null,
    link_url: formState.link_url?.trim() || null,
    link_label: formState.link_label?.trim() || null,
    body: formState.body?.trim() || null,
    sort_order: Number(formState.sort_order || 0),
    display_scope_type: formState.display_scope_type || 'platform',
    display_scope_store_ids: displayScopeStoreIds,
    tags,
    payload,
    publish_at: formState.publish_at?.trim() || null,
    offline_at: formState.offline_at?.trim() || null,
  };
}

async function loadOverview() {
  overviewLoading.value = true;
  try {
    const response = await adminContentApi.overview();
    summary.value = response.summary;
    summaryByType.value = response.summary_by_type;
    catalog.value = response.catalog;
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '内容概览加载失败');
  } finally {
    overviewLoading.value = false;
  }
}

async function loadList() {
  loading.value = true;
  try {
    const response = await adminContentApi.list({
      ...filters,
      keyword: filters.keyword || undefined,
      content_type: filters.content_type || undefined,
      placement_code: filters.placement_code || undefined,
      status: filters.status || undefined,
      display_scope_type: filters.display_scope_type || undefined,
    });
    items.value = response.items;
    total.value = response.meta.total ?? response.items.length;
    if (catalog.value.content_types.length === 0) {
      catalog.value = response.catalog;
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '内容列表加载失败');
  } finally {
    loading.value = false;
  }
}

async function openDetail(id: number) {
  try {
    const response = await adminContentApi.detail(id);
    activeItem.value = response.item;
    operationLogs.value = response.operation_logs;
    detailVisible.value = true;
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '内容详情加载失败');
  }
}

function handleSearch() {
  filters.page = 1;
  void loadList();
}

function handleReset() {
  filters.page = 1;
  filters.page_size = 10;
  filters.keyword = '';
  filters.content_type = '';
  filters.placement_code = '';
  filters.status = '';
  filters.display_scope_type = '';
  void loadList();
}

function openCreate() {
  formMode.value = 'create';
  resetForm();
  formVisible.value = true;
}

async function openEdit(row: ContentItemSummary) {
  const response = await adminContentApi.detail(row.id);
  activeItem.value = response.item;
  operationLogs.value = response.operation_logs;
  hydrateForm(response.item);
  formMode.value = 'edit';
  formVisible.value = true;
}

async function submitForm() {
  if (!formState.title?.trim()) {
    ElMessage.warning('请先填写标题');
    return;
  }

  submitting.value = true;
  try {
    const payload = normalizePayload();
    if (formMode.value === 'create') {
      await adminContentApi.create(payload);
      ElMessage.success('内容已创建');
    } else if (activeItem.value) {
      await adminContentApi.update(activeItem.value.id, payload);
      ElMessage.success('内容已更新');
    }
    formVisible.value = false;
    await Promise.all([loadOverview(), loadList()]);
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '内容保存失败');
  } finally {
    submitting.value = false;
  }
}

async function publishItem(row: ContentItemSummary, mode: 'publish' | 'offline') {
  const actionText = mode === 'publish' ? '发布' : '下线';
  try {
    const result = await ElMessageBox.prompt(`请输入${actionText}备注（可留空）`, `${actionText}内容`, {
      confirmButtonText: actionText,
      cancelButtonText: '取消',
      inputPlaceholder: `${actionText}备注`,
    });

    publishing.value = true;
    await adminContentApi.publish(row.id, {
      mode,
      remark: result.value?.trim() || null,
    });
    ElMessage.success(`${actionText}成功`);
    await Promise.all([loadOverview(), loadList()]);
    if (activeItem.value?.id === row.id) {
      await openDetail(row.id);
    }
  } catch (error) {
    if (error === 'cancel') {
      return;
    }
    ElMessage.error(error instanceof Error ? error.message : `${actionText}失败`);
  } finally {
    publishing.value = false;
  }
}

onMounted(async () => {
  await Promise.all([loadOverview(), loadList()]);
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>内容运营中心</h2>
          <p>统一管理 Banner、弹窗、公告文章、FAQ、活动专题、新店开业页和使用指南，并记录发布状态与操作日志。</p>
        </div>
        <div class="section-actions">
          <el-button :icon="RefreshRight" @click="loadOverview(); loadList();">刷新</el-button>
          <el-button type="primary" :icon="CirclePlus" @click="openCreate">新增内容</el-button>
        </div>
      </div>

      <div class="summary-grid">
        <article v-for="card in summaryCards" :key="card.label" class="summary-card">
          <span>{{ card.label }}</span>
          <strong>{{ card.value }}</strong>
        </article>
      </div>

      <div class="content-panel">
        <div class="panel-heading">
          <div>
            <h3>内容类型分布</h3>
            <p>帮助运营快速查看当前配置规模和重点投放域。</p>
          </div>
          <el-tag v-if="overviewLoading" type="info">同步中</el-tag>
        </div>

        <div class="type-grid">
          <article v-for="item in summaryByType" :key="item.code" class="type-card">
            <span>{{ item.label }}</span>
            <strong>{{ item.count }}</strong>
          </article>
        </div>
      </div>

      <div class="content-panel">
        <el-form :inline="true" class="filter-form">
          <el-form-item label="关键词">
            <el-input v-model="filters.keyword" placeholder="标题 / 摘要 / 正文" clearable />
          </el-form-item>
          <el-form-item label="内容类型">
            <el-select v-model="filters.content_type" clearable placeholder="全部类型" style="width: 160px">
              <el-option v-for="option in catalog.content_types" :key="option.code" :label="option.label" :value="option.code" />
            </el-select>
          </el-form-item>
          <el-form-item label="展示位">
            <el-select v-model="filters.placement_code" clearable placeholder="全部展示位" style="width: 180px">
              <el-option v-for="option in catalog.placement_codes" :key="option.code" :label="option.label" :value="option.code" />
            </el-select>
          </el-form-item>
          <el-form-item label="状态">
            <el-select v-model="filters.status" clearable placeholder="全部状态" style="width: 140px">
              <el-option v-for="option in catalog.statuses" :key="option.code" :label="option.label" :value="option.code" />
            </el-select>
          </el-form-item>
          <el-form-item label="范围">
            <el-select v-model="filters.display_scope_type" clearable placeholder="全部范围" style="width: 140px">
              <el-option v-for="option in catalog.display_scope_types" :key="option.code" :label="option.label" :value="option.code" />
            </el-select>
          </el-form-item>
          <el-form-item>
            <el-button type="primary" :icon="Search" @click="handleSearch">查询</el-button>
            <el-button @click="handleReset">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <div class="content-panel">
        <el-table :data="items" border stripe v-loading="loading">
          <el-table-column prop="title" label="标题" min-width="220" />
          <el-table-column prop="content_type_text" label="内容类型" min-width="120" />
          <el-table-column prop="placement_label" label="展示位" min-width="140" />
          <el-table-column prop="status_text" label="状态" min-width="100">
            <template #default="{ row }">
              <el-tag :type="row.status === 'published' ? 'success' : row.status === 'scheduled' ? 'warning' : row.status === 'offline' ? 'info' : ''">
                {{ row.status_text }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="display_scope_type_text" label="展示范围" min-width="110" />
          <el-table-column prop="sort_order" label="排序" min-width="80" />
          <el-table-column prop="publish_at" label="发布时间" min-width="160" />
          <el-table-column prop="offline_at" label="下线时间" min-width="160" />
          <el-table-column label="操作" min-width="250">
            <template #default="{ row }">
              <div class="table-actions">
                <el-button text type="primary" @click="openDetail(row.id)">详情</el-button>
                <el-button text type="primary" @click="openEdit(row)">编辑</el-button>
                <el-button v-if="canPublish" text type="success" :icon="UploadFilled" :disabled="publishing" @click="publishItem(row, 'publish')">
                  发布
                </el-button>
                <el-button v-if="canPublish" text type="warning" :disabled="publishing" @click="publishItem(row, 'offline')">
                  下线
                </el-button>
              </div>
            </template>
          </el-table-column>
        </el-table>

        <div class="pagination-shell">
          <el-pagination
            v-model:current-page="filters.page"
            v-model:page-size="filters.page_size"
            layout="total, sizes, prev, pager, next"
            :page-sizes="[10, 20, 50]"
            :total="total"
            @current-change="loadList"
            @size-change="handleSearch"
          />
        </div>
      </div>
    </section>

    <el-drawer v-model="detailVisible" title="内容详情" size="760px">
      <template v-if="activeItem">
        <section class="content-panel compact-panel">
          <h3>{{ activeItem.title }}</h3>
          <p>{{ activeItem.summary || '暂无摘要' }}</p>
          <dl class="detail-grid">
            <div><dt>内容类型</dt><dd>{{ activeItem.content_type_text }}</dd></div>
            <div><dt>展示位</dt><dd>{{ activeItem.placement_label }}</dd></div>
            <div><dt>状态</dt><dd>{{ activeItem.status_text }}</dd></div>
            <div><dt>范围</dt><dd>{{ activeItem.display_scope_type_text }}</dd></div>
            <div><dt>发布时间</dt><dd>{{ activeItem.publish_at || '-' }}</dd></div>
            <div><dt>下线时间</dt><dd>{{ activeItem.offline_at || '-' }}</dd></div>
          </dl>
          <div class="body-panel">
            <h4>正文</h4>
            <pre>{{ activeItem.body || '暂无正文内容' }}</pre>
          </div>
        </section>

        <section class="content-panel compact-panel">
          <div class="panel-heading">
            <div>
              <h3>操作日志</h3>
              <p>记录创建、更新、发布、下线等关键动作。</p>
            </div>
          </div>
          <el-timeline>
            <el-timeline-item v-for="log in operationLogs" :key="log.id" :timestamp="log.occurred_at || '-'">
              <strong>{{ log.action_text }}</strong>
              <p>{{ log.remark || '无备注' }}</p>
              <small>{{ log.operator_name || '系统' }}</small>
            </el-timeline-item>
          </el-timeline>
        </section>
      </template>
      <div v-else class="drawer-empty">暂无内容详情</div>
    </el-drawer>

    <el-dialog v-model="formVisible" :title="formMode === 'create' ? '新增内容' : '编辑内容'" width="760px">
      <el-form label-position="top" class="content-form">
        <div class="form-grid">
          <el-form-item label="内容类型">
            <el-select v-model="formState.content_type">
              <el-option v-for="option in catalog.content_types" :key="option.code" :label="option.label" :value="option.code" />
            </el-select>
          </el-form-item>
          <el-form-item label="展示位">
            <el-select v-model="formState.placement_code">
              <el-option v-for="option in catalog.placement_codes" :key="option.code" :label="option.label" :value="option.code" />
            </el-select>
          </el-form-item>
          <el-form-item label="排序">
            <el-input-number v-model="formState.sort_order" :min="0" />
          </el-form-item>
          <el-form-item label="展示范围">
            <el-select v-model="formState.display_scope_type">
              <el-option v-for="option in catalog.display_scope_types" :key="option.code" :label="option.label" :value="option.code" />
            </el-select>
          </el-form-item>
        </div>

        <el-form-item label="标题">
          <el-input v-model="formState.title" maxlength="160" show-word-limit />
        </el-form-item>
        <el-form-item label="摘要">
          <el-input v-model="formState.summary" type="textarea" :rows="2" maxlength="500" show-word-limit />
        </el-form-item>

        <div class="form-grid">
          <el-form-item label="Slug">
            <el-input v-model="formState.slug" />
          </el-form-item>
          <el-form-item label="标签">
            <el-input v-model="rawTags" placeholder="多个标签用逗号分隔" />
          </el-form-item>
          <el-form-item label="跳转链接">
            <el-input v-model="formState.link_url" />
          </el-form-item>
          <el-form-item label="按钮文案">
            <el-input v-model="formState.link_label" />
          </el-form-item>
          <el-form-item label="封面图">
            <el-input v-model="formState.cover_image_url" />
          </el-form-item>
          <el-form-item label="门店范围">
            <el-input v-model="rawStoreIds" placeholder="多个门店 ID 用逗号分隔" />
          </el-form-item>
          <el-form-item label="发布时间">
            <el-input v-model="formState.publish_at" placeholder="YYYY-MM-DD HH:mm:ss" />
          </el-form-item>
          <el-form-item label="下线时间">
            <el-input v-model="formState.offline_at" placeholder="YYYY-MM-DD HH:mm:ss" />
          </el-form-item>
        </div>

        <el-form-item label="正文">
          <el-input v-model="formState.body" type="textarea" :rows="8" />
        </el-form-item>
        <el-form-item label="扩展配置 JSON">
          <el-input v-model="rawPayload" type="textarea" :rows="6" />
        </el-form-item>
      </el-form>

      <template #footer>
        <div class="dialog-footer">
          <el-button @click="formVisible = false">取消</el-button>
          <el-button type="primary" :loading="submitting" @click="submitForm">保存</el-button>
        </div>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped>
.summary-grid,
.type-grid,
.form-grid {
  display: grid;
  gap: 16px;
}

.summary-grid {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.summary-card,
.type-card {
  display: flex;
  min-height: 104px;
  flex-direction: column;
  justify-content: space-between;
  gap: 10px;
  padding: 18px;
  border: 1px solid #dbe3f0;
  border-radius: 8px;
  background: #f8fafc;
}

.summary-card span,
.type-card span {
  color: #64748b;
  font-size: 13px;
}

.summary-card strong,
.type-card strong {
  color: #0f172a;
  font-size: 28px;
}

.type-grid,
.form-grid,
.detail-grid {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.panel-heading {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 16px;
}

.panel-heading h3 {
  margin: 0;
}

.panel-heading p {
  margin: 8px 0 0;
  color: #64748b;
}

.filter-form,
.table-actions,
.dialog-footer {
  display: flex;
  flex-wrap: wrap;
}

.table-actions {
  gap: 8px;
}

.pagination-shell {
  display: flex;
  justify-content: flex-end;
  margin-top: 16px;
}

.compact-panel {
  min-height: auto;
}

.detail-grid {
  display: grid;
  gap: 12px 16px;
}

.detail-grid dt {
  color: #64748b;
  font-size: 12px;
}

.detail-grid dd {
  margin: 6px 0 0;
}

.body-panel {
  margin-top: 18px;
}

.body-panel pre {
  white-space: pre-wrap;
  word-break: break-word;
  margin: 0;
  padding: 14px;
  border-radius: 8px;
  background: #f8fafc;
  font-family: inherit;
}

.drawer-empty {
  color: #64748b;
}

@media (max-width: 960px) {
  .summary-grid,
  .type-grid,
  .form-grid,
  .detail-grid {
    grid-template-columns: 1fr;
  }

  .pagination-shell {
    justify-content: flex-start;
  }
}
</style>
