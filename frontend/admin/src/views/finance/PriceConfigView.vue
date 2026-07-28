<script setup lang="ts">
import {
  CirclePlus,
  EditPen,
  RefreshRight,
  Search,
  Tickets,
} from '@element-plus/icons-vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import AdminStoreSelect from '@/components/common/AdminStoreSelect.vue';
import adminPriceApi from '@/api/prices';
import type {
  AdminDepositRule,
  AdminPackagePrice,
  AdminPricePreviewResponse,
  AdminPriceRule,
  AdminPriceRuleDetail,
  AdminPriceRulePayload,
  AdminPriceSegment,
  AdminPriceValidationResult,
  AdminSpecialDayPrice,
} from '@/api/prices';

type PriceFormState = {
  price_rule: AdminPriceRule;
  segments: AdminPriceSegment[];
  deposit_rules: AdminDepositRule[];
  package_prices: AdminPackagePrice[];
  special_day_prices: AdminSpecialDayPrice[];
};

type PreviewDeposit = {
  deposit_amount?: string;
  deposit_mode?: string;
  waived?: boolean;
};

const route = useRoute();
const loading = ref(false);
const saving = ref(false);
const previewing = ref(false);
const dialogVisible = ref(false);
const items = ref<AdminPriceRule[]>([]);
const total = ref(0);
const selectedRule = ref<AdminPriceRuleDetail | null>(null);
const validation = ref<AdminPriceValidationResult | null>(null);
const previewResult = ref<AdminPricePreviewResponse | null>(null);

const filters = reactive({
  store_id: '',
  scope_type: '',
  business_type: '',
});

const form = reactive<PriceFormState>({
  price_rule: defaultRule(),
  segments: [defaultSegment()],
  deposit_rules: [defaultDeposit()],
  package_prices: [],
  special_day_prices: [],
});

const previewForm = reactive({
  store_id: 0,
  category_id: undefined as number | undefined,
  room_id: undefined as number | undefined,
  business_type: 'general',
  start_at: '',
  duration_minutes: 60,
  selected_package_id: undefined as number | undefined,
});

const scopedStoreId = computed(() => {
  const raw = route.query.store_id;
  const value = Array.isArray(raw) ? raw[0] : raw;
  return value ? String(value) : '';
});

const summaryCards = computed(() => [
  { label: '规则数量', value: total.value, hint: '当前筛选条件下的价格规则' },
  { label: '已启用', value: items.value.filter((item) => item.enabled).length, hint: '可被试算命中的规则' },
  { label: '门店规则', value: items.value.filter((item) => item.scope_type === 'store').length, hint: '基础收费模板' },
  { label: '房间覆盖', value: items.value.filter((item) => item.scope_type === 'room').length, hint: '独立房间价格' },
]);

const previewDeposit = computed<PreviewDeposit>(() => {
  const deposit = previewResult.value?.result.deposit;
  return typeof deposit === 'object' && deposit !== null ? deposit as PreviewDeposit : {};
});

function defaultRule(): AdminPriceRule {
  const storeId = Number(filters.store_id || scopedStoreId.value || 0) || null;
  return {
    scope_type: 'store',
    store_id: storeId,
    category_id: null,
    room_id: null,
    business_type: 'general',
    version: 1,
    effective_from: '',
    effective_to: '',
    enabled: true,
    priority: 0,
    meta: { publish_status: 'draft' },
  };
}

function defaultSegment(): AdminPriceSegment {
  return {
    start_time: '00:00:00',
    end_time: '00:00:00',
    hourly_price: '30.00',
    price_per_second_cent: '0.8333',
    deposit_amount: '0.00',
    minimum_charge_amount: '0.00',
    minimum_charge_duration_seconds: 0,
    waiver_duration_minutes: [],
    sort_order: 0,
    meta: { enabled: true },
  };
}

function defaultDeposit(): AdminDepositRule {
  return {
    deposit_amount: '0.00',
    deposit_mode: 'not_required',
    waiver_duration_minutes: [],
    waiver_package_ids: [],
    enabled: true,
  };
}

function buildPayload(): AdminPriceRulePayload {
  return {
    price_rule: {
      ...form.price_rule,
      effective_from: form.price_rule.effective_from || null,
      effective_to: form.price_rule.effective_to || null,
    },
    segments: form.segments.map((item) => ({ ...item })),
    deposit_rules: form.deposit_rules.map((item) => ({ ...item })),
    package_prices: form.package_prices.map((item) => ({ ...item })),
    special_day_prices: form.special_day_prices.map((item) => ({ ...item })),
  };
}

function scopeLabel(scope: string): string {
  return ({ store: '门店', category: '房型', room: '房间' } as Record<string, string>)[scope] || scope;
}

function publishStatus(row: AdminPriceRule): string {
  const meta = row.meta || {};
  const value = String(meta.publish_status || 'draft');
  return ({ draft: '草稿', published: '已发布' } as Record<string, string>)[value] || value;
}

function statusType(enabled?: boolean): 'success' | 'info' {
  return enabled ? 'success' : 'info';
}

async function loadList(): Promise<void> {
  loading.value = true;
  try {
    const response = await adminPriceApi.list({
      store_id: filters.store_id || undefined,
      scope_type: filters.scope_type || undefined,
      business_type: filters.business_type || undefined,
    });
    items.value = response.items;
    total.value = response.total;
  } catch (error) {
    console.error(error);
    ElMessage.error('价格规则加载失败');
  } finally {
    loading.value = false;
  }
}

function resetForm(): void {
  selectedRule.value = null;
  validation.value = null;
  Object.assign(form.price_rule, defaultRule());
  form.segments = [defaultSegment()];
  form.deposit_rules = [defaultDeposit()];
  form.package_prices = [];
  form.special_day_prices = [];
}

function openCreate(): void {
  resetForm();
  dialogVisible.value = true;
}

async function openEdit(ruleId: number): Promise<void> {
  try {
    const detail = await adminPriceApi.detail(ruleId);
    selectedRule.value = detail;
    validation.value = detail.validation || null;
    Object.assign(form.price_rule, {
      id: detail.id,
      rule_no: detail.rule_no,
      scope_type: detail.scope_type,
      store_id: detail.store_id ?? null,
      category_id: detail.category_id ?? null,
      room_id: detail.room_id ?? null,
      business_type: detail.business_type,
      version: detail.version,
      effective_from: detail.effective_from || '',
      effective_to: detail.effective_to || '',
      enabled: detail.enabled,
      priority: detail.priority,
      meta: detail.meta || { publish_status: 'draft' },
    });
    form.segments = detail.segments.length ? detail.segments.map((item) => ({ ...item })) : [defaultSegment()];
    form.deposit_rules = detail.deposit_rules.length ? detail.deposit_rules.map((item) => ({ ...item })) : [defaultDeposit()];
    form.package_prices = detail.package_prices.map((item) => ({ ...item }));
    form.special_day_prices = detail.special_day_prices.map((item) => ({ ...item }));
    dialogVisible.value = true;
  } catch (error) {
    console.error(error);
    ElMessage.error('价格规则详情加载失败');
  }
}

function normalizeScope(): void {
  if (form.price_rule.scope_type === 'store') {
    form.price_rule.category_id = null;
    form.price_rule.room_id = null;
  }
  if (form.price_rule.scope_type === 'category') {
    form.price_rule.room_id = null;
  }
}

async function validateDraft(): Promise<void> {
  normalizeScope();
  try {
    validation.value = await adminPriceApi.validate({
      ...buildPayload(),
      ignore_rule_id: selectedRule.value?.id,
    });
    if (validation.value.status === 'pass') {
      ElMessage.success('冲突校验通过');
    } else {
      ElMessage.warning('冲突校验发现问题');
    }
  } catch (error) {
    console.error(error);
    ElMessage.error('冲突校验失败');
  }
}

async function saveRule(): Promise<void> {
  normalizeScope();
  saving.value = true;
  try {
    const payload = buildPayload();
    const response = selectedRule.value?.id
      ? await adminPriceApi.update(selectedRule.value.id, payload)
      : await adminPriceApi.create(payload);
    selectedRule.value = response;
    validation.value = response.validation || null;
    ElMessage.success('价格规则已保存');
    dialogVisible.value = false;
    await loadList();
  } catch (error) {
    console.error(error);
    ElMessage.error('保存失败，请先处理冲突校验问题');
  } finally {
    saving.value = false;
  }
}

async function publishRule(ruleId: number): Promise<void> {
  try {
    await ElMessageBox.confirm('确认发布该价格版本？发布后可被试算和业务链路命中。', '发布价格规则', {
      type: 'warning',
      confirmButtonText: '发布',
      cancelButtonText: '取消',
    });
    await adminPriceApi.publish(ruleId);
    ElMessage.success('价格规则已发布');
    await loadList();
  } catch (error) {
    if (error !== 'cancel') console.error(error);
  }
}

async function runPreview(): Promise<void> {
  if (!previewForm.store_id || !previewForm.start_at) {
    ElMessage.warning('请填写门店 ID 和开始时间');
    return;
  }
  previewing.value = true;
  try {
    previewResult.value = await adminPriceApi.preview({
      store_id: previewForm.store_id,
      category_id: previewForm.category_id || null,
      room_id: previewForm.room_id || null,
      business_type: previewForm.business_type,
      start_at: previewForm.start_at,
      duration_minutes: previewForm.duration_minutes,
      selected_package_id: previewForm.selected_package_id || null,
    });
    ElMessage.success('价格试算完成');
  } catch (error) {
    console.error(error);
    ElMessage.error('价格试算失败，当前范围可能没有可用价格规则');
  } finally {
    previewing.value = false;
  }
}

function addSegment(): void {
  form.segments.push({ ...defaultSegment(), sort_order: form.segments.length });
}

function removeSegment(index: number): void {
  form.segments.splice(index, 1);
  if (form.segments.length === 0) {
    form.segments.push(defaultSegment());
  }
}

function addPackage(): void {
  form.package_prices.push({
    plan_name: '包时套餐',
    duration_minutes: 120,
    sale_price: '58.00',
    enabled: true,
    sort_order: form.package_prices.length,
  });
}

function removePackage(index: number): void {
  form.package_prices.splice(index, 1);
}

function addSpecialDay(): void {
  form.special_day_prices.push({
    rule_type: 'calendar_date',
    rule_value: '',
    override_base_duration_minutes: null,
    override_base_price: null,
    override_over_price: null,
    enabled: true,
  });
}

function removeSpecialDay(index: number): void {
  form.special_day_prices.splice(index, 1);
}

function handleReset(): void {
  filters.store_id = scopedStoreId.value;
  filters.scope_type = '';
  filters.business_type = '';
  void loadList();
}

watch(scopedStoreId, (value) => {
  filters.store_id = value;
  previewForm.store_id = Number(value || 0);
  void loadList();
}, { immediate: true });

onMounted(() => {
  filters.store_id = scopedStoreId.value;
  previewForm.store_id = Number(scopedStoreId.value || 0);
});
</script>

<template>
  <div class="price-page">
    <section class="page-hero">
      <div>
        <h1>收费与价格中心</h1>
        <p>统一维护基础收费、分时段价格、包时套餐、押金、节假日规则、房间独立覆盖和价格试算。</p>
      </div>
      <div class="hero-actions">
        <el-button :icon="RefreshRight" @click="loadList">刷新</el-button>
        <el-button type="primary" :icon="CirclePlus" @click="openCreate">新增价格规则</el-button>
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
        <el-form-item label="范围">
          <el-select v-model="filters.scope_type" clearable placeholder="全部" style="width: 140px">
            <el-option label="门店" value="store" />
            <el-option label="房型" value="category" />
            <el-option label="房间" value="room" />
          </el-select>
        </el-form-item>
        <el-form-item label="业态">
          <el-input v-model="filters.business_type" clearable placeholder="例如：general" />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :icon="Search" :loading="loading" @click="loadList">查询</el-button>
          <el-button @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>

      <el-table v-loading="loading" :data="items" border stripe>
        <el-table-column label="规则" min-width="200">
          <template #default="{ row }">
            <div class="rule-name">
              <strong>{{ row.rule_no || `规则 ${row.id}` }}</strong>
              <span>{{ scopeLabel(row.scope_type) }} / {{ row.business_type }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="作用对象" min-width="180">
          <template #default="{ row }">
            门店 {{ row.store_id || '-' }} / 房型 {{ row.category_id || '-' }} / 房间 {{ row.room_id || '-' }}
          </template>
        </el-table-column>
        <el-table-column prop="version" label="版本" width="90" />
        <el-table-column label="状态" width="120">
          <template #default="{ row }">
            <el-tag :type="statusType(row.enabled)">{{ row.enabled ? '启用' : '停用' }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="发布" width="120">
          <template #default="{ row }">
            <el-tag>{{ publishStatus(row) }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="生效时间" min-width="240">
          <template #default="{ row }">{{ row.effective_from || '立即' }} 至 {{ row.effective_to || '长期' }}</template>
        </el-table-column>
        <el-table-column label="操作" width="240">
          <template #default="{ row }">
            <el-button size="small" :icon="EditPen" @click="openEdit(row.id)">编辑</el-button>
            <el-button size="small" :icon="Tickets" @click="publishRule(row.id)">发布</el-button>
          </template>
        </el-table-column>
      </el-table>
    </el-card>

    <el-card shadow="never" class="panel-card">
      <template #header><span>价格试算</span></template>
      <el-form :inline="true" class="toolbar">
        <el-form-item label="门店 ID">
          <el-input-number v-model="previewForm.store_id" :min="1" controls-position="right" />
        </el-form-item>
        <el-form-item label="房型 ID">
          <el-input-number v-model="previewForm.category_id" :min="1" controls-position="right" />
        </el-form-item>
        <el-form-item label="房间 ID">
          <el-input-number v-model="previewForm.room_id" :min="1" controls-position="right" />
        </el-form-item>
        <el-form-item label="业态">
          <el-input v-model="previewForm.business_type" />
        </el-form-item>
        <el-form-item label="开始时间">
          <el-date-picker v-model="previewForm.start_at" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" />
        </el-form-item>
        <el-form-item label="时长">
          <el-input-number v-model="previewForm.duration_minutes" :min="1" controls-position="right" />
        </el-form-item>
        <el-form-item label="套餐 ID">
          <el-input-number v-model="previewForm.selected_package_id" :min="1" controls-position="right" />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" :loading="previewing" @click="runPreview">开始试算</el-button>
        </el-form-item>
      </el-form>
      <el-descriptions v-if="previewResult" border :column="3" class="preview-box">
        <el-descriptions-item label="基础金额">{{ previewResult.result.base_amount || '-' }}</el-descriptions-item>
        <el-descriptions-item label="最低消费">{{ previewResult.result.minimum_charge_amount || '-' }}</el-descriptions-item>
        <el-descriptions-item label="最终金额">{{ previewResult.result.final_amount || '-' }}</el-descriptions-item>
        <el-descriptions-item label="押金">{{ previewDeposit.deposit_amount || '-' }}</el-descriptions-item>
        <el-descriptions-item label="命中规则">{{ previewResult.result.price_rule_id || '-' }}</el-descriptions-item>
        <el-descriptions-item label="命中套餐">{{ previewResult.result.package_price_id || '-' }}</el-descriptions-item>
      </el-descriptions>
    </el-card>

    <el-dialog v-model="dialogVisible" title="价格规则" width="1080px">
      <el-form label-width="110px" class="price-form">
        <el-row :gutter="16">
          <el-col :span="6">
            <el-form-item label="规则编号"><el-input v-model="form.price_rule.rule_no" placeholder="自动生成" /></el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="范围">
              <el-select v-model="form.price_rule.scope_type" @change="normalizeScope">
                <el-option label="门店" value="store" />
                <el-option label="房型" value="category" />
                <el-option label="房间" value="room" />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="门店 ID"><el-input-number v-model="form.price_rule.store_id" :min="1" controls-position="right" /></el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="房型 ID"><el-input-number v-model="form.price_rule.category_id" :min="1" controls-position="right" /></el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="房间 ID"><el-input-number v-model="form.price_rule.room_id" :min="1" controls-position="right" /></el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="业态"><el-input v-model="form.price_rule.business_type" /></el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="版本"><el-input-number v-model="form.price_rule.version" :min="1" controls-position="right" /></el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="优先级"><el-input-number v-model="form.price_rule.priority" :min="0" controls-position="right" /></el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="生效开始"><el-date-picker v-model="form.price_rule.effective_from" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" /></el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="生效结束"><el-date-picker v-model="form.price_rule.effective_to" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" /></el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="启用"><el-switch v-model="form.price_rule.enabled" /></el-form-item>
          </el-col>
        </el-row>
      </el-form>

      <div class="section-heading">
        <strong>分时段价格</strong>
        <el-button size="small" :icon="CirclePlus" @click="addSegment">添加时段</el-button>
      </div>
      <el-table :data="form.segments" border>
        <el-table-column label="开始" width="150">
          <template #default="{ row }"><el-time-picker v-model="row.start_time" value-format="HH:mm:ss" format="HH:mm" /></template>
        </el-table-column>
        <el-table-column label="结束" width="150">
          <template #default="{ row }"><el-time-picker v-model="row.end_time" value-format="HH:mm:ss" format="HH:mm" /></template>
        </el-table-column>
        <el-table-column label="小时价" width="150">
          <template #default="{ row }"><el-input v-model="row.hourly_price" /></template>
        </el-table-column>
        <el-table-column label="最低消费" width="150">
          <template #default="{ row }"><el-input v-model="row.minimum_charge_amount" /></template>
        </el-table-column>
        <el-table-column label="押金" width="150">
          <template #default="{ row }"><el-input v-model="row.deposit_amount" /></template>
        </el-table-column>
        <el-table-column label="排序" width="120">
          <template #default="{ row }"><el-input-number v-model="row.sort_order" :min="0" controls-position="right" /></template>
        </el-table-column>
        <el-table-column label="操作" width="90">
          <template #default="{ $index }"><el-button text type="danger" @click="removeSegment($index)">删除</el-button></template>
        </el-table-column>
      </el-table>

      <div class="section-grid">
        <section>
          <div class="section-heading"><strong>押金规则</strong></div>
          <el-table :data="form.deposit_rules" border>
            <el-table-column label="金额">
              <template #default="{ row }"><el-input v-model="row.deposit_amount" /></template>
            </el-table-column>
            <el-table-column label="模式">
              <template #default="{ row }"><el-input v-model="row.deposit_mode" /></template>
            </el-table-column>
            <el-table-column label="启用" width="90">
              <template #default="{ row }"><el-switch v-model="row.enabled" /></template>
            </el-table-column>
          </el-table>
        </section>
        <section>
          <div class="section-heading">
            <strong>包时套餐</strong>
            <el-button size="small" @click="addPackage">添加</el-button>
          </div>
          <el-table :data="form.package_prices" border>
            <el-table-column label="名称">
              <template #default="{ row }"><el-input v-model="row.plan_name" /></template>
            </el-table-column>
            <el-table-column label="分钟" width="110">
              <template #default="{ row }"><el-input-number v-model="row.duration_minutes" :min="1" controls-position="right" /></template>
            </el-table-column>
            <el-table-column label="售价" width="120">
              <template #default="{ row }"><el-input v-model="row.sale_price" /></template>
            </el-table-column>
            <el-table-column label="操作" width="90">
              <template #default="{ $index }"><el-button text type="danger" @click="removePackage($index)">删除</el-button></template>
            </el-table-column>
          </el-table>
        </section>
      </div>

      <div class="section-heading">
        <strong>节假日 / 特殊日规则</strong>
        <el-button size="small" @click="addSpecialDay">添加特殊日</el-button>
      </div>
      <el-table :data="form.special_day_prices" border>
        <el-table-column label="类型" width="160">
          <template #default="{ row }">
            <el-select v-model="row.rule_type">
              <el-option label="星期" value="weekday" />
              <el-option label="每月日期" value="month_day" />
              <el-option label="指定日期" value="calendar_date" />
            </el-select>
          </template>
        </el-table-column>
        <el-table-column label="值">
          <template #default="{ row }"><el-input v-model="row.rule_value" placeholder="如 2026-10-01 或 1" /></template>
        </el-table-column>
        <el-table-column label="基础分钟" width="140">
          <template #default="{ row }"><el-input-number v-model="row.override_base_duration_minutes" :min="1" controls-position="right" /></template>
        </el-table-column>
        <el-table-column label="基础价" width="140">
          <template #default="{ row }"><el-input v-model="row.override_base_price" /></template>
        </el-table-column>
        <el-table-column label="超时价" width="140">
          <template #default="{ row }"><el-input v-model="row.override_over_price" /></template>
        </el-table-column>
        <el-table-column label="操作" width="90">
          <template #default="{ $index }"><el-button text type="danger" @click="removeSpecialDay($index)">删除</el-button></template>
        </el-table-column>
      </el-table>

      <el-alert
        v-if="validation"
        class="validation-box"
        :type="validation.status === 'pass' ? 'success' : 'warning'"
        show-icon
        :closable="false"
        :title="validation.status === 'pass' ? '冲突校验通过' : '冲突校验发现问题'"
      >
        <template #default>
          <div v-if="validation.issues.length === 0">当前规则未发现冲突。</div>
          <div v-for="issue in validation.issues" :key="`${issue.code}-${issue.message}`">{{ issue.level }}：{{ issue.message }}</div>
        </template>
      </el-alert>

      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button @click="validateDraft">冲突校验</el-button>
        <el-button type="primary" :loading="saving" @click="saveRule">保存</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<style scoped>
.price-page {
  display: flex;
  flex-direction: column;
  gap: 18px;
}

.page-hero,
.hero-actions,
.section-heading {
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
  color: #111827;
  font-size: 26px;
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

.rule-name {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.rule-name span {
  color: #98a2b3;
  font-size: 12px;
}

.price-form :deep(.el-select),
.price-form :deep(.el-date-editor) {
  width: 100%;
}

.section-heading {
  margin: 16px 0 10px;
}

.section-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 14px;
}

.preview-box,
.validation-box {
  margin-top: 14px;
}

@media (max-width: 960px) {
  .summary-grid,
  .section-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .page-hero {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
