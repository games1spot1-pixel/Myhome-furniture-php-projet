<?php // app/Views/auth/login.php -- connexion (POST : jamais en GET, les mots de passe ne voyagent pas en clair dans l'URL) ?>
<h1 class="section-title">Connexion</h1>

<form action="index.php" method="post" style="max-width:440px">
  <input type="hidden" name="controller" value="auth">
  <input type="hidden" name="action" value="login">

  <div class="mb-3">
    <label class="form-label" for="email">Email</label>
    <input class="form-control" id="email" name="email" type="email" required
           value="<?= $emailSouvenir ?>">
  </div>
  <div class="mb-3">
    <label class="form-label" for="mdp">Mot de passe</label>
    <input class="form-control" id="mdp" name="mdp" type="password" required>
  </div>
  <div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" id="remember" name="remember"
           <?= $emailSouvenir ? 'checked' : '' ?>>
    <label class="form-check-label" for="remember">Se souvenir de moi (cookie 30 jours)</label>
  </div>
  <button class="btn btn-dark" type="submit">Se connecter</button>
  <p class="mt-3">Pas encore de compte ?
    <a href="index.php?controller=auth&amp;action=registerForm">Inscription</a>
  </p>
</form>

<div class="alert alert-secondary mt-4" style="max-width:440px">
  <strong>Comptes de démonstration :</strong><br>
  Admin : admin@myhome.tn / admin123<br>
  Client : client@myhome.tn / client123
</div>
