<template>
  <PanelLayout>
    <slot />
  </PanelLayout>
</template>

<script setup>
// غلاف للتوافق: كل صفحات المدير تستعمل التخطيط الموحّد PanelLayout (قائمة المدير تُبنى فيه حسب الدور)
import PanelLayout from '@/Layouts/PanelLayout.vue';
</script>
