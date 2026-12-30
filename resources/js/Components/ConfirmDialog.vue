<template>
  <Teleport to="body">
    <div
      v-if="confirmState.show"
      class="fixed inset-0 z-[60] flex items-center justify-center bg-ink/50 backdrop-blur-sm p-4"
      dir="rtl"
      @click.self="cancel"
    >
      <div
        role="alertdialog"
        aria-modal="true"
        :aria-labelledby="titleId"
        :aria-describedby="messageId"
        class="w-full max-w-md rounded-card bg-white border border-ink-line shadow-pop p-6"
        @keydown.esc.prevent="cancel"
      >
        <h3 :id="titleId" class="text-lg font-black text-ink mb-2">{{ confirmState.title }}</h3>
        <p :id="messageId" class="text-sm leading-7 text-ink-soft">{{ confirmState.message }}</p>

        <div class="mt-6 flex flex-wrap justify-end gap-3">
          <button
            ref="cancelBtn"
            type="button"
            class="min-h-[44px] px-5 rounded-lg border border-ink-line bg-white text-ink-soft text-sm font-bold hover:bg-edu-50"
            @click="cancel"
          >
            {{ confirmState.cancelText }}
          </button>
          <button
            type="button"
            class="min-h-[44px] px-5 rounded-lg text-sm font-bold text-white"
            :class="confirmState.tone === 'danger' ? 'bg-red-600 hover:bg-red-700' : 'bg-edu-600 hover:bg-edu-700'"
            @click="accept"
          >
            {{ confirmState.confirmText }}
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { nextTick, ref, watch, getCurrentInstance } from 'vue';
import { confirmState, settleConfirm } from '@/Composables/useConfirm';

const uid = getCurrentInstance()?.uid ?? Math.random().toString(36).slice(2);
const titleId = `confirm-title-${uid}`;
const messageId = `confirm-msg-${uid}`;
const cancelBtn = ref(null);
const panel = ref(null);
let previouslyFocused = null;

const accept = () => settleConfirm(true);
const cancel = () => settleConfirm(false);

// عند الفتح: نحفظ التركيز الحالي، ونضع التركيز على زر الإلغاء (الإجراء الآمن)
watch(
  () => confirmState.show,
  async (open) => {
    if (open) {
      previouslyFocused = document.activeElement;
      await nextTick();
      cancelBtn.value?.focus();
    } else if (previouslyFocused?.focus) {
      previouslyFocused.focus();
      previouslyFocused = null;
    }
  }
);
</script>
