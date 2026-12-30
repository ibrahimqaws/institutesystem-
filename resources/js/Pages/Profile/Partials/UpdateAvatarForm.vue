<script setup>
import { confirmDialog } from '@/Composables/useConfirm';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const user = computed(() => usePage().props.auth.user);
const fileInput = ref(null);
const preview = ref(null);

const form = useForm({ avatar: null });

const onPick = (e) => {
    const file = e.target.files?.[0];
    if (!file) return;
    form.avatar = file;
    preview.value = URL.createObjectURL(file);
};

const submit = () => {
    form.post(route('profile.avatar.update'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            preview.value = null;
            if (fileInput.value) fileInput.value.value = '';
        },
    });
};

const remove = async () => {
    if (!(await confirmDialog('هل تريد إزالة صورتك الشخصية؟', { confirmText: 'إزالة' }))) return;
    router.delete(route('profile.avatar.destroy'), { preserveScroll: true });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-black text-ink">الصورة الشخصية</h2>
            <p class="mt-1 text-sm text-ink-muted">تظهر صورتك في الشريط الجانبي ولوحتك. الصيغ المسموحة: JPG وPNG وWEBP، وبحجم لا يتجاوز 2 ميغابايت.</p>
        </header>

        <div class="mt-6 flex flex-col gap-6 sm:flex-row sm:items-center">
            <img v-if="preview" :src="preview" alt="معاينة الصورة" class="h-20 w-20 shrink-0 rounded-full object-cover ring-2 ring-edu-200" />
            <UserAvatar v-else :user="user" size="lg" />

            <form @submit.prevent="submit" class="flex-1 space-y-3">
                <input
                    ref="fileInput"
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    class="block w-full text-sm text-ink-soft file:me-3 file:rounded-lg file:border-0 file:bg-edu-100 file:px-4 file:py-2 file:font-bold file:text-edu-700 hover:file:bg-edu-200"
                    @change="onPick"
                />
                <InputError :message="form.errors.avatar" />

                <div class="flex flex-wrap items-center gap-2">
                    <PrimaryButton :disabled="!form.avatar || form.processing">رفع الصورة</PrimaryButton>
                    <button
                        v-if="user.avatar_url"
                        type="button"
                        class="rounded-lg border border-red-200 px-4 py-2.5 text-sm font-bold text-red-600 transition hover:bg-red-50"
                        @click="remove"
                    >
                        إزالة الصورة
                    </button>
                </div>
            </form>
        </div>
    </section>
</template>
