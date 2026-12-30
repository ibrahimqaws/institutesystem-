<template>
  <AdminLayout>
    <Head title="سجل العمليات المالية" />
    <header class="flex flex-wrap justify-between items-center gap-4 mb-8">
      <div>
        <h1 :class="pageTitle">سجل <span class="edu-underline">العمليات المالية</span></h1>
        <p :class="[pageSubtitle, 'mt-3']">كل إنشاء وتعديل وحذف للمدفوعات والرواتب والمصاريف، مع من قام به ومتى. للقراءة فقط.</p>
      </div>
    </header>

    <div class="edu-bar flex flex-wrap items-end gap-3 mb-5">
      <div>
        <label :class="labelClass" for="audit-type">النوع</label>
        <select id="audit-type" v-model="type" :class="[inputClass, 'w-44']" @change="apply">
          <option :value="null">الكل</option>
          <option v-for="t in types" :key="t" :value="t">{{ typeLabel[t] }}</option>
        </select>
      </div>
    </div>

    <!-- الجدول على الشاشات الكبيرة -->
    <div :class="[cardClass, 'overflow-x-auto hidden md:block']">
      <table class="w-full text-start">
        <thead>
          <tr class="bg-edu-100 text-edu-800 text-xs font-bold">
            <th class="p-4">التاريخ</th><th class="p-4">المستخدم</th><th class="p-4">الإجراء</th><th class="p-4">العنصر</th><th class="p-4">التفاصيل</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-ink-line text-sm">
          <tr v-for="log in logs.data" :key="log.id" class="hover:bg-edu-50 align-top">
            <td class="p-4 font-mono text-xs text-ink-muted" dir="ltr">{{ log.created_at }}</td>
            <td class="p-4 text-ink-soft">{{ log.user || 'النظام' }}</td>
            <td class="p-4"><span :class="chip(actionTone[log.action])">{{ actionLabel[log.action] }}</span></td>
            <td class="p-4 text-ink">{{ typeLabel[log.auditable_type] }} <span class="font-mono text-xs text-ink-muted">#{{ log.auditable_id }}</span></td>
            <td class="p-4 text-xs text-ink-soft"><div v-for="(text, key) in describe(log)" :key="key">{{ text }}</div></td>
          </tr>
          <tr v-if="logs.data.length === 0"><td colspan="5" class="p-8 text-center text-ink-muted">لا توجد عمليات مسجلة بعد.</td></tr>
        </tbody>
      </table>
    </div>

    <!-- البطاقات على الجوال -->
    <div class="md:hidden space-y-3">
      <article v-for="log in logs.data" :key="log.id" :class="[cardClass, 'p-4']">
        <div class="flex items-start justify-between gap-3">
          <div class="min-w-0">
            <p class="font-black text-ink">{{ typeLabel[log.auditable_type] }} <span class="font-mono text-xs text-ink-muted">#{{ log.auditable_id }}</span></p>
            <p class="text-xs text-ink-muted">{{ log.user || 'النظام' }} · <span dir="ltr">{{ log.created_at }}</span></p>
          </div>
          <span :class="chip(actionTone[log.action])">{{ actionLabel[log.action] }}</span>
        </div>
        <div class="mt-3 text-xs text-ink-soft space-y-1">
          <div v-for="(text, key) in describe(log)" :key="key">{{ text }}</div>
        </div>
      </article>
      <p v-if="logs.data.length === 0" class="p-6 text-center text-ink-muted">لا توجد عمليات مسجلة بعد.</p>
    </div>

    <Pagination :links="logs.links" />
  </AdminLayout>
</template>

<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Pagination from '@/Components/Admin/Pagination.vue';
import { inputClass, labelClass, cardClass, pageTitle, pageSubtitle, chip } from '@/Components/Admin/ui';

const props = defineProps({ logs: Object, filters: Object, types: Array });

const type = ref(props.filters?.type ?? null);
const typeLabel = { Payment: 'دفعة', Payroll: 'راتب', Expense: 'مصروف' };
const actionLabel = { created: 'إنشاء', updated: 'تعديل', deleted: 'حذف' };
const actionTone = { created: 'green', updated: 'blue', deleted: 'red' };

const fieldLabel = {
  amount_paid: 'المبلغ', payment_date: 'التاريخ', payment_method: 'الوسيلة', receipt_number: 'رقم السند',
  student_id: 'الطالب', batch_id: 'المجموعة', notes: 'ملاحظات',
  base_amount: 'الأساسي', bonus: 'المكافأة', deductions: 'الخصم', net_amount: 'الصافي', status: 'الحالة',
  paid_at: 'تاريخ الصرف', period_month: 'الشهر', title: 'البيان', amount: 'المبلغ', category: 'التصنيف',
  expense_date: 'التاريخ', user_id: 'المستخدم',
};

const describe = (log) => {
  const entries = Object.entries(log.changes || {});
  return entries.map(([key, value]) => {
    const name = fieldLabel[key] || key;
    if (log.action === 'updated' && value && typeof value === 'object' && 'old' in value) {
      return `${name}: ${value.old ?? '—'} ← ${value.new ?? '—'}`;
    }
    return `${name}: ${value ?? '—'}`;
  });
};

const apply = () => router.get(route('admin.audit.index'), { type: type.value || undefined }, { preserveState: true, preserveScroll: true, replace: true });
</script>
