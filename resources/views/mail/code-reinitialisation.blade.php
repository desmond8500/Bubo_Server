<!DOCTYPE html>
<html lang="fr">
<body style="margin:0;padding:24px;background:#f4f4f8;font-family:-apple-system,Segoe UI,Roboto,Arial,sans-serif;color:#1d1b3a">
  <div style="max-width:440px;margin:0 auto;background:#fff;border-radius:16px;padding:28px">
    <h1 style="margin:0 0 12px;font-size:20px">Mot de passe oublié</h1>
    <p style="margin:0 0 16px;line-height:1.5">Bonjour {{ $user->name }},<br>voici le code pour choisir un nouveau mot de passe dans Bubo Spents :</p>
    <p style="margin:0 0 16px;font-size:32px;font-weight:800;letter-spacing:8px;text-align:center">{{ $code }}</p>
    <p style="margin:0;color:#6b6a80;font-size:14px;line-height:1.5">Il est valable {{ $validite }} minutes.
      Si vous n’avez rien demandé, ignorez cet e-mail : votre mot de passe ne change pas.</p>
  </div>
</body>
</html>
