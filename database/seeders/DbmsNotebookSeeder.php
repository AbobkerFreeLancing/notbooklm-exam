<?php

namespace Database\Seeders;

use App\Enums\QuestionType;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Notebook;
use App\Models\Question;
use App\Models\Term;
use Illuminate\Database\Seeder;

class DbmsNotebookSeeder extends Seeder
{
    public function run(): void
    {
        $notebook = Notebook::query()->updateOrCreate(
            ['notebook_ref' => 'notebooklm://dbms-complete-course'],
            [
                'title' => 'نظام إدارة قواعد البيانات (DBMS)',
                'title_ar' => 'دفتر: نظام إدارة قواعد البيانات',
                'description' => 'المسار الكامل لمقرر نظم إدارة قواعد البيانات مقسّماً إلى المصادر الثمانية الأساسية للاستعداد للامتحان.',
                'summary' => 'يغطي هذا الدفتر بنية قواعد البيانات، النموذج العلائقي والمفاتيح، الجبر العلائقي، التمثيلات الافتراضية Views، إدارة المعاملات، ولغة SQL ودوال الصف الواحد ودوال التجميع وقيود التكامل.',
                'is_published' => true,
                'order_index' => 1,
            ],
        );

        $sources = [
            [
                'source_name' => 'ch1_نسخة (1).pdf',
                'source_type' => 'PDF',
                'source_order' => 1,
                'title' => 'DBMS Foundations & Architecture',
                'title_ar' => 'المصدر 1: ch1_نسخة (1).pdf — أساسيات ومعمارية قواعد البيانات',
                'source_excerpt' => 'Covers Two-tier vs Three-tier architecture, DBMS abstraction levels, and physical/logical data independence.',
                'lesson_title' => 'DBMS Architecture & Data Independence',
                'lesson_title_ar' => 'معمارية قواعد البيانات واستقلالية البيانات',
                'xp_reward' => 25,
                'terms' => [
                    [
                        'english_term' => 'Database engine',
                        'arabic_translation' => 'محرك قاعدة البيانات',
                        'phonetic' => 'ˈdeɪtəbeɪs ˈendʒɪn',
                        'context_example' => 'The database engine executes queries, manages storage, and enforces constraints.',
                        'explanation' => 'المكوّن الأساسي داخل DBMS المسؤول عن تخزين البيانات ومعالجة الاستعلامات.',
                    ],
                    [
                        'english_term' => 'Logical data independence',
                        'arabic_translation' => 'استقلالية البيانات المنطقية',
                        'phonetic' => 'ˈlɑːdʒɪkəl ˈdeɪtə ˌɪndɪˈpendəns',
                        'context_example' => 'Logical data independence allows modifying the conceptual schema without rewriting external views.',
                        'explanation' => 'القدرة على تعديل المخطط المنطقي دون التأثير على الواجهات الخارجية.',
                    ],
                ],
                'questions' => [
                    [
                        'term' => 'Database engine',
                        'type' => QuestionType::MultipleChoice,
                        'prompt' => 'In ch1_نسخة (1).pdf, which core DBMS component stores data and executes queries?',
                        'options' => ['Database engine', 'HTML Parser', 'Browser DOM', 'CSS Compiler'],
                        'correct_answer' => 'Database engine',
                        'hint' => 'محرك قاعدة البيانات (Database engine) هو نواة نظام DBMS.',
                    ],
                    [
                        'term' => 'Logical data independence',
                        'type' => QuestionType::Translation,
                        'prompt' => 'Logical data independence',
                        'options' => ['استقلالية', 'البيانات', 'المنطقية', 'التخزين'],
                        'correct_answer' => 'استقلالية البيانات المنطقية',
                        'hint' => 'تحمي الواجهات الخارجية عند تغير المخطط المنطقي.',
                    ],
                    [
                        'term' => 'Logical data independence',
                        'type' => QuestionType::FillBlank,
                        'prompt' => 'Modifying the conceptual schema without breaking external views illustrates ___.',
                        'options' => ['Logical data independence', 'Sequential access', 'Deadlock'],
                        'correct_answer' => 'Logical data independence',
                        'hint' => 'استقلالية البيانات المنطقية تمنع تأثر التطبيقات بتعديل الجداول.',
                    ],
                    [
                        'term' => 'Database engine',
                        'type' => QuestionType::Dictation,
                        'prompt' => 'Database engine executes queries safely',
                        'options' => ['executes', 'Database', 'safely', 'engine', 'queries'],
                        'correct_answer' => 'Database engine executes queries safely',
                        'hint' => 'استمع لجملة وصف محرك قاعدة البيانات.',
                    ],
                    [
                        'term' => 'Database engine',
                        'type' => QuestionType::Speaking,
                        'prompt' => 'Logical data independence shields external views',
                        'options' => null,
                        'correct_answer' => 'Logical data independence shields external views',
                        'hint' => 'انطق العبارة بوضوح لتثبيت مصطلح الاستقلالية المنطقية.',
                    ],
                    [
                        'term' => 'Database engine',
                        'type' => QuestionType::WordMatching,
                        'prompt' => 'طابق مصطلحات الفصل الأول (ch1) مع ترجمتها:',
                        'options' => [
                            ['en' => 'Database engine', 'ar' => 'محرك قاعدة البيانات'],
                            ['en' => 'Logical data independence', 'ar' => 'استقلالية البيانات المنطقية'],
                            ['en' => 'Three-tier architecture', 'ar' => 'المعمارية ثلاثية الطبقات'],
                        ],
                        'correct_answer' => json_encode([
                            'Database engine' => 'محرك قاعدة البيانات',
                            'Logical data independence' => 'استقلالية البيانات المنطقية',
                            'Three-tier architecture' => 'المعمارية ثلاثية الطبقات',
                        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'hint' => 'اربط كل مصطلح معماري بالترجمة العربية الصحيحة.',
                    ],
                ],
            ],
            [
                'source_name' => 'ch2_نسخة (1).pdf',
                'source_type' => 'PDF',
                'source_order' => 2,
                'title' => 'Relational Model & Referential Integrity',
                'title_ar' => 'المصدر 2: ch2_نسخة (1).pdf — النموذج العلائقي والسلامة المرجعية',
                'source_excerpt' => 'Covers Relations, Tuples, Primary Keys, Foreign Keys, and Referential Integrity constraints.',
                'lesson_title' => 'Keys & Referential Integrity',
                'lesson_title_ar' => 'المفاتيح الأساسية والأجنبية والسلامة المرجعية',
                'xp_reward' => 25,
                'terms' => [
                    [
                        'english_term' => 'Referential integrity',
                        'arabic_translation' => 'السلامة المرجعية',
                        'phonetic' => 'ˌrefəˈrenʃəl ɪnˈteɡrəti',
                        'context_example' => 'Referential integrity guarantees every foreign key matches an existing primary key.',
                        'explanation' => 'قيد يضمن عدم وجود قيمة في المفتاح الأجنبي إلا إذا كانت موجودة في الجدول المرجعي.',
                    ],
                    [
                        'english_term' => 'Candidate key',
                        'arabic_translation' => 'المفتاح المرشح',
                        'phonetic' => 'ˈkændɪdət kiː',
                        'context_example' => 'A candidate key is any minimal attribute set that uniquely identifies tuples.',
                        'explanation' => 'مجموعة صفات دنيا تصلح لأن تكون مفتاحاً أساسياً لتمييز الصفوف.',
                    ],
                ],
                'questions' => [
                    [
                        'term' => 'Referential integrity',
                        'type' => QuestionType::MultipleChoice,
                        'prompt' => 'Which constraint ensures a Foreign key value always matches a valid Primary key in the parent table?',
                        'options' => ['Referential integrity', 'Sequential access', 'Logical independence', 'View materialization'],
                        'correct_answer' => 'Referential integrity',
                        'hint' => 'السلامة المرجعية (Referential integrity) تحمي الروابط بين الجداول.',
                    ],
                    [
                        'term' => 'Candidate key',
                        'type' => QuestionType::Translation,
                        'prompt' => 'Referential integrity constraint',
                        'options' => ['قيد', 'السلامة', 'المرجعية', 'الفهرس'],
                        'correct_answer' => 'قيد السلامة المرجعية',
                        'hint' => 'يُترجم Referential integrity إلى السلامة المرجعية.',
                    ],
                    [
                        'term' => 'Candidate key',
                        'type' => QuestionType::FillBlank,
                        'prompt' => 'A minimal superkey eligible to serve as a primary key is called a ___.',
                        'options' => ['Candidate key', 'Foreign key', 'Virtual table'],
                        'correct_answer' => 'Candidate key',
                        'hint' => 'المفتاح المرشح (Candidate key) هو أصغر مجموعة أعمدة فريدة.',
                    ],
                    [
                        'term' => 'Referential integrity',
                        'type' => QuestionType::Dictation,
                        'prompt' => 'Foreign key enforces referential integrity',
                        'options' => ['referential', 'Foreign', 'enforces', 'integrity', 'key'],
                        'correct_answer' => 'Foreign key enforces referential integrity',
                        'hint' => 'ركز على العلاقة بين Foreign key و referential integrity.',
                    ],
                    [
                        'term' => 'Candidate key',
                        'type' => QuestionType::Speaking,
                        'prompt' => 'Primary key uniquely identifies every row',
                        'options' => null,
                        'correct_answer' => 'Primary key uniquely identifies every row',
                        'hint' => 'تأكد من نطق Primary key و uniquely بوضوح.',
                    ],
                    [
                        'term' => 'Referential integrity',
                        'type' => QuestionType::WordMatching,
                        'prompt' => 'طابق مفاهيم المفاتيح والروابط في ch2:',
                        'options' => [
                            ['en' => 'Referential integrity', 'ar' => 'السلامة المرجعية'],
                            ['en' => 'Candidate key', 'ar' => 'المفتاح المرشح'],
                            ['en' => 'Primary key', 'ar' => 'المفتاح الأساسي'],
                        ],
                        'correct_answer' => json_encode([
                            'Referential integrity' => 'السلامة المرجعية',
                            'Candidate key' => 'المفتاح المرشح',
                            'Primary key' => 'المفتاح الأساسي',
                        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'hint' => 'طابق كل نوع مفتاح بدوره الدقيق.',
                    ],
                ],
            ],
            [
                'source_name' => 'ch4_نسخة (1).pdf',
                'source_type' => 'PDF',
                'source_order' => 3,
                'title' => 'Relational Algebra & Operations',
                'title_ar' => 'المصدر 3: ch4_نسخة (1).pdf — الجبر العلائقي وعملياته',
                'source_excerpt' => 'Covers Selection (sigma), Projection (pi), Union, Set Difference, and Join operations in Relational Algebra.',
                'lesson_title' => 'Selection, Projection & Joins',
                'lesson_title_ar' => 'عمليات الاختيار والإسقاط والربط في الجبر العلائقي',
                'xp_reward' => 25,
                'terms' => [
                    [
                        'english_term' => 'Relational algebra',
                        'arabic_translation' => 'الجبر العلائقي',
                        'phonetic' => 'rɪˈleɪʃənəl ˈældʒɪbrə',
                        'context_example' => 'Relational algebra provides formal procedural operations for querying relations.',
                        'explanation' => 'لغة استعلام إجرائية تشمل عمليات الاختيار والإسقاط والربط على الجداول.',
                    ],
                    [
                        'english_term' => 'Projection operation',
                        'arabic_translation' => 'عملية الإسقاط',
                        'phonetic' => 'prəˈdʒekʃən ˌɑːpəˈreɪʃən',
                        'context_example' => 'The projection operation (pi) selects specific columns while eliminating duplicate rows.',
                        'explanation' => 'عملية تُعيد أعمدة محددة من العلاقة ويُرمز لها بالرمز π.',
                    ],
                ],
                'questions' => [
                    [
                        'term' => 'Relational algebra',
                        'type' => QuestionType::MultipleChoice,
                        'prompt' => 'Which Relational Algebra operator filters rows (tuples) satisfying a predicate condition?',
                        'options' => ['Selection (σ)', 'Projection (π)', 'Cartesian Product (×)', 'Rename (ρ)'],
                        'correct_answer' => 'Selection (σ)',
                        'hint' => 'عملية الاختيار Selection (σ) تختار الصفوف، بينما الإسقاط Projection (π) يختار الأعمدة.',
                    ],
                    [
                        'term' => 'Projection operation',
                        'type' => QuestionType::Translation,
                        'prompt' => 'Relational algebra',
                        'options' => ['الجبر', 'العلائقي', 'التمثيل', 'المرجعي'],
                        'correct_answer' => 'الجبر العلائقي',
                        'hint' => 'الأساس الرياضي لاستعلامات قواعد البيانات العلائقية.',
                    ],
                    [
                        'term' => 'Projection operation',
                        'type' => QuestionType::FillBlank,
                        'prompt' => 'To retrieve only specific columns from a table in Relational Algebra, use the ___ operation.',
                        'options' => ['Projection', 'Deadlock', 'Authorization'],
                        'correct_answer' => 'Projection',
                        'hint' => 'عملية الإسقاط (Projection) تحتفظ بالأعمدة المطلوبة فقط.',
                    ],
                    [
                        'term' => 'Relational algebra',
                        'type' => QuestionType::Dictation,
                        'prompt' => 'Relational algebra filters rows and columns',
                        'options' => ['and', 'Relational', 'columns', 'filters', 'algebra', 'rows'],
                        'correct_answer' => 'Relational algebra filters rows and columns',
                        'hint' => 'استمع لوصف الجبر العلائقي.',
                    ],
                    [
                        'term' => 'Projection operation',
                        'type' => QuestionType::Speaking,
                        'prompt' => 'Projection selects specific table columns',
                        'options' => null,
                        'correct_answer' => 'Projection selects specific table columns',
                        'hint' => 'انطق الجملة بوضوح.',
                    ],
                    [
                        'term' => 'Relational algebra',
                        'type' => QuestionType::WordMatching,
                        'prompt' => 'طابق عمليات الجبر العلائقي في ch4:',
                        'options' => [
                            ['en' => 'Relational algebra', 'ar' => 'الجبر العلائقي'],
                            ['en' => 'Projection operation', 'ar' => 'عملية الإسقاط'],
                            ['en' => 'Natural join', 'ar' => 'الربط الطبيعي'],
                        ],
                        'correct_answer' => json_encode([
                            'Relational algebra' => 'الجبر العلائقي',
                            'Projection operation' => 'عملية الإسقاط',
                            'Natural join' => 'الربط الطبيعي',
                        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'hint' => 'اربط كل عملية علائقية باسمها العربي.',
                    ],
                ],
            ],
            [
                'source_name' => 'ch6 (1).pdf',
                'source_type' => 'PDF',
                'source_order' => 4,
                'title' => 'Database Views & Normalization',
                'title_ar' => 'المصدر 4: ch6 (1).pdf — التمثيلات الافتراضية Views والتطبيع',
                'source_excerpt' => 'Covers Virtual Tables (Views), CREATE VIEW syntax, security isolation via views, and BCNF/3NF normalization.',
                'lesson_title' => 'Virtual Views & Normal Forms',
                'lesson_title_ar' => 'الجداول الافتراضية Views والأشكال المعيارية',
                'xp_reward' => 25,
                'terms' => [
                    [
                        'english_term' => 'Database view',
                        'arabic_translation' => 'التمثيل الافتراضي (View)',
                        'phonetic' => 'ˈdeɪtəbeɪs vjuː',
                        'context_example' => 'A database view is a virtual table derived dynamically from a stored SQL query.',
                        'explanation' => 'جدول افتراضي لا يخزن بيانات فعلية بل يعرض نتيجة استعلام محفوظ لتعزيز الأمن وتبسيط الوصول.',
                    ],
                    [
                        'english_term' => 'Update anomaly',
                        'arabic_translation' => 'شذوذ التحديث',
                        'phonetic' => 'ˈʌpdeɪt əˈnɑːməli',
                        'context_example' => 'Normalization prevents update anomaly caused by storing duplicate attributes.',
                        'explanation' => 'خطأ ينشأ عند تعديل قيمة متكررة في صف واحد ونسيان تعديل بقية النسخ.',
                    ],
                ],
                'questions' => [
                    [
                        'term' => 'Database view',
                        'type' => QuestionType::MultipleChoice,
                        'prompt' => 'Why is a Database View considered a "virtual table"?',
                        'options' => [
                            'Its rows are computed dynamically from a stored SQL query rather than stored separately',
                            'It resides only on magnetic tapes',
                            'It bypasses all primary key constraints',
                            'It stores unindexed binary images only',
                        ],
                        'correct_answer' => 'Its rows are computed dynamically from a stored SQL query rather than stored separately',
                        'hint' => 'التمثيل الافتراضي View لا يخزن نسخة مكررة من الصفوف بل يستعلم عنها عند الطلب.',
                    ],
                    [
                        'term' => 'Update anomaly',
                        'type' => QuestionType::Translation,
                        'prompt' => 'Virtual database view',
                        'options' => ['التمثيل', 'الافتراضي', 'لقاعدة', 'البيانات'],
                        'correct_answer' => 'التمثيل الافتراضي لقاعدة البيانات',
                        'hint' => 'يُترجم View إلى التمثيل الافتراضي.',
                    ],
                    [
                        'term' => 'Update anomaly',
                        'type' => QuestionType::FillBlank,
                        'prompt' => 'Splitting tables to 3NF eliminates insertion, deletion, and ___ anomalies.',
                        'options' => ['update', 'sequential', 'projection'],
                        'correct_answer' => 'update',
                        'hint' => 'أنواع الشذوذ الثلاثة في التطبيع: الإدخال والحذف والتحديث (update anomaly).',
                    ],
                    [
                        'term' => 'Database view',
                        'type' => QuestionType::Dictation,
                        'prompt' => 'A view acts like a virtual table',
                        'options' => ['virtual', 'A', 'like', 'table', 'view', 'acts', 'a'],
                        'correct_answer' => 'A view acts like a virtual table',
                        'hint' => 'تذكّر: View تعمل كجدول افتراضي.',
                    ],
                    [
                        'term' => 'Database view',
                        'type' => QuestionType::Speaking,
                        'prompt' => 'Views simplify queries and enforce security',
                        'options' => null,
                        'correct_answer' => 'Views simplify queries and enforce security',
                        'hint' => 'انطق الفائدة المزدوجة للتمثيلات الافتراضية.',
                    ],
                    [
                        'term' => 'Update anomaly',
                        'type' => QuestionType::WordMatching,
                        'prompt' => 'طابق مصطلحات التمثيلات الافتراضية والتطبيع في ch6:',
                        'options' => [
                            ['en' => 'Database view', 'ar' => 'التمثيل الافتراضي'],
                            ['en' => 'Update anomaly', 'ar' => 'شذوذ التحديث'],
                            ['en' => 'Normalization', 'ar' => 'التطبيع'],
                        ],
                        'correct_answer' => json_encode([
                            'Database view' => 'التمثيل الافتراضي',
                            'Update anomaly' => 'شذوذ التحديث',
                            'Normalization' => 'التطبيع',
                        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'hint' => 'طابق كل مصطلح من ch6 بمعناه.',
                    ],
                ],
            ],
            [
                'source_name' => 'Lec07.pptx',
                'source_type' => 'PPTX',
                'source_order' => 5,
                'title' => 'Transaction Control & ACID',
                'title_ar' => 'المصدر 5: Lec07.pptx — المعاملات والتحكم في التزامن',
                'source_excerpt' => 'Covers ACID properties (Atomicity, Consistency, Isolation, Durability), Locking, and Deadlock resolution.',
                'lesson_title' => 'ACID Transactions & Locking',
                'lesson_title_ar' => 'خصائص ACID والأقفال وحل الجمود المتبادل',
                'xp_reward' => 30,
                'terms' => [
                    [
                        'english_term' => 'Two-phase locking',
                        'arabic_translation' => 'الإقفال ذو المرحلتين',
                        'phonetic' => 'tuː-feɪz ˈlɑːkɪŋ',
                        'context_example' => 'Two-phase locking guarantees serializability using growing and shrinking phases.',
                        'explanation' => 'بروتوكول تحكم بالتزامن يتألف من مرحلة اكتساب الأقفال ثم مرحلة تحريرها.',
                    ],
                ],
                'questions' => [
                    [
                        'term' => 'Two-phase locking',
                        'type' => QuestionType::MultipleChoice,
                        'prompt' => 'In Lec07.pptx, what are the two phases of Two-Phase Locking (2PL)?',
                        'options' => ['Growing phase and Shrinking phase', 'Selection and Projection', 'Two-tier and Three-tier', 'Sequential and Direct'],
                        'correct_answer' => 'Growing phase and Shrinking phase',
                        'hint' => 'مرحلة النمو لاكتساب الأقفال ومرحلة الانكماش لتحريرها دون طلب أقفال جديدة.',
                    ],
                    [
                        'term' => 'Two-phase locking',
                        'type' => QuestionType::Translation,
                        'prompt' => 'Two-phase locking',
                        'options' => ['الإقفال', 'ذو', 'المرحلتين', 'التسلسلي'],
                        'correct_answer' => 'الإقفال ذو المرحلتين',
                        'hint' => 'أهم بروتوكول لضمان قابلية التسلسل في المعاملات.',
                    ],
                    [
                        'term' => 'Two-phase locking',
                        'type' => QuestionType::FillBlank,
                        'prompt' => 'To recover from a partial transaction crash, DBMS relies on the ACID property of ___.',
                        'options' => ['Atomicity', 'Projection', 'Schema definition'],
                        'correct_answer' => 'Atomicity',
                        'hint' => 'الذرية (Atomicity) تعني تنفيذ المعاملة كلها أو إلغاءها بالكامل.',
                    ],
                    [
                        'term' => 'Two-phase locking',
                        'type' => QuestionType::Dictation,
                        'prompt' => 'Deadlock blocks concurrent transactions',
                        'options' => ['transactions', 'Deadlock', 'concurrent', 'blocks'],
                        'correct_answer' => 'Deadlock blocks concurrent transactions',
                        'hint' => 'استمع لجملة وصف الجمود المتبادل.',
                    ],
                    [
                        'term' => 'Two-phase locking',
                        'type' => QuestionType::Speaking,
                        'prompt' => 'Two-phase locking guarantees serializability',
                        'options' => null,
                        'correct_answer' => 'Two-phase locking guarantees serializability',
                        'hint' => 'انطق العبارة بوضوح.',
                    ],
                    [
                        'term' => 'Two-phase locking',
                        'type' => QuestionType::WordMatching,
                        'prompt' => 'طابق مصطلحات المعاملات في Lec07.pptx:',
                        'options' => [
                            ['en' => 'Two-phase locking', 'ar' => 'الإقفال ذو المرحلتين'],
                            ['en' => 'Atomicity', 'ar' => 'الذرية'],
                            ['en' => 'Deadlock', 'ar' => 'الجمود المتبادل'],
                        ],
                        'correct_answer' => json_encode([
                            'Two-phase locking' => 'الإقفال ذو المرحلتين',
                            'Atomicity' => 'الذرية',
                            'Deadlock' => 'الجمود المتبادل',
                        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'hint' => 'طابق كل مفهوم معاملة مع ترجمته.',
                    ],
                ],
            ],
            [
                'source_name' => 'المحاضرة الثالثة.pdf',
                'source_type' => 'PDF',
                'source_order' => 6,
                'title' => 'SQL Queries & Single-Row Functions',
                'title_ar' => 'المصدر 6: المحاضرة الثالثة.pdf — لغة SQL ودوال الصف الواحد',
                'source_excerpt' => 'Covers SQL SELECT syntax, Single-Row Functions (UPPER, LOWER, ROUND, NVL), and character manipulation.',
                'lesson_title' => 'SQL Single-Row Functions',
                'lesson_title_ar' => 'استعلامات SQL ودوال الصف الواحد (Single-Row Functions)',
                'xp_reward' => 30,
                'terms' => [
                    [
                        'english_term' => 'Single-row function',
                        'arabic_translation' => 'دالة الصف الواحد',
                        'phonetic' => 'ˈsɪŋɡəl-roʊ ˈfʌŋkʃən',
                        'context_example' => 'A single-row function returns one output result for each row processed in a SQL query.',
                        'explanation' => 'دالة SQL تُنفّذ على كل صف بشكل مستقل وتعيد نتيجة واحدة لكل صف (مثل UPPER وROUND).',
                    ],
                ],
                'questions' => [
                    [
                        'term' => 'Single-row function',
                        'type' => QuestionType::MultipleChoice,
                        'prompt' => 'How many results does a SQL Single-Row Function return per processed table row?',
                        'options' => ['One result per row', 'Always one single grand total across the whole table', 'Zero results until COMMIT', 'Two rows per column'],
                        'correct_answer' => 'One result per row',
                        'hint' => 'دالة الصف الواحد (Single-Row Function) تعيد قيمة واحدة لكل صف على حدة.',
                    ],
                    [
                        'term' => 'Single-row function',
                        'type' => QuestionType::Translation,
                        'prompt' => 'Single-row function',
                        'options' => ['دالة', 'الصف', 'الواحد', 'التجميعية'],
                        'correct_answer' => 'دالة الصف الواحد',
                        'hint' => 'تميّز عن دوال المجموعات (Group Functions).',
                    ],
                    [
                        'term' => 'Single-row function',
                        'type' => QuestionType::FillBlank,
                        'prompt' => 'In SQL, ___ is a single-row function that converts text characters to uppercase.',
                        'options' => ['UPPER', 'SUM', 'GROUP BY'],
                        'correct_answer' => 'UPPER',
                        'hint' => 'دالة UPPER تحول الحروف إلى أحرف كبيرة لكل صف.',
                    ],
                    [
                        'term' => 'Single-row function',
                        'type' => QuestionType::Dictation,
                        'prompt' => 'Single-row functions return one result per row',
                        'options' => ['per', 'Single-row', 'result', 'functions', 'one', 'return', 'row'],
                        'correct_answer' => 'Single-row functions return one result per row',
                        'hint' => 'ركز على تعريف دوال الصف الواحد في SQL.',
                    ],
                    [
                        'term' => 'Single-row function',
                        'type' => QuestionType::Speaking,
                        'prompt' => 'SQL character functions process every row individually',
                        'options' => null,
                        'correct_answer' => 'SQL character functions process every row individually',
                        'hint' => 'انطق العبارة بوضوح.',
                    ],
                    [
                        'term' => 'Single-row function',
                        'type' => QuestionType::WordMatching,
                        'prompt' => 'طابق دوال الصف الواحد وعناصر SQL في المحاضرة الثالثة:',
                        'options' => [
                            ['en' => 'Single-row function', 'ar' => 'دالة الصف الواحد'],
                            ['en' => 'Character conversion', 'ar' => 'تحويل النصوص'],
                            ['en' => 'Null handling (NVL)', 'ar' => 'معالجة القيم الفارغة'],
                        ],
                        'correct_answer' => json_encode([
                            'Single-row function' => 'دالة الصف الواحد',
                            'Character conversion' => 'تحويل النصوص',
                            'Null handling (NVL)' => 'معالجة القيم الفارغة',
                        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'hint' => 'طابق كل وظيفة SQL بترجمتها.',
                    ],
                ],
            ],
            [
                'source_name' => 'المحاضرة الرابعة والخامسة.pdf',
                'source_type' => 'PDF',
                'source_order' => 7,
                'title' => 'Aggregations, Grouping & Joins',
                'title_ar' => 'المصدر 7: المحاضرة الرابعة والخامسة.pdf — دوال التجميع والربط',
                'source_excerpt' => 'Covers Group Functions (COUNT, AVG, MAX), GROUP BY, HAVING filter, and SQL Inner/Outer Joins.',
                'lesson_title' => 'Group Functions & SQL Joins',
                'lesson_title_ar' => 'دوال التجميع وجمل الربط بين الجداول',
                'xp_reward' => 30,
                'terms' => [
                    [
                        'english_term' => 'Aggregate function',
                        'arabic_translation' => 'دالة التجميع',
                        'phonetic' => 'ˈæɡrɪɡət ˈfʌŋkʃən',
                        'context_example' => 'An aggregate function summarizes multiple rows into one value per group.',
                        'explanation' => 'دالة تجمع قيماً من عدة صفوف لإنتاج قيمة واحدة لكل مجموعة مثل COUNT وAVG وSUM.',
                    ],
                ],
                'questions' => [
                    [
                        'term' => 'Aggregate function',
                        'type' => QuestionType::MultipleChoice,
                        'prompt' => 'Which SQL clause filters groups created by GROUP BY after applying aggregate functions?',
                        'options' => ['HAVING', 'WHERE', 'ORDER BY', 'DISTINCT'],
                        'correct_answer' => 'HAVING',
                        'hint' => 'جملة HAVING تفلتر المجموعات بعد GROUP BY، بينما WHERE تفلتر الصفوف قبل التجميع.',
                    ],
                    [
                        'term' => 'Aggregate function',
                        'type' => QuestionType::Translation,
                        'prompt' => 'Aggregate function',
                        'options' => ['دالة', 'التجميع', 'المرجعية', 'الفردية'],
                        'correct_answer' => 'دالة التجميع',
                        'hint' => 'تُعرف أيضاً بدوال المجموعات (Group functions).',
                    ],
                    [
                        'term' => 'Aggregate function',
                        'type' => QuestionType::FillBlank,
                        'prompt' => 'An ___ combines matching rows from two related tables using a join condition.',
                        'options' => ['INNER JOIN', 'UPDATE', 'UPPER'],
                        'correct_answer' => 'INNER JOIN',
                        'hint' => 'الربط الداخلي INNER JOIN يُرجع الصفوف المتطابقة في الجدولين.',
                    ],
                    [
                        'term' => 'Aggregate function',
                        'type' => QuestionType::Dictation,
                        'prompt' => 'HAVING filters aggregated groups',
                        'options' => ['groups', 'HAVING', 'aggregated', 'filters'],
                        'correct_answer' => 'HAVING filters aggregated groups',
                        'hint' => 'جملة مهمة جداً في أسئلة SQL.',
                    ],
                    [
                        'term' => 'Aggregate function',
                        'type' => QuestionType::Speaking,
                        'prompt' => 'Aggregate functions summarize grouped rows',
                        'options' => null,
                        'correct_answer' => 'Aggregate functions summarize grouped rows',
                        'hint' => 'انطق العبارة بوضوح.',
                    ],
                    [
                        'term' => 'Aggregate function',
                        'type' => QuestionType::WordMatching,
                        'prompt' => 'طابق مصطلحات التجميع والربط:',
                        'options' => [
                            ['en' => 'Aggregate function', 'ar' => 'دالة التجميع'],
                            ['en' => 'HAVING clause', 'ar' => 'شرط تصفية المجموعات'],
                            ['en' => 'INNER JOIN', 'ar' => 'الربط الداخلي'],
                        ],
                        'correct_answer' => json_encode([
                            'Aggregate function' => 'دالة التجميع',
                            'HAVING clause' => 'شرط تصفية المجموعات',
                            'INNER JOIN' => 'الربط الداخلي',
                        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'hint' => 'طابق كل مصطلح SQL بمعناه.',
                    ],
                ],
            ],
            [
                'source_name' => 'المحاضرة الخامسة.pdf',
                'source_type' => 'PDF',
                'source_order' => 8,
                'title' => 'Integrity Constraints & Security',
                'title_ar' => 'المصدر 8: المحاضرة الخامسة.pdf — قيود التكامل والصلاحيات',
                'source_excerpt' => 'Covers Entity Integrity (NOT NULL / PK), CHECK constraints, GRANT/REVOKE authorization, and database recovery logs.',
                'lesson_title' => 'Integrity, Authorization & Recovery',
                'lesson_title_ar' => 'سلامة الكيان ومنح الصلاحيات وسجلات الاستعادة',
                'xp_reward' => 30,
                'terms' => [
                    [
                        'english_term' => 'Entity integrity',
                        'arabic_translation' => 'سلامة الكيان',
                        'phonetic' => 'ˈentəti ɪnˈteɡrəti',
                        'context_example' => 'Entity integrity enforces that no primary key column can contain NULL values.',
                        'explanation' => 'قاعدة تنص على أن المفتاح الأساسي للجدول لا يمكن أن يقبل قيمة فارغة (NULL).',
                    ],
                ],
                'questions' => [
                    [
                        'term' => 'Entity integrity',
                        'type' => QuestionType::MultipleChoice,
                        'prompt' => 'What does Entity Integrity prohibit on a table Primary Key?',
                        'options' => ['NULL values', 'Integer values', 'Foreign references', 'Indexed columns'],
                        'correct_answer' => 'NULL values',
                        'hint' => 'سلامة الكيان (Entity Integrity) تمنع وجود قيمة NULL في المفتاح الأساسي.',
                    ],
                    [
                        'term' => 'Entity integrity',
                        'type' => QuestionType::Translation,
                        'prompt' => 'Entity integrity',
                        'options' => ['سلامة', 'الكيان', 'الجدول', 'المعاملة'],
                        'correct_answer' => 'سلامة الكيان',
                        'hint' => 'تضمن تفرد وعدم خلو المفتاح الأساسي.',
                    ],
                    [
                        'term' => 'Entity integrity',
                        'type' => QuestionType::FillBlank,
                        'prompt' => 'To grant read privileges on a table in SQL, the DBA executes the ___ command.',
                        'options' => ['GRANT', 'DROP', 'ROLLBACK'],
                        'correct_answer' => 'GRANT',
                        'hint' => 'أمر GRANT يمنح الصلاحيات، بينما REVOKE يسحبها.',
                    ],
                    [
                        'term' => 'Entity integrity',
                        'type' => QuestionType::Dictation,
                        'prompt' => 'Primary key cannot contain null',
                        'options' => ['contain', 'key', 'Primary', 'null', 'cannot'],
                        'correct_answer' => 'Primary key cannot contain null',
                        'hint' => 'قاعدة أساسية لسلامة الكيان.',
                    ],
                    [
                        'term' => 'Entity integrity',
                        'type' => QuestionType::Speaking,
                        'prompt' => 'Entity integrity forbids null primary keys',
                        'options' => null,
                        'correct_answer' => 'Entity integrity forbids null primary keys',
                        'hint' => 'انطق العبارة بوضوح.',
                    ],
                    [
                        'term' => 'Entity integrity',
                        'type' => QuestionType::WordMatching,
                        'prompt' => 'طابق مفاهيم القيود والأمن في المحاضرة الخامسة:',
                        'options' => [
                            ['en' => 'Entity integrity', 'ar' => 'سلامة الكيان'],
                            ['en' => 'GRANT command', 'ar' => 'أمر منح الصلاحيات'],
                            ['en' => 'Recovery log', 'ar' => 'سجل الاستعادة'],
                        ],
                        'correct_answer' => json_encode([
                            'Entity integrity' => 'سلامة الكيان',
                            'GRANT command' => 'أمر منح الصلاحيات',
                            'Recovery log' => 'سجل الاستعادة',
                        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                        'hint' => 'طابق كل مصطلح أمني وتكاملي بمعناه.',
                    ],
                ],
            ],
        ];

        $baseModuleOrder = (int) Module::query()->max('order_index');

        foreach ($sources as $idx => $sourceData) {
            $module = Module::query()->updateOrCreate(
                [
                    'notebook_id' => $notebook->id,
                    'source_name' => $sourceData['source_name'],
                ],
                [
                    'title' => $sourceData['title'],
                    'title_ar' => $sourceData['title_ar'],
                    'description' => "Notebook source ({$sourceData['source_type']})",
                    'notebook_title' => $notebook->title,
                    'source_type' => $sourceData['source_type'],
                    'source_order' => $sourceData['source_order'],
                    'source_status' => 'pending',
                    'notebook_ref' => $notebook->notebook_ref,
                    'source_content' => $sourceData['source_excerpt'],
                    'source_excerpt' => $sourceData['source_excerpt'],
                    'order_index' => $baseModuleOrder + $idx + 1,
                    'is_published' => true,
                ],
            );

            $termsByEnglish = [];
            foreach ($sourceData['terms'] as $tRow) {
                $term = Term::query()->updateOrCreate(
                    [
                        'module_id' => $module->id,
                        'english_term' => $tRow['english_term'],
                    ],
                    [
                        'arabic_translation' => $tRow['arabic_translation'],
                        'phonetic' => $tRow['phonetic'],
                        'context_example' => $tRow['context_example'],
                        'explanation' => $tRow['explanation'],
                    ],
                );
                $termsByEnglish[$tRow['english_term']] = $term;
            }

            $lesson = Lesson::query()->updateOrCreate(
                [
                    'module_id' => $module->id,
                    'order_index' => 1,
                ],
                [
                    'title' => $sourceData['lesson_title'],
                    'title_ar' => $sourceData['lesson_title_ar'],
                    'xp_reward' => $sourceData['xp_reward'],
                    'source_excerpt' => $sourceData['source_excerpt'],
                    'focus_angle' => 'exam_scenarios',
                    'is_published' => true,
                ],
            );

            foreach ($sourceData['questions'] as $qIndex => $qRow) {
                $termId = $termsByEnglish[$qRow['term']]->id ?? array_values($termsByEnglish)[0]->id ?? null;
                $hash = Question::computeHash($qRow['type']->value, $qRow['prompt']);

                Question::query()->updateOrCreate(
                    [
                        'lesson_id' => $lesson->id,
                        'order_index' => $qIndex + 1,
                    ],
                    [
                        'term_id' => $termId,
                        'type' => $qRow['type'],
                        'prompt' => $qRow['prompt'],
                        'options' => $qRow['options'],
                        'correct_answer' => $qRow['correct_answer'],
                        'hint' => $qRow['hint'],
                        'question_hash' => $hash,
                    ],
                );
            }
        }
    }
}
