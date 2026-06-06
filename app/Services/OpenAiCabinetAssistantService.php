<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class OpenAiCabinetAssistantService
{
    public function answer(string $message, ?string $locale = null): string
    {
        $locale = $this->normalizeLocale($locale);

        try {
            $apiKey = (string) config('services.openai.key');

            if (blank($apiKey)) {
                throw new RuntimeException('OpenAI API key is not configured.');
            }

            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(20)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => (string) config('services.openai.model', 'gpt-4.1-mini'),
                    'instructions' => $this->systemPrompt($locale),
                    'input' => $message,
                    'max_output_tokens' => (int) config('services.openai.max_output_tokens', 140),
                ]);

            if ($response->failed()) {
                throw new RuntimeException('OpenAI assistant request failed.');
            }

            $answer = $this->extractAnswer($response->json());

            if (blank($answer)) {
                throw new RuntimeException('OpenAI assistant response is empty.');
            }

            return trim($answer);
        } catch (Throwable $exception) {
            Log::warning('Cabinet assistant used local fallback.', [
                'exception' => $exception::class,
                'error' => $exception->getMessage(),
            ]);

            return $this->fallbackAnswer($message, $locale);
        }
    }

    public function fallbackAnswer(string $message, ?string $locale = null): string
    {
        $locale = $this->normalizeLocale($locale);
        $search = Str::of($message)->lower()->ascii()->toString().' '.Str::of($message)->lower()->toString();

        $answers = [
            'fr' => [
                'emergency' => 'En cas de douleur forte, gonflement, saignement ou traumatisme, contactez rapidement le cabinet ou un professionnel de santé. Cette box ne remplace pas un avis médical.',
                'cancel' => "L'annulation dépend des conditions du cabinet. Les absences peuvent bloquer le dossier patient après le seuil configuré; contactez le cabinet si vous devez changer un créneau.",
                'payment' => "L'acompte se fait sur le site en simulation. Après validation, le rendez-vous passe automatiquement en confirmé; aucune donnée bancaire n'est stockée.",
                'prescription' => "Après consultation, le médecin peut créer l'ordonnance. Le patient peut ensuite télécharger le PDF si l'ordonnance est disponible.",
                'review' => 'Après consultation, le patient peut laisser un avis. Le secrétariat le vérifie avant publication pour garder un espace propre et fiable.',
                'notification' => 'Le cabinet peut envoyer ou journaliser les confirmations, rappels et annulations par SMS ou email selon le suivi du rendez-vous.',
                'loyalty' => "Les remises de fidélité dépendent des règles configurées par le cabinet. L'équipe pourra confirmer votre avantage au moment du suivi.",
                'appointment' => "Pour demander un RDV, ouvrez Demander un rendez-vous, remplissez vos coordonnées et choisissez un créneau autorisé. Si l'acompte est requis, le paiement demo confirme automatiquement le rendez-vous.",
                'default' => "Je peux vous aider sur la demande de RDV, l'acompte, l'annulation, les ordonnances, les avis et les rappels SMS/email. Pour une question urgente, contactez directement le cabinet.",
            ],
            'en' => [
                'emergency' => 'For severe pain, swelling, bleeding or trauma, contact the clinic or a healthcare professional quickly. This assistant does not replace medical advice.',
                'cancel' => 'Cancellation depends on the clinic rules. Repeated absences may block the patient file after the configured limit; contact the clinic if you need to change a slot.',
                'payment' => 'The deposit is paid on the site through a simulation. After validation, the appointment is automatically confirmed; no card data is stored.',
                'prescription' => 'After the consultation, the doctor can create the prescription. The patient can then download the PDF when it is available.',
                'review' => 'After a completed consultation, the patient can leave a review. The secretary checks it before publication.',
                'notification' => 'The clinic can send or log confirmations, reminders and cancellations by SMS or email depending on the appointment status.',
                'loyalty' => 'Loyalty discounts depend on the clinic rules. The team can confirm the benefit during follow-up.',
                'appointment' => 'To request an appointment, open Request an appointment, enter your details and choose an allowed slot. If a deposit is required, the simulated payment confirms the appointment automatically.',
                'default' => 'I can help with appointments, deposits, cancellation, prescriptions, reviews and SMS/email reminders. For an urgent issue, contact the clinic directly.',
            ],
            'ar' => [
                'emergency' => 'في حالة ألم قوي أو انتفاخ أو نزيف أو إصابة، اتصل بالعيادة أو بمهني صحي بسرعة. هذا المساعد لا يعوض الاستشارة الطبية.',
                'cancel' => 'الإلغاء يخضع لقواعد العيادة. تكرار الغياب قد يؤدي إلى حظر ملف المريض بعد الحد المحدد؛ اتصل بالعيادة إذا احتجت تغيير الموعد.',
                'payment' => 'يتم دفع التسبيق داخل الموقع بوضع تجريبي. بعد التأكيد يصبح الموعد مؤكدا تلقائيا، ولا يتم تخزين بيانات البطاقة.',
                'prescription' => 'بعد الاستشارة يمكن للطبيب إنشاء الوصفة. بعدها يستطيع المريض تحميل ملف PDF إذا كانت الوصفة متاحة.',
                'review' => 'بعد استشارة منتهية يمكن للمريض ترك رأي. السكرتارية تراجعه قبل النشر.',
                'notification' => 'يمكن للعيادة إرسال أو تسجيل التأكيدات والتذكيرات والإلغاءات عبر SMS أو البريد حسب حالة الموعد.',
                'loyalty' => 'تخفيضات الوفاء تعتمد على قواعد العيادة. يمكن للفريق تأكيد الاستفادة أثناء المتابعة.',
                'appointment' => 'لطلب موعد، افتح طلب موعد، املأ معلوماتك واختر موعدا مسموحا. إذا كان التسبيق مطلوبا، يؤكد الدفع التجريبي الموعد تلقائيا.',
                'default' => 'أستطيع مساعدتك في المواعيد، التسبيق، الإلغاء، الوصفات، الآراء والتذكيرات. في الحالات المستعجلة اتصل بالعيادة مباشرة.',
            ],
        ];

        $checks = [
            'emergency' => ['urgence', 'douleur', 'gonflement', 'saignement', 'traumatisme', 'emergency', 'pain', 'swelling', 'bleeding', 'trauma', 'طارئ', 'ألم', 'انتفاخ', 'نزيف', 'إصابة'],
            'cancel' => ['annul', 'absence', 'absent', 'bloqu', 'cancel', 'absence', 'blocked', 'إلغاء', 'غياب', 'حظر'],
            'payment' => ['acompte', 'paiement', 'payer', 'paye', 'carte', 'deposit', 'payment', 'card', 'تسبيق', 'دفع', 'بطاقة'],
            'prescription' => ['ordonnance', 'pdf', 'telecharger', 'imprimer', 'prescription', 'download', 'print', 'وصفة', 'تحميل', 'طباعة'],
            'review' => ['avis', 'note', 'commentaire', 'review', 'rating', 'feedback', 'رأي', 'تقييم', 'تعليق'],
            'notification' => ['sms', 'email', 'mail', 'rappel', 'notification', 'reminder', 'بريد', 'تذكير', 'إشعار'],
            'loyalty' => ['fidele', 'fidelite', 'remise', 'reduction', 'loyalty', 'discount', 'وفاء', 'تخفيض'],
            'appointment' => ['rdv', 'rendez', 'creneau', 'demander', 'prendre', 'reserver', 'appointment', 'slot', 'book', 'موعد', 'حجز', 'طلب'],
        ];

        foreach ($checks as $topic => $keywords) {
            if (Str::contains($search, $keywords)) {
                return $answers[$locale][$topic];
            }
        }

        return $answers[$locale]['default'];
    }

    private function systemPrompt(string $locale): string
    {
        $languageInstruction = match ($locale) {
            'en' => 'Answer in simple English, useful and short: 2 to 4 sentences maximum.',
            'ar' => 'أجب بالعربية المبسطة وبشكل مفيد وقصير: من جملتين إلى أربع جمل كحد أقصى.',
            default => 'Réponds en français simple, utile et court: 2 à 4 phrases maximum.',
        };

        return implode("\n", [
            "Tu es l'assistant IA public d'un cabinet dentaire.",
            $languageInstruction,
            "Reste dans ce contexte: demande de rendez-vous, paiement d'acompte, annulation sous conditions, ordonnances, avis après consultation, rappels SMS ou email, dossier patient et fonctionnement du cabinet.",
            'Ne donne jamais de diagnostic médical, de prescription ou de dosage.',
            'En cas de douleur forte, gonflement, saignement, traumatisme ou urgence, conseille de contacter rapidement le cabinet ou un professionnel de santé.',
            'Si la question sort du contexte, réoriente poliment vers le cabinet.',
        ]);
    }

    private function normalizeLocale(?string $locale): string
    {
        $candidate = strtolower(substr((string) $locale, 0, 2));

        return in_array($candidate, ['fr', 'en', 'ar'], true) ? $candidate : 'fr';
    }

    private function extractAnswer(array $payload): ?string
    {
        if (isset($payload['output_text']) && is_string($payload['output_text'])) {
            return $payload['output_text'];
        }

        $content = data_get($payload, 'output.0.content.0.text');

        return is_string($content) ? $content : null;
    }
}
