document.getElementById('contactForm').addEventListener('submit', function(e) {
    e.preventDefault();
  
    // Récupération des valeurs du formulaire
    var name = document.getElementById('name').value;
    var email = document.getElementById('email').value;
    var subject = document.getElementById('subject').value;
    var message = document.getElementById('message').value;
  
    // Message à afficher après l'envoi
    var formMessage = document.getElementById('formMessage');
  
    if (name && email && subject && message) {
      formMessage.textContent = "Merci " + name + ", votre message a bien été envoyé ! Nous vous répondrons sous peu.";
      formMessage.style.color = "green";
      document.getElementById('contactForm').reset(); // Réinitialiser le formulaire
    } else {
      formMessage.textContent = "Veuillez remplir tous les champs.";
      formMessage.style.color = "red";
    }
  });
  