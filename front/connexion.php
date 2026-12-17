
<!doctype html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="reunisport.css">
</head>
<body>
    <form id="FormConnexion">
        <label for="nomUtilisateur">Nom d'utilisateur :</label>
        <input type="text" id="nomUtilisateur" name="nomUtilisateur" required>
        <label for="mdp">Mot de passe :</label>
        <input type="password" id="mdp" name="mdp" required>
        <button type="submit">Se connecter</button>
        <p id="erreur"></p>
    </form>
    <script>
        document.getElementById('FormConnexion').addEventListener('submit', async (evenement) => {
            evenement.preventDefault();                          // ne pas recharger la page
            const reponse = await fetch('/api/auth/login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ nomUtilisateur: document.getElementById('nomUtilisateur').value, mdp: document.getElementById('mdp').value })
            });
            const donnees = await reponse.json();
            if (reponse.ok) {
                sessionStorage.setItem('token', donnees.token);    // stocker le jeton dans le sessionStorage
                sessionStorage.setItem('clubNom', donnees.clubNom); // stocker le nom du club dans le sessionStorage
                window.location.href = '/';                      // rediriger vers la page d'accueil
                
            } else {
                document.getElementById('erreur').textContent = donnees.erreur;
            }
        });
    </script>
</body>
</html>