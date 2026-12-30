import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            // خطوط أكبر لسهولة القراءة (الافتراضي: xs=12 sm=14 base=16 lg=18 xl=20 2xl=24 3xl=30 4xl=36)
            fontSize: {
                xs: ['0.9375rem', { lineHeight: '1.5rem' }],
                sm: ['1.0625rem', { lineHeight: '1.65rem' }],
                base: ['1.1875rem', { lineHeight: '1.85rem' }],
                lg: ['1.3125rem', { lineHeight: '1.95rem' }],
                xl: ['1.5rem', { lineHeight: '2.1rem' }],
                '2xl': ['1.75rem', { lineHeight: '2.3rem' }],
                '3xl': ['2.125rem', { lineHeight: '2.6rem' }],
                '4xl': ['2.5rem', { lineHeight: '3rem' }],
            },
            fontFamily: {
                sans: ['Cairo', 'Tajawal', 'Segoe UI', 'Tahoma', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                // نظام ألوان منارة — كحلي رسمي (المعتمد). الاسم edu محفوظ للتوافق مع كل الصفحات.
                edu: {
                    50: '#EEF3F8', // خلفية الصفحة
                    100: '#E8EBF7', // أقسام فاتحة
                    200: '#CDD4EE',
                    300: '#A3AFDE',
                    400: '#6F82C7',
                    500: '#4A5DAE',
                    600: '#2B3A8C', // الأساسي (الأزرار، الروابط، التمييز)
                    700: '#222E70', // hover
                    800: '#1B2459',
                    900: '#141A42',
                },
                ink: {
                    DEFAULT: '#1E2A3A', // النص الأساسي والعناوين
                    soft: '#3A4858',
                    muted: '#55606E',   // نص ثانوي (تباين ≥ 4.5 على كل خلفيات edu)
                    line: '#D8E0EA',    // حدود البطاقات
                },
                topbar: '#1E2A3A',      // الشريط العلوي الداكن
                sun: {
                    DEFAULT: '#F5B301', // التمييز الصغير فقط (شارات، تنبيهات)
                    soft: '#FFF6D6',
                },
            },
            borderRadius: {
                card: '14px',
            },
            boxShadow: {
                card: '0 1px 2px rgba(27, 42, 58, 0.04), 0 4px 14px rgba(27, 42, 58, 0.05)',
                pop: '0 12px 40px rgba(27, 42, 58, 0.18)',
            },
        },
    },

    plugins: [forms],
};
