<?php

namespace App\Http\Controllers;

use App\Http\Requests\SendChatMessageRequest;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\ProductRecommendation;
use App\Services\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ChatbotController extends Controller
{
    /**
     * Clé de session de l'identifiant de conversation. Contrairement à l'ID de session,
     * il survit à la régénération de session lors de la connexion.
     */
    public const string SESSION_KEY = 'chatbot.session_id';

    public function __construct(private readonly ChatbotService $chatbotService) {}

    /**
     * Affiche l'assistant IA avec l'historique de la conversation courante.
     */
    public function index(Request $request): View
    {
        $conversation = $this->currentConversation($request);
        $conversation?->load([
            'messages' => fn ($query) => $query->oldest('id'),
            'recommendations' => fn ($query) => $query->with('product.images'),
        ]);

        $messages = $conversation?->messages ?? collect();
        $lastUserMessage = $messages->where('sender', 'user')->last();

        $recommendations = $lastUserMessage === null ? collect() : $conversation->recommendations
            ->filter(fn (ProductRecommendation $recommendation): bool => $recommendation->product !== null
                && $recommendation->created_at->gte($lastUserMessage->created_at))
            ->sortByDesc('compatibility_score')
            ->map(fn (ProductRecommendation $recommendation): array => $this->presentRecommendation(
                $recommendation->product,
                (float) $recommendation->compatibility_score,
                (string) $recommendation->reason,
            ))
            ->values();

        return view('chatbot.index', [
            'messages' => $messages,
            'recommendations' => $recommendations,
        ]);
    }

    /**
     * Envoie un message à l'assistant et renvoie sa réponse (JSON pour le client JavaScript).
     */
    public function send(SendChatMessageRequest $request): JsonResponse|RedirectResponse
    {
        $result = $this->chatbotService->handleMessage(
            $this->conversationKey($request),
            $request->validated('message'),
            $request->user()?->id,
        );

        if (! $request->expectsJson()) {
            return to_route('chatbot.index');
        }

        return response()->json([
            'reply' => $result['reply'],
            'criteria' => $result['criteria'],
            'recommendations' => $this->presentRecommendations($result['recommendations']),
        ]);
    }

    /**
     * Conversation visible par le visiteur : la plus récente de l'utilisateur connecté,
     * ou pour un invité celle de sa session si elle n'appartient à aucun compte.
     */
    private function currentConversation(Request $request): ?Conversation
    {
        if ($request->user() !== null) {
            return Conversation::query()->whereBelongsTo($request->user())->latest('id')->first();
        }

        if (! $request->session()->has(self::SESSION_KEY)) {
            return null;
        }

        return Conversation::query()
            ->where('session_id', $request->session()->get(self::SESSION_KEY))
            ->whereNull('user_id')
            ->first();
    }

    /**
     * Clé de la conversation à poursuivre, transmise à ChatbotService.
     */
    private function conversationKey(Request $request): string
    {
        $conversation = $this->currentConversation($request);

        if ($conversation !== null) {
            return $conversation->session_id;
        }

        $key = (string) Str::uuid();
        $request->session()->put(self::SESSION_KEY, $key);

        return $key;
    }

    /**
     * @param  array<int, array{product: Product, score: float, reason: string}>  $recommendations
     * @return list<array<string, mixed>>
     */
    private function presentRecommendations(array $recommendations): array
    {
        return collect($recommendations)
            ->map(fn (array $item): array => $this->presentRecommendation($item['product'], $item['score'], $item['reason']))
            ->values()
            ->all();
    }

    /**
     * Données d'une carte produit recommandé (mêmes clés côté Blade et côté JSON).
     *
     * @return array{id: int, name: string, price: float, price_formatted: string, image_url: string|null, score: float, reason: string, url: string, add_to_cart_url: string|null}
     */
    private function presentRecommendation(Product $product, float $score, string $reason): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'price_formatted' => $product->formattedPrice(),
            'image_url' => $product->imageUrl(),
            'score' => $score,
            'reason' => $reason,
            'url' => route('catalogue.show', $product),
            'add_to_cart_url' => $product->isPurchasable() ? route('cart.add', $product) : null,
        ];
    }
}
