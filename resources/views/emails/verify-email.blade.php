<h1>Confirmez votre email</h1>
<p>Bonjour {{ $user->name }},</p>
<p>Cliquez sur le lien ci-dessous pour confirmer votre adresse email :</p>
<p><a href="{{ $verificationUrl }}">Confirmer mon email</a></p>
<p>Ce lien expire dans 24 heures.</p>
