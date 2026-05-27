<?php

namespace Database\Seeders;

use App\Models\Answer;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Payment;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\TrainingModule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Administrateur Fasi-pro',
            'email' => 'admin@exemple.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $manager = User::create([
            'name' => 'Gestionnaire Fasi-pro',
            'email' => 'gestionnaire@exemple.com',
            'password' => Hash::make('password'),
            'role' => 'manager',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $client = User::create([
            'name' => 'Client Professionnel',
            'email' => 'client@exemple.com',
            'password' => Hash::make('password'),
            'role' => 'client',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $modulesData = [
            [
                'title' => 'Leadership et Management d\'équipe',
                'category' => 'Management',
                'price' => 49.99,
                'duration_hours' => 8,
                'description' => 'Développez vos compétences en leadership pour diriger des équipes performantes dans un contexte professionnel moderne.',
            ],
            [
                'title' => 'Cybersécurité pour professionnels',
                'category' => 'Informatique',
                'price' => 79.99,
                'duration_hours' => 12,
                'description' => 'Protégez les données de votre organisation : bonnes pratiques, menaces courantes et réponse aux incidents.',
            ],
            [
                'title' => 'Comptabilité analytique avancée',
                'category' => 'Finance',
                'price' => 59.99,
                'duration_hours' => 10,
                'description' => 'Maîtrisez les outils de comptabilité analytique pour optimiser la performance financière de votre entreprise.',
            ],
        ];

        foreach ($modulesData as $data) {
            $module = TrainingModule::create([
                ...$data,
                'slug' => Str::slug($data['title']).'-'.Str::random(4),
                'status' => 'published',
                'manager_id' => $manager->id,
            ]);

            Lesson::create([
                'training_module_id' => $module->id,
                'title' => 'Introduction au module',
                'content' => 'Contenu introductif du module « '.$module->title.' ».',
                'order' => 1,
            ]);

            Lesson::create([
                'training_module_id' => $module->id,
                'title' => 'Concepts avancés',
                'content' => 'Approfondissement des concepts clés avec études de cas pratiques.',
                'order' => 2,
            ]);

            $quiz = Quiz::create([
                'training_module_id' => $module->id,
                'title' => 'Quiz final — '.$module->title,
                'passing_score' => 70,
                'time_limit_minutes' => 30,
            ]);

            $q1 = Question::create([
                'quiz_id' => $quiz->id,
                'question_text' => 'Quel est l\'objectif principal de ce module ?',
                'order' => 1,
            ]);
            Answer::create(['question_id' => $q1->id, 'answer_text' => 'Développer des compétences professionnelles', 'is_correct' => true]);
            Answer::create(['question_id' => $q1->id, 'answer_text' => 'Divertissement uniquement', 'is_correct' => false]);
            Answer::create(['question_id' => $q1->id, 'answer_text' => 'Aucun objectif défini', 'is_correct' => false]);

            $q2 = Question::create([
                'quiz_id' => $quiz->id,
                'question_text' => 'La formation continue est importante car :',
                'order' => 2,
            ]);
            Answer::create(['question_id' => $q2->id, 'answer_text' => 'Elle permet de rester compétitif', 'is_correct' => true]);
            Answer::create(['question_id' => $q2->id, 'answer_text' => 'Elle est obligatoire chaque semaine', 'is_correct' => false]);
            Answer::create(['question_id' => $q2->id, 'answer_text' => 'Elle remplace l\'expérience', 'is_correct' => false]);
        }

        $firstModule = TrainingModule::first();

        $payment = Payment::create([
            'user_id' => $client->id,
            'training_module_id' => $firstModule->id,
            'amount' => $firstModule->price,
            'status' => 'success',
            'transaction_ref' => 'TXN-SEED-'.Str::upper(Str::random(8)),
            'payment_method' => 'mpesa',
            'phone_number' => '+243900000000',
            'paid_at' => now()->subDays(2),
        ]);

        Enrollment::create([
            'user_id' => $client->id,
            'training_module_id' => $firstModule->id,
            'status' => 'active',
            'progress_percent' => 50,
            'purchased_at' => $payment->paid_at,
        ]);

        Payment::create([
            'user_id' => $client->id,
            'training_module_id' => TrainingModule::skip(1)->first()->id,
            'amount' => 79.99,
            'status' => 'pending',
            'transaction_ref' => 'TXN-SEED-'.Str::upper(Str::random(8)),
            'payment_method' => 'airtel',
            'phone_number' => '+243900000001',
        ]);
    }
}
