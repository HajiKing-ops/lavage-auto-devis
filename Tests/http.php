<?php

declare(strict_types=1);

require __DIR__ . '/support.php';
$db = testDatabase();
const URL_RECETTE = 'http://127.0.0.1:8086/';

function navigateur(): CurlHandle
{
    $curl = curl_init();
    curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_COOKIEFILE => '', CURLOPT_TIMEOUT => 20]);
    return $curl;
}

function requete(CurlHandle $curl, string $chemin, ?array $saisie = null): array
{
    curl_setopt($curl, CURLOPT_URL, URL_RECETTE . $chemin);
    if ($saisie === null) {
        curl_setopt($curl, CURLOPT_HTTPGET, true);
    } else {
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($saisie));
    }
    $reponse = curl_exec($curl);
    if ($reponse === false) {
        throw new RuntimeException(curl_error($curl));
    }
    $taille = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
    return [curl_getinfo($curl, CURLINFO_RESPONSE_CODE), substr($reponse, $taille), substr($reponse, 0, $taille)];
}

function ticket(CurlHandle $curl): string
{
    [, $page] = requete($curl, '?page=devis');
    if (!preg_match('/name="ticket" value="([a-f0-9]{64})"/', $page, $match)) {
        throw new RuntimeException('Formulaire de recette indisponible.');
    }
    return $match[1];
}

$client = navigateur();
[$statut, $html, $headers] = requete($client, '');
$config = require dirname(__DIR__) . '/Config/Application.php';
$scope = dirname(__DIR__) . '|' . $config['host'] . '|' . $config['port'] . '|' . getenv('LAVAGE_TEST_DB');
verify(str_contains($headers, 'lavage_' . substr(hash('sha256', $scope), 0, 16) . '='), 'Apache utilise la base de recette sélectionnée');
verify($statut === 200 && str_contains($html, '?page=devis') && str_contains($html, '?page=produits') && str_contains($html, '?page=prestations'), 'navigation accueil');
verify(str_contains(strtolower($headers), 'httponly') && str_contains($headers, 'SameSite=Lax') && str_contains($headers, 'default-src'), 'cookie et politique de contenu');
foreach (['produits' => 6, 'prestations' => 5] as $page => $nombre) {
    [$statut, $html] = requete($client, "?page=$page");
    verify($statut === 200 && substr_count($html, '<article class="card">') === $nombre, "fiches $page");
}
foreach (['images/entretien.jpg', 'images/lavage.jpg', 'js/devis.js', 'css/site.css'] as $asset) {
    verify(requete($client, $asset)[0] === 200, "ressource $asset");
}
foreach (['Config/Application.php', 'Database/schema.sql', 'vendor/autoload.php', 'Tests/http.php', 'docs/plan.md', 'composer.lock', '.git/config'] as $chemin) {
    verify(in_array(requete($client, $chemin)[0], [403, 404], true), "fichier interne inaccessible $chemin");
}
$avant = (int) $db->query('SELECT COUNT(*) FROM deviProfoma')->fetchColumn();
$article = $db->query("SELECT idProduit FROM produit WHERE nomProduit='Pulvérisateur lustrant déperlant'")->fetchColumn();
$base = ['nom' => "D'Essai", 'prenom' => 'Élodie', 'adresse' => 'Site <em>test</em>', 'mail' => 'recette@example.invalid',
    'telephone' => '+33 1 23 45 67 89', 'categorie' => 'produit', 'article' => (string) $article,
    'quantite' => '3', 'prixCentimes' => '490'];
verify(requete($client, '?page=devis', $base)[0] === 403, 'CSRF manquant refusé');
$invalides = [
    ['categorie', 'inconnue', 422], ['article', '99999999', 422], ['article', '1.2', 422],
    ['quantite', '0', 422], ['quantite', '-1', 422], ['quantite', '2.5', 422], ['quantite', null, 422],
    ['quantite', '2147483648', 422], ['prixCentimes', '1', 409], ['prixCentimes', null, 409],
    ['nom', '  ', 422], ['nom', str_repeat('é', 51), 422], ['prenom', null, 422], ['adresse', ['test'], 422],
    ['mail', 'invalide', 422], ['telephone', 'indicatif inconnu', 422],
    ['categorie', 'prestation', 422], ['idPrestation', '2', 422],
];
foreach ($invalides as [$champ, $valeur, $attendu]) {
    $saisie = $base;
    $saisie[$champ] = $valeur;
    $saisie['ticket'] = ticket($client);
    verify(requete($client, '?page=devis', $saisie)[0] === $attendu, "refus $champ (HTTP $attendu)");
}
verify((int) $db->query('SELECT COUNT(*) FROM deviProfoma')->fetchColumn() === $avant, 'consultations et refus sans insertion');
$saisie = $base + ['ticket' => ticket($client)];
$autreClient = navigateur();
verify(requete($autreClient, '?page=devis', $saisie)[0] === 403, 'ticket lié à la session');
[$code, , $headers] = requete($client, '?page=devis', $saisie);
verify($code === 303 && preg_match('/Location: \?page=proforma&id=(\d+)/i', $headers, $match) === 1, 'création produit suivie d’une redirection');
$id = (int) $match[1];
verify(requete($client, '?page=devis', $saisie)[0] === 303, 'rejeu du même ticket');
[$statut, $html] = requete($client, "?page=proforma&id=$id");
verify($statut === 200 && str_contains($html, 'Quantité : 3') && str_contains($html, '17,64 €'), 'montants et quantité du produit');
verify(str_contains($html, 'Site &lt;em&gt;test&lt;/em&gt;') && str_contains($html, 'D&#039;Essai'), 'ponctuation SQL conservée et balises HTML échappées');
verify(str_contains($html, 'id="imprimer"') && str_contains($html, 'js/imprimer.js'), 'commande d’impression présente');
foreach (['pdf', 'proforma'] as $page) {
    verify(requete($autreClient, "?page=$page&id=$id")[0] === 404, "$page inaccessible depuis une autre session");
    verify(requete($client, "?page=$page&id[]=1")[0] === 404, "$page refuse un identifiant mal formé");
}
[$code, $pdf, $headers] = requete($client, "?page=pdf&id=$id&prix=0");
$reference = sprintf('LA-%06d', $id);
verify($code === 200 && str_starts_with($pdf, '%PDF-') && str_contains($headers, 'application/pdf')
    && str_contains($headers, "Devis-$reference.pdf"), 'téléchargement PDF avec référence');
$extracteur = getenv('PDFTOTEXT') ?: 'C:/Program Files/Git/mingw64/bin/pdftotext.exe';
if (is_file($extracteur)) {
    $tmp = tempnam(sys_get_temp_dir(), 'lav');
    try {
        file_put_contents($tmp, $pdf);
        $proc = proc_open([$extracteur, '-enc', 'UTF-8', '-layout', $tmp, '-'], [1 => ['pipe', 'w']], $pipes);
        $texte = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        verify(proc_close($proc) === 0, 'PDF lisible par un extracteur indépendant');
        foreach ([$reference, 'Élodie', 'Pulvérisateur lustrant déperlant', '14,70 €', '2,94 €', '17,64 €', '20,00 %'] as $valeur) {
            verify(str_contains($texte, $valeur) && str_contains($html, $valeur), "valeur commune HTML/PDF $valeur");
        }
    } finally {
        unlink($tmp);
    }
} else {
    echo "NON EXÉCUTÉ — extraction du texte PDF (définir PDFTOTEXT)\n";
}
requete($client, "?page=pdf&id=$id");
requete($client, "?page=proforma&id=$id");
verify((int) $db->query('SELECT COUNT(*) FROM deviProfoma')->fetchColumn() === $avant + 1, 'rejeu, relecture et téléchargement sans doublon');
$saisie = $base;
unset($saisie['quantite']);
$saisie['categorie'] = 'prestation';
$saisie['article'] = (string) $db->query("SELECT idPrestation FROM prestation WHERE nomPrestation='Traitement céramique'")->fetchColumn();
$saisie['prixCentimes'] = '3900';
$saisie['ticket'] = ticket($client);
[$code, , $headers] = requete($client, '?page=devis', $saisie);
verify($code === 303 && preg_match('/Location: \?page=proforma&id=(\d+)/i', $headers, $match) === 1, 'second devis client pour une prestation');
$service = (int) $match[1];
[, $html] = requete($client, "?page=proforma&id=$service");
verify(str_contains($html, '46,80 €') && str_contains($html, 'au préalable') && !str_contains($html, 'Quantité :'), 'prestation à l’unité et conditions historiques');
$exclusif = $db->prepare('SELECT (SELECT COUNT(*) FROM Asso_4 WHERE idDeviProfoma=?) + (SELECT COUNT(*) FROM Asso_3 WHERE idDeviProfoma=?)');
foreach ([$id, $service] as $devis) {
    $exclusif->execute([$devis, $devis]);
    verify((int) $exclusif->fetchColumn() === 1, 'une seule ligne associée au devis');
}
verify(requete($client, '?page=accueil', [])[0] === 405 && requete($client, '?page=absente')[0] === 404, 'méthode et route contrôlées');
