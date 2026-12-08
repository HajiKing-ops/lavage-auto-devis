<?php

declare(strict_types=1);

final class DevisService
{
    // Le formulaire et le serveur appliquent les mêmes limites que les colonnes SQL.
    public const LONGUEURS_CLIENT = ['nom' => 50, 'prenom' => 50, 'adresse' => 100, 'telephone' => 35, 'mail' => 150];

    public function __construct(private PDO $db, private int $tauxBp)
    {
    }

    private function validerClient(array $saisie): array
    {
        $client = [];
        foreach (self::LONGUEURS_CLIENT as $champ => $max) {
            $brut = $saisie[$champ] ?? null;
            $texte = is_string($brut) ? preg_replace('/^\s+|\s+$/u', '', $brut) : null;
            if ($texte === null || $texte === '' || mb_strlen($texte, 'UTF-8') > $max || preg_match('/\p{Cc}/u', $texte)) {
                throw new DomainException("Vérifiez le champ « $champ » (1 à $max caractères).", 422);
            }
            $client[$champ] = $texte;
        }
        if (!filter_var($client['mail'], FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Saisissez une adresse mail valide.', 422);
        }
        $chiffres = preg_replace('/\D/', '', $client['telephone']);
        if (!preg_match('/^\+?[0-9().\s-]+$/uD', $client['telephone']) || strlen($chiffres) < 4 || strlen($chiffres) > 15) {
            throw new DomainException('Vérifiez le téléphone et son indicatif international.', 422);
        }
        return $client;
    }

    private function entierPositif(mixed $value, string $message): int
    {
        if (!is_string($value) || !preg_match('/^[1-9][0-9]{0,9}$/D', $value) || (int) $value > Montants::MAX_QUANTITE) {
            throw new DomainException($message, 422);
        }
        return (int) $value;
    }

    public function creer(array $saisie): int
    {
        $client = $this->validerClient($saisie);
        $categorie = $saisie['categorie'] ?? null;
        if (!in_array($categorie, ['produit', 'prestation'], true)) {
            throw new DomainException('Choisissez un produit ou une prestation.', 422);
        }
        $attendus = ['ticket', 'categorie', 'article', 'prixCentimes', ...array_keys($client)];
        $quantite = 1;
        if ($categorie === 'produit') {
            $attendus[] = 'quantite';
            $quantite = $this->entierPositif($saisie['quantite'] ?? null, 'Saisissez une quantité entière strictement positive.');
        }
        if (array_diff(array_keys($saisie), $attendus)) {
            throw new DomainException('La sélection contient des champs inattendus. Reprenez votre choix.', 422);
        }
        $id = $this->entierPositif($saisie['article'] ?? null, 'Choisissez un article valide.');
        // Le prix lu sous verrou reste valable jusqu'à l'enregistrement de la ligne.
        $this->db->beginTransaction();
        try {
            $article = (new CatalogueModel($this->db))->verrouiller($categorie, $id);
            if (!$article) {
                throw new DomainException('Cet article est introuvable. Choisissez un autre article.', 422);
            }
            $prix = Montants::centimes($article['prix']);
            // Le prix du navigateur permet de détecter un écart. Seul le prix SQL sert au calcul.
            if (($saisie['prixCentimes'] ?? null) !== (string) $prix) {
                throw new DomainException('Le tarif affiché ne correspond plus au catalogue. Vérifiez le prix puis confirmez à nouveau.', 409);
            }
            $montants = Montants::calculer($prix, $quantite, $this->tauxBp);
            $devis = (new DevisModel($this->db))->enregistrer($client, $categorie, $article, $quantite, $this->tauxBp, $montants);
            $this->db->commit();
            return $devis;
        } catch (Throwable $error) {
            // Un échec sur la ligne annule aussi l’insertion de l’en-tête du devis.
            $this->db->rollBack();
            throw $error;
        }
    }
}
