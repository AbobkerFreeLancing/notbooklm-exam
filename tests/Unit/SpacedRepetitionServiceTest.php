<?php

namespace Tests\Unit;

use App\Enums\ReviewRating;
use App\Models\Question;
use App\Models\Term;
use App\Models\User;
use App\Services\SpacedRepetitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SpacedRepetitionServiceTest extends TestCase
{
    use RefreshDatabase;

    private SpacedRepetitionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SpacedRepetitionService;
    }

    public function test_good_rating_follows_sm2_progression_for_terms(): void
    {
        $user = User::factory()->create();
        $term = Term::factory()->create();
        $now = Carbon::parse('2026-12-15 10:00:00');

        $first = $this->service->recordReview($user, $term, ReviewRating::Good, $now);
        $this->assertSame(1, $first->repetitions);
        $this->assertSame(1, $first->interval);
        $this->assertSame(2.5, $first->ease_factor);
        $this->assertTrue($first->next_review_at->equalTo($now->copy()->addDay()));

        $second = $this->service->recordReview($user, $term, ReviewRating::Good, $now->copy()->addDay());
        $this->assertSame(2, $second->repetitions);
        $this->assertSame(6, $second->interval);
        $this->assertSame(2.5, $second->ease_factor);
        $this->assertTrue($second->next_review_at->equalTo($now->copy()->addDays(7)));

        $third = $this->service->recordReview($user, $term, ReviewRating::Good, $now->copy()->addDays(7));
        $this->assertSame(3, $third->repetitions);
        $this->assertSame(15, $third->interval);
        $this->assertSame(2.5, $third->ease_factor);
        $this->assertTrue($third->next_review_at->equalTo($now->copy()->addDays(22)));
    }

    public function test_again_hard_and_easy_adjust_intervals_and_ease_factor(): void
    {
        $now = Carbon::parse('2026-12-15 10:00:00');

        $hard = $this->service->calculateNextState(2, 10, 2.50, ReviewRating::Hard, $now);
        $this->assertSame(3, $hard['repetitions']);
        $this->assertSame(12, $hard['interval']);
        $this->assertSame(2.36, $hard['ease_factor']);
        $this->assertTrue($hard['next_review_at']->equalTo($now->copy()->addDays(12)));

        $easy = $this->service->calculateNextState(2, 10, 2.50, ReviewRating::Easy, $now);
        $this->assertSame(3, $easy['repetitions']);
        $this->assertSame(34, $easy['interval']);
        $this->assertSame(2.60, $easy['ease_factor']);
        $this->assertTrue($easy['next_review_at']->equalTo($now->copy()->addDays(34)));

        $again = $this->service->calculateNextState(3, 15, 1.50, ReviewRating::Again, $now);
        $this->assertSame(0, $again['repetitions']);
        $this->assertSame(1, $again['interval']);
        $this->assertSame(SpacedRepetitionService::MIN_EASE_FACTOR, $again['ease_factor']);
        $this->assertTrue($again['next_review_at']->equalTo($now->copy()->addMinutes(10)));
    }

    public function test_due_terms_returns_due_and_unseen_but_excludes_future_reviews(): void
    {
        $user = User::factory()->create();
        $now = Carbon::parse('2026-12-15 10:00:00');

        $dueTerm = Term::factory()->create(['english_term' => 'Acid']);
        $futureTerm = Term::factory()->create(['english_term' => 'Deadlock']);
        $unseenTerm = Term::factory()->create(['english_term' => 'Normalization']);

        $this->service->recordReview($user, $dueTerm, ReviewRating::Good, $now->copy()->subDays(2));
        $this->service->recordReview($user, $futureTerm, ReviewRating::Easy, $now);

        $dueList = $this->service->dueTerms($user, 10, $now);

        $this->assertCount(2, $dueList);
        $this->assertTrue($dueList->contains('id', $dueTerm->id));
        $this->assertTrue($dueList->contains('id', $unseenTerm->id));
        $this->assertFalse($dueList->contains('id', $futureTerm->id));
        $this->assertSame($dueTerm->id, $dueList->first()->id);
    }

    public function test_numeric_rating_scale_and_get_due_questions(): void
    {
        $user = User::factory()->create();
        $now = Carbon::parse('2026-12-15 10:00:00');

        $dueTerm = Term::factory()->create(['english_term' => 'Concurrency control']);
        $futureTerm = Term::factory()->create(['english_term' => 'Relational model']);

        $dueQuestion = Question::factory()->create(['term_id' => $dueTerm->id]);
        $futureQuestion = Question::factory()->create(['term_id' => $futureTerm->id]);

        // 1=Again, 2=Hard, 3=Good, 4=Easy
        $againCard = $this->service->recordReview($user, $dueTerm, 1, $now->copy()->subHour());
        $this->assertSame(0, $againCard->repetitions);

        $easyCard = $this->service->recordReview($user, $futureTerm, 4, $now);
        $this->assertSame(4, $easyCard->interval);

        $dueQuestions = $this->service->getDueQuestions($user, 10, $now);
        $this->assertCount(1, $dueQuestions);
        $this->assertTrue($dueQuestions->contains('id', $dueQuestion->id));
        $this->assertFalse($dueQuestions->contains('id', $futureQuestion->id));
    }
}
