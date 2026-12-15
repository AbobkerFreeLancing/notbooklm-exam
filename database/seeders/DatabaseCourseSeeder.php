<?php

namespace Database\Seeders;

use App\Enums\LessonStatus;
use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Question;
use App\Models\SpacedRepetition;
use App\Models\Term;
use App\Models\User;
use App\Models\UserLessonProgress;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseCourseSeeder extends Seeder
{
    /**
     * Seed the Database Systems course curriculum, terms, questions, and default test user.
     */
    public function run(): void
    {
        $modulesData = $this->curriculum();
        $firstLesson = null;
        $seedDueTerms = [];

        foreach ($modulesData as $moduleIndex => $moduleSpec) {
            $module = Module::query()->create([
                'title' => $moduleSpec['title'],
                'title_ar' => $moduleSpec['title_ar'],
                'description' => $moduleSpec['description'],
                'order_index' => $moduleIndex + 1,
                'is_published' => true,
            ]);

            $termsByEnglish = [];
            foreach ($moduleSpec['terms'] as $termSpec) {
                $term = Term::query()->create([
                    'module_id' => $module->id,
                    'english_term' => $termSpec['english_term'],
                    'arabic_translation' => $termSpec['arabic_translation'],
                    'explanation' => $termSpec['explanation'] ?? "يشير المصطلح {$termSpec['english_term']} إلى: {$termSpec['arabic_translation']}.",
                    'phonetic' => $termSpec['phonetic'],
                    'audio_url' => null,
                    'context_example' => $termSpec['context_example'],
                ]);

                $termsByEnglish[$term->english_term] = $term;
                if (count($seedDueTerms) < 4) {
                    $seedDueTerms[] = $term;
                }
            }

            foreach ($moduleSpec['lessons'] as $lessonIndex => $lessonSpec) {
                $lesson = Lesson::query()->create([
                    'module_id' => $module->id,
                    'title' => $lessonSpec['title'],
                    'title_ar' => $lessonSpec['title_ar'],
                    'order_index' => $lessonIndex + 1,
                    'xp_reward' => $lessonSpec['xp_reward'],
                ]);

                $firstLesson ??= $lesson;

                foreach ($lessonSpec['questions'] as $qIndex => $qSpec) {
                    $termId = isset($qSpec['term']) && isset($termsByEnglish[$qSpec['term']])
                        ? $termsByEnglish[$qSpec['term']]->id
                        : null;

                    Question::query()->create([
                        'lesson_id' => $lesson->id,
                        'term_id' => $termId,
                        'type' => $qSpec['type'],
                        'prompt' => $qSpec['prompt'],
                        'options' => $qSpec['options'] ?? null,
                        'correct_answer' => $qSpec['correct_answer'],
                        'hint' => $qSpec['hint'] ?? null,
                        'audio_url' => $qSpec['audio_url'] ?? null,
                        'image_url' => $qSpec['image_url'] ?? null,
                        'order_index' => $qIndex + 1,
                    ]);
                }
            }
        }

        $testUser = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Student Tester',
                'password' => Hash::make('password'),
                'total_xp' => 0,
                'level' => 1,
                'current_streak' => 0,
                'longest_streak' => 0,
                'streak_freezes' => 1,
                'daily_goal_xp' => 50,
                'hearts' => 5,
            ],
        );

        if ($firstLesson) {
            UserLessonProgress::query()->firstOrCreate(
                [
                    'user_id' => $testUser->id,
                    'lesson_id' => $firstLesson->id,
                ],
                [
                    'status' => LessonStatus::Unlocked,
                    'score_percentage' => 0,
                    'attempts' => 0,
                ],
            );
        }

        foreach ($seedDueTerms as $term) {
            SpacedRepetition::query()->firstOrCreate(
                [
                    'user_id' => $testUser->id,
                    'term_id' => $term->id,
                ],
                [
                    'repetitions' => 0,
                    'interval' => 1,
                    'ease_factor' => 2.50,
                    'next_review_at' => now()->subMinute(),
                ],
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function curriculum(): array
    {
        return [
            [
                'title' => 'Database Architecture',
                'title_ar' => 'بنية قواعد البيانات',
                'description' => 'Learn core DBMS architectures, schemas, data independence, and storage structures.',
                'terms' => [
                    [
                        'english_term' => 'Two-tier architecture',
                        'arabic_translation' => 'المعمارية ثنائية الطبقات',
                        'phonetic' => 'tuː-tɪər ˈɑːrkɪtektʃər',
                        'context_example' => 'A two-tier architecture connects client applications directly to the database server.',
                    ],
                    [
                        'english_term' => 'Three-tier architecture',
                        'arabic_translation' => 'المعمارية ثلاثية الطبقات',
                        'phonetic' => 'θriː-tɪər ˈɑːrkɪtektʃər',
                        'context_example' => 'Web apps use a three-tier architecture with presentation, application, and database layers.',
                    ],
                    [
                        'english_term' => 'Schema definition',
                        'arabic_translation' => 'تعريف المخطط',
                        'phonetic' => 'ˈskiːmə ˌdefɪˈnɪʃən',
                        'context_example' => 'DDL commands perform schema definition for tables and constraints.',
                    ],
                    [
                        'english_term' => 'Data independence',
                        'arabic_translation' => 'استقلالية البيانات',
                        'phonetic' => 'ˈdeɪtə ˌɪndɪˈpendəns',
                        'context_example' => 'Logical data independence protects applications when the conceptual schema changes.',
                    ],
                    [
                        'english_term' => 'Database instance',
                        'arabic_translation' => 'حالة قاعدة البيانات',
                        'phonetic' => 'ˈdeɪtəbeɪs ˈɪnstəns',
                        'context_example' => 'A database instance is the actual data stored at a specific moment in time.',
                    ],
                ],
                'lessons' => [
                    [
                        'title' => 'Two-tier vs Three-tier Architecture',
                        'title_ar' => 'المعمارية ثنائية وثلاثية الطبقات',
                        'xp_reward' => 20,
                        'questions' => [
                            [
                                'term' => 'Two-tier architecture',
                                'type' => QuestionType::MultipleChoice,
                                'prompt' => 'ما الترجمة الدقيقة لمصطلح "Two-tier architecture"؟',
                                'options' => ['المعمارية ثنائية الطبقات', 'المعمارية ثلاثية الطبقات', 'تعريف المخطط', 'الوصول المتسلسل'],
                                'correct_answer' => 'المعمارية ثنائية الطبقات',
                                'hint' => 'Two-tier تعني طبقتين: العميل وخادم قاعدة البيانات.',
                            ],
                            [
                                'term' => 'Three-tier architecture',
                                'type' => QuestionType::Translation,
                                'prompt' => 'رتّب الترجمة العربية لمصطلح: Three-tier architecture',
                                'options' => ['المعمارية', 'ثلاثية', 'الطبقات', 'المعقدة', 'البيانات'],
                                'correct_answer' => 'المعمارية ثلاثية الطبقات',
                                'hint' => 'Three-tier تتكون من واجهة المستخدم، منطق التطبيق، وقاعدة البيانات.',
                            ],
                            [
                                'term' => 'Two-tier architecture',
                                'type' => QuestionType::FillBlank,
                                'prompt' => 'A ___ architecture connects the client directly to the DBMS server.',
                                'options' => ['two-tier', 'three-tier', 'relational', 'sequential'],
                                'correct_answer' => 'two-tier',
                                'hint' => 'اتصال مباشر بين العميل والخادم يعني طبقتين فقط.',
                            ],
                            [
                                'term' => 'Three-tier architecture',
                                'type' => QuestionType::MultipleChoice,
                                'prompt' => 'Which layer sits between the client and the database in a three-tier architecture?',
                                'options' => ['Application Server', 'Physical Disk', 'Query Optimizer', 'Log File'],
                                'correct_answer' => 'Application Server',
                                'image_url' => '/images/diagrams/three-tier-architecture.svg',
                                'hint' => 'الطبقة الوسطى تستضيف منطق العمل (Business Logic) كما يوضح المخطط.',
                            ],
                            [
                                'term' => 'Database instance',
                                'type' => QuestionType::Translation,
                                'prompt' => 'رتّب الترجمة العربية لمصطلح: Database instance',
                                'options' => ['حالة', 'قاعدة', 'البيانات', 'فهرس', 'الجدول'],
                                'correct_answer' => 'حالة قاعدة البيانات',
                                'hint' => 'تعبر عن لقطة البيانات الفعلية الموجودة في لحظة زمنية معينة.',
                            ],
                            [
                                'term' => 'Two-tier architecture',
                                'type' => QuestionType::WordMatching,
                                'prompt' => 'طابق مصطلحات بنية قواعد البيانات بمعانيها العربية:',
                                'options' => [
                                    ['en' => 'Two-tier architecture', 'ar' => 'معمارية الطبقتين'],
                                    ['en' => 'Three-tier architecture', 'ar' => 'المعمارية ثلاثية الطبقات'],
                                    ['en' => 'Schema definition', 'ar' => 'تعريف المخطط'],
                                    ['en' => 'Data independence', 'ar' => 'استقلالية البيانات'],
                                ],
                                'correct_answer' => json_encode([
                                    'Two-tier architecture' => 'معمارية الطبقتين',
                                    'Three-tier architecture' => 'المعمارية ثلاثية الطبقات',
                                    'Schema definition' => 'تعريف المخطط',
                                    'Data independence' => 'استقلالية البيانات',
                                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                                'hint' => 'تأكد من التمييز بين معمارية الطبقتين والثلاث طبقات وبين المخطط واستقلالية البيانات.',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Schemas & Data Independence',
                        'title_ar' => 'المخططات واستقلالية البيانات',
                        'xp_reward' => 25,
                        'questions' => [
                            [
                                'term' => 'Schema definition',
                                'type' => QuestionType::MultipleChoice,
                                'prompt' => 'ما المقصود بمصطلح "Schema definition"؟',
                                'options' => ['تعريف المخطط', 'حالة قاعدة البيانات', 'قفل الصفوف', 'النسخ الاحتياطي'],
                                'correct_answer' => 'تعريف المخطط',
                                'hint' => 'الـ Schema هي البنية الهيكلية للجدول والقيود.',
                            ],
                            [
                                'term' => 'Data independence',
                                'type' => QuestionType::Translation,
                                'prompt' => 'رتّب الترجمة العربية لمصطلح: Data independence',
                                'options' => ['استقلالية', 'البيانات', 'تزامن', 'المستخدمين'],
                                'correct_answer' => 'استقلالية البيانات',
                                'hint' => 'تعني عدم تأثر التطبيقات عند تغيير طريقة التخزين.',
                            ],
                            [
                                'term' => 'Schema definition',
                                'type' => QuestionType::FillBlank,
                                'prompt' => 'SQL DDL statements are used for ___ in a database.',
                                'options' => ['schema definition', 'concurrency control', 'sequential access', 'log recovery'],
                                'correct_answer' => 'schema definition',
                                'hint' => 'لغة تعريف البيانات DDL تختص بتعريف المخطط.',
                            ],
                            [
                                'term' => 'Data independence',
                                'type' => QuestionType::MultipleChoice,
                                'prompt' => 'Which type of data independence shields the conceptual schema from physical storage changes?',
                                'options' => ['Physical data independence', 'Network topology', 'Deadlock detection', 'Tuple calculus'],
                                'correct_answer' => 'Physical data independence',
                                'hint' => 'التغيير في التخزين الفيزيائي يقابله استقلالية فيزيائية.',
                            ],
                            [
                                'term' => 'Database instance',
                                'type' => QuestionType::FillBlank,
                                'prompt' => 'The data stored in a database at a particular moment is called a ___.',
                                'options' => ['database instance', 'data model', 'primary key', 'view schema'],
                                'correct_answer' => 'database instance',
                                'hint' => 'المخطط ثابت نسبياً بينما الحالة (instance) تتغير مع كل إدخال أو حذف.',
                            ],
                            [
                                'term' => 'Data independence',
                                'type' => QuestionType::Dictation,
                                'prompt' => 'استمع للجملة الإنجليزية واكتب ما تسمعه أو رتّب الكلمات:',
                                'options' => ['Data', 'independence', 'protects', 'applications', 'storage'],
                                'correct_answer' => 'Data independence protects applications',
                                'hint' => 'استمع للسرعة البطيئة لتمييز كل كلمة إنجليزية بوضوح.',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Database Users & DBA',
                'title_ar' => 'مستخدمو قواعد البيانات ومدير النظام',
                'description' => 'Explore database user roles, DBA responsibilities, query languages, and access control.',
                'terms' => [
                    [
                        'english_term' => 'Database Administrator',
                        'arabic_translation' => 'مدير قاعدة البيانات',
                        'phonetic' => 'ˈdeɪtəbeɪs ədˈmɪnɪstreɪtər',
                        'context_example' => 'The Database Administrator manages security, backups, and performance tuning.',
                    ],
                    [
                        'english_term' => 'End user',
                        'arabic_translation' => 'المستخدم النهائي',
                        'phonetic' => 'end ˈjuːzər',
                        'context_example' => 'An end user interacts with the database through forms and reports.',
                    ],
                    [
                        'english_term' => 'Access authorization',
                        'arabic_translation' => 'تفويض الوصول',
                        'phonetic' => 'ˈækses ˌɔːθəraɪˈzeɪʃən',
                        'context_example' => 'The DBA grants access authorization to protect sensitive tables.',
                    ],
                    [
                        'english_term' => 'Query processor',
                        'arabic_translation' => 'معالج الاستعلامات',
                        'phonetic' => 'ˈkwɪri ˈprɑːsesər',
                        'context_example' => 'The query processor parses and optimizes SQL commands before execution.',
                    ],
                    [
                        'english_term' => 'System catalog',
                        'arabic_translation' => 'دليل النظام',
                        'phonetic' => 'ˈsɪstəm ˈkætəlɔːɡ',
                        'context_example' => 'Metadata about tables and users is stored inside the system catalog.',
                    ],
                ],
                'lessons' => [
                    [
                        'title' => 'Database Users & DBA Responsibilities',
                        'title_ar' => 'مستخدمو قواعد البيانات ومسؤوليات مدير النظام',
                        'xp_reward' => 20,
                        'questions' => [
                            [
                                'term' => 'Database Administrator',
                                'type' => QuestionType::MultipleChoice,
                                'prompt' => 'من هو الشخص المسؤول عن صلاحيات الوصول والنسخ الاحتياطي في DBMS؟',
                                'options' => ['Database Administrator', 'End user', 'Hardware Vendor', 'Network Cable'],
                                'correct_answer' => 'Database Administrator',
                                'hint' => 'يُرمز له اختصاراً بـ DBA.',
                            ],
                            [
                                'term' => 'Database Administrator',
                                'type' => QuestionType::Translation,
                                'prompt' => 'رتّب الترجمة العربية لمصطلح: Database Administrator',
                                'options' => ['مدير', 'قاعدة', 'البيانات', 'النهائي', 'الاستعلام'],
                                'correct_answer' => 'مدير قاعدة البيانات',
                                'hint' => 'Administrator تعني مدير أو مسؤول النظام.',
                            ],
                            [
                                'term' => 'End user',
                                'type' => QuestionType::FillBlank,
                                'prompt' => 'An ___ queries or updates the database using application interfaces.',
                                'options' => ['end user', 'system catalog', 'index tree', 'buffer pool'],
                                'correct_answer' => 'end user',
                                'hint' => 'المستخدم الذي يستفيد من الواجهات والتقارير الجاهزة.',
                            ],
                            [
                                'term' => 'Access authorization',
                                'type' => QuestionType::Translation,
                                'prompt' => 'رتّب الترجمة العربية لمصطلح: Access authorization',
                                'options' => ['تفويض', 'الوصول', 'معالج', 'البيانات'],
                                'correct_answer' => 'تفويض الوصول',
                                'hint' => 'منح الصلاحيات للوصول إلى الجداول أو تعديلها.',
                            ],
                            [
                                'term' => 'Access authorization',
                                'type' => QuestionType::MultipleChoice,
                                'prompt' => 'Which SQL command is primarily used by the DBA for access authorization?',
                                'options' => ['GRANT', 'SELECT', 'GROUP BY', 'ORDER BY'],
                                'correct_answer' => 'GRANT',
                                'hint' => 'الأمر GRANT يمنح الصلاحيات للمستخدمين.',
                            ],
                            [
                                'term' => 'Database Administrator',
                                'type' => QuestionType::WordMatching,
                                'prompt' => 'طابق أدوار ومهام نظام إدارة قواعد البيانات:',
                                'options' => [
                                    ['en' => 'Database Administrator', 'ar' => 'مدير قاعدة البيانات'],
                                    ['en' => 'End user', 'ar' => 'المستخدم النهائي'],
                                    ['en' => 'Authorization', 'ar' => 'منح الصلاحيات'],
                                    ['en' => 'Query processor', 'ar' => 'معالج الاستعلامات'],
                                ],
                                'correct_answer' => json_encode([
                                    'Database Administrator' => 'مدير قاعدة البيانات',
                                    'End user' => 'المستخدم النهائي',
                                    'Authorization' => 'منح الصلاحيات',
                                    'Query processor' => 'معالج الاستعلامات',
                                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                                'hint' => 'اربط كل دور تقني بالمسؤولية المحددة له في DBMS.',
                            ],
                        ],
                    ],
                    [
                        'title' => 'Query Processing & Metadata',
                        'title_ar' => 'معالجة الاستعلامات والبيانات الوصفية',
                        'xp_reward' => 25,
                        'questions' => [
                            [
                                'term' => 'Query processor',
                                'type' => QuestionType::MultipleChoice,
                                'prompt' => 'ما وظيفة "Query processor" داخل نظام إدارة قواعد البيانات؟',
                                'options' => ['معالج الاستعلامات', 'دليل النظام', 'تفويض الوصول', 'تخزين الصوتيات'],
                                'correct_answer' => 'معالج الاستعلامات',
                                'hint' => 'يقوم بتحليل وتحسين جمل SQL قبل تنفيذها.',
                            ],
                            [
                                'term' => 'System catalog',
                                'type' => QuestionType::Translation,
                                'prompt' => 'رتّب الترجمة العربية لمصطلح: System catalog',
                                'options' => ['دليل', 'النظام', 'المستخدم', 'المعاملات'],
                                'correct_answer' => 'دليل النظام',
                                'hint' => 'يُعرف أيضاً بـ Data Dictionary ويحتوي على Metadata.',
                            ],
                            [
                                'term' => 'System catalog',
                                'type' => QuestionType::FillBlank,
                                'prompt' => 'Metadata describing table structures is stored in the ___.',
                                'options' => ['system catalog', 'end user', 'client screen', 'serial log'],
                                'correct_answer' => 'system catalog',
                                'hint' => 'البيانات الوصفية تُحفظ في دليل النظام.',
                            ],
                            [
                                'term' => 'Query processor',
                                'type' => QuestionType::FillBlank,
                                'prompt' => 'The ___ translates SQL queries into an efficient execution plan.',
                                'options' => ['query processor', 'network switch', 'backup tape', 'end user'],
                                'correct_answer' => 'query processor',
                                'hint' => 'يتضمن محلل الصياغة ومُحسّن الاستعلامات.',
                            ],
                            [
                                'term' => 'End user',
                                'type' => QuestionType::MultipleChoice,
                                'prompt' => 'Which category of users writes complex ad-hoc queries directly in SQL?',
                                'options' => ['Sophisticated end users', 'Naive users', 'Backup operators', 'Disk controllers'],
                                'correct_answer' => 'Sophisticated end users',
                                'hint' => 'المستخدمون المتقدمون مثل محللي البيانات والمهندسين.',
                            ],
                            [
                                'term' => 'Query processor',
                                'type' => QuestionType::Speaking,
                                'prompt' => 'انطق الجملة الإنجليزية التالية بوضوح كما ترد في شروح الامتحان:',
                                'correct_answer' => 'The query processor optimizes SQL commands',
                                'hint' => 'استمع للنطق الصحيح أولاً ثم استخدم زر الميكروفون.',
                            ],
                        ],
                    ],
                ],
            ],
            [
                'title' => 'Transaction Management & History',
                'title_ar' => 'إدارة المعاملات وتاريخ الأنظمة',
                'description' => 'Master concurrency control, ACID guarantees, relational models, and access methods.',
                'terms' => [
                    [
                        'english_term' => 'Concurrency control',
                        'arabic_translation' => 'التحكم في التزامن',
                        'phonetic' => 'kənˈkʌrənsi kənˈtroʊl',
                        'context_example' => 'Concurrency control ensures multiple transactions execute safely without corrupting data.',
                    ],
                    [
                        'english_term' => 'Sequential access',
                        'arabic_translation' => 'الوصول المتسلسل',
                        'phonetic' => 'sɪˈkwenʃəl ˈækses',
                        'context_example' => 'Early magnetic tape systems relied on sequential access to read records in order.',
                    ],
                    [
                        'english_term' => 'Relational model',
                        'arabic_translation' => 'النموذج العلائقي',
                        'phonetic' => 'rɪˈleɪʃənəl ˈmɑːdəl',
                        'context_example' => 'Edgar Codd introduced the relational model using tables of rows and columns.',
                    ],
                    [
                        'english_term' => 'Atomicity',
                        'arabic_translation' => 'الذرية',
                        'phonetic' => 'ˌætəˈmɪsəti',
                        'context_example' => 'Atomicity guarantees that a transaction either completes fully or rolls back completely.',
                    ],
                    [
                        'english_term' => 'Recovery manager',
                        'arabic_translation' => 'مدير الاسترداد',
                        'phonetic' => 'rɪˈkʌvəri ˈmænɪdʒər',
                        'context_example' => 'The recovery manager restores the database to a consistent state after a crash.',
                    ],
                ],
                'lessons' => [
                    [
                        'title' => 'Concurrency & ACID',
                        'title_ar' => 'التزامن وخصائص المعاملات',
                        'xp_reward' => 25,
                        'questions' => [
                            [
                                'term' => 'Concurrency control',
                                'type' => QuestionType::MultipleChoice,
                                'prompt' => 'ما الترجمة العربية الصحيحة لمصطلح "Concurrency control"؟',
                                'options' => ['التحكم في التزامن', 'الوصول المتسلسل', 'النموذج العلائقي', 'دليل النظام'],
                                'correct_answer' => 'التحكم في التزامن',
                                'hint' => 'يمنع تعارض العمليات المتزامنة مثل مشكلة Lost Update.',
                            ],
                            [
                                'term' => 'Concurrency control',
                                'type' => QuestionType::Translation,
                                'prompt' => 'رتّب الترجمة العربية لمصطلح: Concurrency control',
                                'options' => ['التحكم', 'في', 'التزامن', 'الذرية', 'الجدول'],
                                'correct_answer' => 'التحكم في التزامن',
                                'hint' => 'تنظيم تنفيذ المعاملات المتعددة في نفس الوقت.',
                            ],
                            [
                                'term' => 'Atomicity',
                                'type' => QuestionType::FillBlank,
                                'prompt' => '___ ensures that all operations in a transaction succeed together or roll back.',
                                'options' => ['Atomicity', 'Sequential access', 'Schema definition', 'Redundancy'],
                                'correct_answer' => 'Atomicity',
                                'hint' => 'مبدأ "الكل أو لا شيء" (All or nothing).',
                            ],
                            [
                                'term' => 'Recovery manager',
                                'type' => QuestionType::Translation,
                                'prompt' => 'رتّب الترجمة العربية لمصطلح: Recovery manager',
                                'options' => ['مدير', 'الاسترداد', 'التخزين', 'الوصول'],
                                'correct_answer' => 'مدير الاسترداد',
                                'hint' => 'يعيد قاعدة البيانات لحالة متسقة بعد حدوث عطل.',
                            ],
                            [
                                'term' => 'Recovery manager',
                                'type' => QuestionType::MultipleChoice,
                                'prompt' => 'What does the recovery manager rely on to redo or undo transactions after a crash?',
                                'options' => ['Transaction Log', 'HTML Cache', 'User Avatar', 'CSS Stylesheet'],
                                'correct_answer' => 'Transaction Log',
                                'hint' => 'سجل المعاملات يحفظ التغييرات قبل تطبيقها النهائي.',
                            ],
                            [
                                'term' => 'Concurrency control',
                                'type' => QuestionType::Translation,
                                'prompt' => 'ترجم المصطلح العربي إلى الإنجليزية: التحكم في التزامن',
                                'options' => ['Concurrency', 'control', 'Sequential', 'access', 'Schema'],
                                'correct_answer' => 'Concurrency control',
                                'hint' => 'ترجمة عكسية (عربي ← إنجليزي) لاختبار حفظ المصطلح الإنجليزي.',
                            ],
                        ],
                    ],
                    [
                        'title' => 'History of Database Systems',
                        'title_ar' => 'تاريخ نظم قواعد البيانات والنموذج العلائقي',
                        'xp_reward' => 30,
                        'questions' => [
                            [
                                'term' => 'Sequential access',
                                'type' => QuestionType::MultipleChoice,
                                'prompt' => 'ما الترجمة الدقيقة لمصطلح "Sequential access"؟',
                                'options' => ['الوصول المتسلسل', 'الوصول العشوائي', 'التحكم في التزامن', 'تعريف المخطط'],
                                'correct_answer' => 'الوصول المتسلسل',
                                'hint' => 'قراءة السجلات بالترتيب الواحد تلو الآخر كما في الأشرطة المغناطيسية.',
                            ],
                            [
                                'term' => 'Relational model',
                                'type' => QuestionType::Translation,
                                'prompt' => 'رتّب الترجمة العربية لمصطلح: Relational model',
                                'options' => ['النموذج', 'العلائقي', 'الهيكلي', 'البيانات'],
                                'correct_answer' => 'النموذج العلائقي',
                                'hint' => 'نموذج الجداول والصفوف والأعمدة الذي قدمه إدغار كود.',
                            ],
                            [
                                'term' => 'Relational model',
                                'type' => QuestionType::FillBlank,
                                'prompt' => 'The ___ represents data as collections of tables called relations.',
                                'options' => ['relational model', 'sequential access', 'two-tier architecture', 'recovery manager'],
                                'correct_answer' => 'relational model',
                                'hint' => 'يعتمد على الجداول (Relations) والصفوف (Tuples).',
                            ],
                            [
                                'term' => 'Sequential access',
                                'type' => QuestionType::FillBlank,
                                'prompt' => 'Magnetic tapes only support ___ to stored records.',
                                'options' => ['sequential access', 'parallel locking', 'relational joins', 'hash indexing'],
                                'correct_answer' => 'sequential access',
                                'hint' => 'يجب المرور بالسجلات السابقة للوصول إلى السجل المطلوب.',
                            ],
                            [
                                'term' => 'Relational model',
                                'type' => QuestionType::MultipleChoice,
                                'prompt' => 'Who proposed the Relational Model in 1970?',
                                'options' => ['Edgar F. Codd', 'Alan Turing', 'Grace Hopper', 'Tim Berners-Lee'],
                                'correct_answer' => 'Edgar F. Codd',
                                'hint' => 'نشر ورقته الشهيرة أثناء عمله في IBM.',
                            ],
                            [
                                'term' => 'Sequential access',
                                'type' => QuestionType::WordMatching,
                                'prompt' => 'طابق مصطلحات قواعد البيانات الأساسية بمفاهيمها العربية:',
                                'options' => [
                                    ['en' => 'Sequential access', 'ar' => 'الوصول التسلسلي'],
                                    ['en' => 'Direct access', 'ar' => 'الوصول المباشر'],
                                    ['en' => 'Relational model', 'ar' => 'النموذج العلائقي'],
                                    ['en' => 'Schema definition', 'ar' => 'تعريف المخطط'],
                                    ['en' => 'Authorization', 'ar' => 'منح الصلاحيات'],
                                    ['en' => 'Two-tier architecture', 'ar' => 'معمارية الطبقتين'],
                                ],
                                'correct_answer' => json_encode([
                                    'Sequential access' => 'الوصول التسلسلي',
                                    'Direct access' => 'الوصول المباشر',
                                    'Relational model' => 'النموذج العلائقي',
                                    'Schema definition' => 'تعريف المخطط',
                                    'Authorization' => 'منح الصلاحيات',
                                    'Two-tier architecture' => 'معمارية الطبقتين',
                                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                                'hint' => 'هذه المصطلحات الستة من أكثر المفاهيم تكراراً في أسئلة الامتحان النهائي.',
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}
