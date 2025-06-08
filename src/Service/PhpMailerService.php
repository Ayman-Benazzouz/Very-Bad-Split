<?php

namespace App\VeryBadSplit\Service;

use  App\VeryBadSplit\Lib\MessageFlash;
use App\VeryBadSplit\Modele\DataObject\Utilisateur;
use App\VeryBadSplit\Modele\Repository\UtilisateurRepositoryInterface;
use App\VeryBadSplit\Service\Exception\ServiceException;
use PHPMailer\PHPMailer\PHPMailer;

class PhpMailerService implements PhpMailerServiceInterface
{

    public function __construct(private UtilisateurRepositoryInterface $utilisateurRepository) {}

    public function envoyerVerificationEmail(string $email, string $token, string $urlBase): void
    {
        $lienVerification = $urlBase . "utilisateurs/verificationRedirect?token=" . urlencode($token) . "&type=reinitialisation";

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
            $mail->Body = <<<HTML
                    Vous avez demandé une réinitialisation de mot de passe.<br><br>
                    Cliquez sur le lien suivant pour définir un nouveau mot de passe :<br>
                    <a href="$lienVerification" style="color: blue; text-decoration: underline;">Réinitialiser mon mot de passe</a><br><br>
                    Si cela ne fonctionne pas, copiez-collez ce lien dans votre navigateur :<br>
                    <code>$lienVerification</code><br><br>
                    Ce lien expirera dans 15 minutes.
                    HTML;




            $mail->send();
        } catch (\Exception $e) {
            MessageFlash::ajouter('danger', "Erreur lors de l'envoi de l'email. Veuillez réessayer plus tard.");

        }
    }


   public function verifierEmail(string $token): ?Utilisateur
   {

        $utilisateur = $this->utilisateurRepository->recupererParTokenReinitialisation($token);

        if (!$utilisateur) {
            throw new ServiceException("Lien invalide/expiré ou utilisateur non trouvé.");
        }

        return $utilisateur;
    }


    public function envoyerEmailConfirmationCompte(string $email, string $token, string $urlBase): void
    {
      //  $lienConfirmation = $urlBase . "utilisateurs/verificationRedirect?token=" . urlencode($token) . "&type=confirmation";
       // $lienConfirmation = $urlBase . "utilisateurs/verificationRedirect?token=" . urlencode($token) . "&amp;type=confirmation";

        $separator = rawurlencode('&');
        $lienConfirmation = $urlBase . "utilisateurs/verificationRedirect?token=" . urlencode($token) . $separator . "type=confirmation";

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
            $mail->Body = <<<HTML
                Bienvenue sur VeryBadSplit !<br><br>
                Pour finaliser votre inscription, cliquez ici :<br>
                <a href="$lienConfirmation" style="color: blue;">Confirmer mon adresse email</a><br><br>
                Si cela ne fonctionne pas, copiez-collez ce lien dans votre navigateur :<br>
                $lienConfirmation
                <br><br>
                Ce lien expire dans 24 heures.
                HTML;

            $mail->send();
        } catch (\Exception $e) {
            MessageFlash::ajouter('danger', "Erreur lors de l'envoi de l'email de confirmation. Veuillez réessayer plus tard.");
        }
    }



}