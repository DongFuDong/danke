<script setup lang="ts">
import type { TimeSlot } from '@/types';

const props = defineProps<{
  slots: TimeSlot[];
  modelValue?: string;
}>();

const emit = defineEmits<{
  (event: 'update:modelValue', value: string): void;
  (event: 'select', slot: TimeSlot): void;
}>();

function handleSelect(slot: TimeSlot) {
  if (!slot.clickable) {
    return;
  }

  emit('update:modelValue', slot.value);
  emit('select', slot);
}

function isActive(slot: TimeSlot): boolean {
  return props.modelValue === slot.value;
}
</script>

<template>
  <view class="slot-list">
    <view
      v-for="slot in slots"
      :key="slot.value"
      class="slot-item"
      :class="{
        'slot-item--disabled': !slot.clickable,
        'slot-item--active': isActive(slot),
      }"
      @tap="handleSelect(slot)"
    >
      <text class="slot-item__label">{{ slot.label }}</text>
      <text class="slot-item__status">{{ slot.statusText }}</text>
      <text v-if="slot.nextDay" class="slot-item__extra">跨天</text>
    </view>
  </view>
</template>

<style scoped lang="scss">
.slot-list {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16rpx;
}

.slot-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  min-height: 132rpx;
  padding: 16rpx 12rpx;
  border-radius: 16rpx;
  background: #fff5e3;
  color: #ff9800;
  text-align: center;
}

.slot-item--active {
  background: #ff9f0f;
  color: #ffffff;
}

.slot-item--disabled {
  background: #eff0f2;
  color: #9ca3af;
}

.slot-item__label {
  font-size: 30rpx;
  font-weight: 800;
}

.slot-item__status,
.slot-item__extra {
  margin-top: 8rpx;
  font-size: 22rpx;
}
</style>
