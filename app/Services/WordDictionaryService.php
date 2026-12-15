<?php

namespace App\Services;

use App\Models\Term;

class WordDictionaryService
{
    /**
     * Look up an English word's Arabic translation and brief contextual explanation,
     * checking the Terms glossary first and falling back to the built-in academic dictionary.
     *
     * @return array{word: string, translation: string, explanation: string}
     */
    public function lookup(string $rawWord): array
    {
        $clean = trim($rawWord, " \t\n\r\0\x0B.,;:!?\"'()[]{}");
        $lower = mb_strtolower($clean, 'UTF-8');

        if ($clean === '') {
            return [
                'word' => '',
                'translation' => '',
                'explanation' => '',
            ];
        }

        // 1. Check Terms glossary (exact or whole-word match in english_term)
        $termMatch = Term::query()
            ->whereRaw('LOWER(english_term) = ?', [$lower])
            ->first();

        if (! $termMatch) {
            $termMatch = Term::query()
                ->whereRaw('LOWER(english_term) LIKE ?', [$lower.' %'])
                ->orWhereRaw('LOWER(english_term) LIKE ?', ['% '.$lower])
                ->first();
        }

        if ($termMatch && mb_strtolower($termMatch->english_term, 'UTF-8') === $lower) {
            return [
                'word' => $clean,
                'translation' => $termMatch->arabic_translation,
                'explanation' => $termMatch->explanation ?: ($termMatch->context_example ?? "مصطلح تقني من القاموس: {$termMatch->arabic_translation}."),
            ];
        }

        // 2. Check built-in academic & DBMS vocabulary dictionary
        $dictionary = $this->academicDictionary();
        if (isset($dictionary[$lower])) {
            return [
                'word' => $clean,
                'translation' => $dictionary[$lower]['ar'],
                'explanation' => $dictionary[$lower]['exp'],
            ];
        }

        // Try singular/base stems for plural nouns and verbs (e.g. tables -> table, queries -> query, matches -> match)
        $candidates = array_filter([
            str_ends_with($lower, 's') ? substr($lower, 0, -1) : null,
            str_ends_with($lower, 'ies') ? substr($lower, 0, -3).'y' : null,
            str_ends_with($lower, 'es') ? substr($lower, 0, -2) : null,
        ]);

        foreach ($candidates as $stem) {
            if ($stem !== $lower && isset($dictionary[$stem])) {
                return [
                    'word' => $clean,
                    'translation' => $dictionary[$stem]['ar'],
                    'explanation' => $dictionary[$stem]['exp'],
                ];
            }
        }

        if ($termMatch) {
            return [
                'word' => $clean,
                'translation' => $termMatch->arabic_translation,
                'explanation' => "يرد ضمن المصطلح \"{$termMatch->english_term}\" بمعنى: {$termMatch->arabic_translation}.",
            ];
        }

        return [
            'word' => $clean,
            'translation' => 'مصطلح سياقي في الامتحان',
            'explanation' => "كلمة إنجليزية وردت ضمن صياغة سؤال الامتحان ({$clean}).",
        ];
    }

    /**
     * Split an English or mixed sentence into segments, tagging English word tokens for tap-to-translate.
     *
     * @return array<int, array{is_word: bool, text: string}>
     */
    public function tokenizeForDisplay(string $text): array
    {
        if ($text === '') {
            return [];
        }

        $parts = preg_split('/([A-Za-z]+(?:-[A-Za-z]+)*)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        if (! is_array($parts)) {
            return [['is_word' => false, 'text' => $text]];
        }

        return array_map(fn (string $part): array => [
            'is_word' => (bool) preg_match('/^[A-Za-z]+(?:-[A-Za-z]+)*$/', $part),
            'text' => $part,
        ], $parts);
    }

    /**
     * Group mixed Arabic/English text into isolated LTR English runs and RTL segments
     * so multi-word English phrases never invert word order inside RTL headings.
     *
     * @return array<int, array{is_english_run: bool, text?: string, tokens?: array<int, array{is_word: bool, text: string}>}>
     */
    public function segmentMixedText(string $text): array
    {
        if ($text === '') {
            return [];
        }

        $parts = preg_split(
            '/([A-Za-z]+(?:[\s\-]+[A-Za-z]+)*)/u',
            $text,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY,
        );

        if (! is_array($parts)) {
            return [['is_english_run' => false, 'text' => $text]];
        }

        return array_map(function (string $part): array {
            if (preg_match('/^[A-Za-z]/', $part)) {
                return [
                    'is_english_run' => true,
                    'tokens' => $this->tokenizeForDisplay($part),
                ];
            }

            return [
                'is_english_run' => false,
                'text' => $part,
            ];
        }, $parts);
    }

    /**
     * @return array<string, array{ar: string, exp: string}>
     */
    private function academicDictionary(): array
    {
        return [
            'data' => ['ar' => 'البيانات', 'exp' => 'الحقائق والقيم الخام المخزنة داخل قاعدة البيانات.'],
            'stored' => ['ar' => 'مُخزَّنة / محفوظة', 'exp' => 'تم حفظها وتخزينها في وسائط التخزين.'],
            'store' => ['ar' => 'يُخزِّن', 'exp' => 'يحفظ البيانات بشكل دائم أو مؤقت.'],
            'database' => ['ar' => 'قاعدة البيانات', 'exp' => 'مجموعة منظمة ومترابطة من البيانات.'],
            'particular' => ['ar' => 'معيّن / محدد', 'exp' => 'تُستخدم للإشارة إلى حالة أو لحظة محددة.'],
            'moment' => ['ar' => 'لحظة', 'exp' => 'نقطة زمنية محددة (مثل لحظة التقاط حالة قاعدة البيانات).'],
            'called' => ['ar' => 'تُسمّى / يُطلق عليها', 'exp' => 'تدل على تعريف المصطلح التقني في الجملة.'],
            'connects' => ['ar' => 'يربط / يتصل', 'exp' => 'ينشئ اتصالاً مباشراً أو غير مباشر بين المكونات.'],
            'connect' => ['ar' => 'يربط', 'exp' => 'يصل بين مكونين في المعمارية.'],
            'client' => ['ar' => 'العميل', 'exp' => 'التطبيق أو الجهاز الذي يطلب الخدمة من الخادم.'],
            'directly' => ['ar' => 'مباشرةً', 'exp' => 'بدون طبقة وسيطة (كما في المعمارية ثنائية الطبقات).'],
            'server' => ['ar' => 'الخادم', 'exp' => 'النظام الذي يستضيف قاعدة البيانات أو منطق التطبيق.'],
            'sequential' => ['ar' => 'تسلسلي / متسلسل', 'exp' => 'الوصول إلى العناصر بالترتيب واحداً تلو الآخر.'],
            'access' => ['ar' => 'الوصول', 'exp' => 'طريقة قراءة أو استرجاع السجلات من التخزين.'],
            'direct' => ['ar' => 'مباشر', 'exp' => 'الوصول الفوري إلى السجل دون المرور بما قبله.'],
            'relational' => ['ar' => 'علائقي', 'exp' => 'يعتمد على الجداول والعلاقات بينها.'],
            'model' => ['ar' => 'نموذج', 'exp' => 'تمثيل هيكلي ومنطقي لتنظيم البيانات.'],
            'schema' => ['ar' => 'المخطط', 'exp' => 'البنية الوصفية للجداول والأعمدة والقيود.'],
            'definition' => ['ar' => 'تعريف', 'exp' => 'توصيف وإنشاء هيكل المخطط عبر أوامر DDL.'],
            'instance' => ['ar' => 'حالة / نسخة لحظية', 'exp' => 'محتوى البيانات الفعلي في لحظة زمنية معينة.'],
            'primary' => ['ar' => 'أساسي', 'exp' => 'المفتاح الرئيسي الذي يميز كل صف بشكل فريد.'],
            'foreign' => ['ar' => 'أجنبي', 'exp' => 'مفتاح يربط جدولاً بجدول آخر.'],
            'key' => ['ar' => 'مفتاح', 'exp' => 'حقل يُستخدم لتعريف السجلات أو ربط الجداول.'],
            'view' => ['ar' => 'عرض / منظور افتراضي', 'exp' => 'جدول افتراضي مبني على نتيجة استعلام.'],
            'architecture' => ['ar' => 'المعمارية / البنية', 'exp' => 'التصميم الهيكلي لطبقات نظام قواعد البيانات.'],
            'two-tier' => ['ar' => 'ثنائية الطبقات', 'exp' => 'معمارية تتكون من عميل وخادم قاعدة بيانات فقط.'],
            'three-tier' => ['ar' => 'ثلاثية الطبقات', 'exp' => 'معمارية تتوسطها طبقة خادم التطبيقات.'],
            'concurrency' => ['ar' => 'التزامن', 'exp' => 'تنفيذ عدة معاملات في الوقت نفسه.'],
            'control' => ['ar' => 'التحكم', 'exp' => 'ضبط وتنظيم العمليات لمنع التعارض.'],
            'independence' => ['ar' => 'استقلالية', 'exp' => 'عدم تأثر مستوى أعلى بتغييرات المستوى الأدنى.'],
            'physical' => ['ar' => 'فيزيائي / مادي', 'exp' => 'يتعلق بطريقة التخزين الفعلية على القرص.'],
            'logical' => ['ar' => 'منطقي', 'exp' => 'يتعلق بهيكل الجداول والعلاقات دون تفاصيل القرص.'],
            'conceptual' => ['ar' => 'مفاهيمي', 'exp' => 'المخطط الشامل لبنية قاعدة البيانات بأكملها.'],
            'transaction' => ['ar' => 'معاملة', 'exp' => 'وحدة عمل منطقية تُنفذ بالكامل أو تُلغى بالكامل.'],
            'operations' => ['ar' => 'عمليات', 'exp' => 'مجموعة أوامر القراءة والتعديل داخل المعاملة.'],
            'ensures' => ['ar' => 'يضمن', 'exp' => 'يؤكد تحقق خاصية أساسية في النظام.'],
            'atomicity' => ['ar' => 'الذرية', 'exp' => 'مبدأ الكل أو لا شيء في تنفيذ المعاملات.'],
            'authorization' => ['ar' => 'تفويض / منح الصلاحيات', 'exp' => 'تحديد من يحق له الوصول للبيانات أو تعديلها.'],
            'administrator' => ['ar' => 'مدير النظام', 'exp' => 'المسؤول عن إدارة وصلاحيات وأمن قاعدة البيانات.'],
            'query' => ['ar' => 'استعلام', 'exp' => 'طلب استرجاع أو معالجة بيانات بلغة SQL.'],
            'processor' => ['ar' => 'معالج', 'exp' => 'الوحدة التي تحلل وتُحسّن وتنفذ الاستعلامات.'],
            'catalog' => ['ar' => 'دليل النظام', 'exp' => 'مستودع يحفظ البيانات الوصفية (Metadata).'],
            'metadata' => ['ar' => 'البيانات الوصفية', 'exp' => 'بيانات تصف بنية الجداول والأنواع والقيود.'],
            'records' => ['ar' => 'سجلات', 'exp' => 'الصفوف المخزنة في الملفات أو الجداول.'],
            'table' => ['ar' => 'جدول', 'exp' => 'مجموعة صفوف وأعمدة تمثل كياناً في النموذج العلائقي.'],
            'collections' => ['ar' => 'مجموعات', 'exp' => 'تجميع منطقي للجداول أو السجلات.'],
            'relations' => ['ar' => 'علاقات / جداول', 'exp' => 'التسمية الرياضية للجداول في النموذج العلائقي.'],
            'represents' => ['ar' => 'يمثّل', 'exp' => 'يصوّر أو يعرض البيانات بشكل معين.'],
            'magnetic' => ['ar' => 'مغناطيسي', 'exp' => 'يشير إلى الأشرطة المغناطيسية القديمة.'],
            'tapes' => ['ar' => 'أشرطة', 'exp' => 'وسائط تخزين قديمة تدعم الوصول التسلسلي فقط.'],
            'support' => ['ar' => 'يدعم', 'exp' => 'يوفر إمكانية تنفيذ ميزة أو طريقة وصول.'],
            'proposed' => ['ar' => 'اقترح / قدّم', 'exp' => 'طرح مفهوماً علمياً جديداً (مثل إدغار كود عام 1970).'],
            'recovery' => ['ar' => 'الاسترداد', 'exp' => 'إعادة قاعدة البيانات لحالة متسقة بعد العطل.'],
            'manager' => ['ar' => 'مدير / وحدة إدارة', 'exp' => 'المكون البرمجي المسؤول عن وظيفة محددة.'],
            'crash' => ['ar' => 'عطل / توقف مفاجئ', 'exp' => 'انقطاع أو خلل يستدعي عمل Recovery.'],
            'statements' => ['ar' => 'عبارات / أوامر', 'exp' => 'جمل لغة SQL مثل CREATE و GRANT.'],
            'layer' => ['ar' => 'طبقة', 'exp' => 'مستوى معماري يفصل بين مسؤوليات النظام.'],
            'sits' => ['ar' => 'يقع / يتوسط', 'exp' => 'موقعه المعماري بين طبقتين.'],
            'between' => ['ar' => 'بين', 'exp' => 'يشير إلى العلاقة أو الوساطة بين عنصرين.'],
            'application' => ['ar' => 'التطبيق', 'exp' => 'البرنامج أو الخادم الذي يحتوي على منطق العمل.'],
            'dbms' => ['ar' => 'نظام إدارة قواعد البيانات', 'exp' => 'البرنامج المسؤول عن إنشاء وإدارة قواعد البيانات.'],
            'sql' => ['ar' => 'لغة الاستعلام الهيكلية', 'exp' => 'اللغة القياسية للتعامل مع قواعد البيانات العلائقية.'],
            'ddl' => ['ar' => 'لغة تعريف البيانات', 'exp' => 'أوامر SQL الخاصة بتعريف وتعديل المخطط.'],
            'succeed' => ['ar' => 'ينجح', 'exp' => 'إتمام جميع خطوات المعاملة بنجاح.'],
            'together' => ['ar' => 'معاً', 'exp' => 'تنفيذ العمليات كوحدة واحدة متكاملة.'],
            'roll' => ['ar' => 'يتراجع', 'exp' => 'جزء من Rollback لإلغاء تغييرات المعاملة.'],
            'back' => ['ar' => 'للخلف / تراجع', 'exp' => 'العودة إلى الحالة السابقة المتسقة.'],
            'execution' => ['ar' => 'تنفيذ', 'exp' => 'تشغيل خطة الاستعلام الفعلية.'],
            'plan' => ['ar' => 'خطة', 'exp' => 'المسار الأفضل الذي يختاره محسن الاستعلامات.'],
            'efficient' => ['ar' => 'فعّال / كفء', 'exp' => 'يستهلك أقل وقت وموارد ممكنة.'],
            'translates' => ['ar' => 'يترجم / يحوّل', 'exp' => 'يحول جملة SQL إلى خطة تنفيذ.'],
            'shields' => ['ar' => 'يحمي / يعزل', 'exp' => 'يمنع تأثر مستوى بما يحدث في مستوى آخر.'],
            'changes' => ['ar' => 'تغييرات', 'exp' => 'تعديلات في المخطط أو التخزين.'],
            'describing' => ['ar' => 'تصف', 'exp' => 'توضح بنية وتفاصيل الجداول.'],
            'structures' => ['ar' => 'هياكل / بُنى', 'exp' => 'تنظيم الملفات والجداول والفهارس.'],
            'end' => ['ar' => 'نهائي', 'exp' => 'المستخدم النهائي المستفيد من النظام.'],
            'using' => ['ar' => 'باستخدام', 'exp' => 'عن طريق أداة أو واجهة معينة.'],
            'interfaces' => ['ar' => 'واجهات', 'exp' => 'نماذج وشاشات يتفاعل معها المستخدم.'],
            'primarily' => ['ar' => 'بشكل أساسي', 'exp' => 'الاستخدام الرئيسي للأمر أو المفهوم.'],
            'category' => ['ar' => 'فئة / تصنيف', 'exp' => 'نوع محدد من مستخدمي قواعد البيانات.'],
            'complex' => ['ar' => 'معقّد', 'exp' => 'استعلامات متقدمة تتجاوز النماذج الجاهزة.'],
            'ad-hoc' => ['ar' => 'مباشر / فوري', 'exp' => 'استعلامات تُكتب حسب الحاجة الفورية.'],
            'which' => ['ar' => 'أيّ / الذي', 'exp' => 'أداة استفهام في أسئلة الاختيار بالامتحان.'],
            'what' => ['ar' => 'ما / ماذا', 'exp' => 'أداة استفهام شائعة في أسئلة المفاهيم.'],
            'who' => ['ar' => 'مَن', 'exp' => 'أداة استفهام عن العالم أو الدور المسؤول.'],
            'does' => ['ar' => 'هل / يفعل', 'exp' => 'فعل مساعد في صياغة سؤال الامتحان.'],
            'rely' => ['ar' => 'يعتمد على', 'exp' => 'يستند في عمله إلى مكون آخر.'],
            'redo' => ['ar' => 'إعادة التنفيذ', 'exp' => 'تطبيق المعاملات المكتملة بعد استعادة النظام.'],
            'undo' => ['ar' => 'التراجع', 'exp' => 'إلغاء أثر المعاملات غير المكتملة عند العطل.'],
        ];
    }
}
