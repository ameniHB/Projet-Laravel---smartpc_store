<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAIService
{
    /**
     * Message renvoyé quand aucun produit réel ne correspond à la demande.
     */
    public const string NO_MATCH_REPLY = "Aucun produit correspondant n'a été trouvé pour le moment dans le catalogue disponible.";

    /**
     * Extrait des critères structurés à partir d'un message client.
     * Utilise OpenAI si une clé est configurée ; en cas d'absence de clé ou d'erreur de l'API, repli sur une extraction locale.
     *
     * @return array<string, mixed>
     */
    public function extractCriteria(string $message): array
    {
        $content = $this->chatCompletion([
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Extrais uniquement un objet JSON avec les clés optionnelles : min_price (number|null), max_price (number|null), product_type (string|null), brand (string|null), cpu (string|null), ram_gb (number|null), storage_gb (number|null), gpu (string|null), usage (string|null), keyword (string|null). Convertis 1 To en 1024 Go si applicable.',
                ],
                ['role' => 'user', 'content' => $message],
            ],
        ]);

        $decoded = $content === null ? null : json_decode($content, true);

        if (is_array($decoded)) {
            return array_filter($decoded, fn (mixed $value): bool => $value !== null && $value !== '');
        }

        return $this->fallbackCriteria($message);
    }

    /**
     * Formule une réponse à partir des produits réellement trouvés en base.
     * Sans clé OpenAI, ou si l'API échoue, la réponse est générée localement.
     *
     * @param  array<int, array{product: Product, score: float, reason: string}>  $recommendations
     */
    public function formatRecommendationReply(string $userMessage, array $recommendations): string
    {
        if (empty($recommendations)) {
            return self::NO_MATCH_REPLY;
        }

        $lines = ['Voici les produits disponibles correspondant à votre demande :'];
        foreach ($recommendations as $item) {
            $lines[] = sprintf(
                '- %s (%s) — Score : %.0f%% (%s)',
                $item['product']->name,
                $item['product']->formattedPrice(),
                (float) $item['score'],
                $item['reason']
            );
        }
        $localReply = implode("\n", $lines);

        $reply = $this->chatCompletion([
            'messages' => [
                [
                    'role' => 'system',
                    'content' => "Tu es l'assistant SmartPC Store. Réponds en français de façon claire et utile en te basant UNIQUEMENT sur les produits fournis ci-dessous. N'invente jamais de prix, de stock ou de modèle absent. Les prix sont en dinars tunisiens (DT).",
                ],
                [
                    'role' => 'user',
                    'content' => "Message client : {$userMessage}\n\nProduits trouvés en base :\n{$localReply}",
                ],
            ],
        ]);

        return $reply !== null && trim($reply) !== '' ? trim($reply) : $localReply;
    }

    /**
     * Appelle l'API Chat Completions et renvoie le contenu du premier message,
     * ou null si aucune clé n'est configurée ou si l'appel échoue (timeout, 401, 429, 5xx…).
     *
     * @param  array<string, mixed>  $payload
     */
    private function chatCompletion(array $payload): ?string
    {
        $apiKey = (string) config('services.openai.key');

        if ($apiKey === '') {
            return null;
        }

        try {
            $response = Http::withToken($apiKey)
                ->timeout(20)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => config('services.openai.model', 'gpt-4o-mini'),
                    ...$payload,
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('OpenAI injoignable, repli sur le mode local.', ['error' => $exception->getMessage()]);

            return null;
        }

        if ($response->failed()) {
            Log::warning('Erreur de l\'API OpenAI, repli sur le mode local.', [
                'status' => $response->status(),
                'error' => $response->json('error.message'),
            ]);

            return null;
        }

        $content = $response->json('choices.0.message.content');

        return is_string($content) ? $content : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function fallbackCriteria(string $message): array
    {
        $criteria = [];
        $lower = mb_strtolower($message);

        if (preg_match_all('/(\d+(?:[.,]\d+)?)\s*(?:dt|tnd|dinars?)/i', $message, $matches) && ! empty($matches[1])) {
            $numbers = array_map(fn ($v) => (float) str_replace(',', '.', $v), $matches[1]);
            sort($numbers);
            if (count($numbers) >= 2) {
                $criteria['min_price'] = $numbers[0];
                $criteria['max_price'] = $numbers[count($numbers) - 1];
            } else {
                $criteria['max_price'] = $numbers[0];
            }
        }

        if (preg_match('/(\d+)\s*go\s*(?:de\s*)?ram/i', $message, $m)) {
            $criteria['ram_gb'] = (int) $m[1];
        }

        if (preg_match('/(\d+)\s*(to|tb)\s*(?:de\s*)?(?:stockage|ssd|hdd)?/i', $message, $m)) {
            $criteria['storage_gb'] = (int) $m[1] * 1024;
        } elseif (preg_match('/(\d+)\s*go\s*(?:de\s*)?(?:stockage|ssd|hdd)/i', $message, $m)) {
            $criteria['storage_gb'] = (int) $m[1];
        }

        if (str_contains($lower, 'portable') || str_contains($lower, 'laptop')) {
            $criteria['product_type'] = 'laptop';
        } elseif (str_contains($lower, 'bureau') || str_contains($lower, 'desktop') || str_contains($lower, 'pc')) {
            $criteria['product_type'] = 'pc';
        }

        if (preg_match('/\b(rtx|gtx|rx)(?:\s*(\d{4}))?\b/i', $message, $m)) {
            $criteria['gpu'] = trim(strtoupper($m[1]).' '.($m[2] ?? ''));
        }

        if (! isset($criteria['product_type']) && (str_contains($lower, 'carte graphique') || str_contains($lower, 'ssd'))) {
            $criteria['product_type'] = 'component';
        }

        $usageSynonyms = [
            'gaming' => 'gaming', 'gamer' => 'gaming', 'jeu' => 'gaming',
            'programmation' => 'programmation', 'programmer' => 'programmation', 'développement' => 'programmation',
            'bureautique' => 'bureautique',
            'montage' => 'montage',
        ];
        foreach ($usageSynonyms as $word => $usage) {
            if (str_contains($lower, $word)) {
                $criteria['usage'] = $usage;
                break;
            }
        }

        return $criteria;
    }
}
