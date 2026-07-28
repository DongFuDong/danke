<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
  value: string;
  mode: 'status' | 'severity';
}>();

const mapping = computed(() => {
  if (props.mode === 'severity') {
    if (props.value === 'critical') {
      return { type: 'danger', label: '严重' };
    }

    return { type: 'warning', label: '预警' };
  }

  if (props.value === 'recovered') {
    return { type: 'success', label: '已恢复' };
  }

  if (props.value === 'ignored') {
    return { type: 'info', label: '已忽略' };
  }

  return { type: 'danger', label: '待处理' };
});
</script>

<template>
  <el-tag :type="mapping.type" effect="light" round>
    {{ mapping.label }}
  </el-tag>
</template>
