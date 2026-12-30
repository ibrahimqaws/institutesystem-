<template>
  <header class="flex items-center gap-4 bg-white p-4 rounded-card border border-ink-line shadow-card">
    <UserAvatar :user="$page.props.auth.user" size="lg" />
    <div class="min-w-0">
      <h1 class="text-2xl font-black text-ink">مرحباً <span class="edu-underline">{{ name }}</span></h1>
      <p class="text-sm text-ink-muted mt-1">تابع جدولك الدراسي، سجل حضورك، علاماتك، موادك، ووضعك المالي.</p>
    </div>
  </header>
</template>

<script setup>
import UserAvatar from '@/Components/UserAvatar.vue';

defineProps({ name: { type: String, default: '' } });
</script>
