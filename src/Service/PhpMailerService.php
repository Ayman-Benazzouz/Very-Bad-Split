<?php

namespace App\VeryBadSplit\Service;

use  App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use PHPMailer\PHPMailer\PHPMailer;

class PhpMailerService implements PhpMailerServiceInterface
{

    /**
     * Envoie un email de vérification pour la réinitialisation de mot de passe
     *
     * @param string $email Adresse email du destinataire
     * @param string $token Token unique de vérification
     * @return void
     */
    public function envoyerVerificationEmail(string $email, string $token): void
    {
        $lienVerification = "http://localhost/very-bad-split/web/utilisateurs/verificationRedirect?token=" . urlencode($token) . "&type=reinitialisation";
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

    /**
     * Vérifie la validité d'un token de réinitialisation de mot de passe
     *
     * @param string $token Token de vérification à valider
     * @return Utilisateur|null L'utilisateur associé au token s'il est valide
     * @throws ServiceException Si le token est invalide ou expiré
     */
    public function verifierEmail(string $token): ?Utilisateur
    {
        $utilisateur = $this->utilisateurRepository->recupererParTokenReinitialisation($token);

        if (!$utilisateur) {
            throw new ServiceException("Lien invalide/expiré ou utilisateur non trouvé.");
        }



        return $utilisateur;
    }

    /**
     * Envoie un email de confirmation de compte à un nouvel utilisateur
     *
     * @param string $email Adresse email du destinataire
     * @param string $token Token unique de vérification
     * @return void
     */
    public function envoyerEmailConfirmationCompte(string $email, string $token): void
    {
        $lienConfirmation = "http://localhost/very-bad-split/web/utilisateurs/verificationRedirect?token=" . urlencode($token) . "&type=confirmation";

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'icivotreecole@gmail.com';
            $mail->Password = 'klnn sqdv rzqn tlkf';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->CharSet = 'UTF-8';
            $mail->setFrom('icivotreecole@gmail.com', 'Application VeryBadSplit');
            $mail->addAddress($email);

            $mail->isHTML(true);
            $mail->Subject = 'Confirmation de votre adresse email';
            $mail->Body = "Bienvenue sur VeryBadSplit !<br><br>";
            $mail->Body .= "Pour finaliser votre inscription, veuillez confirmer votre adresse email en cliquant sur le lien suivant :<br>";
            $mail->Body .= "<a href='$lienConfirmation' style='color: blue; text-decoration: underline;'>Confirmer mon adresse email</a><br><br>";
            $mail->Body .= "Ce lien est valable pendant 24 heures.";

            $mail->send();
        } catch (\Exception $e) {
            MessageFlash::ajouter('danger', "Erreur lors de l'envoi de l'email de confirmation. Veuillez réessayer plus tard.");
        }
    }



}