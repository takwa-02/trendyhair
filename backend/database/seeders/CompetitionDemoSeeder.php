<?php

namespace Database\Seeders;

use App\Models\CompetitionAnswer;
use App\Models\CompetitionQuestion;
use App\Models\CompetitionStage;
use Illuminate\Database\Seeder;

class CompetitionDemoSeeder extends Seeder
{
    public function run(): void
    {
        $stages = CompetitionStage::query()->get();

        foreach ($stages as $stage) {
            if ($stage->activeQuestions()->exists()) {
                continue;
            }

            $q1 = CompetitionQuestion::create([
                'competition_stage_id' => $stage->id,
                'name' => 'ما أفضل منتج للعناية بالشعر؟',
                'status' => CompetitionQuestion::STATUS_ACTIVE,
                'sort_by' => 1,
            ]);

            CompetitionAnswer::insert([
                [
                    'competition_question_id' => $q1->id,
                    'name' => 'شامبو الترطيب',
                    'status' => CompetitionAnswer::STATUS_ACTIVE,
                    'sort_by' => 1,
                    'is_correct' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'competition_question_id' => $q1->id,
                    'name' => 'كريم اليدين',
                    'status' => CompetitionAnswer::STATUS_ACTIVE,
                    'sort_by' => 2,
                    'is_correct' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'competition_question_id' => $q1->id,
                    'name' => 'معجون الأسنان',
                    'status' => CompetitionAnswer::STATUS_ACTIVE,
                    'sort_by' => 3,
                    'is_correct' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            $q2 = CompetitionQuestion::create([
                'competition_stage_id' => $stage->id,
                'name' => 'كم مرة يُنصح بغسل الشعر أسبوعياً؟',
                'status' => CompetitionQuestion::STATUS_ACTIVE,
                'sort_by' => 2,
            ]);

            CompetitionAnswer::insert([
                [
                    'competition_question_id' => $q2->id,
                    'name' => 'مرتين إلى ثلاث',
                    'status' => CompetitionAnswer::STATUS_ACTIVE,
                    'sort_by' => 1,
                    'is_correct' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'competition_question_id' => $q2->id,
                    'name' => 'كل يوم',
                    'status' => CompetitionAnswer::STATUS_ACTIVE,
                    'sort_by' => 2,
                    'is_correct' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);

            $this->command?->info("Seeded questions for stage #{$stage->id} ({$stage->name})");
        }

        foreach (CompetitionStage::query()->get() as $stage) {
            $n = $stage->activeQuestions()->count();
            if ($n >= 2 && $stage->stage_number_of_questions === null) {
                $stage->update(['stage_number_of_questions' => 2]);
            }
        }
    }
}
