<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\City;
use App\Models\CompetitionAnswer;
use App\Models\CompetitionAttempt;
use App\Models\CompetitionQuestion;
use App\Models\CompetitionStage;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Repositories\Eloquents\CompetitionEloquent;
use App\Repositories\Eloquents\OrderEloquent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * End-to-end proof of the points economy, through the real repositories:
 *
 *   answer questions correctly  ->  wallet is credited
 *   spend that wallet at checkout ->  order is discounted AND balance debited
 *
 * This is deliberately not a unit test of any one method — it drives the same
 * code paths the API controllers call, in the same order a customer hits them.
 */
class PointsEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::query()->create([
            'name' => 'Player',
            'phone' => '9655' . random_int(100000, 999999),
            'wallet' => 0,
            'is_active' => true,
            'is_verify' => true,
        ]);
    }

    /**
     * A stage with $questionCount questions, each with one correct answer
     * and one wrong one.
     *
     * @return array{0: CompetitionStage, 1: array<int, array{question: CompetitionQuestion, correct: int, wrong: int}>}
     */
    private function makeStage(float $prize, int $questionCount = 4): array
    {
        $stage = CompetitionStage::query()->create([
            'name' => 'Stage ' . random_int(1000, 9999),
            'status' => CompetitionStage::STATUS_ACTIVE,
            'question_time' => 30,
            'prize' => $prize,
            'sort_by' => 1,
        ]);

        $map = [];

        for ($i = 0; $i < $questionCount; $i++) {
            $question = CompetitionQuestion::query()->create([
                'competition_stage_id' => $stage->id,
                'name' => "Q{$i}",
                'status' => CompetitionQuestion::STATUS_ACTIVE,
                'sort_by' => $i,
            ]);

            $correct = CompetitionAnswer::query()->create([
                'competition_question_id' => $question->id,
                'name' => 'right',
                'is_correct' => true,
                'status' => CompetitionAnswer::STATUS_ACTIVE,
                'sort_by' => 0,
            ]);

            $wrong = CompetitionAnswer::query()->create([
                'competition_question_id' => $question->id,
                'name' => 'wrong',
                'is_correct' => false,
                'status' => CompetitionAnswer::STATUS_ACTIVE,
                'sort_by' => 1,
            ]);

            $map[] = ['question' => $question, 'correct' => $correct->id, 'wrong' => $wrong->id];
        }

        return [$stage, $map];
    }

    /**
     * Play a stage, answering the first $correctCount questions correctly.
     */
    private function play(User $user, CompetitionStage $stage, array $map, int $correctCount): array
    {
        $competition = app(CompetitionEloquent::class);

        $start = $competition->start($stage->id, $user->id);
        $this->assertTrue($start->getData()->status, 'start() should succeed');

        $attempt = CompetitionAttempt::query()
            ->where('user_id', $user->id)
            ->where('status', CompetitionAttempt::STATUS_IN_PROGRESS)
            ->latest('id')
            ->firstOrFail();

        // Answer in the attempt's own question order.
        $answers = [];
        foreach ($attempt->selected_question_ids as $index => $questionId) {
            $entry = collect($map)->firstWhere(fn ($m) => $m['question']->id === (int) $questionId);

            $answers[] = [
                'competition_question_id' => (int) $questionId,
                'competition_answer_id' => $index < $correctCount ? $entry['correct'] : $entry['wrong'],
                'time_spent_seconds' => 5,
            ];
        }

        $response = $competition->submit($attempt->id, $user->id, $answers);

        return json_decode(json_encode($response->getData()), true);
    }

    private function seedCheckout(User $user, float $price): array
    {
        $governorate = Governorate::query()->create(['is_active' => true]);
        $city = City::query()->create([
            'governorate_id' => $governorate->id,
            'delivery_cost' => 0,
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'price' => $price,
            'quantity' => 100,
            'is_active' => true,
        ]);
        foreach (['ar', 'en'] as $language) {
            $product->translations()->create(['language' => $language, 'name' => 'Item']);
        }

        $cart = Cart::query()->create(['user_id' => $user->id]);
        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => $price,
            'total_price' => $price,
        ]);
        $cart->load('items.product');
        $cart->calculateTotals();
        $cart->save();

        return [$governorate, $city];
    }

    /**
     * THE FULL JOURNEY: win a stage, then spend the winnings on an order.
     */
    public function test_user_earns_points_by_answering_correctly_then_spends_them(): void
    {
        $user = $this->makeUser();
        [$stage, $map] = $this->makeStage(prize: 20, questionCount: 4);

        // --- EARN: all four correct -> full 20 prize ---
        $result = $this->play($user, $stage, $map, correctCount: 4);

        $this->assertTrue($result['status'], 'submit() should succeed');
        $this->assertSame(20.0, (float) $user->fresh()->wallet, 'full prize credited');
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $user->id,
            'action' => 'competition_prize_stage_' . $stage->id,
            'cost' => 20,
            'balance' => 20,
        ]);

        // --- SPEND: 50 KD order, redeem the whole 20 ---
        [$governorate, $city] = $this->seedCheckout($user, price: 50);
        $this->actingAs($user, 'api');

        app(OrderEloquent::class)->store(new Request([
            'governorate_id' => $governorate->id,
            'city_id' => $city->id,
            'payment_type' => 'cash',
            'use_wallet' => true,
            'wallet_amount' => 20,
        ]));

        $order = Order::query()->latest('id')->firstOrFail();

        $this->assertSame(30.0, (float) $order->total, '50 - 20 redeemed');
        $this->assertSame(20.0, (float) $order->wallet_amount, 'order records what was applied');
        $this->assertSame(0.0, (float) $user->fresh()->wallet, 'balance fully spent');

        // The ledger tells the whole story: +20 earned, -20 spent.
        $this->assertSame(
            [20.0, -20.0],
            \DB::table('wallet_transactions')
                ->where('user_id', $user->id)
                ->orderBy('id')
                ->pluck('cost')
                ->map(fn ($c) => (float) $c)
                ->all()
        );
    }

    /**
     * Partial score pays a proportional prize, not the whole thing.
     */
    public function test_partial_score_earns_proportional_prize(): void
    {
        $user = $this->makeUser();
        [$stage, $map] = $this->makeStage(prize: 20, questionCount: 4);

        // 2 of 4 correct -> half the prize.
        $this->play($user, $stage, $map, correctCount: 2);

        $this->assertSame(10.0, (float) $user->fresh()->wallet);
    }

    /**
     * Zero correct answers earn nothing at all.
     */
    public function test_no_correct_answers_earns_nothing(): void
    {
        $user = $this->makeUser();
        [$stage, $map] = $this->makeStage(prize: 20, questionCount: 4);

        $this->play($user, $stage, $map, correctCount: 0);

        $this->assertSame(0.0, (float) $user->fresh()->wallet);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    /**
     * Replaying a stage that already paid out must not pay again — otherwise
     * the easiest stage is an infinite money printer, one cooldown at a time.
     */
    public function test_replaying_a_won_stage_does_not_pay_twice(): void
    {
        $user = $this->makeUser();
        [$stage, $map] = $this->makeStage(prize: 20, questionCount: 4);

        $this->play($user, $stage, $map, correctCount: 4);
        $this->assertSame(20.0, (float) $user->fresh()->wallet);

        // Clear the cooldown so the replay is allowed to start.
        CompetitionAttempt::query()->where('user_id', $user->id)
            ->update(['completed_at' => now()->subDays(1)]);

        $this->play($user, $stage, $map, correctCount: 4);

        $this->assertSame(20.0, (float) $user->fresh()->wallet, 'second win must not credit again');
        $this->assertDatabaseCount('wallet_transactions', 1);
    }

    /**
     * Winnings cannot be spent twice: the balance is gone after the first order.
     */
    public function test_winnings_cannot_be_spent_on_two_orders(): void
    {
        $user = $this->makeUser();
        [$stage, $map] = $this->makeStage(prize: 20, questionCount: 4);
        $this->play($user, $stage, $map, correctCount: 4);

        [$governorate, $city] = $this->seedCheckout($user, price: 50);
        $this->actingAs($user, 'api');

        $place = fn () => app(OrderEloquent::class)->store(new Request([
            'governorate_id' => $governorate->id,
            'city_id' => $city->id,
            'payment_type' => 'cash',
            'use_wallet' => true,
            'wallet_amount' => 20,
        ]));

        $place();

        // Second order, fresh cart, same intent.
        $this->seedCheckout($user, price: 50);
        $place();

        $totals = Order::query()->orderBy('id')->pluck('total')->map(fn ($t) => (float) $t)->all();

        $this->assertSame(30.0, $totals[0], 'first order gets the discount');
        $this->assertSame(50.0, $totals[1], 'second order pays full price');
        $this->assertSame(0.0, (float) $user->fresh()->wallet);
    }
}
