<?php

namespace Tests\Feature;

use App\Models\Grading\Grade;
use App\Models\Grading\GradingPeriod;
use App\Models\Registration\Enrollment;
use Illuminate\Testing\TestResponse;
use Tests\ApiTestCase;

class GradingTest extends ApiTestCase
{
    // Class 1 is ENG101, taught by teacher 1, with 5 enrolled students (enrollments 1-5).

    private function period(string $name = 'Prelim'): int
    {
        return GradingPeriod::where('term_id', 1)->where('name', $name)->value('id');
    }

    // Saves a grade sheet as whoever is logged in. $scores is [enrollment_id => score].
    private function saveSheet(array $scores, string $period = 'Prelim'): TestResponse
    {
        $rows = [];

        foreach ($scores as $enrollmentId => $score) {
            $rows[] = ['enrollment_id' => $enrollmentId, 'score' => $score];
        }

        return $this->putJson('/api/section-subjects/1/grades', [
            'grading_period_id' => $this->period($period),
            'scores' => $rows,
        ]);
    }

    // The same score for all five enrollments.
    private function everyone(float $score): array
    {
        return Enrollment::pluck('id')->mapWithKeys(fn($id) => [$id => $score])->all();
    }

    private function sheetRows(string $period = 'Prelim'): array
    {
        return $this->getJson('/api/section-subjects/1/grades?grading_period_id=' . $this->period($period))
            ->assertOk()
            ->json('data');
    }

    /* ----------------------------- the grade sheet ----------------------------- */

    public function test_the_sheet_lists_every_student_with_no_scores_yet(): void
    {
        $this->asTeacher(1)
            ->getJson('/api/section-subjects/1/grades?grading_period_id=' . $this->period())
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.score', null);
    }

    public function test_saved_scores_show_up_on_the_sheet_as_drafts(): void
    {
        $this->asTeacher(1)->saveSheet([1 => 88.5, 2 => 92])->assertOk();

        $row = collect($this->sheetRows())->firstWhere('enrollment_id', 1);

        $this->assertSame('88.50', $row['score']);
        $this->assertSame('draft', $row['status']);
    }

    public function test_a_teacher_can_save_scores(): void
    {
        $this->asTeacher(1)->saveSheet([1 => 88.5, 2 => 92])->assertOk();

        $this->assertSame(2, Grade::count());
        $this->assertSame('88.50', Grade::where('enrollment_id', 1)->where('grading_period_id', $this->period())->value('score'));
    }

    public function test_blank_scores_are_skipped(): void
    {
        $this->asTeacher(1)->saveSheet([1 => null, 2 => 80])->assertOk();

        $this->assertSame(1, Grade::count());
    }

    public function test_saving_again_updates_instead_of_duplicating(): void
    {
        $this->asTeacher(1)->saveSheet([1 => 70])->assertOk();
        $this->saveSheet([1 => 75])->assertOk();

        $this->assertSame(1, Grade::count());
        $this->assertSame('75.00', Grade::value('score'));
    }

    /* ------------------------------- the rules -------------------------------- */

    public function test_a_score_above_the_scale_is_refused(): void
    {
        $this->asTeacher(1)->saveSheet([1 => 150])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Score must be between 0 and 100.');

        $this->assertSame(0, Grade::count());
    }

    public function test_a_negative_score_is_refused(): void
    {
        $this->asTeacher(1)->saveSheet([1 => -5])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Score must be between 0 and 100.');
    }

    public function test_one_bad_score_saves_nothing_from_the_sheet(): void
    {
        // The sheet is saved in one transaction: a bad row cancels the good ones too.
        $this->asTeacher(1)->saveSheet([1 => 90, 2 => 150])->assertStatus(422);

        $this->assertSame(0, Grade::count());
    }

    public function test_another_teacher_cannot_save_grades(): void
    {
        $this->asTeacher(2)->saveSheet([1 => 90])
            ->assertForbidden()
            ->assertJsonPath('message', 'You are not assigned to this class.');
    }

    public function test_a_registrar_cannot_save_grades(): void
    {
        $this->asRegistrar()->saveSheet([1 => 90])
            ->assertForbidden()
            ->assertJsonPath('message', 'Permission not granted!');
    }

    public function test_a_period_from_another_term_is_refused(): void
    {
        $secondTermPeriod = GradingPeriod::where('term_id', 2)->value('id');

        $this->asTeacher(1)->putJson('/api/section-subjects/1/grades', [
            'grading_period_id' => $secondTermPeriod,
            'scores' => [['enrollment_id' => 1, 'score' => 90]],
        ])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This grading period belongs to a different term than the class.');
    }

    /* ------------------------------ locking a period ------------------------------ */

    public function test_a_locked_period_refuses_grades_until_it_is_unlocked(): void
    {
        $period = $this->period();

        $this->asRegistrar()->postJson("/api/grading-periods/{$period}/lock")
            ->assertOk()
            ->assertJsonPath('data.is_locked', true);

        $this->asTeacher(1)->saveSheet([1 => 90])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This grading period is locked.');

        $this->asRegistrar()->postJson("/api/grading-periods/{$period}/unlock")->assertOk();

        $this->asTeacher(1)->saveSheet([1 => 90])->assertOk();
    }

    public function test_a_teacher_cannot_lock_a_period(): void
    {
        $this->asTeacher(1)
            ->postJson('/api/grading-periods/' . $this->period() . '/lock')
            ->assertForbidden();
    }

    /* ------------------------------- the lifecycle ------------------------------- */

    public function test_submitting_needs_a_grade_for_every_student(): void
    {
        $this->asTeacher(1)->saveSheet([1 => 88]);

        $this->postJson('/api/section-subjects/1/grades/submit', ['grading_period_id' => $this->period()])
            ->assertStatus(422)
            ->assertJsonPath('message', '4 student(s) still have no grade.');
    }

    public function test_grades_move_from_draft_to_submitted_to_final(): void
    {
        $period = $this->period();

        $this->asTeacher(1)->saveSheet($this->everyone(85))->assertOk();
        $this->assertSame(5, Grade::where('status', 'draft')->count());

        $this->postJson('/api/section-subjects/1/grades/submit', ['grading_period_id' => $period])
            ->assertOk()
            ->assertJsonPath('data.submitted', 5);
        $this->assertSame(5, Grade::where('status', 'submitted')->count());

        // Once submitted, the teacher can no longer change a grade.
        $this->saveSheet([1 => 95])
            ->assertStatus(422)
            ->assertJsonPath('message', 'This grade was already submitted and can no longer be edited.');

        $this->asRegistrar()->postJson('/api/section-subjects/1/grades/finalize', ['grading_period_id' => $period])
            ->assertOk()
            ->assertJsonPath('data.finalized', 5);
        $this->assertSame(5, Grade::where('status', 'final')->count());
    }

    public function test_a_teacher_cannot_finalize(): void
    {
        $this->asTeacher(1)
            ->postJson('/api/section-subjects/1/grades/finalize', ['grading_period_id' => $this->period()])
            ->assertForbidden()
            ->assertJsonPath('message', 'Permission not granted!');
    }

    /* ------------------------------- who sees what ------------------------------- */

    public function test_a_student_sees_only_final_grades(): void
    {
        $period = $this->period();

        $this->asTeacher(1)->saveSheet($this->everyone(85))->assertOk();
        $this->postJson('/api/section-subjects/1/grades/submit', ['grading_period_id' => $period])->assertOk();

        // Submitted but not yet approved: the student sees nothing.
        $this->asStudent(1)->getJson('/api/me/grades')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->asRegistrar()->postJson('/api/section-subjects/1/grades/finalize', ['grading_period_id' => $period])->assertOk();

        $response = $this->asStudent(1)->getJson('/api/me/grades')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.subject.code', 'ENG101');

        $this->assertEquals(85, $response->json('data.0.average'));
    }

    public function test_a_registrar_report_shows_each_period_and_the_average(): void
    {
        $this->asTeacher(1)->saveSheet([1 => 88.5], 'Prelim')->assertOk();
        $this->saveSheet([1 => 91.5], 'Midterm')->assertOk();

        $response = $this->asRegistrar()->getJson('/api/enrollments/1/grades')
            ->assertOk()
            ->assertJsonPath('data.student.student_no', 'STU-2026-0001')
            ->assertJsonCount(2, 'data.subjects.0.periods')
            ->assertJsonPath('data.subjects.0.periods.0.period', 'Prelim');

        $this->assertEquals(90, $response->json('data.subjects.0.average'));   // (88.5 + 91.5) / 2
    }

    /* ----------------------------- managing the periods ----------------------------- */

    public function test_a_valid_grading_period_is_created(): void
    {
        $this->asRegistrar()->postJson('/api/terms/1/grading-periods', [
            'name' => 'Extra',
            'start_date' => '2026-08-10',
            'end_date' => '2026-08-20',
        ])->assertCreated();
    }

    public function test_a_new_period_must_fit_inside_its_term(): void
    {
        $this->asRegistrar()->postJson('/api/terms/1/grading-periods', [
            'name' => 'Extra',
            'start_date' => '2026-01-01',
            'end_date' => '2026-08-20',
        ])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['start_date']]);
    }

    public function test_period_names_are_unique_within_a_term(): void
    {
        $this->asRegistrar()->postJson('/api/terms/1/grading-periods', [
            'name' => 'Prelim',
            'start_date' => '2026-08-10',
            'end_date' => '2026-08-20',
        ])
            ->assertStatus(400)
            ->assertJsonStructure(['errors' => ['name']]);
    }

    public function test_a_period_with_grades_cannot_be_deleted(): void
    {
        $this->asTeacher(1)->saveSheet([1 => 80])->assertOk();

        $this->asRegistrar()->deleteJson('/api/grading-periods/' . $this->period())
            ->assertStatus(422)
            ->assertJsonPath('message', 'Grades were already entered for this period.');
    }
}