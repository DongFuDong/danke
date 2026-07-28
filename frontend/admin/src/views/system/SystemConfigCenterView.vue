<script setup lang="ts">
import { EditPen, RefreshRight, Select, Warning } from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import adminSystemConfigApi from '@/api/systemConfig';
import type {
  SystemConfigEntry,
  SystemConfigGroupCard,
  SystemConfigGroupResponse,
  SystemConfigOverviewResponse,
  SystemConfigUpdateEntry,
} from '@/api/types/systemConfig';
import { useAuthStore } from '@/stores/auth';

type TabKey = 'overview' | 'group';

const authStore = useAuthStore();
const activeTab = ref<TabKey>('overview');
const loading = ref(false);
const groupLoading = ref(false);
const saving = ref(false);
const overview = ref<SystemConfigOverviewResponse | null>(null);
const activeGroup = ref<SystemConfigGroupResponse | null>(null);
const selectedGroupCode = ref('');
const changeNote = ref('');

const draftValues = reactive<Record<string, unknown>>({});

const canEdit = computed(() => authStore.hasPermission('action.role.manage'));
const summaryCards = computed(() => {
  const cards = overview.value?.summary_cards;
  return [
    { key: 'group_total', label: '配置分组', value: cards?.group_total ?? 0, hint: '系统与交付保障中心统一维护的配置域。' },
    { key: 'overridden_entry_total', label: '覆盖项', value: cards?.overridden_entry_total ?? 0, hint: '数据库覆盖了默认配置的条目数。' },
    { key: 'high_risk_entry_total', label: '高风险项', value: cards?.high_risk_entry_total ?? 0, hint: '支付、存储、第三方授权等高风险配置。' },
    { key: 'recent_change_total', label: '变更记录', value: cards?.recent_change_total ?? 0, hint: '已落审计的系统配置变更数。' },
  ];
});

function riskTagType(level: string): 'danger' | 'warning' | 'info' {
  if (level === 'high') return 'danger';
  if (level === 'medium') return 'warning';
  return 'info';
}

function formatSurface(values: string[]) {
  return values.join(' / ');
}

function serializeJson(value: unknown): string {
  return JSON.stringify(value ?? {}, null, 2);
}

function getDraftValue(entry: SystemConfigEntry): unknown {
  if (entry.config_key in draftValues) {
    return draftValues[entry.config_key];
  }

  if (entry.input_type === 'json') {
    return serializeJson(entry.effective_value ?? entry.default_value ?? {});
  }

  if (entry.input_type === 'switch') {
    return Boolean(entry.effective_value ?? entry.default_value ?? false);
  }

  return entry.effective_value ?? entry.default_value ?? '';
}

function applyGroupDraft(entries: SystemConfigEntry[]) {
  Object.keys(draftValues).forEach((key) => delete draftValues[key]);

  entries.forEach((entry) => {
    draftValues[entry.config_key] = getDraftValue(entry);
  });
}

async function loadOverview() {
  loading.value = true;
  try {
    overview.value = await adminSystemConfigApi.overview();

    if (!selectedGroupCode.value && overview.value.group_cards.length > 0) {
      selectedGroupCode.value = overview.value.group_cards[0].code;
    }
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '系统配置概览加载失败');
  } finally {
    loading.value = false;
  }
}

async function loadGroup(groupCode = selectedGroupCode.value) {
  if (!groupCode) return;

  groupLoading.value = true;
  try {
    activeGroup.value = await adminSystemConfigApi.group(groupCode);
    selectedGroupCode.value = groupCode;
    applyGroupDraft(activeGroup.value.entries);
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '配置分组加载失败');
  } finally {
    groupLoading.value = false;
  }
}

async function refreshAll() {
  await loadOverview();
  if (selectedGroupCode.value) {
    await loadGroup(selectedGroupCode.value);
  }
}

function openGroup(group: SystemConfigGroupCard) {
  activeTab.value = 'group';
  void loadGroup(group.code);
}

function toUpdateValue(entry: SystemConfigEntry): unknown {
  const rawValue = draftValues[entry.config_key];

  if (entry.input_type === 'switch') {
    return Boolean(rawValue);
  }

  if (entry.input_type === 'json') {
    if (typeof rawValue !== 'string' || rawValue.trim() === '') {
      return {};
    }

    return JSON.parse(rawValue);
  }

  return rawValue;
}

async function saveGroup() {
  if (!activeGroup.value) return;

  const entries: SystemConfigUpdateEntry[] = [];

  try {
    activeGroup.value.entries.forEach((entry) => {
      entries.push({
        config_key: entry.config_key,
        value: toUpdateValue(entry),
      });
    });
  } catch (error) {
    ElMessage.warning(error instanceof Error ? error.message : 'JSON 配置格式不正确');
    return;
  }

  saving.value = true;
  try {
    activeGroup.value = await adminSystemConfigApi.updateGroup(activeGroup.value.group.code, {
      entries,
      change_note: changeNote.value.trim() || undefined,
    });
    applyGroupDraft(activeGroup.value.entries);
    changeNote.value = '';
    ElMessage.success('系统配置已更新并记录审计日志');
    await loadOverview();
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '系统配置更新失败');
  } finally {
    saving.value = false;
  }
}

onMounted(() => {
  void refreshAll();
});
</script>

<template>
  <div class="page-shell">
    <section class="page-section">
      <div class="section-heading">
        <div>
          <h2>系统与配置中心</h2>
          <p>统一管理支付、OSS、短信、第三方平台、业务开关、菜单开关、字典和平台文案，并把高风险修改收口到可追踪的审计链路里。</p>
        </div>
        <div class="section-actions">
          <el-button :icon="RefreshRight" :loading="loading || groupLoading" @click="refreshAll">刷新</el-button>
        </div>
      </div>

      <div class="summary-grid" v-loading="loading">
        <article v-for="card in summaryCards" :key="card.key" class="summary-card">
          <span>{{ card.label }}</span>
          <strong>{{ card.value }}</strong>
          <small>{{ card.hint }}</small>
        </article>
      </div>

      <el-tabs v-model="activeTab" class="content-panel">
        <el-tab-pane label="分组概览" name="overview">
          <div class="content-panel" v-loading="loading">
            <el-table :data="overview?.group_cards || []" border stripe>
              <el-table-column prop="label" label="配置分组" min-width="160" />
              <el-table-column prop="description" label="说明" min-width="280" show-overflow-tooltip />
              <el-table-column label="服务端/端侧" min-width="160">
                <template #default="{ row }">{{ formatSurface(row.client_surfaces) }}</template>
              </el-table-column>
              <el-table-column prop="entry_total" label="条目数" min-width="90" />
              <el-table-column prop="overridden_entry_total" label="覆盖项" min-width="90" />
              <el-table-column prop="high_risk_entry_total" label="高风险" min-width="90" />
              <el-table-column prop="last_updated_at" label="最近变更" min-width="180">
                <template #default="{ row }">{{ row.last_updated_at || '-' }}</template>
              </el-table-column>
              <el-table-column label="操作" min-width="120">
                <template #default="{ row }">
                  <el-button text type="primary" :icon="Select" @click="openGroup(row)">查看分组</el-button>
                </template>
              </el-table-column>
            </el-table>
          </div>

          <div class="content-panel glossary-panel">
            <h3>风险口径</h3>
            <div class="glossary-grid">
              <article v-for="item in overview?.risk_glossary || []" :key="item.code" class="glossary-item">
                <div class="glossary-head">
                  <strong>{{ item.label }}</strong>
                  <el-tag :type="riskTagType(item.code)" effect="light">{{ item.code }}</el-tag>
                </div>
                <p>{{ item.description }}</p>
              </article>
            </div>
          </div>
        </el-tab-pane>

        <el-tab-pane label="分组详情" name="group">
          <div class="content-panel group-toolbar">
            <el-form inline>
              <el-form-item label="当前分组">
                <el-select v-model="selectedGroupCode" placeholder="选择分组" style="width: 220px" @change="loadGroup">
                  <el-option v-for="group in overview?.group_cards || []" :key="group.code" :label="group.label" :value="group.code" />
                </el-select>
              </el-form-item>
              <el-form-item v-if="canEdit" label="变更说明">
                <el-input v-model="changeNote" placeholder="说明本次修改原因" clearable style="width: 280px" />
              </el-form-item>
              <el-form-item v-if="canEdit">
                <el-button type="primary" :icon="EditPen" :loading="saving" @click="saveGroup">保存分组</el-button>
              </el-form-item>
              <el-form-item v-else>
                <el-tag type="warning" effect="light">当前账号仅可查看，修改需要系统配置权限</el-tag>
              </el-form-item>
            </el-form>
          </div>

          <div class="group-layout" v-loading="groupLoading">
            <div class="content-panel">
              <div class="group-header">
                <div>
                  <h3>{{ activeGroup?.group.label || '配置分组' }}</h3>
                  <p>{{ activeGroup?.group.description || '请选择分组查看配置条目。' }}</p>
                </div>
                <div class="group-header__meta">
                  <el-tag effect="light">{{ activeGroup?.group.entry_total || 0 }} 项</el-tag>
                  <el-tag type="warning" effect="light">{{ activeGroup?.group.high_risk_entry_total || 0 }} 高风险</el-tag>
                </div>
              </div>

              <div v-if="activeGroup?.entries?.length" class="entry-list">
                <article v-for="entry in activeGroup.entries" :key="entry.config_key" class="entry-card">
                  <div class="entry-card__head">
                    <div>
                      <strong>{{ entry.label }}</strong>
                      <div class="entry-card__meta">
                        <span>{{ entry.config_key }}</span>
                        <span>{{ formatSurface(entry.client_surfaces) }}</span>
                      </div>
                    </div>
                    <div class="entry-card__tags">
                      <el-tag :type="riskTagType(entry.risk_level)" effect="light">{{ entry.risk_level }}</el-tag>
                      <el-tag v-if="entry.is_overridden" type="success" effect="light">已覆盖</el-tag>
                      <el-tag v-if="entry.is_secret" type="danger" effect="light">密文</el-tag>
                    </div>
                  </div>

                  <p class="entry-card__desc">{{ entry.description }}</p>

                  <template v-if="entry.input_type === 'switch'">
                    <el-switch v-model="draftValues[entry.config_key]" :disabled="!canEdit" />
                  </template>
                  <template v-else-if="entry.input_type === 'textarea'">
                    <el-input
                      v-model="draftValues[entry.config_key]"
                      type="textarea"
                      :rows="4"
                      :placeholder="entry.placeholder || '请输入配置内容'"
                      :disabled="!canEdit"
                    />
                  </template>
                  <template v-else-if="entry.input_type === 'json'">
                    <el-input
                      v-model="draftValues[entry.config_key]"
                      type="textarea"
                      :rows="6"
                      placeholder="请输入 JSON"
                      :disabled="!canEdit"
                    />
                  </template>
                  <template v-else-if="entry.input_type === 'select'">
                    <el-select v-model="draftValues[entry.config_key]" :disabled="!canEdit" style="width: 240px">
                      <el-option v-for="option in entry.options || []" :key="option.value" :label="option.label" :value="option.value" />
                    </el-select>
                  </template>
                  <template v-else>
                    <el-input
                      v-model="draftValues[entry.config_key]"
                      :type="entry.input_type === 'password' ? 'password' : 'text'"
                      :placeholder="entry.placeholder || '请输入配置值'"
                      :show-password="entry.input_type === 'password'"
                      :disabled="!canEdit"
                    />
                  </template>

                  <div class="entry-card__foot">
                    <div>
                      <span>默认值：</span>
                      <code>{{ entry.is_secret ? entry.masked_value || '-' : entry.default_value ?? '-' }}</code>
                    </div>
                    <div>
                      <span>最近更新：</span>
                      <code>{{ entry.updated_at || '-' }}</code>
                    </div>
                  </div>
                </article>
              </div>
              <el-empty v-else description="当前分组暂无配置条目" />
            </div>

            <div class="content-panel">
              <div class="side-panel-head">
                <h3>最近变更</h3>
                <el-icon><Warning /></el-icon>
              </div>
              <el-timeline v-if="activeGroup?.recent_changes?.length">
                <el-timeline-item
                  v-for="change in activeGroup.recent_changes"
                  :key="change.id"
                  :timestamp="change.created_at || '-'"
                  placement="top"
                >
                  <strong>{{ change.version_no }}</strong>
                  <p>{{ change.change_action }} / {{ (change.changed_keys || []).join(', ') || '-' }}</p>
                  <small>operator={{ change.operator_type || '-' }}#{{ change.operator_id ?? '-' }}</small>
                </el-timeline-item>
              </el-timeline>
              <el-empty v-else description="暂无审计变更记录" />
            </div>
          </div>
        </el-tab-pane>
      </el-tabs>
    </section>
  </div>
</template>

<style scoped>
.summary-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 16px;
  margin-bottom: 16px;
}

.summary-card {
  display: flex;
  min-height: 120px;
  flex-direction: column;
  justify-content: space-between;
  gap: 12px;
  padding: 18px;
  border: 1px solid #dbe3f0;
  border-radius: 8px;
  background: #f8fafc;
}

.summary-card span,
.summary-card small {
  color: #64748b;
  font-size: 13px;
}

.summary-card strong {
  color: #0f172a;
  font-size: 28px;
}

.glossary-panel h3,
.group-header h3,
.side-panel-head h3 {
  margin: 0;
  color: #0f172a;
  font-size: 16px;
}

.glossary-grid,
.group-layout {
  display: grid;
  gap: 16px;
}

.glossary-grid {
  grid-template-columns: repeat(3, minmax(0, 1fr));
}

.glossary-item {
  padding: 16px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #fff;
}

.glossary-head,
.group-header,
.entry-card__head,
.entry-card__foot,
.side-panel-head {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  gap: 12px;
}

.group-toolbar {
  margin-bottom: 16px;
}

.group-layout {
  grid-template-columns: minmax(0, 2fr) minmax(320px, 1fr);
}

.group-header {
  margin-bottom: 18px;
}

.group-header p,
.entry-card__desc,
.glossary-item p {
  margin: 8px 0 0;
  color: #64748b;
  line-height: 1.6;
}

.entry-list {
  display: grid;
  gap: 16px;
}

.entry-card {
  padding: 16px;
  border: 1px solid #e2e8f0;
  border-radius: 8px;
  background: #fff;
}

.entry-card__meta,
.entry-card__tags {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.entry-card__meta {
  margin-top: 6px;
  color: #64748b;
  font-size: 12px;
}

.entry-card__desc {
  margin-bottom: 12px;
}

.entry-card__foot {
  margin-top: 12px;
  color: #64748b;
  font-size: 12px;
}

.entry-card__foot code {
  color: #0f172a;
  word-break: break-all;
}

@media (max-width: 1100px) {
  .summary-grid,
  .glossary-grid,
  .group-layout {
    grid-template-columns: 1fr;
  }
}
</style>
