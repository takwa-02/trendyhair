<?php

namespace Database\Seeders;

use App\Models\Question;
use App\Models\QuestionTranslation;
use App\Models\Answer;
use App\Models\AnswerTranslation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuestionSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            $questions = [
                [
                    'translations' => [
                        [
                            'language' => 'en',
                            'question' => 'What is 2 + 2?',
                        ],
                        [
                            'language' => 'ar',
                            'question' => 'ما هو 2 + 2؟',
                        ]
                    ],
                    'answers' => [
                        [
                            'is_correct' => false,
                            'translations' => [
                                ['language' => 'en', 'answer' => '3'],
                                ['language' => 'ar', 'answer' => '3'],
                            ]
                        ],
                        [
                            'is_correct' => true,
                            'translations' => [
                                ['language' => 'en', 'answer' => '4'],
                                ['language' => 'ar', 'answer' => '4'],
                            ]
                        ],
                        [
                            'is_correct' => false,
                            'translations' => [
                                ['language' => 'en', 'answer' => '5'],
                                ['language' => 'ar', 'answer' => '5'],
                            ]
                        ],
                        [
                            'is_correct' => false,
                            'translations' => [
                                ['language' => 'en', 'answer' => '6'],
                                ['language' => 'ar', 'answer' => '6'],
                            ]
                        ],
                    ]
                ],
                [
                    'translations' => [
                        [
                            'language' => 'en',
                            'question' => 'What is the chemical symbol for water?',
                        ],
                        [
                            'language' => 'ar',
                            'question' => 'ما هو الرمز الكيميائي للماء؟',
                        ]
                    ],
                    'answers' => [
                        [
                            'is_correct' => false,
                            'translations' => [
                                ['language' => 'en', 'answer' => 'O2'],
                                ['language' => 'ar', 'answer' => 'O2'],
                            ]
                        ],
                        [
                            'is_correct' => true,
                            'translations' => [
                                ['language' => 'en', 'answer' => 'H2O'],
                                ['language' => 'ar', 'answer' => 'H2O'],
                            ]
                        ],
                        [
                            'is_correct' => false,
                            'translations' => [
                                ['language' => 'en', 'answer' => 'CO2'],
                                ['language' => 'ar', 'answer' => 'CO2'],
                            ]
                        ],
                        [
                            'is_correct' => false,
                            'translations' => [
                                ['language' => 'en', 'answer' => 'NaCl'],
                                ['language' => 'ar', 'answer' => 'NaCl'],
                            ]
                        ],
                    ]
                ],
            ];

            foreach ($questions as $questionData) {
                // Extract translations and answers
                $translations = $questionData['translations'];
                $answers = $questionData['answers'];
                unset($questionData['translations'], $questionData['answers']);

                // Create question
                $question = Question::create($questionData);

                // Create question translations
                foreach ($translations as $translation) {
                    QuestionTranslation::create([
                        'question_id' => $question->id,
                        'language' => $translation['language'],
                        'question' => $translation['question'],
                    ]);
                }

                // Create answers
                $order = 1;
                foreach ($answers as $answerData) {
                    $answerTranslations = $answerData['translations'];
                    $isCorrect = $answerData['is_correct'];
                    unset($answerData['translations']);

                    $answer = Answer::create([
                        'question_id' => $question->id,
                        'is_correct' => $isCorrect,
                        'order' => $order++,
                    ]);

                    // Create answer translations
                    foreach ($answerTranslations as $translation) {
                        AnswerTranslation::create([
                            'answer_id' => $answer->id,
                            'language' => $translation['language'],
                            'answer' => $translation['answer'],
                        ]);
                    }
                }
            }
        });
    }
}
