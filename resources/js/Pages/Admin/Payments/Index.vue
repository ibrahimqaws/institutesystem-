<template>
  <AdminLayout>
    <Head title="الأقساط والمدفوعات" />
    <header class="flex flex-wrap justify-between items-center gap-4 mb-8">
      <div>
        <h1 :class="pageTitle">سجل المقبوضات وأقساط <span class="edu-underline">الطلاب</span></h1>
        <p :class="[pageSubtitle, 'mt-3']">تسجيل الدفعات ومتابعة المتبقي على كل طالب وطباعة سندات القبض.</p>
      </div>
      <button @click="openCreate" :class="primaryBtn">
        + تسجيل دفعة جديدة
      </button>
    </header>

    <!-- المتبقي على الطلاب -->
    <section :class="[cardClass, 'p-5 sm:p-6 mb-8']">
      <div class="flex justify-between items-center mb-4">
        <h2 class="font-bold text-amber-700">⏳ الأقساط المتبقية على الطلاب ({{ owing.length }})</h2>
        <span class="text-sm text-ink-soft">الإجمالي: <b class="text-amber-700">{{ money(owingTotal) }}</b></span>
      </div>
      <div class="overflow-x-auto max-h-64 overflow-y-auto">
        <table class="w-full text-start text-xs">
          <thead>
            <tr class="bg-edu-100 text-edu-800 font-bold">
              <th class="p-2 rounded-s-lg">الطالب</th><th class="p-2">المجموعة</th><th class="p-2">الرسوم</th><th class="p-2">المدفوع</th><th class="p-2">المتبقي</th><th class="p-2 rounded-e-lg"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-ink-line">
            <tr v-for="b in owing" :key="b.student_id + '-' + b.batch_id">
              <td class="p-2 text-ink font-bold">{{ b.student_name }}</td>
              <td class="p-2 text-ink-soft">{{ b.batch_name }} <span class="text-edu-700">({{ b.course_title }})</span></td>
              <td class="p-2 text-ink-soft">{{ money(b.fee) }}</td>
              <td class="p-2 text-edu-700">{{ money(b.paid) }}</td>
              <td class="p-2 text-amber-700 font-black">{{ money(b.remaining) }}</td>
              <td class="p-2 text-end"><button @click="openCreate(b)" class="px-2.5 py-1 bg-edu-100 text-edu-700 rounded-lg font-semibold">تسديد</button></td>
            </tr>
            <tr v-if="owing.length === 0"><td colspan="6" class="p-4 text-center text-ink-muted">لا توجد أقساط متبقية 🎉</td></tr>
          </tbody>
        </table>
      </div>
    </section>

    <div class="flex flex-wrap gap-3 mb-5">
      <input v-model="search" @keyup.enter="doSearch" type="search" placeholder="بحث باسم الطالب أو رقم السند..." :class="[inputClass, 'max-w-xs']" />
      <button @click="doSearch" class="px-4 py-2 bg-edu-100 text-edu-700 text-sm font-bold rounded-lg hover:bg-edu-200">بحث</button>
      <select v-model="batchId" @change="doSearch" aria-label="تصفية المدفوعات حسب المجموعة" :class="[inputClass, 'max-w-xs']">
        <option :value="null">كل المجموعات</option>
        <option v-for="b in batches" :key="b.id" :value="b.id">{{ b.course?.title || '—' }} · {{ b.name }}</option>
      </select>
    </div>

    <div :class="[cardClass, 'overflow-x-auto hidden md:block']">
      <table class="w-full text-start">
        <thead>
          <tr class="bg-edu-100 text-edu-800 text-xs font-bold">
            <th class="p-4">رقم السند</th><th class="p-4">الطالب</th><th class="p-4">الكورس / المجموعة</th>
            <th class="p-4">المبلغ</th><th class="p-4">الوسيلة</th><th class="p-4">التاريخ</th><th class="p-4 text-center">العمليات</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-ink-line text-sm">
          <tr v-for="p in payments.data" :key="p.id" class="hover:bg-edu-50">
            <td class="p-4 font-mono font-bold text-amber-700">#{{ p.receipt_number }}</td>
            <td class="p-4 font-bold text-ink">{{ p.student?.name || '—' }}</td>
            <td class="p-4 text-edu-700">{{ p.batch?.course?.title }} ({{ p.batch?.name }})</td>
            <td class="p-4 font-black text-edu-700">{{ money(p.amount_paid) }}</td>
            <td class="p-4 text-xs text-ink-soft">{{ methods[p.payment_method] || p.payment_method }}</td>
            <td class="p-4 text-ink-muted text-xs font-mono">{{ p.payment_date }}</td>
            <td class="p-4 text-center whitespace-nowrap space-x-2 space-x-reverse">
              <a :href="route('admin.payments.receipt', p.id)" target="_blank" class="px-3 py-1.5 bg-white border border-ink-line hover:bg-edu-50 text-ink-soft rounded-md text-xs font-bold">🖨️ سند</a>
              <button @click="openEdit(p)" class="px-3 py-1.5 bg-edu-100 hover:bg-edu-200 text-edu-700 rounded-md text-xs font-bold">تعديل</button>
              <button @click="remove(p)" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-700 rounded-md text-xs font-bold">حذف</button>
            </td>
          </tr>
          <tr v-if="payments.data.length === 0"><td colspan="7" class="p-8 text-center text-ink-muted">لا توجد دفعات مسجلة.</td></tr>
        </tbody>
      </table>
    </div>

    <!-- بطاقات الجوال -->
    <div class="md:hidden space-y-3">
      <article v-for="p in payments.data" :key="p.id" :class="[cardClass, 'p-4']">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="font-black text-ink break-words">{{ p.student?.name || '—' }}</p>
            <p class="text-xs text-edu-700 break-words">{{ p.batch?.course?.title }} ({{ p.batch?.name }})</p>
          </div>
          <span class="font-mono text-xs font-bold text-amber-700 whitespace-nowrap">#{{ p.receipt_number }}</span>
        </div>
        <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
          <div><dt class="text-xs text-ink-muted">المبلغ</dt><dd class="font-black text-edu-700">{{ money(p.amount_paid) }}</dd></div>
          <div><dt class="text-xs text-ink-muted">الوسيلة</dt><dd class="text-ink-soft">{{ methods[p.payment_method] || p.payment_method }}</dd></div>
          <div class="col-span-2"><dt class="text-xs text-ink-muted">التاريخ</dt><dd class="font-mono text-ink-soft" dir="ltr">{{ p.payment_date }}</dd></div>
        </dl>
        <div class="mt-4 grid grid-cols-3 gap-2">
          <a :href="route('admin.payments.receipt', p.id)" target="_blank" class="min-h-[44px] flex items-center justify-center rounded-lg bg-white border border-ink-line text-ink-soft font-bold text-sm">سند</a>
          <button type="button" @click="openEdit(p)" class="min-h-[44px] rounded-lg bg-edu-100 text-edu-700 font-bold text-sm">تعديل</button>
          <button type="button" @click="remove(p)" class="min-h-[44px] rounded-lg bg-red-50 text-red-700 font-bold text-sm">حذف</button>
        </div>
      </article>
      <p v-if="payments.data.length === 0" class="p-6 text-center text-ink-muted">لا توجد دفعات مسجلة.</p>
    </div>
    <Pagination :links="payments.links" />

    <PaymentModal :show="showModal" :payment="editing" :preset="preset" :balances="balances" @close="showModal = false" />
  </AdminLayout>
</template>

<script setup>
import { confirmDialog } from '@/Composables/useConfirm';
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import PaymentModal from './PaymentModal.vue';
import { inputClass, cardClass, money, primaryBtn, pageTitle, pageSubtitle } from '@/Components/Admin/ui';

const props = defineProps({ payments: Object, balances: Array, filters: Object, batches: Array });

const methods = { cash: '💵 نقداً', transfer: '🏦 تحويل', card: '💳 بطاقة' };
const search = ref(props.filters?.search || '');
const batchId = ref(props.filters?.batch_id ?? null);
const showModal = ref(false);
const editing = ref(null);
const preset = ref(null);

const owing = computed(() => props.balances.filter((b) => b.remaining > 0));
const owingTotal = computed(() => owing.value.reduce((s, b) => s + b.remaining, 0));

const doSearch = () => router.get(
  route('admin.payments.index'),
  { search: search.value || undefined, batch_id: batchId.value || undefined },
  { preserveState: true, preserveScroll: true, replace: true }
);
const openCreate = (b = null) => { editing.value = null; preset.value = b && b.student_id ? b : null; showModal.value = true; };
const openEdit = (p) => { editing.value = p; preset.value = null; showModal.value = true; };
const remove = async (p) => {
  if (await confirmDialog(`حذف الدفعة #${p.receipt_number}؟ سيزيد المتبقي على الطالب.`)) router.delete(route('admin.payments.destroy', p.id), { preserveScroll: true });
};
</script>
