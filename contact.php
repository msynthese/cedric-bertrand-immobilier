<?php
/**
 * Traitement du formulaire de contact.
 * Envoie un email à l'agence et affiche une page de confirmation.
 * Aucun service externe requis : utilise la fonction mail() de PHP (hébergement IONOS).
 */

declare(strict_types=1);

$to = 'cs.bertrand@provimo.fr';

function clean_field(string $v): string
{
    $v = trim($v);
    // Empêche l'injection d'en-têtes email (header injection)
    return str_replace(["\r", "\n"], '', $v);
}

function render_page(string $title, string $heading, string $message, bool $isError = false): void
{
    $color = $isError ? '#c0392b' : '#27ae60';
    header('Content-Type: text/html; charset=utf-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex">
<title>{$title}</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<main class="intro container" style="flex-direction:column;align-items:center;text-align:center;padding-top:80px;padding-bottom:80px;min-height:60vh;justify-content:center;">
    <h2 style="color:{$color};">{$heading}</h2>
    <p style="max-width:500px;margin:20px 0 30px;">{$message}</p>
    <a href="contact.html" class="btn-primary">Retour au contact</a>
</main>
</body>
</html>
HTML;
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: contact.html');
    exit;
}

$name     = clean_field($_POST['name'] ?? '');
$email    = clean_field($_POST['email'] ?? '');
$phone    = clean_field($_POST['phone'] ?? '');
$message  = trim($_POST['message'] ?? '');
$honeypot = clean_field($_POST['website'] ?? ''); // champ piège anti-bot, doit rester vide

// Un bot a rempli le champ caché : on fait semblant que tout va bien, sans envoyer.
if ($honeypot !== '') {
    render_page('Message envoyé', 'Merci !', 'Votre message a bien été transmis.');
}

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    render_page(
        'Erreur',
        'Oups, un champ est invalide',
        'Merci de vérifier votre nom, votre email et votre message, puis de réessayer.',
        true
    );
}

$subject = "Nouveau message du site - {$name}";

$body  = "Nom : {$name}\n";
$body .= "Email : {$email}\n";
if ($phone !== '') {
    $body .= "Téléphone : {$phone}\n";
}
$body .= "\nMessage :\n{$message}\n";

$headers  = "From: Site immobilier-valserhone.fr <noreply@immobilier-valserhone.fr>\r\n";
$headers .= "Reply-To: {$name} <{$email}>\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$sent = mail($to, $subject, $body, $headers);

if ($sent) {
    render_page(
        'Message envoyé',
        'Merci, votre message a bien été envoyé !',
        'Cédric Bertrand a bien reçu votre demande et vous recontactera rapidement.'
    );
} else {
    render_page(
        'Erreur d\'envoi',
        'Le message n\'a pas pu être envoyé',
        'Une erreur technique est survenue. Merci de nous contacter directement par téléphone au 06 10 07 03 47.',
        true
    );
}
