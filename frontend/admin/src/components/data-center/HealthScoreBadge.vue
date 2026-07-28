<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
  score: number;
  riskLevel?: string | null;
}>();

const normalizedScore = computed(() => {
  return Number.isFinite(props.score) ? props.score : 0;
});

const tagType = computed(() => {
  if (props.riskLevel === 'risk' || normalizedScore.value < 60) {
    return 'danger';
  }

  if (props.riskLevel === 'attention' || normalizedScore.value < 80) {
    return 'warning';
  }

  return 'success';
});

const text = computed(() => `${normalizedScore.value.toFixed(1)} 分`);
</script>

<template>
  <el-tag :type="tagType" effect="light" round>
    {{ text }}
  </el-tag>
</template>
