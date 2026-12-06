# Style

## Thème commun

Les pages utilisent une mise en page responsive et le thème clair `atelier`, configuré dans `assets/styles/app.css` avec Tailwind CSS et DaisyUI. Le fond principal est beige très clair (`#faf6ed`) et les surfaces secondaires utilisent `#f1e8d8`. Le texte est `#39332f`, la couleur primaire `#713743` et l’accent `#a66f59`. Les titres utilisent Fraunces, le texte DM Sans et les éléments à chasse fixe DM Mono, avec des polices de repli. [Thème](../../assets/styles/app.css) · [Gabarit commun](../../templates/base.html.twig)

## Console Test IA

La page `/test_ai` reprend les boutons, la zone de saisie, la liste de modèles et le curseur du thème commun. Les boutons de réglage utilisent la couleur primaire lorsque leur état `aria-pressed` est actif. Les demandes apparaissent sur une surface beige secondaire et les réponses Markdown s’affichent dans le transcript défilant. [Gabarit](../../templates/test_ai/index.html.twig) · [Rendu du transcript](../../assets/controllers/test-ai_controller.js)

À partir de 64 rem, la conversation et la saisie occupent la grande colonne de gauche et les réglages et la télémétrie occupent la colonne de droite de 18 rem. Sur un écran plus étroit, la conversation précède les réglages dans une seule colonne. À 375 px, la saisie et les commandes restent accessibles sans défilement horizontal de la page. [Gabarit](../../templates/test_ai/index.html.twig) · [Recette navigateur](../../tests/browser/smoke.js)

## Démo HAL

La page `/ai_hal` utilise le décor de pupitre HAL 9000 de `assets/styles/ai_hal.css`. Sous 900 px, le pupitre, les commandes et le terminal s’empilent dans cet ordre. De 900 à 1119 px, le pupitre occupe la colonne gauche et les commandes se placent au-dessus du terminal à droite. À partir de 1120 px, le pupitre, le terminal et les commandes occupent chacun une colonne. Les animations CSS tiennent compte de la préférence de mouvement réduit. [Gabarit](../../templates/ai_hal/index.html.twig) · [Styles HAL](../../assets/styles/ai_hal.css)
