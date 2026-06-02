<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Notifications\CertificateEarnedNotification;
use App\Services\CertificateService;
use Illuminate\Http\Request;

class QuizController extends Controller
{
    public function show(Quiz $quiz)
    {
        $enrollment = Enrollment::where('user_id', auth()->id())
            ->where('training_module_id', $quiz->training_module_id)
            ->firstOrFail();

        $quiz->load('questions.answers');

        return view('client.quiz.show', compact('quiz', 'enrollment'));
    }

    public function submit(Request $request, Quiz $quiz, CertificateService $certificateService)
    {
        Enrollment::where('user_id', auth()->id())
            ->where('training_module_id', $quiz->training_module_id)
            ->firstOrFail();

        $quiz->load('questions.answers');
        $answers = $request->input('answers', []);
        $correct = 0;
        $total = $quiz->questions->count();

        foreach ($quiz->questions as $question) {
            $selectedId = (int) ($answers[$question->id] ?? 0);
            $correctAnswer = $question->answers->firstWhere('is_correct', true);

            if ($correctAnswer && $selectedId === $correctAnswer->id) {
                $correct++;
            }
        }

        $score = $total > 0 ? (int) round(($correct / $total) * 100) : 0;
        $passed = $score >= $quiz->passing_score;

        QuizAttempt::create([
            'user_id' => auth()->id(),
            'quiz_id' => $quiz->id,
            'score' => $score,
            'passed' => $passed,
            'completed_at' => now(),
        ]);

        if ($passed) {
            $module = $quiz->trainingModule;
            Enrollment::where('user_id', auth()->id())
                ->where('training_module_id', $module->id)
                ->update(['status' => 'completed', 'progress_percent' => 100]);

            $certificate = $certificateService->issue(auth()->user(), $module);
            auth()->user()->notify(new CertificateEarnedNotification($certificate->load('trainingModule')));

            return redirect()->route('client.certificates.index')
                ->with('success', "Félicitations ! Score : {$score}%. Téléchargez votre certificat.");
        }

        return back()->with('error', "Score insuffisant : {$score}%. Minimum requis : {$quiz->passing_score}%.");
    }
}
