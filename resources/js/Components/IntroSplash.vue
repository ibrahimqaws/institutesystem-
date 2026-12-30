<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

// تظهر شاشة البداية مرة واحدة في كل جلسة متصفح، وتُتخطّى لمن فعّل تقليل الحركة.
const STORAGE_KEY = 'manara_intro_seen';
const DURATION_MS = 2800;
const FADE_MS = 600;

const visible = ref(false);
const leaving = ref(false);
const timers = [];

const alreadySeen = () => {
    try {
        return sessionStorage.getItem(STORAGE_KEY) === '1';
    } catch (e) {
        return false;
    }
};

const markSeen = () => {
    try {
        sessionStorage.setItem(STORAGE_KEY, '1');
    } catch (e) {
        /* تجاهل: بعض المتصفحات تمنع التخزين */
    }
};

const finish = () => {
    if (!visible.value || leaving.value) return;
    leaving.value = true;
    markSeen();
    window.removeEventListener('keydown', onKeydown);
    timers.push(setTimeout(() => (visible.value = false), FADE_MS));
};

const onKeydown = (e) => {
    if (['Escape', 'Enter', ' '].includes(e.key)) finish();
};

onMounted(() => {
    const reduceMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
    if (alreadySeen() || reduceMotion) {
        markSeen();
        return;
    }
    visible.value = true;
    window.addEventListener('keydown', onKeydown);
    timers.push(setTimeout(finish, DURATION_MS));
});

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    timers.forEach(clearTimeout);
});
</script>

<template>
    <div
        v-if="visible"
        class="intro fixed inset-0 z-[100] flex cursor-pointer flex-col items-center justify-center overflow-hidden bg-topbar transition-opacity duration-500"
        :class="leaving ? 'pointer-events-none opacity-0' : 'opacity-100'"
        dir="rtl"
        role="dialog"
        aria-modal="true"
        aria-label="منارة"
        @click="finish"
    >
        <!-- وهج الشعلة -->
        <div class="glow pointer-events-none absolute h-[28rem] w-[28rem] rounded-full"></div>

        <!-- أشعة المنارة -->
        <div class="pointer-events-none absolute inset-0">
            <span v-for="deg in [-70, -45, -20, 20, 45, 70, 160, 200]" :key="deg" class="beam" :style="{ '--r': deg + 'deg' }"></span>
        </div>

        <!-- المنارة -->

        <img src="/manara-logo.png" alt="منارة" class="lighthouse relative h-48 w-48 object-contain" />
        <!-- الاسم والعبارة -->
        <h1 class="brand-title mt-8 text-6xl font-black tracking-wide text-white">منارة</h1>
        <p class="tagline mt-3 text-base font-semibold text-sun">نضيء دربك بالمعرفة</p>

        <span class="skip absolute bottom-6 text-xs text-white/50">اضغط للتخطّي</span>
    </div>
</template>

<style scoped>
.glow {
    background: radial-gradient(circle, rgba(245, 179, 1, 0.45) 0%, rgba(245, 179, 1, 0.12) 40%, transparent 70%);
    animation: glow-in 1.4s ease-out both;
}
.beam {
    position: absolute;
    left: 50%;
    top: 50%;
    width: 3px;
    height: 42%;
    margin-left: -1.5px;
    transform-origin: 50% 0;
    background: linear-gradient(to bottom, rgba(245, 179, 1, 0.75), transparent);
    opacity: 0;
    animation: beam-in 1.6s ease-out 0.6s forwards;
}
.lighthouse {
    animation: rise 1s ease-out both;
}
.flame {
    transform-origin: center;
    animation: flicker 1.8s ease-in-out infinite;
}
.brand-title {
    animation: rise 0.9s ease-out 1.1s both;
}
.tagline {
    animation: rise 0.9s ease-out 1.7s both;
}
.skip {
    animation: fade-in 0.8s ease-out 2s both;
}

@keyframes glow-in {
    from { opacity: 0; transform: scale(0.4); }
    to { opacity: 1; transform: scale(1); }
}
@keyframes beam-in {
    from { opacity: 0; transform: rotate(var(--r)) scaleY(0); }
    to { opacity: 0.9; transform: rotate(var(--r)) scaleY(1); }
}
@keyframes rise {
    from { opacity: 0; transform: translateY(18px); }
    to { opacity: 1; transform: translateY(0); }
}
@keyframes fade-in {
    from { opacity: 0; }
    to { opacity: 1; }
}
@keyframes flicker {
    0%, 100% { opacity: 1; transform: scale(1); }
    30% { opacity: 0.8; transform: scale(0.96); }
    60% { opacity: 1; transform: scale(1.03); }
}
</style>
