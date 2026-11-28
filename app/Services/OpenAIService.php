<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class OpenAIService
{
    /**
     * Extrait des critères structurés à partir d'un message client.
     * Utilise OpenAI si OPENAI_API_KEY est configurée, sinon un fallback local sûr.
     *
     * @return array<string, mixed>
     */
    public function extractCriteria(string $message): array
    {
        $apiKey = (string) config('services.openai.key', env('OPENAI_API_KEY', ''));

        if ($apiKey !== '') {
            $response = Http::withToken($apiKey)
                ->timeout(20)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'Extrais uniquement un objet JSON avec les clés optionnelles : min_price (number|null), max_price (number|null), product_type (string|null), brand (string|null), cpu (string|null), ram_gb (number|null), storage_gb (number|null), gpu (string|null), usage (string|null), keyword (string|null). Convertis 1 To en 1024 Go si applicable.',
                        ],
                        [
                            'role' => 'user',
                            'content' => $message,
                        ],
                    ],
                ]);

            if ($response->successful()) {
                $content = $response->json('choices.0.message.content');
                if (is_string($content)) {
                    $decoded = json_decode($content, true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                }
            }
        }

        return $this->fallbackCriteria($message);
    }

    /**
     * Formule une réponse naturelle à partir des produits réellement trouvés en base.
     *
     * @param  array<int, array{product: \App\Models\Product, score: float, reason: string}>  $recommendations
     */
    public function formatRecommendationReply(string $userMessage, array $recommendations): string
    {
        if (empty($recommendations)) {
            return "Aucun produit correspondant n'a été trouvé pour le moment dans le catalogue disponible.";
        }

        $lines = ["Voici les produits disponibles correspondant à votre demande :"];
        foreach ($recommendations as $item) {
            $p = $item['product'];
            $lines[] = sprintf(
                '- %s (%.2f DT) — Score : %.0f%% (%s)',
                $p->name,
                (float) $p->price,
                (float) $item['score'],
                $item['reason']
            );
        }

        $apiKey = (string) config('services.openai.key', env('OPENAI_API_KEY', ''));
        if ($apiKey !== '') {
            $contextText = implode("\n", $lines);
            $response = Http::withToken($apiKey)
                ->timeout(20)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => "Tu es l'assistant SmartPC Store. Réponds en français de façon claire et utile en te basant UNIQUEMENT sur les produits fournis ci-dessous. N'invente jamais de prix, de stock ou de modèle absent.",
                        ],
                        [
                            'role' => 'user',
                            'content' => "Message client : {$userMessage}\n\nProduits trouvés en base :\n{$contextText}",
                        ],
                    ],
                ]);

            if ($response->successful()) {
                $reply = $response->json('choices.0.message.content');
                if (is_string($reply) && trim($reply) !== '') {
                    return trim($reply);
                }
            }
        }

        return implode("\n", $lines);
    }

    /**
     * @return array<string, mixed>
     */
    private function fallbackCriteria(string $message): array
    {
        $criteria = [];
        $lower = strtolower($message);

        if (preg_match_all('/(\d+(?:[.,]\d+)?)\s*(?:dt|tnd|dinars?)/i', $message, $matches) && !empty($matches[1])) {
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

        foreach (['gaming', 'programmation', 'programmer', 'bureautique', 'montage'] as $u) {
            if (str_contains($lower, $u)) {
                $criteria['usage'] = $u === 'programmer' ? 'programmation' : $u;
                break;
            }
        }

        return $criteria;
    }
}