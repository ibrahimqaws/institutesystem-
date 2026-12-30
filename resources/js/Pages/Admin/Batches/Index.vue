<template>
  <AdminLayout>
    <Head title="المجموعات الدراسية" />
    <header class="flex flex-wrap justify-between items-center gap-4 mb-8">
      <div>
        <h1 :class="pageTitle">إدارة <span class="edu-underline">المجموعات الدراسية</span></h1>
        <p :class="[pageSubtitle, 'mt-3']">ربط المجموعة بالكورس والمدرس والقاعة والتوقيت، مع منع التعارض تلقائياً.</p>
      </div>
      <button @click="openCreate" :class="primaryBtn">+ إضافة مجموعة</button>
    </header>

    <div class="flex flex-wrap gap-2 mb-5" role="tablist" aria-label="تصفية المجموعات حسب الحالة">
      <button
        v-for="opt in statusOptions"
        :key="opt.value"
        type="button"
        role="tab"
        :aria-selected="(status || '') === opt.value"
        @click="filterBy(opt.value)"
        :class="[
          'min-h-[44px] px-4 rounded-lg text-sm font-bold border transition',
          (status || '') === opt.value
            ? 'bg-edu-600 text-white border-edu-600'
            : 'bg-white text-ink-soft border-ink-line hover:border-edu-400'
        ]"
      >
        {{ opt.label }}
      </button>
    </div>

    <div :class="[cardClass, 'overflow-x-auto hidden md:block']">
      <table class="w-full text-start">
        <thead>
          <tr class="bg-edu-100 text-edu-800 text-xs font-bold">
            <th class="p-4">المجموعة</th>
            <th class="p-4">الكورس</th>
            <th class="p-4">المدرس</th>
            <th class="p-4">القاعة</th>
            <th class="p-4">الجدول</th>
            <th class="p-4">الطلاب</th>
            <th class="p-4">الحالة</th>
            <th class="p-4 text-center">العمليات</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-ink-line text-sm">
          <tr v-for="b in batches" :key="b.id" class="hover:bg-edu-50">
            <td class="p-4 font-bold text-ink">{{ b.name }}</td>
            <td class="p-4 text-edu-700">{{ b.course?.title || '—' }}</td>
            <td class="p-4 text-ink-soft">{{ b.teacher?.name || '—' }}</td>
            <td class="p-4 text-ink-soft">{{ b.classroom?.name || 'بدون قاعة' }}</td>
            <td class="p-4 text-xs text-ink-soft">
              {{ b.schedule_label || '—' }}
              <div class="text-ink-muted font-mono mt-1">{{ b.start_date }} ← {{ b.end_date || '...' }}</div>
            </td>
            <td class="p-4 text-ink-soft">
              {{ b.students_count }}<span v-if="b.classroom"> / {{ b.classroom.capacity }}</span>
            </td>
            <td class="p-4">
              <span :class="chip(statusTone[b.status] || 'gray')">{{ statusLabel[b.status] || b.status }}</span>
            </td>
            <td class="p-4 text-center whitespace-nowrap space-x-2 space-x-reverse">
              <button @click="openEdit(b)" class="px-3 py-1.5 bg-edu-100 hover:bg-edu-200 text-edu-700 rounded-md text-xs font-bold">تعديل</button>
              <button @click="remove(b)" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 rounded-md text-xs font-bold">حذف</button>
            </td>
          </tr>
          <tr v-if="batches.length === 0">
            <td colspan="8" class="p-8 text-center text-ink-muted">{{ status ? 'لا توجد مجموعات بهذه الحالة.' : 'لا توجد مجموعات دراسية حالياً.' }}</td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- بطاقات الجوال -->
    <div class="md:hidden space-y-3">
      <article v-for="b in batches" :key="b.id" :class="[cardClass, 'p-4']">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <h3 class="font-black text-ink break-words">{{ b.name }}</h3>
            <p class="text-sm text-edu-700">{{ b.course?.title || '—' }}</p>
          </div>
          <span :class="chip(statusTone[b.status] || 'gray')">{{ statusLabel[b.status] || b.status }}</span>
        </div>
        <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
          <div><dt class="text-xs text-ink-muted">المدرس</dt><dd class="text-ink-soft">{{ b.teacher?.name || '—' }}</dd></div>
          <div><dt class="text-xs text-ink-muted">القاعة</dt><dd class="text-ink-soft">{{ b.classroom?.name || 'بدون قاعة' }}</dd></div>
          <div class="col-span-2"><dt class="text-xs text-ink-muted">الجدول</dt><dd class="text-ink-soft">{{ b.schedule_label || '—' }}</dd></div>
          <div><dt class="text-xs text-ink-muted">الطلاب</dt><dd class="text-ink-soft">{{ b.students_count }}<span v-if="b.classroom"> / {{ b.classroom.capacity }}</span></dd></div>
        </dl>
        <div class="mt-4 grid grid-cols-2 gap-2">
          <button type="button" @click="openEdit(b)" class="min-h-[44px] rounded-lg bg-edu-100 text-edu-700 font-bold text-sm">تعديل</button>
          <button type="button" @click="remove(b)" class="min-h-[44px] rounded-lg bg-red-50 text-red-700 font-bold text-sm">حذف</button>
        </div>
      </article>
      <p v-if="batches.length === 0" class="p-6 text-center text-ink-muted">{{ status ? 'لا توجد مجموعات بهذه الحالة.' : 'لا توجد مجموعات دراسية حالياً.' }}</p>
    </div>

    <BatchModal :show="showModal" :batch="editing" :courses="courses" :teachers="teachers" :classrooms="classrooms" :days="days" @close="showModal = false" />
  </AdminLayout>
</template>

<script setup>
import { confirmDialog } from '@/Composables/useConfirm';
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import BatchModal from './BatchModal.vue';
import { primaryBtn, cardClass, pageTitle, pageSubtitle, chip } from '@/Components/Admin/ui';

defineProps({ batches: Array, courses: Array, teachers: Array, classrooms: Array, days: Object, status: { type: String, default: null } });

const statusOptions = [
  { value: '', label: 'الكل' },
  { value: 'active', label: 'نشطة' },
  { value: 'completed', label: 'منتهية' },
  { value: 'cancelled', label: 'ملغاة' },
];

const filterBy = (value) => {
  router.get(route('admin.batches.index'), value ? { status: value } : {}, { preserveState: true, preserveScroll: true, replace: true });
};

const statusLabel = { active: 'نشطة', completed: 'منتهية', cancelled: 'ملغاة' };
const statusTone = { active: 'green', completed: 'gray', cancelled: 'red' };
const showModal = ref(false);
const editing = ref(null);

const openCreate = () => { editing.value = null; showModal.value = true; };
const openEdit = (b) => { editing.value = b; showModal.value = true; };
const remove = async (b) => {
  if (await confirmDialog(`حذف المجموعة «${b.name}»؟`)) router.delete(route('admin.batches.destroy', b.id), { preserveScroll: true });
};
</script>
