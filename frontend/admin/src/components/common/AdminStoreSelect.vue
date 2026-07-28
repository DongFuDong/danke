<script setup lang="ts">
import { ElMessage } from 'element-plus';
import { computed, onMounted, ref } from 'vue';
import adminStoreApi from '@/api/stores';
import type { StoreSummary } from '@/api/types/store';

const props = withDefaults(defineProps<{
  modelValue?: string | number | null;
  placeholder?: string;
  clearable?: boolean;
  filterable?: boolean;
  style?: string;
}>(), {
  modelValue: '',
  placeholder: '请选择门店',
  clearable: true,
  filterable: true,
  style: 'width: 220px',
});

const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void;
}>();

const loading = ref(false);
const stores = ref<StoreSummary[]>([]);

const innerValue = computed({
  get: () => (props.modelValue === null || props.modelValue === undefined ? '' : String(props.modelValue)),
  set: (value: string) => emit('update:modelValue', value),
});

async function loadStores() {
  loading.value = true;
  try {
    const response = await adminStoreApi.list({ page: 1, page_size: 200 });
    stores.value = response.items;
  } catch (error) {
    ElMessage.error(error instanceof Error ? error.message : '门店选项加载失败');
  } finally {
    loading.value = false;
  }
}

onMounted(() => {
  void loadStores();
});
</script>

<template>
  <el-select
    v-model="innerValue"
    :clearable="clearable"
    :filterable="filterable"
    :placeholder="placeholder"
    :loading="loading"
    :style="style"
  >
    <el-option v-for="store in stores" :key="store.id" :label="store.name" :value="String(store.id)" />
  </el-select>
</template>
