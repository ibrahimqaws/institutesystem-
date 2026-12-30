<template>
  <div :class="[cardClass, 'p-5 sm:p-6 mb-6']">
    <div class="flex flex-wrap justify-between items-center gap-3 mb-5">
      <div>
        <h3 class="text-lg font-black text-ink">📅 جدول المحاضرات <span class="edu-underline">الأسبوعي</span></h3>
        <p class="text-xs text-ink-muted mt-1">محاضراتك موزعة حسب أيام الأسبوع</p>
      </div>
      <span :class="chip('green')">
        {{ batches.length }} مجموعة
      </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-3">
      <div
        v-for="day in order"
        :key="day"
        :class="['rounded-xl border p-3 min-h-[110px]', day === today ? 'border-edu-600 bg-edu-100' : 'border-ink-line bg-edu-50']"
      >
        <div class="flex items-center justify-between mb-2">
          <span class="text-xs font-black" :class="day === today ? 'text-edu-700' : 'text-ink-soft'">{{ dayNames[day] }}</span>
          <span v-if="day === today" class="text-xs font-bold bg-edu-600 text-white rounded-md px-1.5 py-0.5">اليوم</span>
        </div>
        <div v-for="b in byDay[day]" :key="b.id" class="mb-2 p-2 rounded-lg bg-white border border-ink-line shadow-card">
          <div class="text-xs font-bold text-ink break-words">{{ b.name }}</div>
          <div class="text-xs text-ink-muted font-mono" dir="ltr">{{ b.start_time || '--:--' }}<span v-if="b.end_time"> - {{ b.end_time }}</span></div>
          <div v-if="b.room" class="text-xs text-ink-muted">🏛️ {{ b.room }}</div>
        </div>
        <div v-if="!byDay[day].length" class="text-xs text-ink-muted">—</div>
      </div>
    </div>

    <section
      v-if="unscheduled.length"
      class="mt-5 rounded-xl border border-sun bg-sun-soft p-4"
      aria-labelledby="unscheduled-title"
    >
      <h4 id="unscheduled-title" class="text-sm font-black text-ink mb-1">
        مجموعات بلا موعد أسبوعي ({{ unscheduled.length }})
      </h4>
      <p class="text-xs text-ink-soft mb-3">
        هذه المجموعات لم يُحدَّد لها أيام بعد، لذلك لا تظهر في الجدول أعلاه. المحاضرات ما زالت مسجّلة لك، والرجاء مراجعة الإدارة لتحديد موعدها.
      </p>
      <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2">
        <li
          v-for="b in unscheduled"
          :key="b.id"
          class="rounded-lg bg-white border border-ink-line px-3 py-2"
        >
          <div class="text-sm font-bold text-ink break-words">{{ b.name }}</div>
          <div class="text-xs text-ink-muted">
            <span v-if="b.subject_name">{{ b.subject_name }}</span>
            <span v-if="b.room"> · {{ b.room }}</span>
          </div>
        </li>
      </ul>
    </section>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { cardClass, chip } from '@/Components/Admin/ui.js';

const props = defineProps({
  batches: { type: Array, default: () => [] },
  dayNames: { type: Object, default: () => ({}) },
});

const order = ['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'];
const jsDays = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];
const today = jsDays[new Date().getDay()];

const byDay = computed(() => {
  const map = Object.fromEntries(order.map((d) => [d, []]));
  props.batches.forEach((b) => (b.days || []).forEach((d) => map[d]?.push(b)));
  order.forEach((d) => map[d].sort((a, b) => (a.start_time || '').localeCompare(b.start_time || '')));
  return map;
});

const unscheduled = computed(() => props.batches.filter((b) => !(b.days || []).length));
</script>
