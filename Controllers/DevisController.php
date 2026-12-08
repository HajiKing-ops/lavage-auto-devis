<?php

declare(strict_types=1);

final class DevisController
{
    public function __construct(private PDO $db, private int $tauxBp)
    {
    }

    public function creer(array $saisie): void
    {
        $ticket = $saisie['ticket'] ?? null;
        if (!is_string($ticket) || !preg_match('/^[a-f0-9]{64}$/D', $ticket)) {
            $ticket = '';
        }
        // Un double clic ou un renvoi du formulaire doit ouvrir le devis déjà enregistré.
        if (isset($_SESSION['confirmations'][$ticket])) {
            $this->rediriger($_SESSION['confirmations'][$ticket]);
            return;
        }
        if (!isset($_SESSION['formulaires'][$ticket])) {
            http_response_code(403);
            render('erreur', 'Formulaire expiré', ['message' => 'Ouvrez un nouveau formulaire de devis pour continuer.']);
            return;
        }
        try {
            $id = (new DevisService($this->db, $this->tauxBp))->creer($saisie);
        } catch (DomainException $error) {
            http_response_code($error->getCode());
            unset($_SESSION['formulaires'][$ticket]);
            $this->formulaire($saisie, $error->getMessage());
            return;
        }
        unset($_SESSION['formulaires'][$ticket]);
        $_SESSION['confirmations'][$ticket] = $id;
        $this->rediriger($id);
    }

    public function consulter(mixed $valeur, bool $pdf): void
    {
        $id = filter_var($valeur, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $devis = false;
        // La même autorisation protège le HTML et le PDF avant de lire les coordonnées.
        if ($id !== false && in_array($id, $_SESSION['confirmations'] ?? [], true)) {
            $devis = (new DevisModel($this->db))->retrouver($id);
        }
        if (!$devis) {
            http_response_code(404);
            render('erreur', 'Devis introuvable', ['message' => 'Ce devis est indisponible dans votre session.']);
            return;
        }
        $reference = sprintf('LA-%06d', $id);
        $instant = new DateTimeImmutable($devis['creeLe'], new DateTimeZone('UTC'));
        $date = $instant->setTimezone(new DateTimeZone('Europe/Paris'))->format('d/m/Y à H:i');
        // Capturer une seule vue garantit les mêmes informations à l’écran et dans le PDF.
        ob_start();
        require dirname(__DIR__) . '/View/document.php';
        $document = ob_get_clean();
        if ($pdf) {
            (new PdfService())->telecharger($document, $reference);
        } else {
            render('proforma', "Devis $reference", ['id' => $id, 'document' => $document]);
        }
    }

    private function rediriger(int $id): void
    {
        header('Location: ?page=proforma&id=' . $id, true, 303);
    }

    public function formulaire(array $saisie = [], string $erreur = ''): void
    {
        $catalogue = new CatalogueModel($this->db);
        // Le jeton CSRF relie cette confirmation à un formulaire ouvert dans la même session.
        $ticket = bin2hex(random_bytes(32));
        $_SESSION['formulaires'][$ticket] = true;
        // Limiter les formulaires ouverts et jamais envoyés.
        if (count($_SESSION['formulaires']) > 40) {
            array_shift($_SESSION['formulaires']);
        }
        render('devis', 'Faire un devis', [
            'catalogues' => ['produit' => $catalogue->tous('produit'), 'prestation' => $catalogue->tous('prestation')],
            'tauxBp' => $this->tauxBp,
            'ticket' => $ticket,
            'saisie' => $saisie,
            'erreur' => $erreur,
        ]);
    }
}
