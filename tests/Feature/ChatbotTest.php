<?php

use App\Http\Controllers\ChatbotController;
use App\Models\ChatMessage;
use App\Models\Conversation;
use App\Models\Product;
use App\Models\ProductRecommendation;
use App\Models\User;
use App\Services\OpenAIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['services.openai.key' => null]);
    Http::preventStrayRequests();
});

/**
 * Crée un PC portable actif avec une spécification RAM.
 */
function gamingLaptop(array $attributes = []): Product
{
    $product = Product::factory()->create([
        'name' => 'ASUS TUF Gaming A15',
        'description' => 'Portable gaming avec RTX 4060',
        'product_type' => 'laptop',
        'price' => 2490,
        ...$attributes,
    ]);
    $product->specifications()->create(['specification_name' => 'RAM', 'specification_value' => '16', 'specification_unit' => 'Go']);

    return $product;
}

it('shows the assistant page to guests and authenticated users', function (?string $role) {
    if ($role !== null) {
        $this->actingAs(userWithRole($role));
    }

    $this->get(route('chatbot.index'))
        ->assertOk()
        ->assertSee('Assistant IA SmartPC')
        ->assertSee('PC portable gamer moins de 3000 DT')
        ->assertSee(route('chatbot.send'));
})->with(['invité' => null, 'client' => 'customer']);

it('is reachable from the header and the catalogue page', function () {
    $this->get(route('catalogue.index'))->assertSee(route('chatbot.index'));
});

it('stores the conversation, both messages and the recommendations, and returns the expected JSON', function () {
    $laptop = gamingLaptop();

    $this->postJson(route('chatbot.send'), ['message' => 'PC portable gamer moins de 3000 DT'])
        ->assertOk()
        ->assertJsonPath('criteria.max_price', 3000)
        ->assertJsonPath('criteria.product_type', 'laptop')
        ->assertJsonPath('recommendations.0.id', $laptop->id)
        ->assertJsonPath('recommendations.0.name', 'ASUS TUF Gaming A15')
        ->assertJsonPath('recommendations.0.price_formatted', '2 490,000 DT')
        ->assertJsonPath('recommendations.0.url', route('catalogue.show', $laptop))
        ->assertJsonPath('recommendations.0.add_to_cart_url', route('cart.add', $laptop))
        ->assertJsonStructure(['reply', 'criteria', 'recommendations' => [['id', 'name', 'price', 'price_formatted', 'image_url', 'score', 'reason', 'url', 'add_to_cart_url']]]);

    expect(Conversation::count())->toBe(1)
        ->and(ChatMessage::pluck('sender')->all())->toBe(['user', 'assistant'])
        ->and(ProductRecommendation::where('product_id', $laptop->id)->exists())->toBeTrue()
        ->and(ChatMessage::where('sender', 'assistant')->value('message'))->toContain('ASUS TUF Gaming A15')->toContain('2 490,000 DT');
});

it('reloads the history and the latest recommendations on the page', function () {
    $laptop = gamingLaptop();
    $this->postJson(route('chatbot.send'), ['message' => 'un portable avec 16 Go de RAM']);

    $this->get(route('chatbot.index'))
        ->assertSee('un portable avec 16 Go de RAM')
        ->assertSee('ASUS TUF Gaming A15')
        ->assertSee(route('cart.add', $laptop));
});

it('validates the message', function (mixed $message) {
    $this->postJson(route('chatbot.send'), ['message' => $message])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('message');

    expect(ChatMessage::count())->toBe(0);
})->with(['vide' => '', 'trop court' => 'a', 'trop long' => str_repeat('a', 1001), 'tableau' => [['x']]]);

it('works without an OpenAI key using the local extraction', function () {
    $laptop = gamingLaptop();

    $this->postJson(route('chatbot.send'), ['message' => 'Je veux un PC portable avec 16 Go de RAM, max 2500 DT'])
        ->assertOk()
        ->assertJsonPath('criteria.ram_gb', 16)
        ->assertJsonPath('recommendations.0.id', $laptop->id);

    Http::assertNothingSent();
});

it('uses OpenAI when a key is configured', function () {
    config(['services.openai.key' => 'test-key']);
    $laptop = gamingLaptop();
    Http::fake([
        'api.openai.com/*' => Http::sequence()
            ->push(['choices' => [['message' => ['content' => '{"product_type":"laptop","max_price":3000,"cpu":null}']]]])
            ->push(['choices' => [['message' => ['content' => 'Je vous conseille l\'ASUS TUF Gaming A15.']]]]),
    ]);

    $this->postJson(route('chatbot.send'), ['message' => 'un portable pour jouer'])
        ->assertOk()
        ->assertJsonPath('reply', 'Je vous conseille l\'ASUS TUF Gaming A15.')
        ->assertJsonPath('criteria', ['product_type' => 'laptop', 'max_price' => 3000])
        ->assertJsonPath('recommendations.0.id', $laptop->id);

    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-key'));
});

it('falls back to local answers without a 500 when OpenAI fails', function (Closure $failure) {
    config(['services.openai.key' => 'test-key']);
    Log::spy();
    $laptop = gamingLaptop();
    Http::fake(['api.openai.com/*' => $failure]);

    $this->postJson(route('chatbot.send'), ['message' => 'PC portable gamer moins de 3000 DT'])
        ->assertOk()
        ->assertJsonPath('criteria.product_type', 'laptop')
        ->assertJsonPath('recommendations.0.id', $laptop->id)
        ->assertJsonPath('reply', fn (string $reply): bool => str_contains($reply, 'ASUS TUF Gaming A15'));

    Log::shouldHaveReceived('warning')->twice();
})->with([
    '401' => fn () => Http::response(['error' => ['message' => 'Invalid API key']], 401),
    '429' => fn () => Http::response(['error' => ['message' => 'Rate limit']], 429),
    '500' => fn () => Http::response('Server error', 500),
    'timeout' => fn () => throw new ConnectionException('Timed out'),
]);

it('never recommends inactive or out of stock products', function () {
    $available = gamingLaptop();
    gamingLaptop(['name' => 'Portable désactivé', 'status' => false]);
    gamingLaptop(['name' => 'Portable en rupture', 'stock' => 0]);

    $response = $this->postJson(route('chatbot.send'), ['message' => 'un PC portable gaming'])->assertOk();

    expect(collect($response->json('recommendations'))->pluck('id')->all())->toBe([$available->id])
        ->and($response->json('reply'))->not->toContain('désactivé')->not->toContain('rupture');
});

it('answers that nothing matches instead of inventing products', function () {
    gamingLaptop();

    $this->postJson(route('chatbot.send'), ['message' => 'un PC portable Apple à 100 DT'])
        ->assertOk()
        ->assertJsonPath('reply', OpenAIService::NO_MATCH_REPLY)
        ->assertJsonPath('recommendations', []);

    expect(ProductRecommendation::count())->toBe(0);
});

it('keeps the redirect flow working without JavaScript', function () {
    gamingLaptop();

    $this->post(route('chatbot.send'), ['message' => 'un portable gaming'])
        ->assertRedirect(route('chatbot.index'));

    $this->post(route('chatbot.send'), ['message' => ''])->assertSessionHasErrors('message');
});

it('throttles the message endpoint', function () {
    for ($i = 0; $i < 20; $i++) {
        $this->postJson(route('chatbot.send'), ['message' => 'bonjour'])->assertOk();
    }

    $this->postJson(route('chatbot.send'), ['message' => 'bonjour'])->assertTooManyRequests();
});

describe('conversations and authentication', function () {
    it('attaches the guest conversation to the account at login and keeps the history', function () {
        $user = User::factory()->create();
        gamingLaptop();

        $this->postJson(route('chatbot.send'), ['message' => 'un portable gaming']);
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        expect(Conversation::sole()->user_id)->toBe($user->id);

        $this->get(route('chatbot.index'))->assertSee('un portable gaming');

        $this->postJson(route('chatbot.send'), ['message' => 'et avec 16 Go de RAM ?'])->assertOk();
        expect(Conversation::count())->toBe(1)
            ->and(ChatMessage::count())->toBe(4);
    });

    it('lets a user find their history from another session', function () {
        $user = User::factory()->create();
        $this->actingAs($user)->postJson(route('chatbot.send'), ['message' => 'un SSD rapide']);

        $this->flushSession();

        $this->actingAs($user)->get(route('chatbot.index'))->assertSee('un SSD rapide');
    });

    it('never shows the conversation of another user', function () {
        $owner = User::factory()->create();
        $conversation = Conversation::create(['user_id' => $owner->id, 'session_id' => 'secret-key', 'title' => 'privé']);
        $conversation->messages()->create(['sender' => 'user', 'message' => 'Message confidentiel']);

        $this->actingAs(User::factory()->create())
            ->withSession([ChatbotController::SESSION_KEY => 'secret-key'])
            ->get(route('chatbot.index'))
            ->assertDontSee('Message confidentiel');

        $this->withSession([ChatbotController::SESSION_KEY => 'secret-key'])
            ->get(route('chatbot.index'))
            ->assertDontSee('Message confidentiel');
    });

    it('does not continue another user conversation when posting', function () {
        $owner = User::factory()->create();
        Conversation::create(['user_id' => $owner->id, 'session_id' => 'secret-key']);

        $intruder = User::factory()->create();
        $this->actingAs($intruder)
            ->withSession([ChatbotController::SESSION_KEY => 'secret-key'])
            ->postJson(route('chatbot.send'), ['message' => 'bonjour'])
            ->assertOk();

        expect(Conversation::where('user_id', $owner->id)->first()->messages()->count())->toBe(0)
            ->and(Conversation::where('user_id', $intruder->id)->exists())->toBeTrue();
    });
});
