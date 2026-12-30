<script setup>
import { computed } from 'vue';

// صورة المستخدم، أو الحرف الأول من اسمه عند غياب الصورة.
const props = defineProps({
    user: { type: Object, required: true },
    size: { type: String, default: 'md' }, // sm | md | lg
});

const sizes = {
    sm: 'h-8 w-8 text-xs',
    md: 'h-10 w-10 text-sm',
    lg: 'h-16 w-16 text-xl',
};

const initial = computed(() => (props.user?.name || '?').trim().charAt(0));
</script>

<template>
    <img
        v-if="user.avatar_url"
        :src="user.avatar_url"
        :alt="`صورة ${user.name}`"
        :class="[sizes[size], 'shrink-0 rounded-full object-cover ring-2 ring-white']"
    />
    <span
        v-else
        aria-hidden="true"
        :class="[sizes[size], 'flex shrink-0 items-center justify-center rounded-full bg-edu-100 font-black text-edu-700 ring-2 ring-white']"
    >{{ initial }}</span>
</template>
