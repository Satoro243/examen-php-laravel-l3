<h1>Confirmation de paiement</h1>
<p>Bonjour {{ $payment->user->name }},</p>
<p>Votre paiement de <strong>{{ number_format($payment->amount, 2) }} USD</strong> pour le module « {{ $payment->trainingModule->title }} » a été confirmé.</p>
<p>Référence transaction : {{ $payment->transaction_ref }}</p>
<p>Vous pouvez maintenant accéder à votre formation.</p>
