<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Expense;
use App\Models\Grade;
use App\Models\Material;
use App\Models\Payment;
use App\Models\Payroll;
use App\Models\StudentNote;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * بيانات تجريبية كاملة: مدرسون، طلاب، مجموعات، تسجيلات، مدفوعات، حضور،
 * درجات، مواد، ملاحظات، مصاريف ورواتب. آمن لإعادة التشغيل (لا يكرر السجلات).
 */
class DemoDataSeeder extends Seeder
{
    private const DAY_NUMBERS = ['sun' => 0, 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6];

    public function run(): void
    {
        mt_srand(2026); // نتائج ثابتة في كل تشغيل

        $teachers = $this->seedTeachers();
        $students = $this->seedStudents();
        $batches = $this->seedBatches($teachers);
        $this->seedEnrollmentsAndRelated($batches, $students);
        $this->seedExpensesAndPayroll($teachers);
    }

    /* ------------------------------------------------------------------ */
    /* المستخدمون                                                          */
    /* ------------------------------------------------------------------ */

    private function seedTeachers(): array
    {
        $rows = [
            ['teacher@institute.com', 'أحمد المدرس', '0501000001', 6500],
            ['sara.alali@institute.com', 'سارة العلي', '0501000002', 6000],
            ['m.alharbi@institute.com', 'محمد الحربي', '0501000003', 6200],
            ['layla.q@institute.com', 'ليلى القحطاني', '0501000004', 5800],
            ['omar.s@institute.com', 'عمر الشهري', '0501000005', 6400],
        ];

        $teachers = [];
        foreach ($rows as [$email, $name, $phone, $salary]) {
            $teachers[] = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'phone' => $phone,
                    'password' => 'password',
                    'role' => 'teacher',
                    'is_active' => true,
                    'salary' => $salary,
                ]
            );
        }

        return $teachers;
    }

    private function seedStudents(): array
    {
        $names = [
            'خالد الطالب', 'نورة السبيعي', 'فهد العتيبي', 'ريم الدوسري', 'عبدالله الغامدي',
            'هند الزهراني', 'يوسف المطيري', 'أمل الشمري', 'سلطان العنزي', 'جود الحربي',
            'ماجد الخالدي', 'لينا البلوي', 'تركي السلمي', 'دانة الراشد', 'بدر القرني',
            'شهد العمري', 'راكان الجهني', 'مها الثقفي', 'سعود البقمي', 'غادة المالكي',
            'إبراهيم الأحمدي', 'رهف الحازمي', 'ناصر الرشيدي', 'عائشة الفيفي', 'زياد التميمي',
        ];

        $students = [];
        foreach ($names as $i => $name) {
            $email = $i === 0 ? 'student@institute.com' : 'student' . ($i + 1) . '@institute.com';
            $students[] = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'phone' => '0555' . str_pad((string) (100000 + $i * 37), 6, '0', STR_PAD_LEFT),
                    'password' => 'password',
                    'role' => 'student',
                    'is_active' => true,
                ]
            );
        }

        return $students;
    }

    /* ------------------------------------------------------------------ */
    /* المجموعات                                                           */
    /* ------------------------------------------------------------------ */

    private function seedBatches(array $teachers): array
    {
        $today = Carbon::today();
        $rooms = Classroom::pluck('id', 'name');

        // [اسم المجموعة, فهرس الكورس, فهرس المدرس, القاعة, الأيام, من, إلى, بداية (أسابيع قبل اليوم), مدة بالأسابيع, الحالة]
        $defs = [
            ['مجموعة الويب - الفترة المسائية', 0, 0, 'مختبر الحاسوب A', 'sat,mon,wed', '18:00', '20:00', 6, 14, 'active'],
            ['مجموعة بايثون - نهاية الأسبوع', 1, 4, 'مختبر الحاسوب B', 'fri,sat', '10:00', '13:00', 5, 12, 'active'],
            ['الإنجليزية - المجموعة الصباحية', 2, 1, 'قاعة 101', 'sun,tue,thu', '09:00', '10:30', 4, 10, 'active'],
            ['المحاسبة وExcel - المساء', 3, 2, 'قاعة 102', 'sun,tue', '17:00', '19:00', 7, 12, 'active'],
            ['التصميم الجرافيكي - الأحد والثلاثاء', 4, 3, 'ورشة المشاريع', 'sun,tue', '16:00', '18:30', 3, 10, 'active'],
            ['إدارة المشاريع PMP - مكثف', 5, 2, 'القاعة الكبرى', 'mon,wed', '19:00', '21:00', 8, 12, 'active'],
            ['التسويق الرقمي - المجموعة أ', 6, 1, 'قاعة 101', 'sat,wed', '16:00', '18:00', 2, 8, 'active'],
            ['أمن المعلومات - المجموعة أ', 7, 4, 'مختبر الحاسوب A', 'thu', '14:00', '18:00', 1, 14, 'active'],
            ['الويب - المجموعة السابقة', 0, 0, 'مختبر الحاسوب A', 'sat,mon', '18:00', '20:00', 22, 14, 'completed'],
            ['الإنجليزية - المجموعة السابقة', 2, 3, 'قاعة 102', 'sun,tue', '09:00', '10:30', 20, 10, 'completed'],
        ];

        $batches = [];
        foreach ($defs as [$name, $ci, $ti, $room, $days, $from, $to, $weeksAgo, $weeks, $status]) {
            $course = Course::where('title', CourseSeeder::COURSES[$ci]['title'])->firstOrFail();
            $start = $today->copy()->subWeeks($weeksAgo);
            $end = $start->copy()->addWeeks($weeks);

            $batches[] = Batch::updateOrCreate(
                ['name' => $name],
                [
                    'course_id' => $course->id,
                    'teacher_id' => $teachers[$ti]->id,
                    'classroom_id' => $rooms[$room] ?? null,
                    'subject_name' => $course->title,
                    'days' => $days,
                    'start_time' => $from . ':00',
                    'end_time' => $to . ':00',
                    'room_number' => $room,
                    'start_date' => $start->toDateString(),
                    'end_date' => $end->toDateString(),
                    'status' => $status,
                ]
            );
        }

        return $batches;
    }

    /* ------------------------------------------------------------------ */
    /* التسجيلات والمدفوعات والحضور والدرجات والمواد والملاحظات            */
    /* ------------------------------------------------------------------ */

    private function seedEnrollmentsAndRelated(array $batches, array $students): void
    {
        $today = Carbon::today();
        $receipt = 0;
        $firstTwoByBatch = [];

        foreach ($batches as $b => $batch) {
            $sessions = $this->pastSessionDates($batch, 8);
            $isCompleted = $batch->status === 'completed';
            $exams = $this->examPlan(count($sessions));

            foreach ($students as $s => $student) {
                // نصف الطلاب تقريباً في كل مجموعة، وطالب الحساب التجريبي في أول 3 مجموعات
                $enrolled = ((($s * 7) + ($b * 5)) % 4) < 2 || ($s === 0 && $b < 3);
                if (! $enrolled) {
                    continue;
                }

                $status = $isCompleted ? 'completed' : 'active';
                if (! $isCompleted && $s !== 0) {
                    if ($s % 11 === 5) {
                        $status = 'pending';
                    } elseif ($s % 13 === 7) {
                        $status = 'dropped';
                    }
                }

                $enrollDate = Carbon::parse($batch->start_date)->addDays($s % 5);
                if ($enrollDate->gt($today)) {
                    $enrollDate = $today->copy();
                }

                Enrollment::firstOrCreate(
                    ['student_id' => $student->id, 'batch_id' => $batch->id],
                    ['enrollment_date' => $enrollDate->toDateString(), 'status' => $status]
                );

                if (! in_array($status, ['active', 'completed'], true)) {
                    continue; // المعلّق والمنسحب بلا مدفوعات أو حضور
                }

                $firstTwoByBatch[$b][] = $student;

                // ---- المدفوعات ----
                $fee = (float) $batch->course->price;
                $plan = match (($s + $b) % 4) {
                    0 => [1.0],           // دفع كامل
                    1 => [0.4, 0.3],      // دفعتان، متبقٍ 30%
                    2 => [0.4],           // دفعة واحدة، متبقٍ 60%
                    default => [0.5, 0.5], // دفعتان، مسدد بالكامل
                };
                if ($isCompleted) {
                    $plan = [0.5, 0.5];
                }
                $methods = ['cash', 'transfer', 'card'];
                foreach ($plan as $k => $share) {
                    $payDate = $enrollDate->copy()->addWeeks($k * 3);
                    if ($payDate->gt($today)) {
                        $payDate = $today->copy();
                    }
                    $receipt++;
                    Payment::firstOrCreate(
                        ['receipt_number' => 'REC-DEMO-' . str_pad((string) $receipt, 4, '0', STR_PAD_LEFT)],
                        [
                            'student_id' => $student->id,
                            'batch_id' => $batch->id,
                            'amount_paid' => round($fee * $share, 2),
                            'payment_date' => $payDate->toDateString(),
                            'payment_method' => $methods[($s + $k) % 3],
                            'notes' => $k === 0 ? 'الدفعة الأولى' : 'قسط لاحق',
                        ]
                    );
                }

                // ---- الحضور ----
                foreach ($sessions as $date) {
                    $roll = mt_rand(1, 100);
                    $att = $roll <= 80 ? 'present' : ($roll <= 90 ? 'late' : 'absent');
                    Attendance::firstOrCreate(
                        ['batch_id' => $batch->id, 'student_id' => $student->id, 'date' => $date],
                        [
                            'teacher_id' => $batch->teacher_id,
                            'status' => $att,
                            'remarks' => $att === 'late' ? 'تأخر عن بداية المحاضرة' : ($att === 'absent' ? 'غياب بدون إشعار' : null),
                        ]
                    );
                }

                // ---- الدرجات ----
                foreach ($exams as [$title, $max]) {
                    $score = round($max * (0.55 + mt_rand(0, 45) / 100), 1);
                    Grade::firstOrCreate(
                        ['batch_id' => $batch->id, 'student_id' => $student->id, 'title' => $title],
                        ['max_score' => $max, 'score' => $score]
                    );
                }
            }

            $this->seedMaterials($batch, count($sessions));
        }

        $this->seedNotes($batches, $firstTwoByBatch);
    }

    /** آخر N تاريخ محاضرة فعلية (≤ اليوم) للمجموعة، من الأقدم إلى الأحدث. */
    private function pastSessionDates(Batch $batch, int $limit): array
    {
        $days = collect(explode(',', (string) $batch->days))
            ->map(fn ($d) => self::DAY_NUMBERS[trim($d)] ?? null)
            ->filter(fn ($d) => $d !== null)
            ->all();

        $start = Carbon::parse($batch->start_date)->startOfDay();
        $cursor = Carbon::parse($batch->end_date)->startOfDay();
        if ($cursor->gt(Carbon::today())) {
            $cursor = Carbon::today();
        }

        $dates = [];
        while ($cursor->gte($start) && count($dates) < $limit) {
            if (in_array($cursor->dayOfWeek, $days, true)) {
                $dates[] = $cursor->toDateString();
            }
            $cursor->subDay();
        }

        return array_reverse($dates);
    }

    private function examPlan(int $sessionCount): array
    {
        $all = [
            ['اختبار قصير 1', 20],
            ['الاختبار النصفي', 50],
            ['المشروع العملي', 100],
        ];

        return array_slice($all, 0, min(3, intdiv($sessionCount, 3)));
    }

    private function seedMaterials(Batch $batch, int $sessionCount): void
    {
        if ($sessionCount === 0) {
            return;
        }

        // ملف حقيقي صغير على القرص الخاص ليعمل زر التنزيل
        $path = 'materials/demo-batch-' . $batch->id . '.txt';
        Storage::disk(Material::DISK)->put(
            $path,
            "ملخص المحاضرة الأولى\n" . $batch->name . "\n\n"
            . "هذا ملف تجريبي أنشأه النظام لتجربة خاصية تنزيل المواد التعليمية.\n"
        );

        Material::firstOrCreate(
            ['batch_id' => $batch->id, 'title' => 'ملخص المحاضرة الأولى'],
            [
                'teacher_id' => $batch->teacher_id,
                'description' => 'ملف يتضمن أهم النقاط التي تم شرحها في المحاضرة الأولى.',
                'type' => 'file',
                'file_path' => $path,
            ]
        );

        Material::firstOrCreate(
            ['batch_id' => $batch->id, 'title' => 'الواجب الأول'],
            [
                'teacher_id' => $batch->teacher_id,
                'description' => 'حل التمارين المرفقة وتسليمها قبل الموعد المحدد.',
                'type' => 'assignment',
                'due_date' => $batch->status === 'completed'
                    ? Carbon::parse($batch->end_date)->subWeeks(2)
                    : Carbon::now()->addDays(7),
            ]
        );
    }

    private function seedNotes(array $batches, array $firstTwoByBatch): void
    {
        $academic = [
            'مستوى الطالب ممتاز ويُنصح بإعطائه مهام إضافية لتطوير مهاراته.',
            'يحتاج إلى مراجعة المفاهيم الأساسية قبل الاختبار القادم.',
            'أداء جيد في التطبيقات العملية مع ضرورة تحسين سرعة الإنجاز.',
        ];
        $behavioral = [
            'ملتزم بالحضور ويتفاعل بإيجابية مع زملائه.',
            'يُرجى التنبيه إلى ضرورة الالتزام بمواعيد بداية المحاضرة.',
        ];

        foreach ($batches as $b => $batch) {
            foreach (array_slice($firstTwoByBatch[$b] ?? [], 0, 2) as $i => $student) {
                $isAcademic = $i === 0;
                $content = $isAcademic ? $academic[$b % count($academic)] : $behavioral[$b % count($behavioral)];

                StudentNote::firstOrCreate(
                    ['student_id' => $student->id, 'teacher_id' => $batch->teacher_id, 'batch_id' => $batch->id, 'content' => $content],
                    ['type' => $isAcademic ? 'academic' : 'behavioral']
                );
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* المصاريف والرواتب                                                   */
    /* ------------------------------------------------------------------ */

    private function seedExpensesAndPayroll(array $teachers): void
    {
        $today = Carbon::today();
        $monthly = [
            ['إيجار مقر المعهد', 'rent', 4500, 1],
            ['فاتورة الكهرباء والإنترنت', 'utilities', 780, 5],
            ['حملة إعلانية على وسائل التواصل', 'marketing', 1200, 10],
            ['قرطاسية ومستلزمات تعليمية', 'supplies', 350, 12],
            ['صيانة أجهزة المختبر', 'other', 600, 15],
        ];

        for ($m = 3; $m >= 0; $m--) {
            $month = $today->copy()->startOfMonth()->subMonths($m);

            foreach ($monthly as [$title, $category, $amount, $day]) {
                $date = $month->copy()->day($day);
                if ($date->gt($today)) {
                    continue;
                }
                Expense::firstOrCreate(
                    ['title' => $title, 'expense_date' => $date->toDateString()],
                    ['category' => $category, 'amount' => $amount + ($m * 15), 'notes' => 'مصروف شهري دوري']
                );
            }

            // الرواتب: الأشهر السابقة مصروفة، والشهر الحالي معلّق
            foreach ($teachers as $i => $teacher) {
                $exists = Payroll::where('user_id', $teacher->id)
                    ->whereDate('period_month', $month->toDateString())
                    ->exists();
                if ($exists) {
                    continue;
                }

                $base = (float) $teacher->salary;
                $bonus = $m > 0 && $i % 2 === 0 ? 300 : 0;
                $deductions = $m > 0 && $i === 3 ? 150 : 0;
                $net = $base + $bonus - $deductions;

                if ($m === 0) {
                    Payroll::create([
                        'user_id' => $teacher->id,
                        'period_month' => $month->toDateString(),
                        'base_amount' => $base,
                        'bonus' => 0,
                        'deductions' => 0,
                        'net_amount' => $base,
                        'status' => Payroll::STATUS_PENDING,
                    ]);
                    continue;
                }

                $paidAt = $month->copy()->endOfMonth()->startOfDay();
                $expense = Expense::create([
                    'title' => 'راتب ' . $teacher->name . ' - ' . $month->format('Y-m'),
                    'category' => 'salary',
                    'amount' => $net,
                    'expense_date' => $paidAt->toDateString(),
                    'user_id' => $teacher->id,
                    'notes' => 'صرف راتب شهري',
                ]);

                Payroll::create([
                    'user_id' => $teacher->id,
                    'period_month' => $month->toDateString(),
                    'base_amount' => $base,
                    'bonus' => $bonus,
                    'deductions' => $deductions,
                    'net_amount' => $net,
                    'status' => Payroll::STATUS_PAID,
                    'paid_at' => $paidAt->toDateString(),
                    'expense_id' => $expense->id,
                ]);
            }
        }
    }
}
