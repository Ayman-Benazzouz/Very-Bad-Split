<?php

namespace App\VeryBadSplit\Service;

use  App\VeryBadSplit\Lib\MessageFlash;
use PHPMailer\PHPMailer\PHPMailer;

class PhpMailerService
{

    public static function envoyerVerificationEmail(string $email, string $token): void
    {
        $lienVerification = "http://localhost:8000/index.php?controleur=utilisateur&action=verifierToken&token=" . urlencode($token);

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'icivotreecole@gmail.com';
            $mail->Password = 'klnn sqdv rzqn tlkf'; // Attention : à protéger dans un fichier de config
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->CharSet = 'UTF-8';
            $mail->setFrom('icivotreecole@gmail.com', 'Application VeryBadSplit');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Réinitialisation de votre mot de passe';
            $mail->Body = "Vous avez demandé une réinitialisation de mot de passe.<br>";
            $mail->Body .= "Cliquez sur le lien suivant pour définir un nouveau mot de passe :<br>";
            $mail->Body .= "<a href='$lienVerification' style='color: blue; text-decoration: underline;'>Réinitialiser mon mot de passe</a><br><br>";
            $mail->Body .= "Ce lien expirera dans 15 minutes.";



            $mail->send();
        } catch (\Exception $e) {
            MessageFlash::ajouter('danger', "Erreur lors de l'envoi de l'email. Veuillez réessayer plus tard.");

        }
    }


}