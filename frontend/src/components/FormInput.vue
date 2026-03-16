<script setup lang="ts">
defineProps<{
  id: string
  modelValue: string
  type?: string
  label: string
  error?: string | string[]
  placeholder?: string
  required?: boolean
  autocomplete?: string
  readonly?: boolean
  inputClass?: string
}>()

defineEmits<{
  'update:modelValue': [value: string]
}>()
</script>

<template>
  <div>
    <label :for="id" class="block text-sm font-medium text-gray-700">{{ label }}</label>
    <input
      :id="id"
      :value="modelValue"
      :type="type ?? 'text'"
      :placeholder="placeholder"
      :required="required"
      :autocomplete="autocomplete"
      :readonly="readonly"
      :class="[
        'mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500',
        readonly && 'bg-gray-100 text-gray-500',
        inputClass,
      ]"
      @input="$emit('update:modelValue', ($event.target as HTMLInputElement).value)"
    />
    <p v-if="error" class="mt-1 text-sm text-red-600">
      {{ Array.isArray(error) ? error[0] : error }}
    </p>
  </div>
</template>
