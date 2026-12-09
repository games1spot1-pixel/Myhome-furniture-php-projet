<?php // app/Views/auth/register.php -- inscription d'un nouveau client ?>
<h1 class="section-title">Inscription</h1>

<form action="index.php" method="post" style="max-width:440px">
  <input type="hidden" name="controller" value="auth">
  <input type="hidden" name="action" value="register">

  <div class="mb-3">
    <label class="form-label" for="nom">Nom complet</label>
    <input class="form-control" id="nom" name="nom" required>
  </div>
  <div class="mb-3">
    <label class="form-label" for="email">Email</label>
    <input class="form-control" id="email" name="email" type="email" required>
  </div>
  <div class="mb-3">
    <label class="form-label" for="mdp">Mot de passe (4 caracteres min.)</label>
    <input class="form-control" id="mdp" name="mdp" type="password" required minlength="4">
  </div>
  <button class="btn btn-dark" type="submit">Creer mon compte</button>
  <p class="mt-3">Deja client ?
    <a href="index.php?controller=auth&amp;action=loginForm">Connexion</a>
  </p>
</form>
