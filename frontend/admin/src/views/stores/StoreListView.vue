<script setup lang="ts">
import {
  Check,
  CirclePlus,
  EditPen,
  Location,
  Refresh,
  Search,
  Switch,
  View,
} from '@element-plus/icons-vue';
import { ElMessage, ElMessageBox } from 'element-plus';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, shallowRef, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import adminStoreApi from '@/api/stores';
import type {
  StoreBusinessHourItem,
  StoreDetailResponse,
  StoreFeatureFlagItem,
  StoreGroupBuyingSettings,
  StoreImageItem,
  StoreInitializationJobResponse,
  StoreInitializationPreview,
  StoreListFilter,
  StoreStatusPayload,
  StoreSummary,
  StoreThirdPartyBindingPayload,
  StoreUpsertPayload,
  StoreWifiInfo,
} from '@/api/types/store';

type StoreViewMode = 'list' | 'detail' | 'create' | 'edit';
type DetailTab = 'overview' | 'basic' | 'hours' | 'features' | 'media' | 'bindings' | 'group-buying' | 'initialization' | 'logs';
type RegionNode = {
  label: string;
  value: string;
  children?: RegionNode[];
};
type ReverseGeocodeAddress = {
  state?: string;
  province?: string;
  city?: string;
  municipality?: string;
  county?: string;
  district?: string;
  suburb?: string;
  town?: string;
  village?: string;
  road?: string;
  house_number?: string;
  neighbourhood?: string;
  quarter?: string;
  amenity?: string;
};
type ReverseGeocodeResponse = {
  display_name?: string;
  address?: ReverseGeocodeAddress;
};

const route = useRoute();
const router = useRouter();

const listLoading = ref(false);
const detailLoading = ref(false);
const savingStore = ref(false);
const savingHours = ref(false);
const savingFeatures = ref(false);
const savingMedia = ref(false);
const savingBindings = ref(false);
const savingGroupBuying = ref(false);
const initializationLoading = ref(false);
const items = ref<StoreSummary[]>([]);
const total = ref(0);
const supportedBusinessTypes = ref<string[]>(['general', 'table_tennis', 'chess_card']);
const detail = ref<StoreDetailResponse | null>(null);
const businessHoursDraft = ref<StoreBusinessHourItem[]>([]);
const featureFlagsDraft = ref<StoreFeatureFlagItem[]>([]);
const imageDraft = ref<StoreImageItem[]>([]);
const bindingDraft = ref<StoreThirdPartyBindingPayload[]>([]);
const groupBuyingDraft = ref<StoreGroupBuyingSettings>({
  store_id: 0,
  platform_group_buying: {
    enabled: false,
    sale_status: 'draft',
    display_name: '',
    product_title: '',
    booking_notice: '',
    applicable_business_types: [],
    support_reservation: true,
    support_walk_in: false,
    support_renewal: false,
    support_refund_sync: false,
  },
  third_party_group_buying: {
    enabled: true,
    auto_sync_inventory: false,
    auto_sync_writeoff: true,
    channels: [],
  },
});
const initializationPreview = ref<StoreInitializationPreview | null>(null);
const initializationJob = ref<StoreInitializationJobResponse | null>(null);
const activeDetailTab = ref<DetailTab>('overview');
const coordinateDialogVisible = ref(false);
const mapContainerRef = ref<HTMLDivElement | null>(null);
const mapInstance = shallowRef<L.Map | null>(null);
const mapMarker = shallowRef<L.Marker | null>(null);
const coordinateDraft = reactive({
  lat: '',
  lng: '',
});
const coordinateSearchKeyword = ref('');
const coordinateSearching = ref(false);
const coordinateAddressLoading = ref(false);
const coordinateResolvedAddress = ref('');

const filters = reactive<Required<Pick<StoreListFilter, 'page' | 'page_size'>> & Omit<StoreListFilter, 'page' | 'page_size'>>({
  page: 1,
  page_size: 10,
  franchisee_id: undefined,
  city: '',
  status: '',
  open_status: '',
  device_online_status: '',
  business_type: '',
  keyword: '',
});

const form = reactive<StoreUpsertPayload>({
  legacy_store_id: null,
  franchisee_id: 0,
  code: '',
  name: '',
  display_name: '',
  short_name: '',
  status: 'draft',
  open_status: 'closed',
  primary_business_type: 'general',
  store_types: ['general'],
  contact_name: '',
  contact_mobile: '',
  service_phone: '',
  province: '',
  city: '',
  district: '',
  address_line: '',
  description: '',
  notice: '',
  geo_lat: '',
  geo_lng: '',
  renewed_at: '',
  expired_at: '',
  status_reason: '',
  operator_id: 1,
});

const wifiDraft = reactive<StoreWifiInfo>({
  wifi_name: '',
  wifi_password: '',
  wifi_notice: '',
});

const initializationForm = reactive({
  franchisee_id: 0,
  store_name: '',
  contact_phone: '',
});

const mode = computed<StoreViewMode>(() => {
  const raw = route.query.mode;
  const value = Array.isArray(raw) ? raw[0] : raw;
  return value === 'detail' || value === 'create' || value === 'edit' ? value : 'list';
});

const selectedStoreId = computed<number | null>(() => {
  const raw = route.query.store_id;
  const value = Array.isArray(raw) ? raw[0] : raw;
  const numeric = Number(value);
  return Number.isFinite(numeric) && numeric > 0 ? numeric : null;
});

const pageTitle = computed(() => {
  if (mode.value === 'detail') return '门店中心';
  if (mode.value === 'create') return '新增门店';
  if (mode.value === 'edit') return '编辑门店';
  return '门店管理';
});

const pageDescription = computed(() => {
  if (mode.value === 'detail') return '维护门店资料、营业时间、能力开关、第三方绑定和初始化任务。';
  if (mode.value === 'create') return '先建立门店主档，再继续初始化房型、房间、价格和设备模板。';
  if (mode.value === 'edit') return '更新门店基础资料，能力配置在详情页独立维护。';
  return '统一管理门店资料、营业状态、展示开关、预约能力和初始化进度。';
});

const summaryCards = computed(() => [
  { label: '当前结果', value: items.value.length, hint: '本页已加载门店数' },
  { label: '已启用', value: items.value.filter((item) => item.status === 'active').length, hint: '状态为已启用' },
  { label: '营业中', value: items.value.filter((item) => item.open_status === 'open').length, hint: '营业状态为营业中' },
  { label: '设备在线', value: items.value.filter((item) => item.device_online_status === 'online').length, hint: '至少一台设备在线' },
]);

const featureLabelMap: Record<string, string> = {
  'display.enabled': '用户端展示',
  'booking.enabled': '支持预约',
  'coupon.enabled': '支持卡券',
  'recharge.enabled': '支持储值',
};

const bindingStatuses = ['draft', 'active', 'paused', 'unbound'] as const;
type BindingStatus = (typeof bindingStatuses)[number];

const businessTypeLabelMap: Record<string, string> = {
  general: '综合场馆',
  table_tennis: '台球',
  chess_card: '棋牌',
};

const weekdayLabelMap: Record<number, string> = {
  0: '周日',
  1: '周一',
  2: '周二',
  3: '周三',
  4: '周四',
  5: '周五',
  6: '周六',
};

function businessTypeLabel(value?: string | null): string {
  return value ? businessTypeLabelMap[value] || value : '-';
}

const regionOptions: RegionNode[] = [
  {
    label: '广东省',
    value: '广东省',
    children: [
      {
        label: '东莞市',
        value: '东莞市',
        children: [
          { label: '塘厦镇', value: '塘厦镇' },
          { label: '黄江镇', value: '黄江镇' },
          { label: '清溪镇', value: '清溪镇' },
          { label: '樟木头镇', value: '樟木头镇' },
          { label: '凤岗镇', value: '凤岗镇' },
          { label: '常平镇', value: '常平镇' },
          { label: '莞城街道', value: '莞城街道' },
          { label: '南城街道', value: '南城街道' },
        ],
      },
      {
        label: '深圳市',
        value: '深圳市',
        children: [
          { label: '福田区', value: '福田区' },
          { label: '南山区', value: '南山区' },
          { label: '宝安区', value: '宝安区' },
          { label: '龙华区', value: '龙华区' },
          { label: '龙岗区', value: '龙岗区' },
        ],
      },
      {
        label: '广州市',
        value: '广州市',
        children: [
          { label: '天河区', value: '天河区' },
          { label: '番禺区', value: '番禺区' },
          { label: '白云区', value: '白云区' },
          { label: '海珠区', value: '海珠区' },
          { label: '黄埔区', value: '黄埔区' },
        ],
      },
    ],
  },
  {
    label: '湖南省',
    value: '湖南省',
    children: [
      {
        label: '长沙市',
        value: '长沙市',
        children: [
          { label: '岳麓区', value: '岳麓区' },
          { label: '开福区', value: '开福区' },
          { label: '雨花区', value: '雨花区' },
          { label: '天心区', value: '天心区' },
        ],
      },
    ],
  },
];

L.Icon.Default.mergeOptions({
  iconRetinaUrl: markerIcon2x,
  iconUrl: markerIcon,
  shadowUrl: markerShadow,
});

const provinceOptions = computed(() => regionOptions);
const cityOptions = computed(() => regionOptions.find((item) => item.value === form.province)?.children ?? []);
const districtOptions = computed(
  () => cityOptions.value.find((item) => item.value === form.city)?.children ?? [],
);
const fullRegionText = computed(() => [form.province, form.city, form.district].filter(Boolean).join(' '));
const coordinateSummaryText = computed(() => {
  if (!form.geo_lat || !form.geo_lng) return '未选择坐标';
  return `${form.geo_lat}, ${form.geo_lng}`;
});

function featureLabel(value: string): string {
  return featureLabelMap[value] || value;
}

function handleProvinceChange(value: string): void {
  if (!cityOptions.value.some((item) => item.value === form.city)) {
    form.city = '';
    form.district = '';
  }
  if (!value) {
    form.city = '';
    form.district = '';
  }
}

function handleCityChange(value: string): void {
  if (!districtOptions.value.some((item) => item.value === form.district)) {
    form.district = '';
  }
  if (!value) {
    form.district = '';
  }
}

function openCoordinatePicker(): void {
  coordinateDraft.lat = String(form.geo_lat || '');
  coordinateDraft.lng = String(form.geo_lng || '');
  coordinateSearchKeyword.value = [form.province, form.city, form.district, form.address_line].filter(Boolean).join('');
  coordinateResolvedAddress.value = form.address_line || '';
  coordinateDialogVisible.value = true;
}

function updateCoordinateDraft(lat: number, lng: number): void {
  coordinateDraft.lat = lat.toFixed(6);
  coordinateDraft.lng = lng.toFixed(6);
  if (mapMarker.value) {
    mapMarker.value.setLatLng([lat, lng]);
  }
  if (mapInstance.value) {
    mapInstance.value.setView([lat, lng], Math.max(mapInstance.value.getZoom(), 15));
  }
}

function buildAddressLineFromReverse(address?: ReverseGeocodeAddress | null): string {
  if (!address) return '';

  const segments = [
    address.road,
    address.house_number,
    address.amenity,
    address.neighbourhood,
    address.quarter,
    address.suburb,
  ]
    .map((item) => item?.trim())
    .filter((item): item is string => Boolean(item));

  return Array.from(new Set(segments)).join(' ');
}

async function refreshResolvedAddress(lat: number, lng: number): Promise<void> {
  coordinateAddressLoading.value = true;
  try {
    const response = await fetch(
      `https://nominatim.openstreetmap.org/reverse?format=jsonv2&accept-language=zh-CN&lat=${encodeURIComponent(
        String(lat),
      )}&lon=${encodeURIComponent(String(lng))}`,
      {
        headers: {
          Accept: 'application/json',
        },
      },
    );

    const data = (await response.json()) as ReverseGeocodeResponse;
    const resolvedAddress = buildAddressLineFromReverse(data.address) || data.display_name || '';
    coordinateResolvedAddress.value = resolvedAddress;
  } catch (error) {
    console.error(error);
    coordinateResolvedAddress.value = '';
  } finally {
    coordinateAddressLoading.value = false;
  }
}

function applyResolvedAddress(): void {
  if (!coordinateResolvedAddress.value) {
    ElMessage.warning('当前坐标还没有可回填的地址信息。');
    return;
  }

  form.address_line = coordinateResolvedAddress.value;
  coordinateSearchKeyword.value = [form.province, form.city, form.district, form.address_line].filter(Boolean).join('');
  ElMessage.success('已回填门店详细地址。');
}

function ensureMap(): void {
  if (!mapContainerRef.value || mapInstance.value) return;

  const lat = Number(coordinateDraft.lat || form.geo_lat || 23.020536);
  const lng = Number(coordinateDraft.lng || form.geo_lng || 113.751765);
  const center: L.LatLngExpression = [
    Number.isFinite(lat) ? lat : 23.020536,
    Number.isFinite(lng) ? lng : 113.751765,
  ];

  mapInstance.value = L.map(mapContainerRef.value).setView(center, 13);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap contributors',
  }).addTo(mapInstance.value);

  mapMarker.value = L.marker(center, { draggable: true }).addTo(mapInstance.value);
  mapMarker.value.on('dragend', () => {
    const position = mapMarker.value?.getLatLng();
    if (position) {
      updateCoordinateDraft(position.lat, position.lng);
      void refreshResolvedAddress(position.lat, position.lng);
    }
  });

  mapInstance.value.on('click', (event: L.LeafletMouseEvent) => {
    updateCoordinateDraft(event.latlng.lat, event.latlng.lng);
    void refreshResolvedAddress(event.latlng.lat, event.latlng.lng);
  });
}

function applyCoordinates(): void {
  form.geo_lat = coordinateDraft.lat;
  form.geo_lng = coordinateDraft.lng;
  coordinateDialogVisible.value = false;
}

function openMapInBrowser(): void {
  const address = [form.province, form.city, form.district, form.address_line].filter(Boolean).join('');
  const query = encodeURIComponent(address || `${coordinateDraft.lat},${coordinateDraft.lng}`);
  window.open(`https://uri.amap.com/search?keyword=${query}`, '_blank');
}

async function searchCoordinateByAddress(): Promise<void> {
  const keyword = coordinateSearchKeyword.value.trim() || [form.province, form.city, form.district, form.address_line].filter(Boolean).join('');
  if (!keyword) {
    ElMessage.warning('请先填写地区或详细地址，再进行地图定位。');
    return;
  }

  coordinateSearching.value = true;
  try {
    const response = await fetch(
      `https://nominatim.openstreetmap.org/search?format=jsonv2&accept-language=zh-CN&limit=1&q=${encodeURIComponent(keyword)}`,
      {
        headers: {
          Accept: 'application/json',
        },
      },
    );
    const data = (await response.json()) as Array<{ lat?: string; lon?: string; display_name?: string }>;
    const target = data[0];
    if (!target?.lat || !target?.lon) {
      ElMessage.warning('未检索到匹配坐标，请尝试补充更完整的门店地址。');
      return;
    }

    updateCoordinateDraft(Number(target.lat), Number(target.lon));
    coordinateResolvedAddress.value = target.display_name || '';
    void refreshResolvedAddress(Number(target.lat), Number(target.lon));
    ElMessage.success('已根据地址定位到地图位置。');
  } catch (error) {
    console.error(error);
    ElMessage.error('地图定位失败，请稍后重试或手动在地图中选点。');
  } finally {
    coordinateSearching.value = false;
  }
}

function statusType(status?: string): 'success' | 'warning' | 'info' | 'danger' {
  if (status === 'active' || status === 'open' || status === 'online' || status === 'completed' || status === 'success') return 'success';
  if (status === 'paused' || status === 'suspended' || status === 'failed') return 'warning';
  if (status === 'closed' || status === 'offline') return 'danger';
  return 'info';
}

function normalizeBindingStatus(status?: string | null): BindingStatus {
  return bindingStatuses.includes(status as BindingStatus) ? (status as BindingStatus) : 'draft';
}

function buildListParams(): StoreListFilter {
  return {
    page: filters.page,
    page_size: filters.page_size,
    franchisee_id: filters.franchisee_id,
    city: filters.city || undefined,
    status: filters.status || undefined,
    open_status: filters.open_status || undefined,
    device_online_status: filters.device_online_status || undefined,
    business_type: filters.business_type || undefined,
    keyword: filters.keyword || undefined,
  };
}

async function loadList(): Promise<void> {
  listLoading.value = true;
  try {
    const response = await adminStoreApi.list(buildListParams());
    items.value = response.items;
    total.value = response.meta.total ?? 0;
    supportedBusinessTypes.value = response.supported_business_types.length
      ? response.supported_business_types
      : supportedBusinessTypes.value;
  } catch (error) {
    console.error(error);
    ElMessage.error('门店列表加载失败，请检查接口或网络。');
  } finally {
    listLoading.value = false;
  }
}

async function loadDetail(storeId: number): Promise<void> {
  detailLoading.value = true;
  try {
    const response = await adminStoreApi.detail(storeId);
    detail.value = response;
    supportedBusinessTypes.value = response.supported_business_types.length
      ? response.supported_business_types
      : supportedBusinessTypes.value;
    fillForm(response);
    businessHoursDraft.value = response.business_hours.map((item) => ({ ...item }));
    featureFlagsDraft.value = response.feature_flags.map((item) => ({ ...item }));
    imageDraft.value = response.images.map((item) => ({ ...item }));
    bindingDraft.value = response.third_party_binding_summary.items.map((item) => ({
      id: item.id,
      channel: item.channel,
      business_type: item.business_type,
      binding_status: normalizeBindingStatus(item.binding_status),
      external_store_id: item.external_store_id ?? '',
      external_shop_id: item.external_shop_id ?? '',
      external_org_id: item.external_org_id ?? '',
      payload: item.payload ?? null,
    }));
    groupBuyingDraft.value = await adminStoreApi.getGroupBuyingSettings(storeId);
    Object.assign(wifiDraft, response.wifi_info || {});
    initializationForm.franchisee_id = response.basic_info.franchisee_id;
    initializationForm.store_name = response.basic_info.name;
    initializationForm.contact_phone = response.basic_info.contact_mobile || response.basic_info.service_phone || '';
  } catch (error) {
    console.error(error);
    ElMessage.error('门店详情加载失败。');
    await goList(false);
  } finally {
    detailLoading.value = false;
  }
}

function resetForm(): void {
  Object.assign(form, {
    legacy_store_id: null,
    franchisee_id: 0,
    code: '',
    name: '',
    display_name: '',
    short_name: '',
    status: 'draft',
    open_status: 'closed',
    primary_business_type: 'general',
    store_types: ['general'],
    contact_name: '',
    contact_mobile: '',
    service_phone: '',
    province: '',
    city: '',
    district: '',
    address_line: '',
    description: '',
    notice: '',
    geo_lat: '',
    geo_lng: '',
    renewed_at: '',
    expired_at: '',
    status_reason: '',
    operator_id: 1,
  });
}

function fillForm(source: StoreDetailResponse): void {
  const info = source.basic_info;
  Object.assign(form, {
    legacy_store_id: info.legacy_store_id ?? null,
    franchisee_id: info.franchisee_id,
    code: info.code ?? '',
    name: info.name,
    display_name: info.display_name ?? '',
    short_name: info.short_name ?? '',
    status: info.status,
    open_status: info.open_status,
    primary_business_type: info.primary_business_type,
    store_types: info.store_types.length ? info.store_types : [info.primary_business_type],
    contact_name: info.contact_name ?? '',
    contact_mobile: info.contact_mobile ?? '',
    service_phone: info.service_phone ?? '',
    province: info.province ?? '',
    city: info.city ?? '',
    district: info.district ?? '',
    address_line: info.address_line ?? '',
    description: info.description ?? '',
    notice: info.notice ?? '',
    geo_lat: info.geo_lat === null || info.geo_lat === undefined ? '' : String(info.geo_lat),
    geo_lng: info.geo_lng === null || info.geo_lng === undefined ? '' : String(info.geo_lng),
    renewed_at: info.renewed_at ?? '',
    expired_at: info.expired_at ?? '',
    status_reason: '',
    operator_id: 1,
  });
}

function validateForm(): boolean {
  if (!form.franchisee_id || form.franchisee_id <= 0) {
    ElMessage.warning('请填写加盟商ID');
    return false;
  }
  if (!form.name?.trim()) {
    ElMessage.warning('请填写门店名称');
    return false;
  }
  if (!form.province || !form.city) {
    ElMessage.warning('请选择门店所在省市');
    return false;
  }
  if (!form.address_line?.trim()) {
    ElMessage.warning('请填写详细地址');
    return false;
  }
  if (!form.geo_lat || !form.geo_lng) {
    ElMessage.warning('请通过地图选择门店坐标');
    return false;
  }
  return true;
}

async function submitStore(): Promise<void> {
  if (!validateForm()) return;
  savingStore.value = true;
  try {
    if (mode.value === 'edit' && selectedStoreId.value) {
      const response = await adminStoreApi.update(selectedStoreId.value, form);
      detail.value = response;
      ElMessage.success('门店资料已保存');
      await openDetail(response.id, false);
    } else {
      const response = await adminStoreApi.create(form);
      ElMessage.success('门店已创建');
      await openDetail(response.id, false);
    }
  } catch (error) {
    console.error(error);
    ElMessage.error('保存失败，请检查必填字段。');
  } finally {
    savingStore.value = false;
  }
}

async function changeStatus(row: StoreSummary): Promise<void> {
  const nextStatus: StoreStatusPayload['status'] = row.status === 'active' ? 'paused' : 'active';
  const label = nextStatus === 'active' ? '启用' : '停用';
  try {
    await ElMessageBox.confirm(`确认${label}门店《${row.name}》？`, '状态切换', {
      type: 'warning',
      confirmButtonText: label,
      cancelButtonText: '取消',
    });
    await adminStoreApi.changeStatus(row.id, { status: nextStatus, reason: `后台${label}` });
    ElMessage.success(`门店已${label}。`);
    await loadList();
    if (selectedStoreId.value === row.id) await loadDetail(row.id);
  } catch (error) {
    if (error !== 'cancel') console.error(error);
  }
}

async function saveBusinessHours(): Promise<void> {
  if (!selectedStoreId.value) return;
  savingHours.value = true;
  try {
    businessHoursDraft.value = await adminStoreApi.updateBusinessHours(selectedStoreId.value, businessHoursDraft.value);
    ElMessage.success('营业时间已保存。');
    await loadDetail(selectedStoreId.value);
  } catch (error) {
    console.error(error);
    ElMessage.error('营业时间保存失败。');
  } finally {
    savingHours.value = false;
  }
}

async function saveFeatureFlags(): Promise<void> {
  if (!selectedStoreId.value) return;
  savingFeatures.value = true;
  try {
    featureFlagsDraft.value = await adminStoreApi.updateFeatureFlags(selectedStoreId.value, featureFlagsDraft.value);
    ElMessage.success('能力开关已保存。');
    await loadDetail(selectedStoreId.value);
  } catch (error) {
    console.error(error);
    ElMessage.error('能力开关保存失败。');
  } finally {
    savingFeatures.value = false;
  }
}

async function saveMedia(): Promise<void> {
  if (!selectedStoreId.value) return;
  savingMedia.value = true;
  try {
    imageDraft.value = await adminStoreApi.updateImages(selectedStoreId.value, imageDraft.value);
    Object.assign(wifiDraft, await adminStoreApi.updateWifiInfo(selectedStoreId.value, wifiDraft));
    ElMessage.success('图片与 WiFi 信息已保存。');
    await loadDetail(selectedStoreId.value);
  } catch (error) {
    console.error(error);
    ElMessage.error('图片或 WiFi 信息保存失败。');
  } finally {
    savingMedia.value = false;
  }
}

async function saveBindings(): Promise<void> {
  if (!selectedStoreId.value) return;
  savingBindings.value = true;
  try {
    await adminStoreApi.updateThirdPartyBindings(selectedStoreId.value, bindingDraft.value);
    ElMessage.success('第三方绑定已保存。');
    await loadDetail(selectedStoreId.value);
  } catch (error) {
    console.error(error);
    ElMessage.error('第三方绑定保存失败。');
  } finally {
    savingBindings.value = false;
  }
}

async function saveGroupBuyingSettings(): Promise<void> {
  if (!selectedStoreId.value) return;
  savingGroupBuying.value = true;
  try {
    groupBuyingDraft.value = await adminStoreApi.updateGroupBuyingSettings(selectedStoreId.value, groupBuyingDraft.value);
    ElMessage.success('团购设置已保存。');
    await loadDetail(selectedStoreId.value);
  } catch (error) {
    console.error(error);
    ElMessage.error('团购设置保存失败。');
  } finally {
    savingGroupBuying.value = false;
  }
}

async function previewInitialization(): Promise<void> {
  initializationLoading.value = true;
  try {
    initializationPreview.value = await adminStoreApi.previewInitialization({ ...initializationForm });
    ElMessage.success('初始化预览已生成。');
  } catch (error) {
    console.error(error);
    ElMessage.error('初始化预览失败。');
  } finally {
    initializationLoading.value = false;
  }
}

async function createInitializationJob(): Promise<void> {
  initializationLoading.value = true;
  try {
    initializationJob.value = await adminStoreApi.createInitializationJob({ ...initializationForm });
    ElMessage.success(initializationJob.value.message || '初始化任务已生成。');
  } catch (error) {
    console.error(error);
    ElMessage.error('初始化任务创建失败。');
  } finally {
    initializationLoading.value = false;
  }
}

async function retryInitializationJob(): Promise<void> {
  if (!initializationJob.value?.job.id) return;
  initializationLoading.value = true;
  try {
    initializationJob.value = await adminStoreApi.retryInitializationJob(initializationJob.value.job.id);
    ElMessage.success(initializationJob.value.message || '初始化任务已重试。');
  } catch (error) {
    console.error(error);
    ElMessage.error('初始化任务重试失败。');
  } finally {
    initializationLoading.value = false;
  }
}

function addImage(): void {
  imageDraft.value.push({
    image_type: 'gallery',
    image_url: '',
    sort_order: imageDraft.value.length,
    is_cover: imageDraft.value.length === 0,
  });
}

function removeImage(index: number): void {
  imageDraft.value.splice(index, 1);
}

function addBinding(): void {
  bindingDraft.value.push({
    channel: 'douyin',
    business_type: 'general',
    binding_status: 'draft',
    external_store_id: '',
    external_shop_id: '',
    external_org_id: '',
  });
}

function removeBinding(index: number): void {
  bindingDraft.value.splice(index, 1);
}

function addGroupBuyingChannel(): void {
  groupBuyingDraft.value.third_party_group_buying.channels.push({
    channel: 'douyin_coupon',
    channel_label: '抖音团购',
    enabled: false,
    binding_status: 'draft',
    external_store_id: '',
    external_product_id: '',
    external_sku_id: '',
    verify_mode: 'manual',
    settlement_mode: 'channel_direct',
    remarks: '',
  });
}

function removeGroupBuyingChannel(index: number): void {
  groupBuyingDraft.value.third_party_group_buying.channels.splice(index, 1);
}

async function openDetail(storeId: number, push = true): Promise<void> {
  if (push) {
    await router.push({ name: 'stores', query: { mode: 'detail', store_id: storeId } });
  } else {
    await router.replace({ name: 'stores', query: { mode: 'detail', store_id: storeId } });
  }
}

async function openEdit(storeId: number): Promise<void> {
  await router.push({ name: 'stores', query: { mode: 'edit', store_id: storeId } });
}

async function openCreate(): Promise<void> {
  resetForm();
  detail.value = null;
  await router.push({ name: 'stores', query: { mode: 'create' } });
}

async function goList(push = true): Promise<void> {
  detail.value = null;
  initializationPreview.value = null;
  initializationJob.value = null;
  if (push) {
    await router.push({ name: 'stores' });
  } else {
    await router.replace({ name: 'stores' });
  }
  await loadList();
}

watch(
  () => [mode.value, selectedStoreId.value],
  async ([nextMode, nextStoreId]) => {
    if (nextMode === 'list') {
      await loadList();
      return;
    }
    if (nextMode === 'create') {
      resetForm();
      return;
    }
    if ((nextMode === 'detail' || nextMode === 'edit') && typeof nextStoreId === 'number') {
      await loadDetail(nextStoreId);
    }
  },
);

onMounted(async () => {
  if (mode.value === 'list') {
    await loadList();
  } else if ((mode.value === 'detail' || mode.value === 'edit') && selectedStoreId.value) {
    await loadDetail(selectedStoreId.value);
  }
});

watch(
  coordinateDialogVisible,
  async (visible) => {
    if (!visible) return;
    await nextTick();
    ensureMap();
    mapInstance.value?.invalidateSize();
    if (coordinateDraft.lat && coordinateDraft.lng) {
      updateCoordinateDraft(Number(coordinateDraft.lat), Number(coordinateDraft.lng));
      void refreshResolvedAddress(Number(coordinateDraft.lat), Number(coordinateDraft.lng));
    }
  },
);

onBeforeUnmount(() => {
  mapInstance.value?.remove();
  mapInstance.value = null;
  mapMarker.value = null;
});
</script>

<template>
  <section class="store-page">
    <header class="page-hero">
      <div>
        <el-button v-if="mode !== 'list'" text @click="goList()">返回列表</el-button>
        <h1>{{ pageTitle }}</h1>
        <p>{{ pageDescription }}</p>
      </div>
      <div class="hero-actions">
        <el-button v-if="mode === 'list'" :icon="Refresh" @click="loadList">刷新</el-button>
        <el-button v-if="mode === 'list'" type="primary" :icon="CirclePlus" @click="openCreate">新增门店</el-button>
        <el-button v-if="mode === 'detail' && selectedStoreId" :icon="EditPen" @click="openEdit(selectedStoreId)">编辑资料</el-button>
      </div>
    </header>

    <template v-if="mode === 'list'">
      <div class="summary-grid summary-grid--compact">
        <article v-for="card in summaryCards" :key="card.label" class="summary-card">
          <span>{{ card.label }}</span>
          <strong>{{ card.value }}</strong>
          <small>{{ card.hint }}</small>
        </article>
      </div>

      <el-card shadow="never" class="panel-card panel-card--compact">
        <el-form class="filter-form" :model="filters" inline>
          <el-form-item label="关键字">
            <el-input v-model="filters.keyword" clearable placeholder="门店名称 / 编码 / 联系人" @keyup.enter="loadList" />
          </el-form-item>
          <el-form-item label="城市">
            <el-input v-model="filters.city" clearable placeholder="城市" />
          </el-form-item>
          <el-form-item label="状态">
            <el-select v-model="filters.status" clearable placeholder="全部">
              <el-option label="草稿" value="draft" />
              <el-option label="筹备中" value="preparing" />
              <el-option label="已启用" value="active" />
              <el-option label="维护中" value="maintenance" />
              <el-option label="已停用" value="paused" />
              <el-option label="已关闭" value="closed" />
            </el-select>
          </el-form-item>
          <el-form-item label="营业">
            <el-select v-model="filters.open_status" clearable placeholder="全部">
              <el-option label="营业中" value="open" />
              <el-option label="已打烊" value="closed" />
              <el-option label="暂停营业" value="suspended" />
            </el-select>
          </el-form-item>
          <el-form-item label="业态">
            <el-select v-model="filters.business_type" clearable placeholder="全部">
              <el-option v-for="item in supportedBusinessTypes" :key="item" :label="businessTypeLabel(item)" :value="item" />
            </el-select>
          </el-form-item>
          <el-form-item>
            <el-button type="primary" :icon="Search" :loading="listLoading" @click="loadList">查询</el-button>
          </el-form-item>
        </el-form>

        <div class="table-shell">
          <el-table v-loading="listLoading" :data="items" border class="store-list-table">
          <el-table-column prop="name" label="门店" min-width="180">
            <template #default="{ row }">
              <div class="store-name">
                <strong>{{ row.display_name || row.name }}</strong>
                <span>{{ row.code || '未设置编码' }}</span>
              </div>
            </template>
          </el-table-column>
          <el-table-column label="加盟商" min-width="120" show-overflow-tooltip>
            <template #default="{ row }">
              <span class="table-text-compact">{{ row.franchisee_name || row.franchisee_id }}</span>
            </template>
          </el-table-column>
          <el-table-column label="地址" min-width="190" show-overflow-tooltip>
            <template #default="{ row }">
              <span class="table-text-compact">{{ [row.city, row.district, row.address_line].filter(Boolean).join(' ') || '-' }}</span>
            </template>
          </el-table-column>
          <el-table-column label="状态" width="112" align="center">
            <template #default="{ row }">
              <el-tag :type="statusType(row.status)">{{ row.status_text }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="营业" width="104" align="center">
            <template #default="{ row }">
              <el-tag :type="statusType(row.open_status)">{{ row.open_status_text }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="设备" width="92" align="center">
            <template #default="{ row }">
              <el-tag :type="statusType(row.device_online_status)">{{ row.online_device_count }}/{{ row.device_count }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column label="操作" width="196" fixed="right" align="center">
            <template #default="{ row }">
              <div class="store-actions">
                <el-button link type="primary" :icon="View" @click="openDetail(row.id)">详情</el-button>
                <el-button link type="primary" :icon="EditPen" @click="openEdit(row.id)">编辑</el-button>
                <el-button
                  link
                  :type="row.status === 'active' ? 'warning' : 'success'"
                  :icon="Switch"
                  @click="changeStatus(row)"
                >
                  {{ row.status === 'active' ? '停用' : '启用' }}
                </el-button>
              </div>
            </template>
          </el-table-column>
          </el-table>
        </div>

        <el-pagination
          v-model:current-page="filters.page"
          v-model:page-size="filters.page_size"
          class="pagination"
          layout="total, sizes, prev, pager, next"
          :total="total"
          @current-change="loadList"
          @size-change="loadList"
        />
      </el-card>
    </template>

    <template v-else-if="mode === 'create' || mode === 'edit'">
      <el-card shadow="never" class="panel-card">
        <template #header>
          <span>{{ mode === 'create' ? '门店基础资料' : '编辑门店资料' }}</span>
        </template>
        <el-form label-width="110px" :model="form" class="store-form">
          <el-row :gutter="16">
            <el-col :span="8"><el-form-item label="加盟商ID"><el-input-number v-model="form.franchisee_id" :min="1" controls-position="right" /></el-form-item></el-col>
            <el-col :span="8"><el-form-item label="门店名称"><el-input v-model="form.name" /></el-form-item></el-col>
            <el-col :span="8"><el-form-item label="门店编码"><el-input v-model="form.code" /></el-form-item></el-col>
            <el-col :span="8"><el-form-item label="展示名称"><el-input v-model="form.display_name" /></el-form-item></el-col>
            <el-col :span="8"><el-form-item label="简称"><el-input v-model="form.short_name" /></el-form-item></el-col>
            <el-col :span="8"><el-form-item label="主业态"><el-select v-model="form.primary_business_type"><el-option v-for="item in supportedBusinessTypes" :key="item" :label="businessTypeLabel(item)" :value="item" /></el-select></el-form-item></el-col>
            <el-col :span="8"><el-form-item label="门店状态"><el-select v-model="form.status"><el-option label="草稿" value="draft" /><el-option label="筹备中" value="preparing" /><el-option label="已启用" value="active" /><el-option label="维护中" value="maintenance" /><el-option label="已停用" value="paused" /><el-option label="已关闭" value="closed" /></el-select></el-form-item></el-col>
            <el-col :span="8"><el-form-item label="营业状态"><el-select v-model="form.open_status"><el-option label="营业中" value="open" /><el-option label="已打烊" value="closed" /><el-option label="暂停营业" value="suspended" /></el-select></el-form-item></el-col>
            <el-col :span="8"><el-form-item label="联系人"><el-input v-model="form.contact_name" /></el-form-item></el-col>
            <el-col :span="8"><el-form-item label="联系电话"><el-input v-model="form.contact_mobile" /></el-form-item></el-col>
            <el-col :span="8"><el-form-item label="客服电话"><el-input v-model="form.service_phone" /></el-form-item></el-col>
            <el-col :span="8">
              <el-form-item label="省份">
                <el-select v-model="form.province" placeholder="请选择省份" filterable clearable @change="handleProvinceChange">
                  <el-option v-for="item in provinceOptions" :key="item.value" :label="item.label" :value="item.value" />
                </el-select>
              </el-form-item>
            </el-col>
            <el-col :span="8">
              <el-form-item label="城市">
                <el-select
                  v-model="form.city"
                  placeholder="请选择城市"
                  filterable
                  clearable
                  :disabled="!form.province"
                  @change="handleCityChange"
                >
                  <el-option v-for="item in cityOptions" :key="item.value" :label="item.label" :value="item.value" />
                </el-select>
              </el-form-item>
            </el-col>
            <el-col :span="8">
              <el-form-item label="区县 / 镇街">
                <el-select v-model="form.district" placeholder="请选择区县 / 镇街" filterable clearable :disabled="!form.city">
                  <el-option v-for="item in districtOptions" :key="item.value" :label="item.label" :value="item.value" />
                </el-select>
              </el-form-item>
            </el-col>
            <el-col :span="24">
              <el-form-item label="详细地址">
                <div class="address-field address-field--stack">
                  <el-input v-model="form.address_line" placeholder="请填写门店详细地址，例如：黄江镇黄牛浦商业街 18 号 2 楼" />
                  <div class="coordinate-entry-card">
                    <div class="coordinate-entry-card__content">
                      <strong>地图坐标</strong>
                      <span>{{ fullRegionText || '请先选择省市区' }}</span>
                      <small>{{ coordinateSummaryText }}</small>
                    </div>
                    <el-button type="primary" plain :icon="Location" @click="openCoordinatePicker">地图坐标选择</el-button>
                  </div>
                  <p class="field-tip">先选择城市，再填写详细地址，并通过地图选点确认门店坐标。</p>
                </div>
              </el-form-item>
            </el-col>
            <el-col :span="12"><el-form-item label="纬度"><el-input v-model="form.geo_lat" placeholder="通过地图选点自动填写" /></el-form-item></el-col>
            <el-col :span="12"><el-form-item label="经度"><el-input v-model="form.geo_lng" placeholder="通过地图选点自动填写" /></el-form-item></el-col>
            <el-col :span="24"><el-form-item label="门店公告"><el-input v-model="form.notice" type="textarea" :rows="3" /></el-form-item></el-col>
            <el-col :span="24"><el-form-item label="门店介绍"><el-input v-model="form.description" type="textarea" :rows="4" /></el-form-item></el-col>
          </el-row>
        </el-form>
        <div class="form-actions">
          <el-button @click="goList()">取消</el-button>
          <el-button type="primary" :icon="Check" :loading="savingStore" @click="submitStore">保存</el-button>
        </div>
      </el-card>
    </template>

    <template v-else>
      <el-skeleton v-if="detailLoading" :rows="8" animated />
      <div v-else-if="detail" class="detail-layout">
        <el-card shadow="never" class="store-profile-card">
          <div class="detail-title">
            <div>
              <h2>{{ detail.basic_info.display_name || detail.name }}</h2>
              <p>{{ [detail.basic_info.city, detail.basic_info.district, detail.basic_info.address_line].filter(Boolean).join(' ') || '未设置地址' }}</p>
            </div>
            <div class="tag-row">
              <el-tag :type="statusType(detail.status)">{{ detail.status_text }}</el-tag>
              <el-tag :type="statusType(detail.open_status)">{{ detail.open_status_text }}</el-tag>
              <el-tag :type="statusType(detail.device_online_status)">{{ detail.device_online_status_text }}</el-tag>
            </div>
          </div>
          <div class="metric-grid">
            <div><span>房间/设备</span><strong>{{ detail.basic_info.device_count }}</strong><small>设备总数</small></div>
            <div><span>在线设备</span><strong>{{ detail.basic_info.online_device_count }}</strong><small>当前在线</small></div>
            <div><span>第三方绑定</span><strong>{{ detail.third_party_binding_summary.total_bindings }}</strong><small>渠道记录</small></div>
            <div><span>能力开关</span><strong>{{ featureFlagsDraft.filter((item) => item.enabled).length }}</strong><small>已开启</small></div>
          </div>
        </el-card>

        <el-card shadow="never" class="panel-card">
          <el-tabs v-model="activeDetailTab">
            <el-tab-pane label="概览" name="overview">
              <el-descriptions border :column="2">
                <el-descriptions-item label="门店ID">{{ detail.id }}</el-descriptions-item>
                <el-descriptions-item label="加盟商">{{ detail.basic_info.franchisee_name || detail.basic_info.franchisee_id }}</el-descriptions-item>
                <el-descriptions-item label="主业态">{{ businessTypeLabel(detail.basic_info.primary_business_type) }}</el-descriptions-item>
                <el-descriptions-item label="联系人">{{ detail.basic_info.contact_name || '-' }} {{ detail.basic_info.contact_mobile || '' }}</el-descriptions-item>
                <el-descriptions-item label="客服电话">{{ detail.basic_info.service_phone || '-' }}</el-descriptions-item>
                <el-descriptions-item label="更新时间">{{ detail.basic_info.updated_at || '-' }}</el-descriptions-item>
                <el-descriptions-item label="公告" :span="2">{{ detail.basic_info.notice || '-' }}</el-descriptions-item>
              </el-descriptions>
            </el-tab-pane>

            <el-tab-pane label="基础资料" name="basic">
              <el-empty description="基础资料请通过右上角“编辑资料”维护，能力开关、媒体和绑定在独立页签保存。" />
            </el-tab-pane>

            <el-tab-pane label="营业时间" name="hours">
              <el-table :data="businessHoursDraft" border>
                <el-table-column label="业态" min-width="140">
                  <template #default="{ row }">{{ businessTypeLabel(row.business_type) }}</template>
                </el-table-column>
                <el-table-column label="星期" width="120">
                  <template #default="{ row }">{{ row.weekday === null ? '每日' : weekdayLabelMap[row.weekday] }}</template>
                </el-table-column>
                <el-table-column label="启用" width="100"><template #default="{ row }"><el-switch v-model="row.enabled" /></template></el-table-column>
                <el-table-column label="开始" width="160"><template #default="{ row }"><el-time-picker v-model="row.start_time" value-format="HH:mm:ss" format="HH:mm" placeholder="开始" /></template></el-table-column>
                <el-table-column label="结束" width="160"><template #default="{ row }"><el-time-picker v-model="row.end_time" value-format="HH:mm:ss" format="HH:mm" placeholder="结束" /></template></el-table-column>
                <el-table-column label="跨天" width="100"><template #default="{ row }"><el-switch v-model="row.cross_day" /></template></el-table-column>
              </el-table>
              <div class="form-actions">
                <el-button type="primary" :loading="savingHours" @click="saveBusinessHours">保存营业时间</el-button>
              </div>
            </el-tab-pane>

            <el-tab-pane label="能力开关" name="features">
              <el-table :data="featureFlagsDraft" border>
                <el-table-column label="业态" min-width="140"><template #default="{ row }">{{ businessTypeLabel(row.business_type) }}</template></el-table-column>
                <el-table-column label="能力" min-width="180"><template #default="{ row }">{{ featureLabel(row.feature_code) }}</template></el-table-column>
                <el-table-column label="来源" width="120"><template #default="{ row }">{{ row.source || '-' }}</template></el-table-column>
                <el-table-column label="开启" width="120"><template #default="{ row }"><el-switch v-model="row.enabled" /></template></el-table-column>
              </el-table>
              <div class="form-actions">
                <el-button type="primary" :loading="savingFeatures" @click="saveFeatureFlags">保存能力开关</el-button>
              </div>
            </el-tab-pane>

            <el-tab-pane label="图片与WiFi" name="media">
              <el-form label-width="100px" class="store-form">
                <el-row :gutter="16">
                  <el-col :span="8"><el-form-item label="WiFi名称"><el-input v-model="wifiDraft.wifi_name" /></el-form-item></el-col>
                  <el-col :span="8"><el-form-item label="WiFi密码"><el-input v-model="wifiDraft.wifi_password" /></el-form-item></el-col>
                  <el-col :span="8"><el-form-item label="提示"><el-input v-model="wifiDraft.wifi_notice" /></el-form-item></el-col>
                </el-row>
              </el-form>
              <div class="section-toolbar">
                <strong>门店图片</strong>
                <el-button size="small" :icon="CirclePlus" @click="addImage">添加图片</el-button>
              </div>
              <el-table :data="imageDraft" border>
                <el-table-column label="类型" width="150"><template #default="{ row }"><el-input v-model="row.image_type" /></template></el-table-column>
                <el-table-column label="图片地址" min-width="260"><template #default="{ row }"><el-input v-model="row.image_url" /></template></el-table-column>
                <el-table-column label="排序" width="110"><template #default="{ row }"><el-input-number v-model="row.sort_order" :min="0" controls-position="right" /></template></el-table-column>
                <el-table-column label="封面" width="100"><template #default="{ row }"><el-switch v-model="row.is_cover" /></template></el-table-column>
                <el-table-column label="操作" width="90"><template #default="{ $index }"><el-button text type="danger" @click="removeImage($index)">删除</el-button></template></el-table-column>
              </el-table>
              <div class="form-actions">
                <el-button type="primary" :loading="savingMedia" @click="saveMedia">保存图片与 WiFi</el-button>
              </div>
            </el-tab-pane>

            <el-tab-pane label="第三方绑定" name="bindings">
              <div class="section-toolbar">
                <strong>绑定关系</strong>
                <el-button size="small" :icon="CirclePlus" @click="addBinding">新增绑定</el-button>
              </div>
              <el-table :data="bindingDraft" border>
                <el-table-column label="渠道" width="130"><template #default="{ row }"><el-input v-model="row.channel" /></template></el-table-column>
                <el-table-column label="业态" width="150"><template #default="{ row }"><el-select v-model="row.business_type"><el-option v-for="item in supportedBusinessTypes" :key="item" :label="businessTypeLabel(item)" :value="item" /></el-select></template></el-table-column>
                <el-table-column label="状态" width="140"><template #default="{ row }"><el-select v-model="row.binding_status"><el-option label="草稿" value="draft" /><el-option label="已绑定" value="active" /><el-option label="暂停" value="paused" /><el-option label="已解绑" value="unbound" /></el-select></template></el-table-column>
                <el-table-column label="外部门店 ID" min-width="180"><template #default="{ row }"><el-input v-model="row.external_store_id" /></template></el-table-column>
                <el-table-column label="外部店铺 ID" min-width="180"><template #default="{ row }"><el-input v-model="row.external_shop_id" /></template></el-table-column>
                <el-table-column label="外部组织 ID" min-width="180"><template #default="{ row }"><el-input v-model="row.external_org_id" /></template></el-table-column>
                <el-table-column label="操作" width="90"><template #default="{ $index }"><el-button text type="danger" @click="removeBinding($index)">删除</el-button></template></el-table-column>
              </el-table>
              <div class="form-actions">
                <el-button type="primary" :loading="savingBindings" @click="saveBindings">保存第三方绑定</el-button>
              </div>
            </el-tab-pane>

            <el-tab-pane label="团购设置" name="group-buying">
              <div class="group-buying-layout">
                <el-card shadow="never" class="sub-panel">
                  <template #header>
                    <div class="section-toolbar">
                      <strong>平台团购</strong>
                      <el-switch v-model="groupBuyingDraft.platform_group_buying.enabled" />
                    </div>
                  </template>
                  <el-form label-width="120px" class="store-form">
                    <el-row :gutter="16">
                      <el-col :span="8">
                        <el-form-item label="售卖状态">
                          <el-select v-model="groupBuyingDraft.platform_group_buying.sale_status">
                            <el-option label="草稿" value="draft" />
                            <el-option label="启用" value="active" />
                            <el-option label="暂停" value="paused" />
                          </el-select>
                        </el-form-item>
                      </el-col>
                      <el-col :span="8">
                        <el-form-item label="展示名称">
                          <el-input v-model="groupBuyingDraft.platform_group_buying.display_name" placeholder="例如：平台精选团购" />
                        </el-form-item>
                      </el-col>
                      <el-col :span="8">
                        <el-form-item label="商品标题">
                          <el-input v-model="groupBuyingDraft.platform_group_buying.product_title" placeholder="例如：2 小时聚会套餐" />
                        </el-form-item>
                      </el-col>
                      <el-col :span="24">
                        <el-form-item label="预约提示">
                          <el-input v-model="groupBuyingDraft.platform_group_buying.booking_notice" type="textarea" :rows="3" />
                        </el-form-item>
                      </el-col>
                      <el-col :span="12">
                        <el-form-item label="适用业态">
                          <el-select
                            v-model="groupBuyingDraft.platform_group_buying.applicable_business_types"
                            multiple
                            collapse-tags
                            collapse-tags-tooltip
                          >
                            <el-option v-for="item in supportedBusinessTypes" :key="item" :label="businessTypeLabel(item)" :value="item" />
                          </el-select>
                        </el-form-item>
                      </el-col>
                    </el-row>
                  </el-form>
                  <div class="switch-grid">
                    <label><span>支持预约下单</span><el-switch v-model="groupBuyingDraft.platform_group_buying.support_reservation" /></label>
                    <label><span>支持现场开台</span><el-switch v-model="groupBuyingDraft.platform_group_buying.support_walk_in" /></label>
                    <label><span>支持续时叠加</span><el-switch v-model="groupBuyingDraft.platform_group_buying.support_renewal" /></label>
                    <label><span>支持退款同步</span><el-switch v-model="groupBuyingDraft.platform_group_buying.support_refund_sync" /></label>
                  </div>
                </el-card>

                <el-card shadow="never" class="sub-panel">
                  <template #header>
                    <div class="section-toolbar">
                      <strong>第三方团购</strong>
                      <div class="tag-row">
                        <el-switch v-model="groupBuyingDraft.third_party_group_buying.enabled" />
                        <el-button size="small" :icon="CirclePlus" @click="addGroupBuyingChannel">新增渠道</el-button>
                      </div>
                    </div>
                  </template>
                  <div class="switch-grid third-party-flags">
                    <label><span>自动同步库存</span><el-switch v-model="groupBuyingDraft.third_party_group_buying.auto_sync_inventory" /></label>
                    <label><span>自动回写核销</span><el-switch v-model="groupBuyingDraft.third_party_group_buying.auto_sync_writeoff" /></label>
                  </div>
                  <el-table :data="groupBuyingDraft.third_party_group_buying.channels" border>
                    <el-table-column label="渠道" min-width="150">
                      <template #default="{ row }">
                        <el-select v-model="row.channel">
                          <el-option label="抖音团购" value="douyin_coupon" />
                          <el-option label="美团团购" value="meituan_coupon" />
                        </el-select>
                      </template>
                    </el-table-column>
                    <el-table-column label="启用" width="90">
                      <template #default="{ row }"><el-switch v-model="row.enabled" /></template>
                    </el-table-column>
                    <el-table-column label="绑定状态" width="140">
                      <template #default="{ row }">
                        <el-select v-model="row.binding_status">
                          <el-option label="草稿" value="draft" />
                          <el-option label="已绑定" value="active" />
                          <el-option label="暂停" value="paused" />
                          <el-option label="已解绑" value="unbound" />
                        </el-select>
                      </template>
                    </el-table-column>
                    <el-table-column label="外部门店 ID" min-width="160">
                      <template #default="{ row }"><el-input v-model="row.external_store_id" /></template>
                    </el-table-column>
                    <el-table-column label="商品 ID" min-width="160">
                      <template #default="{ row }"><el-input v-model="row.external_product_id" /></template>
                    </el-table-column>
                    <el-table-column label="SKU ID" min-width="160">
                      <template #default="{ row }"><el-input v-model="row.external_sku_id" /></template>
                    </el-table-column>
                    <el-table-column label="验券方式" width="130">
                      <template #default="{ row }">
                        <el-select v-model="row.verify_mode">
                          <el-option label="人工确认" value="manual" />
                          <el-option label="自动核销" value="auto" />
                        </el-select>
                      </template>
                    </el-table-column>
                    <el-table-column label="结算方式" width="150">
                      <template #default="{ row }">
                        <el-select v-model="row.settlement_mode">
                          <el-option label="渠道直连" value="channel_direct" />
                          <el-option label="商户结算" value="merchant_settlement" />
                        </el-select>
                      </template>
                    </el-table-column>
                    <el-table-column label="备注" min-width="180">
                      <template #default="{ row }"><el-input v-model="row.remarks" /></template>
                    </el-table-column>
                    <el-table-column label="操作" width="90">
                      <template #default="{ $index }">
                        <el-button text type="danger" @click="removeGroupBuyingChannel($index)">删除</el-button>
                      </template>
                    </el-table-column>
                  </el-table>
                </el-card>
              </div>
              <div class="form-actions">
                <el-button type="primary" :loading="savingGroupBuying" @click="saveGroupBuyingSettings">保存团购设置</el-button>
              </div>
            </el-tab-pane>

            <el-tab-pane label="初始化任务" name="initialization">
              <el-alert type="info" show-icon :closable="false" title="首版初始化会生成可追踪任务、模板快照和计划摘要，不会直接覆盖已有门店资源。" />
              <el-form label-width="120px" class="store-form initialization-form">
                <el-row :gutter="16">
                  <el-col :span="8"><el-form-item label="加盟商 ID"><el-input-number v-model="initializationForm.franchisee_id" :min="1" controls-position="right" /></el-form-item></el-col>
                  <el-col :span="8"><el-form-item label="门店名称"><el-input v-model="initializationForm.store_name" /></el-form-item></el-col>
                  <el-col :span="8"><el-form-item label="联系电话"><el-input v-model="initializationForm.contact_phone" /></el-form-item></el-col>
                </el-row>
              </el-form>
              <div class="form-actions">
                <el-button :loading="initializationLoading" @click="previewInitialization">生成预览</el-button>
                <el-button type="primary" :loading="initializationLoading" @click="createInitializationJob">创建初始化任务</el-button>
                <el-button v-if="initializationJob" :loading="initializationLoading" @click="retryInitializationJob">重试任务</el-button>
              </div>
              <div v-if="initializationPreview" class="result-grid">
                <article><span>房间</span><strong>{{ initializationPreview.preview.rooms.length }}</strong></article>
                <article><span>设备</span><strong>{{ initializationPreview.preview.devices.length }}</strong></article>
                <article><span>价格规则</span><strong>{{ initializationPreview.preview.prices.length }}</strong></article>
              </div>
              <el-descriptions v-if="initializationJob" border :column="2" class="job-box">
                <el-descriptions-item label="任务号">{{ initializationJob.job.job_no }}</el-descriptions-item>
                <el-descriptions-item label="状态"><el-tag :type="statusType(initializationJob.job.status)">{{ initializationJob.job.status }}</el-tag></el-descriptions-item>
                <el-descriptions-item label="当前步骤">{{ initializationJob.job.current_step }}</el-descriptions-item>
                <el-descriptions-item label="失败原因">{{ initializationJob.job.failure_reason || '-' }}</el-descriptions-item>
              </el-descriptions>
              <el-table v-if="initializationJob" :data="initializationJob.logs" border class="job-box">
                <el-table-column prop="attempt_number" label="次数" width="80" />
                <el-table-column prop="step" label="步骤" min-width="180" />
                <el-table-column label="状态" width="110"><template #default="{ row }"><el-tag :type="statusType(row.status)">{{ row.status }}</el-tag></template></el-table-column>
                <el-table-column prop="message" label="说明" min-width="260" />
              </el-table>
            </el-tab-pane>

            <el-tab-pane label="状态日志" name="logs">
              <el-table :data="detail.status_logs" border>
                <el-table-column prop="occurred_at" label="时间" width="180" />
                <el-table-column prop="from_status_text" label="原状态" width="120" />
                <el-table-column prop="to_status_text" label="新状态" width="120" />
                <el-table-column prop="reason" label="原因" min-width="220" />
                <el-table-column prop="operator_type" label="操作方" width="120" />
              </el-table>
            </el-tab-pane>
          </el-tabs>
        </el-card>
      </div>
    </template>

    <el-dialog v-model="coordinateDialogVisible" title="地图坐标选择" width="900px" destroy-on-close>
      <div class="coordinate-dialog">
        <div class="coordinate-toolbar">
          <el-input v-model="coordinateSearchKeyword" placeholder="输入门店地址关键词，支持先按地址定位" @keyup.enter="searchCoordinateByAddress" />
          <el-button :icon="Search" :loading="coordinateSearching" @click="searchCoordinateByAddress">按地址定位</el-button>
          <el-button @click="openMapInBrowser">打开地图辅助检索</el-button>
        </div>
        <div class="coordinate-toolbar coordinate-toolbar--compact">
          <el-input v-model="coordinateDraft.lat" placeholder="纬度" />
          <el-input v-model="coordinateDraft.lng" placeholder="经度" />
        </div>
        <div class="coordinate-result-card">
          <div class="coordinate-result-card__content">
            <strong>地址回填建议</strong>
            <span v-if="coordinateAddressLoading">正在根据坐标解析地址...</span>
            <span v-else>{{ coordinateResolvedAddress || '选点后会尝试生成可回填的详细地址' }}</span>
          </div>
          <el-button plain :disabled="!coordinateResolvedAddress" @click="applyResolvedAddress">回填到门店地址</el-button>
        </div>
        <div ref="mapContainerRef" class="coordinate-map"></div>
        <p class="coordinate-tip">可点击地图或拖动标记点选择坐标，确认后会自动回填到门店地址信息中。</p>
      </div>
      <template #footer>
        <el-button @click="coordinateDialogVisible = false">取消</el-button>
        <el-button type="primary" @click="applyCoordinates">确认坐标</el-button>
      </template>
    </el-dialog>
  </section>
</template>

<style scoped>
.store-page {
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.page-hero {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 12px;
}

.page-hero h1 {
  margin: 0;
  font-size: 22px;
  font-weight: 700;
  color: #182235;
}

.page-hero p {
  margin: 4px 0 0;
  color: #667085;
  font-size: 13px;
}

.hero-actions,
.form-actions,
.section-toolbar,
.tag-row {
  display: flex;
  align-items: center;
  gap: 10px;
}

.summary-grid,
.metric-grid,
.result-grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 10px;
}

.summary-grid--compact {
  grid-template-columns: repeat(4, minmax(0, 1fr));
}

.summary-card,
.metric-grid > div,
.result-grid > article {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 12px 14px;
  background: #fff;
}

.summary-card span,
.metric-grid span,
.result-grid span {
  display: block;
  color: #667085;
  font-size: 13px;
}

.summary-card strong,
.metric-grid strong,
.result-grid strong {
  display: block;
  margin-top: 6px;
  font-size: 22px;
  color: #111827;
}

.summary-card small,
.metric-grid small {
  display: block;
  margin-top: 4px;
  color: #98a2b3;
  font-size: 12px;
}

.panel-card {
  border-radius: 8px;
}

.panel-card--compact :deep(.el-card__body) {
  padding: 16px;
}

.filter-form {
  margin-bottom: 10px;
}

.store-name {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.store-name span {
  color: #98a2b3;
  font-size: 12px;
}

.store-name strong,
.table-text-compact {
  line-height: 1.5;
}

.table-shell {
  min-width: 0;
}

.store-list-table :deep(.el-table__cell) {
  padding: 10px 0;
}

.store-list-table :deep(th.el-table__cell) {
  padding: 12px 0;
}

.store-list-table :deep(.cell) {
  padding-left: 12px;
  padding-right: 12px;
}

.store-list-table :deep(.el-tag) {
  max-width: 100%;
}

.store-actions {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  flex-wrap: wrap;
}

.pagination,
.form-actions {
  justify-content: flex-end;
  margin-top: 12px;
}

.store-form {
  max-width: 1100px;
}

.region-picker-block {
  display: flex;
  flex-direction: column;
  gap: 12px;
  width: 100%;
}

.region-subselects {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 12px;
}

.field-tip {
  margin: 0;
  color: #667085;
  font-size: 12px;
}

.address-field {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 12px;
  width: 100%;
}

.address-field--stack {
  grid-template-columns: minmax(0, 1fr);
}

.coordinate-entry-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 14px 16px;
  border: 1px dashed #bfdbfe;
  border-radius: 14px;
  background: rgba(248, 250, 252, 0.92);
}

.coordinate-entry-card__content {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.coordinate-entry-card__content strong {
  font-size: 14px;
  color: #111827;
}

.coordinate-entry-card__content span,
.coordinate-entry-card__content small {
  color: #667085;
}

.detail-layout {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.store-profile-card {
  border-radius: 8px;
}

.detail-title {
  display: flex;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 16px;
}

.detail-title h2 {
  margin: 0;
  font-size: 22px;
  color: #111827;
}

.detail-title p {
  margin: 6px 0 0;
  color: #667085;
}

.section-toolbar {
  justify-content: space-between;
  margin: 14px 0 10px;
}

.initialization-form {
  margin-top: 16px;
}

.job-box {
  margin-top: 16px;
}

.group-buying-layout {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.sub-panel {
  border-radius: 8px;
}

.switch-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
}

.switch-grid label {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 14px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  background: #fff;
}

.third-party-flags {
  margin-bottom: 16px;
}

.coordinate-dialog {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.coordinate-toolbar {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto auto;
  gap: 12px;
}

.coordinate-toolbar--compact {
  grid-template-columns: repeat(2, minmax(0, 1fr));
}

.coordinate-map {
  min-height: 420px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  overflow: hidden;
}

.coordinate-result-card {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 14px 16px;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: #f8fafc;
}

.coordinate-result-card__content {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.coordinate-result-card__content strong {
  color: #111827;
  font-size: 14px;
}

.coordinate-result-card__content span {
  color: #667085;
  line-height: 1.6;
}

.coordinate-tip {
  margin: 0;
  color: #667085;
  font-size: 13px;
}

@media (max-width: 960px) {
  .page-hero,
  .detail-title {
    align-items: flex-start;
    flex-direction: column;
  }

  .summary-grid,
  .metric-grid,
  .result-grid,
  .switch-grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .region-subselects,
  .coordinate-result-card,
  .coordinate-entry-card,
  .address-field,
  .coordinate-toolbar {
    grid-template-columns: 1fr;
  }
}
</style>
