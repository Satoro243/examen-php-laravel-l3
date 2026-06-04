<h1>Code de vérification</h1>
<p>Bonjour {{ $user->name }},</p>
<p>Votre code OTP pour la double authentification est :</p>
<h2 style="letter-spacing: 8px; font-size: 32px;">{{ $code }}</h2>
<p>Ce code expire dans 10 minutes.</p>
