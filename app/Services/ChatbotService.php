<?php

namespace App\Services;

use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\ProductRecommendation;

class ChatbotService
{
    public function __construct(
        private readonly OpenAIService $openAIService,
        private readonly ProductRecommendationService $recommendationService
    ) {}

    /**
     * Traite un message client, enregistre l'historique et sauvegarde les recommandations réelles.
     *
     * @return array{conversation: Conversation, reply: string, criteria: array<string, mixed>, recommendations: array<int, array<string, mixed>>}
     */
    public function handleMessage(string $sessionId, string $message, ?int $userId = null): array
    {
        $conversation = Conversation::firstOrCreate(
            ['session_id' => $sessionId],
            [
                'user_id' => $userId,
                'title' => mb_substr($message, 0, 80),
            ]
        );

        if ($userId !== null && $conversation->user_id === null) {
            $conversation->update(['user_id' => $userId]);
        }

        ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender' => 'user',
            'message' => $message,
        ]);

        $criteria = $this->openAIService->extractCriteria($message);
        $recommendations = $this->recommendationService->recommend($criteria);
        $reply = $this->openAIService->formatRecommendationReply($message, $recommendations);

        foreach ($recommendations as $rec) {
            ProductRecommendation::create([
                'conversation_id' => $conversation->id,
                'product_id' => $rec['product']->id,
                'compatibility_score' => $rec['score'],
                'reason' => $rec['reason'],
            ]);
        }

        ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender' => 'assistant',
            'message' => $reply,
            'metadata' => ['criteria' => $criteria],
        ]);

        return [
            'conversation' => $conversation,
            'reply' => $reply,
            'criteria' => $criteria,
            'recommendations' => $recommendations,
        ];
    }
}
