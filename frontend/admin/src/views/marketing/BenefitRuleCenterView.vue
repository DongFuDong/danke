<script setup lang="ts">
import {
  CirclePlus,
  EditPen,
  RefreshRight,
  Search,
  Warning,
} from '@element-plus/icons-vue';
import { ElMessage } from 'element-plus';
import { computed, onMounted, reactive, ref } from 'vue';
import AdminStoreSelect from '@/components/common/AdminStoreSelect.vue';
import adminBenefitApi, {
  type AdminBenefitOverviewResponse,
  type AdminBenefitAnomalyItem,
  type AdminBenefitTemplateDetail,
  type AdminBenefitTemplatePayload,
  type AdminBenefitTemplateSummary,
  type AdminBenefitUsageLogItem,
  type AdminBenefitWriteoffLogItem,
  type BenefitRuleSnapshot,
  type BenefitRuleWindow,
  type BenefitTemplateStatus,
  type BenefitTemplateType,
} from '@/api/benefits';

type WindowForm = {
  mode: string;
  start_at: string;
  end_at: string;
  weekdays_text: string;
  daily_ranges_text: string;
  holiday_policy: string;
};

type ThirdPartyForm = {
  channel_type: string;
  external_product_id: string;
  external_sku_id: string;
  mapped_store_ids_text: string;
  mapped_goods_codes_text: string;
  settlement_mode: string;
};

type TemplateForm = {
  template_no: string;
  benefit_type: BenefitTemplateType;
  name: string;
  status: BenefitTemplateStatus;
  stock_total: number;
  stock_used: number;
  claim_limit_per_user: number;
  valid_from: string;
  valid_until: string;
  legacy_card_id: number | null;
  applicable_store_ids_text: string;
  applicable_room_type_ids_text: string;
  claim_channels_text: string;
  usage_time_ranges_text: string;
  claim_window: WindowForm;
  reservation_window: WindowForm;
  third_party_mapping: ThirdPartyForm;
};

const pageLoading = ref(false);
const dialogVisible = ref(false);
const saving = ref(false);
const usageLoading = ref(false);
const writeoffLoading = ref(false);
const anomalyLoading = ref(false);

const overview = ref<AdminBenefitOverviewResponse>({
  module: '',
  status: '',
  message: '',
  template_summary: {
    total: 0,
    active_total: 0,
    coupon_total: 0,
    stored_value_total: 0,
    third_party_total: 0,
  },
  usage_summary: {
    total: 0,
    writeoff_total: 0,
    grant_total: 0,
  },
  third_party_summary: {
    total: 0,
    success_total: 0,
    failed_total: 0,
  },
  concept_notes: [],
});
const items = ref<AdminBenefitTemplateSummary[]>([]);
const usageLogs = ref<AdminBenefitUsageLogItem[]>([]);
const writeoffLogs = ref<AdminBenefitWriteoffLogItem[]>([]);
const anomalies = ref<AdminBenefitAnomalyItem[]>([]);
const selectedDetail = ref<AdminBenefitTemplateDetail | null>(null);
const selectedTemplateId = ref<number | null>(null);

const filters = reactive({
  benefit_type: '',
  status: '',
  store_id: '',
  keyword: '',
});

const form = reactive<TemplateForm>(defaultForm());

const summaryCards = computed(() => [
  { label: '模板总数', value: overview.value.template_summary.total, hint: '统一管理平台卡券、储值卡与第三方券模板' },
  { label: '启用模板', value: overview.value.template_summary.active_total, hint: '可被用户端和商户端消费的规则模板' },
  { label: '核销成功', value: overview.value.third_party_summary.success_total, hint: '第三方券验证或核销成功记录' },
  { label: '异常项', value: anomalies.value.length, hint: '规则冲突、缺少预约时段或重复核销失败' },
]);

function defaultWindowForm(): WindowForm {
  return {
    mode: 'always',
    start_at: '',
    end_at: '',
    weekdays_text: '',
    daily_ranges_text: '',
    holiday_policy: 'include',
  };
}

function defaultThirdPartyForm(): ThirdPartyForm {
  return {
    channel_type: '',
    external_product_id: '',
    external_sku_id: '',
    mapped_store_ids_text: '',
    mapped_goods_codes_text: '',
    settlement_mode: '',
  };
}

function defaultForm(): TemplateForm {
  return {
    template_no: '',
    benefit_type: 'coupon',
    name: '',
    status: 'draft',
    stock_total: 0,
    stock_used: 0,
    claim_limit_per_user: 0,
    valid_from: '',
    valid_until: '',
    legacy_card_id: null,
    applicable_store_ids_text: '',
    applicable_room_type_ids_text: '',
    claim_channels_text: '',
    usage_time_ranges_text: '',
    claim_window: defaultWindowForm(),
    reservation_window: defaultWindowForm(),
    third_party_mapping: defaultThirdPartyForm(),
  };
}

function parseNumberList(text: string): number[] {
  return text
    .split(',')
    .map((item) => Number(item.trim()))
    .filter((item) => Number.isFinite(item) && item > 0);
}

function parseStringList(text: string): string[] {
  return text
    .split(',')
    .map((item) => item.trim())
    .filter(Boolean);
}

function parseRanges(text: string): Array<{ start: string; end: string }> {
  return text
    .split('\n')
    .map((line) => line.trim())
    .filter(Boolean)
    .map((line) => {
      const [start, end] = line.split('-').map((item) => item.trim());
      return { start: start || '', end: end || '' };
    })
    .filter((item) => item.start && item.end);
}

function rangesToText(ranges?: Array<{ start: string; end: string }>): string {
  return (ranges || []).map((item) => `${item.start} - ${item.end}`).join('\n');
}

function windowToForm(window?: BenefitRuleWindow | null): WindowForm {
  return {
    mode: window?.mode || 'always',
    start_at: window?.start_at || '',
    end_at: window?.end_at || '',
    weekdays_text: (window?.weekdays || []).join(', '),
    daily_ranges_text: rangesToText(window?.daily_ranges),
    holiday_policy: window?.holiday_policy || 'include',
  };
}

function thirdPartyToForm(snapshot?: BenefitRuleSnapshot): ThirdPartyForm {
  const mapping = snapshot?.third_party_mapping || {};
  return {
    channel_type: mapping.channel_type || '',
    external_product_id: mapping.external_product_id || '',
    external_sku_id: mapping.external_sku_id || '',
    mapped_store_ids_text: (mapping.mapped_store_ids || []).join(', '),
    mapped_goods_codes_text: (mapping.mapped_goods_codes || []).join(', '),
    settlement_mode: mapping.settlement_mode || '',
  };
}

function snapshotFromForm(): BenefitRuleSnapshot {
  return {
    claim_window: {
      mode: form.claim_window.mode,
      start_at: form.claim_window.start_at || null,
      end_at: form.claim_window.end_at || null,
      weekdays: parseNumberList(form.claim_window.weekdays_text),
      daily_ranges: parseRanges(form.claim_window.daily_ranges_text),
      holiday_policy: form.claim_window.holiday_policy,
    },
    reservation_window: {
      mode: form.reservation_window.mode,
      start_at: form.reservation_window.start_at || null,
      end_at: form.reservation_window.end_at || null,
      weekdays: parseNumberList(form.reservation_window.weekdays_text),
      daily_ranges: parseRanges(form.reservation_window.daily_ranges_text),
      holiday_policy: form.reservation_window.holiday_policy,
    },
    applicable_store_ids: parseNumberList(form.applicable_store_ids_text),
    applicable_room_type_ids: parseNumberList(form.applicable_room_type_ids_text),
    claim_channels: parseStringList(form.claim_channels_text),
    usage_time_ranges: parseRanges(form.usage_time_ranges_text),
    third_party_mapping: {
      channel_type: form.third_party_mapping.channel_type,
      external_product_id: form.third_party_mapping.external_product_id,
      external_sku_id: form.third_party_mapping.external_sku_id,
      mapped_store_ids: parseNumberList(form.third_party_mapping.mapped_store_ids_text),
      mapped_goods_codes: parseStringList(form.third_party_mapping.mapped_goods_codes_text),
      settlement_mode: form.third_party_mapping.settlement_mode,
    },
  };
}

function buildPayload(): AdminBenefitTemplatePayload {
  return {
    template_no: form.template_no || undefined,
    benefit_type: form.benefit_type,
    name: form.name,
    status: form.status,
    stock_total: form.stock_total,
    stock_used: form.stock_used,
    claim_limit_per_user: form.claim_limit_per_user,
    valid_from: form.valid_from || null,
    valid_until: form.valid_until || null,
    legacy_card_id: form.legacy_card_id || null,
    rule_snapshot: snapshotFromForm(),
  };
}

async function loadOverview(): Promise<void> {
  overview.value = await adminBenefitApi.overview();
}

async function loadList(): Promise<void> {
  const response = await adminBenefitApi.list({
    benefit_type: filters.benefit_type || undefined,
    status: filters.status || undefined,
    store_id: filters.store_id || undefined,
    keyword: filters.keyword || undefined,
  });
  items.value = response.items;
}

async function loadUsageLogs(): Promise<void> {
  usageLoading.value = true;
  try {
    usageLogs.value = (await adminBenefitApi.usageLogs({ template_id: selectedTemplateId.value || undefined, limit: 20 })).items;
  } finally {
    usageLoading.value = false;
  }
}

async function loadWriteoffLogs(): Promise<void> {
  writeoffLoading.value = true;
  try {
    writeoffLogs.value = (await adminBenefitApi.writeoffLogs({ template_id: selectedTemplateId.value || undefined, limit: 20 })).items;
  } finally {
    writeoffLoading.value = false;
  }
}

async function loadAnomalies(): Promise<void> {
  anomalyLoading.value = true;
  try {
    anomalies.value = (await adminBenefitApi.anomalies()).items;
  } finally {
    anomalyLoading.value = false;
  }
}

async function refreshAll(): Promise<void> {
  pageLoading.value = true;
  try {
    await Promise.all([loadOverview(), loadList(), loadUsageLogs(), loadWriteoffLogs(), loadAnomalies()]);
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '卡券规则中心加载失败');
  } finally {
    pageLoading.value = false;
  }
}

function resetForm(): void {
  Object.assign(form, defaultForm());
  selectedDetail.value = null;
  selectedTemplateId.value = null;
}

function openCreate(): void {
  resetForm();
  dialogVisible.value = true;
}

async function openEdit(item: AdminBenefitTemplateSummary): Promise<void> {
  try {
    const detail = await adminBenefitApi.detail(item.id);
    selectedTemplateId.value = detail.id;
    selectedDetail.value = detail;
    Object.assign(form, {
      template_no: detail.template_no,
      benefit_type: detail.benefit_type,
      name: detail.name,
      status: detail.status,
      stock_total: detail.stock_total,
      stock_used: detail.stock_used,
      claim_limit_per_user: detail.claim_limit_per_user,
      valid_from: detail.valid_from || '',
      valid_until: detail.valid_until || '',
      legacy_card_id: detail.legacy_card_id || null,
      applicable_store_ids_text: detail.applicable_store_ids.join(', '),
      applicable_room_type_ids_text: detail.applicable_room_type_ids.join(', '),
      claim_channels_text: (detail.rule_snapshot.claim_channels || []).join(', '),
      usage_time_ranges_text: rangesToText(detail.rule_snapshot.usage_time_ranges),
      claim_window: windowToForm(detail.rule_snapshot.claim_window),
      reservation_window: windowToForm(detail.rule_snapshot.reservation_window),
      third_party_mapping: thirdPartyToForm(detail.rule_snapshot),
    });
    dialogVisible.value = true;
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '模板详情加载失败');
  }
}

async function saveTemplate(): Promise<void> {
  saving.value = true;
  try {
    const payload = buildPayload();
    const detail = selectedTemplateId.value
      ? await adminBenefitApi.update(selectedTemplateId.value, payload)
      : await adminBenefitApi.create(payload);
    selectedTemplateId.value = detail.id;
    selectedDetail.value = detail;
    dialogVisible.value = false;
    ElMessage.success('模板已保存');
    await refreshAll();
  } catch (error) {
    console.error(error);
    ElMessage.error(error instanceof Error ? error.message : '模板保存失败');
  } finally {
    saving.value = false;
  }
}

function handleSearch(): void {
  void refreshAll();
}

function handleReset(): void {
  filters.benefit_type = '';
  filters.status = '';
  filters.store_id = '';
  filters.keyword = '';
  void refreshAll();
}

function validationTagType(status: string): 'success' | 'warning' | 'danger' {
  if (status === 'pass') return 'success';
  if (status === 'failed') return 'danger';
  return 'warning';
}

function statusTagType(status: BenefitTemplateStatus): 'success' | 'info' | 'warning' {
  if (status === 'active') return 'success';
  if (status === 'disabled') return 'info';
  return 'warning';
}

function typeLabel(type: BenefitTemplateType): string {
  return (
    {
      member_card: '会员卡',
      time_card: '时长卡',
      coupon: '优惠券',
      third_party_coupon: '第三方券',
    } as Record<string, string>
  )[type] || type;
}

onMounted(() => {
  void refreshAll();
});
</script>

<template>
  <div v-loading="pageLoading" class="benefit-page">
    <section class="page-hero">
      <div>
        <h1>卡券、储值与第三方券规则中心</h1>
        <p>统一管理模板、预约时段限制、适用门店房型、第三方映射和核销排查。</p>
      </div>
      <div class="hero-actions">
        <el-button :icon="RefreshRight" @click="refreshAll">刷新</el-button>
        <el-button type="primary" :icon="CirclePlus" @click="openCreate">新增模板</el-button>
      </div>
    </section>

    <div class="summary-grid">
      <article v-for="card in summaryCards" :key="card.label" class="summary-card">
        <span>{{ card.label }}</span>
        <strong>{{ card.value }}</strong>
        <small>{{ card.hint }}</small>
      </article>
    </div>

    <el-alert
      v-for="note in overview.concept_notes"
      :key="note"
      type="info"
      :closable="false"
      show-icon
      class="concept-alert"
      :title="note"
    />

    <el-card shadow="never" class="panel-card">
      <el-form :inline="true" class="toolbar">
        <el-form-item label="权益类型">
          <el-select v-model="filters.benefit_type" clearable placeholder="全部" style="width: 140px">
            <el-option label="会员卡" value="member_card" />
            <el-option label="时长卡" value="time_card" />
            <el-option label="优惠券" value="coupon" />
            <el-option label="第三方券" value="third_party_coupon" />
          </el-select>
        </el-form-item>
        <el-form-item label="状态">
          <el-select v-model="filters.status" clearable placeholder="全部" style="width: 120px">
            <el-option label="草稿" value="draft" />
            <el-option label="启用" value="active" />
            <el-option label="停用" value="disabled" />
          </el-select>
        </el-form-item>
        <el-form-item label="门店">
  <AdminStoreSelect v-model="filters.store_id" placeholder="全部门店" />
</el-form-item>
        <el-form-item label="关键字">
          <el-input v-model="filters.keyword" clearable placeholder="模板名称 / 编号" />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" @click="handleSearch">查询</el-button>
          <el-button @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>

      <el-table :data="items" border stripe>
        <el-table-column label="模板" min-width="220">
          <template #default="{ row }">
            <div class="template-name">
              <strong>{{ row.name }}</strong>
              <span>{{ row.template_no }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="类型" width="110">
          <template #default="{ row }">{{ typeLabel(row.benefit_type) }}</template>
        </el-table-column>
        <el-table-column label="状态" width="110">
          <template #default="{ row }">
            <el-tag :type="statusTagType(row.status)">{{ row.status }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="预约时段限制" min-width="220">
          <template #default="{ row }">
            <div class="rule-block">
              <span>模式：{{ row.reservation_window?.mode || 'always' }}</span>
              <span>门店：{{ row.applicable_store_ids.length ? row.applicable_store_ids.join(', ') : '未限制' }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="校验" width="120">
          <template #default="{ row }">
            <el-tag :type="validationTagType(row.validation.status)">{{ row.validation.status }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="第三方映射" min-width="180">
          <template #default="{ row }">
            {{ row.third_party_mapping?.channel_type || '无' }}
            <span v-if="row.third_party_mapping?.external_product_id">/ {{ row.third_party_mapping?.external_product_id }}</span>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="120">
          <template #default="{ row }">
            <el-button size="small" :icon="EditPen" @click="openEdit(row)">编辑</el-button>
          </template>
        </el-table-column>
      </el-table>
    </el-card>

    <div class="two-column-grid">
      <el-card shadow="never" class="panel-card">
        <template #header>
          <div class="panel-header">
            <span>使用记录</span>
            <el-button text :icon="RefreshRight" @click="loadUsageLogs">刷新</el-button>
          </div>
        </template>
        <el-table v-loading="usageLoading" :data="usageLogs" border>
          <el-table-column prop="usage_no" label="记录号" min-width="150" />
          <el-table-column prop="template_name" label="模板" min-width="140" />
          <el-table-column prop="action_type" label="动作" width="100" />
          <el-table-column prop="source_module" label="来源模块" width="120" />
          <el-table-column prop="source_no" label="业务号" min-width="140" />
          <el-table-column prop="occurred_at" label="发生时间" min-width="170" />
        </el-table>
      </el-card>

      <el-card shadow="never" class="panel-card">
        <template #header>
          <div class="panel-header">
            <span>核销记录</span>
            <el-button text :icon="RefreshRight" @click="loadWriteoffLogs">刷新</el-button>
          </div>
        </template>
        <el-table v-loading="writeoffLoading" :data="writeoffLogs" border>
          <el-table-column prop="log_no" label="核销日志号" min-width="150" />
          <el-table-column prop="channel_type" label="渠道" width="120" />
          <el-table-column prop="voucher_code" label="券码" min-width="160" />
          <el-table-column label="结果" width="100">
            <template #default="{ row }">
              <el-tag :type="row.successful ? 'success' : 'danger'">{{ row.successful ? '成功' : '失败' }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="store_name" label="门店" min-width="140" />
          <el-table-column prop="occurred_at" label="发生时间" min-width="170" />
        </el-table>
      </el-card>
    </div>

    <el-card shadow="never" class="panel-card">
      <template #header>
        <div class="panel-header">
          <span>异常规则排查</span>
          <el-button text :icon="Warning" @click="loadAnomalies">刷新</el-button>
        </div>
      </template>
      <el-table v-loading="anomalyLoading" :data="anomalies" border>
        <el-table-column prop="template_name" label="模板" min-width="180" />
        <el-table-column prop="benefit_type" label="类型" width="140" />
        <el-table-column prop="level" label="级别" width="100">
          <template #default="{ row }">
            <el-tag :type="row.level === 'critical' ? 'danger' : row.level === 'warning' ? 'warning' : 'info'">
              {{ row.level }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="code" label="编码" min-width="180" />
        <el-table-column prop="message" label="说明" min-width="320" />
        <el-table-column prop="source" label="来源" width="140" />
      </el-table>
    </el-card>

    <el-dialog v-model="dialogVisible" :title="selectedTemplateId ? '编辑模板' : '新增模板'" width="1120px">
      <el-form label-width="130px" class="template-form">
        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="模板编号">
              <el-input v-model="form.template_no" placeholder="为空时自动生成" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="模板名称">
              <el-input v-model="form.name" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="权益类型">
              <el-select v-model="form.benefit_type">
                <el-option label="会员卡" value="member_card" />
                <el-option label="时长卡" value="time_card" />
                <el-option label="优惠券" value="coupon" />
                <el-option label="第三方券" value="third_party_coupon" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="模板状态">
              <el-select v-model="form.status">
                <el-option label="草稿" value="draft" />
                <el-option label="启用" value="active" />
                <el-option label="停用" value="disabled" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="库存总量">
              <el-input-number v-model="form.stock_total" :min="0" controls-position="right" />
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="已用库存">
              <el-input-number v-model="form.stock_used" :min="0" controls-position="right" />
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="每人限领">
              <el-input-number v-model="form.claim_limit_per_user" :min="0" controls-position="right" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="模板有效期开始">
              <el-date-picker v-model="form.valid_from" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="模板有效期结束">
              <el-date-picker v-model="form.valid_until" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="旧卡映射门店">
              <el-input-number v-model="form.legacy_card_id" :min="1" controls-position="right" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="适用门店 IDs">
              <el-input v-model="form.applicable_store_ids_text" placeholder="如 1,2,3" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="适用房型 IDs">
              <el-input v-model="form.applicable_room_type_ids_text" placeholder="如 11,12" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="领取渠道">
              <el-input v-model="form.claim_channels_text" placeholder="如 miniapp, h5, merchant" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="适用预约时段">
              <el-input
                v-model="form.usage_time_ranges_text"
                type="textarea"
                :rows="3"
                placeholder="每行一段，格式 09:00 - 12:00"
              />
            </el-form-item>
          </el-col>
        </el-row>

        <div class="section-grid">
          <section class="section-card">
            <h3>领取时间限制</h3>
            <el-form label-width="110px">
              <el-form-item label="模式">
                <el-input v-model="form.claim_window.mode" placeholder="always / fixed / periodic" />
              </el-form-item>
              <el-form-item label="开始时间">
                <el-date-picker v-model="form.claim_window.start_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" />
              </el-form-item>
              <el-form-item label="结束时间">
                <el-date-picker v-model="form.claim_window.end_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" />
              </el-form-item>
              <el-form-item label="星期限制">
                <el-input v-model="form.claim_window.weekdays_text" placeholder="如 1,2,3,4,5" />
              </el-form-item>
              <el-form-item label="日时段">
                <el-input v-model="form.claim_window.daily_ranges_text" type="textarea" :rows="3" placeholder="每行一段，格式 10:00 - 18:00" />
              </el-form-item>
            </el-form>
          </section>

          <section class="section-card">
            <h3>可预约时间限制</h3>
            <el-form label-width="110px">
              <el-form-item label="模式">
                <el-input v-model="form.reservation_window.mode" placeholder="always / fixed / periodic" />
              </el-form-item>
              <el-form-item label="开始时间">
                <el-date-picker v-model="form.reservation_window.start_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" />
              </el-form-item>
              <el-form-item label="结束时间">
                <el-date-picker v-model="form.reservation_window.end_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" />
              </el-form-item>
              <el-form-item label="星期限制">
                <el-input v-model="form.reservation_window.weekdays_text" placeholder="如 5,6,7" />
              </el-form-item>
              <el-form-item label="日时段">
                <el-input v-model="form.reservation_window.daily_ranges_text" type="textarea" :rows="3" placeholder="每行一段，格式 20:00 - 23:59" />
              </el-form-item>
            </el-form>
          </section>
        </div>

        <section class="section-card">
          <h3>第三方券映射</h3>
          <el-row :gutter="16">
            <el-col :span="8">
              <el-form-item label="渠道类型">
                <el-input v-model="form.third_party_mapping.channel_type" placeholder="meituan_coupon / douyin_coupon" />
              </el-form-item>
            </el-col>
            <el-col :span="8">
              <el-form-item label="商品 ID">
                <el-input v-model="form.third_party_mapping.external_product_id" />
              </el-form-item>
            </el-col>
            <el-col :span="8">
              <el-form-item label="SKU ID">
                <el-input v-model="form.third_party_mapping.external_sku_id" />
              </el-form-item>
            </el-col>
            <el-col :span="12">
              <el-form-item label="映射门店 IDs">
                <el-input v-model="form.third_party_mapping.mapped_store_ids_text" placeholder="如 2,3,5" />
              </el-form-item>
            </el-col>
            <el-col :span="12">
              <el-form-item label="映射商品编码">
                <el-input v-model="form.third_party_mapping.mapped_goods_codes_text" placeholder="如 MT1001,DY2001" />
              </el-form-item>
            </el-col>
            <el-col :span="12">
              <el-form-item label="结算模式">
                <el-input v-model="form.third_party_mapping.settlement_mode" placeholder="manual / channel_settle" />
              </el-form-item>
            </el-col>
          </el-row>
        </section>

        <el-alert
          v-if="selectedDetail?.validation"
          class="validation-alert"
          :type="selectedDetail.validation.status === 'pass' ? 'success' : 'warning'"
          :closable="false"
          show-icon
          :title="selectedDetail.validation.status === 'pass' ? '当前模板校验通过' : '当前模板存在规则问题'"
        >
          <template #default>
            <div v-for="issue in selectedDetail.validation.issues" :key="`${issue.code}-${issue.message}`">
              {{ issue.level }}：{{ issue.message }}
            </div>
          </template>
        </el-alert>

        <div v-if="selectedDetail" class="detail-grid">
          <el-card shadow="never">
            <template #header><span>适用门店绑定</span></template>
            <el-table :data="selectedDetail.bindings.stores" border>
              <el-table-column prop="id" label="门店 ID" width="100" />
              <el-table-column prop="name" label="门店名称" min-width="160" />
              <el-table-column prop="status" label="状态" width="120" />
            </el-table>
          </el-card>
          <el-card shadow="never">
            <template #header><span>第三方门店映射</span></template>
            <el-table :data="selectedDetail.bindings.third_party_stores" border>
              <el-table-column prop="store_id" label="门店 ID" width="100" />
              <el-table-column prop="channel" label="渠道" width="120" />
              <el-table-column prop="binding_status" label="绑定状态" width="120" />
              <el-table-column prop="external_store_id" label="外部门店号" min-width="160" />
            </el-table>
          </el-card>
        </div>
      </el-form>

      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="saveTemplate">保存模板</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped>
.benefit-page {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.page-hero,
.hero-actions,
.panel-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

.page-hero h1 {
  margin: 0;
  color: #111827;
  font-size: 24px;
}

.page-hero p {
  margin: 8px 0 0;
  color: #667085;
}

.summary-grid,
.two-column-grid,
.section-grid,
.detail-grid {
  display: grid;
  gap: 12px;
}

.summary-grid {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.two-column-grid,
.section-grid,
.detail-grid {
  grid-template-columns: repeat(2, minmax(0, 1fr));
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
  color: #111827;
  font-size: 26px;
}

.summary-card small {
  display: block;
  margin-top: 6px;
  color: #98a2b3;
}

.concept-alert {
  margin-top: -6px;
}

.panel-card {
  border-radius: 8px;
}

.toolbar {
  margin-bottom: 12px;
}

.template-name,
.rule-block {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.template-name span {
  color: #98a2b3;
  font-size: 12px;
}

.template-form :deep(.el-select),
.template-form :deep(.el-date-editor) {
  width: 100%;
}

.section-card {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 16px;
}

.section-card h3 {
  margin: 0 0 14px;
  color: #111827;
  font-size: 16px;
}

.validation-alert {
  margin-top: 12px;
}

@media (max-width: 1200px) {
  .summary-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 960px) {
  .summary-grid,
  .two-column-grid,
  .section-grid,
  .detail-grid {
    grid-template-columns: 1fr;
  }

  .page-hero {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
