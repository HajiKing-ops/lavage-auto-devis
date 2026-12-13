<?php

// This controller reads HTTP requests, validates the form and chooses which quotation view to show.
$methode = $_SERVER['REQUEST_METHOD'];
if ($methode !== 'GET' && $methode !== 'HEAD') {
    // A saved document is read-only. Only the form route accepts a POST.
    if (isset($_GET['id']) || isset($_GET['format'])) {
        header('Allow: GET, HEAD');
        reponseDevis(405, 'Cette méthode n’est pas autorisée pour un devis enregistré.');
    }
    if ($methode !== 'POST') {
        header('Allow: GET, HEAD, POST');
        reponseDevis(405, 'Cette méthode n’est pas autorisée.');
    }
}

// Only these two fixed formats are supported. A format parameter always needs a quotation ID.
$format = $_GET['format'] ?? 'html';
if ($format !== 'html' && $format !== 'pdf') {
    reponseDevis(400, 'Ce format de devis n’est pas disponible.');
}
if (isset($_GET['format']) && !isset($_GET['id'])) {
    reponseDevis(404, 'Ce devis est indisponible.');
}

// These fixed paths start from the controller's folder. The models share the same PDO connection.
require_once __DIR__ . '/../Config/config.php';
require_once __DIR__ . '/../Config/database.php';
require_once __DIR__ . '/../Config/session.php';
require_once __DIR__ . '/../Models/devisModel.php';
$devisModel = new DevisModel($pdo);

// Each form stores its issue time and its saved quotation ID, which is NULL until commit.
if (!isset($_SESSION['formulairesDevis'])) {
    $_SESSION['formulairesDevis'] = [];
}

// Drop expired unused forms only. Keep completed forms for retries and read-only access.
$expiration = time() - DUREE_FORMULAIRE_DEVIS;
foreach ($_SESSION['formulairesDevis'] as $jetonSession => $formulaire) {
    if ($formulaire['idDevis'] === null && $formulaire['emisLe'] <= $expiration) {
        unset($_SESSION['formulairesDevis'][$jetonSession]);
    }
}

// GET and HEAD with an identifier are read-only. Check session ownership before reading customer data.
if (isset($_GET['id'])) {
    $idDevis = lireEntierDevis($_GET['id']);
    $idsAutorises = array_column($_SESSION['formulairesDevis'], 'idDevis');
    if ($idDevis === false || !in_array($idDevis, $idsAutorises, true)) {
        reponseDevis(404, 'Ce devis est indisponible.');
    }

    try {
        $devis = $devisModel->getDevisById($idDevis);
        if ($devis === false) {
            reponseDevis(404, 'Ce devis est indisponible.');
        }
        $lignes = $devisModel->getLignesDevis($idDevis);
    } catch (Throwable $erreur) {
        erreurInterneDevis($erreur);
    }

    // Validate the same saved information for both outputs. An older quotation can lack these fields.
    if ((int) $devis['idDeviProfoma'] !== $idDevis || count($lignes) !== 1
        || $devis['creeLe'] === null || $devis['nomArticle'] === null || trim($devis['nomArticle']) === '') {
        reponseDevis(409, 'Ce devis ne contient pas toutes les informations nécessaires.');
    }

    // Read the stored UTC time, check the date is valid, then show that instant in Paris time.
    $dateUtc = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $devis['creeLe'], new DateTimeZone('UTC'));
    if ($dateUtc === false || $dateUtc->format('Y-m-d H:i:s') !== $devis['creeLe']) {
        reponseDevis(409, 'La date enregistrée pour ce devis est indisponible.');
    }
    $dateParis = $dateUtc->setTimezone(new DateTimeZone('Europe/Paris'));
    $dateAffichee = $dateParis->format('d/m/Y à H:i');

    // A product needs a saved positive quantity. A service has one unit and no quantity column.
    $ligne = $lignes[0];
    if ((int) $ligne['idArticle'] < 1 || !preg_match('/\A[0-9]{1,6}\.[0-9]{2}\z/', (string) $ligne['deviPrix'])) {
        reponseDevis(409, 'L’article enregistré pour ce devis est indisponible.');
    }
    if ($ligne['categorie'] === 'produit') {
        $categorieAffichee = 'Produit';
        $quantiteAffichee = (int) $ligne['quantite_'];
        if ($quantiteAffichee < 1) {
            reponseDevis(409, 'La quantité enregistrée pour ce devis est indisponible.');
        }
    } elseif ($ligne['categorie'] === 'prestation' && $ligne['quantite_'] === null) {
        $categorieAffichee = 'Prestation';
        $quantiteAffichee = 1;
    } else {
        reponseDevis(409, 'L’article enregistré pour ce devis est indisponible.');
    }

    // DECIMAL supplies the archived unit price as digits. Format it without using a float.
    $partiesPrix = explode('.', $ligne['deviPrix']);
    $prixUnitaireAffiche = formaterCentimesDevis((int) $partiesPrix[0] * 100 + (int) $partiesPrix[1]) . ' €';
    $descriptionAffichee = $devis['descriptionArticle'];
    if ($descriptionAffichee === null || trim($descriptionAffichee) === '') {
        $descriptionAffichee = 'Description indisponible.';
    }

    // Use the archived rate and totals. Reject missing values before formatting them.
    $tauxBp = filter_var($devis['tauxTvaBp'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 65535]]);
    if ($tauxBp === false) {
        reponseDevis(409, 'Le taux de TVA enregistré pour ce devis est indisponible.');
    }
    $montantsAffiches = [];
    $montantsEnregistres = [];
    foreach (['ht' => 'totalHtCentimes', 'tva' => 'tvaCentimes', 'ttc' => 'totalTtcCentimes'] as $cle => $champ) {
        $centimes = filter_var($devis[$champ], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($centimes === false) {
            reponseDevis(409, 'Les montants enregistrés pour ce devis sont indisponibles.');
        }
        $montantsEnregistres[$cle] = $centimes;
        $montantsAffiches[$champ] = formaterCentimesDevis($centimes) . ' €';
    }

    // Check all three totals against the saved unit price, quantity and VAT rate.
    // The check uses the same rounding as creation. It never replaces or updates a stored amount.
    try {
        $montantsAttendus = $devisModel->calculerMontants($ligne['deviPrix'], $quantiteAffichee, $tauxBp);
    } catch (Throwable $erreur) {
        erreurInterneDevis($erreur);
    }
    if ($montantsEnregistres !== $montantsAttendus) {
        reponseDevis(409, 'Les montants enregistrés pour ce devis sont incohérents.');
    }
    $tauxAffiche = rtrim(rtrim(formaterCentimesDevis($tauxBp), '0'), ',') . ' %';

    if ($format === 'pdf') {
        // Authorization is complete. Release the session lock while Dompdf renders the file.
        session_write_close();

        // Keep PHP warnings in the server log and out of the PDF input and response.
        ini_set('display_errors', '0');
        $fragment = __DIR__ . '/../View/layouts/documentDevis.php';
        if (!is_readable($fragment)) {
            erreurPdfDevis(new RuntimeException('PDF document template unavailable.'));
        }

        // Capture the shared template as HTML. Discard partial output if it cannot be rendered.
        ob_start();
        try {
            require $fragment;
            $documentHtml = ob_get_clean();
        } catch (Throwable $erreur) {
            ob_end_clean();
            erreurPdfDevis($erreur);
        }
        envoyerPdfDevis($documentHtml, $idDevis, $methode);
    }

    require_once __DIR__ . '/../View/confirmationDevis.php';
    exit;
}

// Keep accepted values for redisplay. The lengths match the actual VARCHAR columns.
$champsClient = [
    'nom' => ['Nom', 50], 'prenom' => ['Prénom', 50], 'adresse' => ['Adresse', 100],
    'telephone' => ['Téléphone', 35], 'mail' => ['Mail', 150],
];
$client = [];
$erreurs = [];
$categorie = '';
$idArticle = false;
$quantite = false;

if ($methode === 'POST') {
    // Check the token's format and compare it with a token from this session using hash_equals.
    $jetonRecu = $_POST['jeton'] ?? null;
    $jetonValide = false;
    if (is_string($jetonRecu) && preg_match('/\A[a-f0-9]{64}\z/', $jetonRecu)) {
        foreach ($_SESSION['formulairesDevis'] as $jetonSession => $formulaire) {
            if (hash_equals($jetonSession, $jetonRecu)) {
                $idEnregistre = $formulaire['idDevis'];
                $jetonValide = true;
                break;
            }
        }
    }
    if (!$jetonValide) {
        reponseDevis(403, 'Ce formulaire est invalide ou expiré. Ouvrez un nouveau formulaire de devis.');
    }

    // A repeat uses the same saved ID. PHP's session lock keeps two POST requests from saving it together.
    if ($idEnregistre !== null) {
        redirigerVersDevis($idEnregistre);
    }

    // A browser sends strings. Reject array parameters and fields such as submitted tax or totals.
    $champsAutorises = array_merge(array_keys($champsClient), ['jeton', 'categorie', 'article', 'quantite', 'prixAttendu']);
    $requeteMalFormee = array_diff(array_keys($_POST), $champsAutorises) !== [];
    foreach ($_POST as $valeur) {
        if (!is_string($valeur)) {
            $requeteMalFormee = true;
        }
    }
    if ($requeteMalFormee) {
        $erreurs[] = 'Le formulaire contient des données inattendues.';
    }

    // Validate every contact field and keep only valid values for the next display.
    foreach ($champsClient as $champ => [$libelle, $longueur]) {
        $valeur = $_POST[$champ] ?? null;
        if (!is_string($valeur)) {
            $erreurs[] = $libelle . ' : renseignez ce champ.';
            continue;
        }

        // Trim Unicode whitespace and reject invalid UTF-8 before counting characters.
        $valeur = preg_replace('/\A\s+|\s+\z/u', '', $valeur);
        if ($valeur === null || $valeur === '' || mb_strlen($valeur, 'UTF-8') > $longueur || preg_match('/\p{Cc}/u', $valeur)) {
            $erreurs[] = $libelle . ' : saisissez entre 1 et ' . $longueur . ' caractères.';
            continue;
        }
        if ($champ === 'mail' && filter_var($valeur, FILTER_VALIDATE_EMAIL) === false) {
            $erreurs[] = 'Saisissez une adresse mail valide.';
            continue;
        }
        if ($champ === 'telephone') {
            // For this exercise, accept 4 to 15 digits, common separators and an optional leading +.
            $nombreChiffres = strlen(preg_replace('/[^0-9]/', '', $valeur));
            if (!preg_match('/\A\+?[0-9(). -]+\z/', $valeur) || $nombreChiffres < 4 || $nombreChiffres > 15) {
                $erreurs[] = 'Saisissez un numéro de téléphone valide.';
                continue;
            }
        }
        $client[$champ] = $valeur;
    }

    // Use the two known category names and validate IDs and quantities before calling the model.
    $categorieRecue = $_POST['categorie'] ?? null;
    if ($categorieRecue === 'produit' || $categorieRecue === 'prestation') {
        $categorie = $categorieRecue;
    } else {
        $erreurs[] = 'Choisissez un produit ou une prestation.';
    }

    $idArticle = lireEntierDevis($_POST['article'] ?? null);
    if ($idArticle === false) {
        $erreurs[] = 'Sélectionnez un article valide.';
    }

    if ($categorie === 'produit') {
        $quantite = lireEntierDevis($_POST['quantite'] ?? null);
        if ($quantite === false) {
            $erreurs[] = 'Saisissez une quantité entière comprise entre 1 et 2 147 483 647.';
        }
    } elseif ($categorie === 'prestation') {
        $quantite = 1;
        if (isset($_POST['quantite']) && lireEntierDevis($_POST['quantite']) !== 1) {
            $erreurs[] = 'Une prestation correspond à une seule unité.';
        }
    }

    // Expected price must look like a DECIMAL(8,2). The model will compare it with the locked price.
    $prixAttendu = $_POST['prixAttendu'] ?? null;
    if (!is_string($prixAttendu) || !preg_match('/\A[0-9]{1,6}\.[0-9]{2}\z/', $prixAttendu)) {
        $erreurs[] = 'Sélectionnez de nouveau l’article pour vérifier son prix.';
    }

    if ($erreurs === []) {
        try {
            $idDevis = $devisModel->creerDevis($client, $categorie, $idArticle, $quantite, $prixAttendu, TAUX_TVA_BP);

            // The model has committed. Record the ID for retries and for the read-only confirmation.
            $_SESSION['formulairesDevis'][$jetonRecu]['idDevis'] = $idDevis;
            redirigerVersDevis($idDevis);
        } catch (DomainException $erreur) {
            // These messages come from the model's explicit business checks.
            $erreurs[] = $erreur->getMessage();
            http_response_code($erreur->getCode());
        } catch (Throwable $erreur) {
            erreurInterneDevis($erreur);
        }
    } else {
        http_response_code($requeteMalFormee ? 400 : 422);
    }
}

// Display a fresh form or reload the current catalogue after an error, including a changed price.
require_once __DIR__ . '/../Models/produitModel.php';
require_once __DIR__ . '/../Models/prestationModel.php';
try {
    $produitModel = new ProduitModel($pdo);
    $prestationModel = new PrestationModel($pdo);
    $produits = $produitModel->getAllProduits();
    $prestations = $prestationModel->getAllPrestations();

    // Reuse a rejected form's token. Each new GET form gets its own random 64-character token.
    $jeton = '';
    if ($methode === 'POST') {
        $jeton = $jetonRecu;
    } elseif ($methode === 'GET') {
        $jeton = bin2hex(random_bytes(32));
        $_SESSION['formulairesDevis'][$jeton] = ['emisLe' => time(), 'idDevis' => null];
    }
} catch (Throwable $erreur) {
    erreurInterneDevis($erreur);
}
require_once __DIR__ . '/../View/devis.php';

// Check digits before converting. filter_var handles the database range even for a very long input.
function lireEntierDevis($valeur)
{
    if (!is_string($valeur) || !ctype_digit($valeur)) {
        return false;
    }
    return filter_var(ltrim($valeur, '0'), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => MAX_ENTIER_DEVIS],
    ]);
}

// Format saved integer cents without converting them to a decimal number for display.
function formaterCentimesDevis(int $centimes): string
{
    // Reverse the digits so groups of three start from the right, then reverse back.
    $euros = (string) intdiv($centimes, 100);
    $groupes = str_split(strrev($euros), 3);
    $eurosAffiches = strrev(implode(' ', $groupes));
    $reste = str_pad((string) ($centimes % 100), 2, '0', STR_PAD_LEFT);
    return $eurosAffiches . ',' . $reste;
}

// Generate the attachment only after the quotation and the session have been checked.
function envoyerPdfDevis(string $documentHtml, int $idDevis, string $methode): void
{
    // Hold any unexpected library output until the PDF bytes have been checked.
    ob_start();
    try {
        // Composer reads the requirements in composer.json and the exact versions in composer.lock.
        // It installs Dompdf and its dependencies in vendor. Its autoloader loads the library classes.
        $autoload = __DIR__ . '/../vendor/autoload.php';
        if (!is_readable($autoload)) {
            throw new RuntimeException('PDF dependencies unavailable.');
        }
        require_once $autoload;

        // PHP reads only this local stylesheet and puts it into the document for Dompdf.
        $cheminCss = __DIR__ . '/../Public/css/proforma.css';
        if (!is_readable($cheminCss)) {
            throw new RuntimeException('PDF stylesheet unavailable.');
        }
        $css = file_get_contents($cheminCss);
        if ($css === false) {
            throw new RuntimeException('PDF stylesheet unavailable.');
        }
        $html = '<!doctype html><html lang="fr"><head><meta charset="UTF-8"><title>Devis proforma</title>'
            . '<style>' . $css . '</style></head><body>' . $documentHtml . '</body></html>';

        // Restrict local resources to the library's own folder and block all document resource URLs.
        // The document has inline CSS and built-in fonts, so it needs no images or external files.
        $options = new Dompdf\Options();
        $options->setChroot(__DIR__ . '/../vendor/dompdf/dompdf');
        $options->setAllowedProtocols([]);
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);
        $options->setDefaultFont('DejaVu Sans');

        // Load the HTML as UTF-8, choose A4 portrait and render the complete PDF in memory.
        $pdf = new Dompdf\Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        $contenuPdf = $pdf->output();
        if (!str_starts_with($contenuPdf, '%PDF-')) {
            throw new RuntimeException('Invalid PDF output.');
        }
    } catch (Throwable $erreur) {
        ob_end_clean();
        erreurPdfDevis($erreur);
    }
    ob_end_clean();

    // The safe filename contains only the validated number. HEAD returns the same headers without a body.
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="devis-' . $idDevis . '.pdf"');
    header('Content-Length: ' . strlen($contenuPdf));
    header('Cache-Control: no-store');
    if ($methode !== 'HEAD') {
        echo $contenuPdf;
    }
    exit;
}

// Log only the error class and code. Return a French error before sending attachment headers.
function erreurPdfDevis(Throwable $erreur): void
{
    error_log('Lavage Auto PDF error: ' . get_class($erreur) . ' / ' . $erreur->getCode());
    reponseDevis(500, 'Le PDF du devis est indisponible. Veuillez réessayer plus tard.');
}

// Complete the session update before sending a 303. Refreshing then repeats the GET, not the POST.
function redirigerVersDevis(int $idDevis): void
{
    session_write_close();
    header('Location: index.php?page=devis&id=' . $idDevis, true, 303);
    exit;
}

// Send a plain French response for errors that do not redisplay the form.
function reponseDevis(int $statut, string $message): void
{
    http_response_code($statut);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($message);
}

// Keep details about SQL, customers and sessions out of both the response and this log entry.
function erreurInterneDevis(Throwable $erreur): void
{
    error_log('Lavage Auto quotation error: ' . get_class($erreur) . ' / ' . $erreur->getCode());
    reponseDevis(500, 'Le devis est indisponible. Veuillez réessayer plus tard.');
}
