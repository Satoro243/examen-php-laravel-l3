<?php

namespace App\Http\Controllers\Client;

use App\Events\PaymentCompleted;
use App\Http\Controllers\Controller;
use App\Http\Requests\InitiatePaymentRequest;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\TrainingModule;
use App\Notifications\ModulePurchasedNotification;
use App\Services\LabPayService;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function index()
    {
        $payments = Payment::with('trainingModule')
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(15);

        return view('client.payments.index', compact('payments'));
    }

    public function create(TrainingModule $module)
    {
        abort_unless($module->status === 'published', 404);

        $alreadyEnrolled = Enrollment::where('user_id', auth()->id())
            ->where('training_module_id', $module->id)
            ->exists();

        if ($alreadyEnrolled) {
            return redirect()->route('client.modules.show', $module)
                ->with('info', 'Vous êtes déjà inscrit à ce module.');
        }

        return view('client.payments.create', compact('module'));
    }

    public function initiate(InitiatePaymentRequest $request, TrainingModule $module, LabPayService $labPay)
    {
        $payment = Payment::create([
            'user_id' => auth()->id(),
            'training_module_id' => $module->id,
            'amount' => $module->price,
            'status' => 'pending',
            'transaction_ref' => 'TXN-'.strtoupper(Str::random(12)),
            'payment_method' => $request->payment_method,
            'phone_number' => $request->phone_number,
        ]);

        $result = $labPay->initiate($payment, $request->phone_number);

        if (! $result['success']) {
            $payment->update(['status' => 'failed']);

            return back()->with('error', $result['message']);
        }

        $payment->update(['labpay_reference' => $result['reference']]);

        session(['pending_payment_id' => $payment->id]);

        return redirect()->route('client.payments.confirm', $payment);
    }

    public function confirmForm(Payment $payment)
    {
        abort_unless($payment->user_id === auth()->id(), 403);
        abort_unless($payment->status === 'pending', 404);

        $payment->load('trainingModule');

        return view('client.payments.confirm', compact('payment'));
    }

    public function confirm(Payment $payment, LabPayService $labPay)
    {
        abort_unless($payment->user_id === auth()->id(), 403);

        $result = $labPay->confirm($payment);

        if (! $result['success']) {
            $payment->update(['status' => 'failed']);

            return redirect()->route('client.payments.index')
                ->with('error', 'Le paiement a échoué.');
        }

        $payment->update(['status' => 'success', 'paid_at' => now()]);

        Enrollment::create([
            'user_id' => auth()->id(),
            'training_module_id' => $payment->training_module_id,
            'status' => 'active',
            'progress_percent' => 0,
            'purchased_at' => now(),
        ]);

        event(new PaymentCompleted($payment));
        auth()->user()->notify(new ModulePurchasedNotification($payment->load('trainingModule')));

        return redirect()->route('client.modules.show', $payment->training_module_id)
            ->with('success', 'Paiement confirmé ! Vous avez accès au module.');
    }
}
