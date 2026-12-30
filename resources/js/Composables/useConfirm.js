import { reactive } from 'vue';

// حالة نافذة التأكيد المشتركة. تُعرض مرة واحدة في PanelLayout.
export const confirmState = reactive({
  show: false,
  title: 'تأكيد الإجراء',
  message: '',
  confirmText: 'تأكيد',
  cancelText: 'إلغاء',
  tone: 'danger', // danger | primary
  resolver: null,
});

/**
 * يعرض نافذة تأكيد مخصصة ويعيد وعداً يُحل إلى true (تأكيد) أو false (إلغاء).
 * الاستعمال: if (await confirmDialog('حذف؟', { tone: 'danger' })) { ... }
 */
export function confirmDialog(message, options = {}) {
  // إن كانت نافذة مفتوحة، نُلغي السابقة أولاً حتى لا يبقى وعد معلّق
  if (confirmState.resolver) confirmState.resolver(false);

  return new Promise((resolve) => {
    Object.assign(confirmState, {
      show: true,
      message,
      title: options.title ?? 'تأكيد الإجراء',
      confirmText: options.confirmText ?? 'تأكيد',
      cancelText: options.cancelText ?? 'إلغاء',
      tone: options.tone ?? 'danger',
      resolver: resolve,
    });
  });
}

export function settleConfirm(value) {
  const resolve = confirmState.resolver;
  confirmState.show = false;
  confirmState.resolver = null;
  if (resolve) resolve(value);
}
