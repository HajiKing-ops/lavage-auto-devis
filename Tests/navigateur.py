"""Recette facultative sous Chrome headless, Python 3 et websocket-client."""
import base64
import hashlib
import itertools
import json
import os
from pathlib import Path
import re
import subprocess
import tempfile
import time
from urllib.request import urlopen

import websocket

ROOT = Path(__file__).resolve().parents[1]
URL = "http://127.0.0.1:8086/"
CHROME = os.environ.get("CHROME", r"C:\Program Files\Google\Chrome\Application\chrome.exe")


def verifier(condition, libelle):
    if not condition:
        raise AssertionError(libelle)
    print("OK —", libelle)


def attendre(lire):
    for _ in range(100):
        valeur = lire()
        if valeur:
            return valeur
        time.sleep(0.1)
    raise RuntimeError("Délai dépassé")


def recette(ws):
    numeros = itertools.count(1)

    def commande(methode, **params):
        identifiant = next(numeros)
        ws.send(json.dumps(dict(id=identifiant, method=methode, params=params)))
        while True:
            retour = json.loads(ws.recv())
            if retour.get("id") == identifiant:
                if "error" in retour:
                    raise RuntimeError(retour["error"])
                return retour["result"]

    def js(expression):
        resultat = commande("Runtime.evaluate", expression=expression, returnByValue=True)
        if "exceptionDetails" in resultat:
            raise RuntimeError(resultat["exceptionDetails"])
        return resultat["result"].get("value")

    def selection(champ, valeur):
        js(f"document.getElementById('{champ}').value={json.dumps(valeur)};"
           f"document.getElementById('{champ}').dispatchEvent(new Event('change'))")

    for largeur in [320, 768, 1366]:
        commande("Emulation.setDeviceMetricsOverride", width=largeur, height=800, deviceScaleFactor=1, mobile=False)
        for page in ["accueil", "produits", "prestations"]:
            commande("Page.navigate", url=URL + "?page=" + page)
            attendre(lambda: js(f"location.search==='?page={page}' && document.readyState==='complete' && !!document.querySelector('main')"))
            verifier(js("document.documentElement.scrollWidth <= innerWidth"), f"{page} sans débordement à {largeur} px")
    commande("Page.navigate", url=URL + "?page=devis")
    attendre(lambda: js("document.readyState === 'complete' && !!document.querySelector('#etablir')"))
    verifier(js("article.disabled && quantite.disabled && etablir.disabled"), "formulaire initial")
    selection("categorie", "produit")
    verifier(js("article.options.length === 7 && !quantite.disabled"), "six produits et quantité active")
    selection("article", js("article.options[5].value"))
    js("quantite.value='3';quantite.dispatchEvent(new Event('input'))")
    verifier(js("ttc.textContent === '17,64 €' && !etablir.disabled"), "aperçu produit en JavaScript")
    selection("categorie", "prestation")
    verifier(js("article.options.length === 6 && article.value === '' && quantite.disabled && quantite.value==='1'"
                " && ttc.textContent === '—' && prixCentimes.value === '' && etablir.disabled"), "remise à zéro entre catégories")
    selection("article", js("article.options[1].value"))
    verifier(js("ttc.textContent === '82,80 €'"), "aperçu prestation")
    for largeur in [320, 768, 1366]:
        commande("Emulation.setDeviceMetricsOverride", width=largeur, height=800, deviceScaleFactor=1, mobile=False)
        verifier(js("document.documentElement.scrollWidth <= innerWidth"), f"formulaire sans débordement à {largeur} px")
    for champ, valeur in dict(nom="Test", prenom="Test", adresse="Adresse de test",
                              telephone="+33123456789", mail="test@example.invalid").items():
        js(f"document.getElementById('{champ}').value={json.dumps(valeur)}")
    js("document.getElementById('etablir').click()")
    attendre(lambda: js("!!document.querySelector('.document') && document.readyState==='complete'"))
    verifier(js("document.querySelector('.doc-final td').textContent==='82,80 €'"), "confirmation réelle depuis le navigateur")
    js("window.print = () => {window.impressionDemandee=true}; document.querySelector('#imprimer').click()")
    verifier(js("window.impressionDemandee"), "bouton relié à window.print")
    commande("Emulation.setEmulatedMedia", media="print")
    verifier(js("getComputedStyle(document.querySelector('.doc-actions')).display==='none'"), "actions masquées à l’impression")
    sortie = commande("Page.printToPDF", printBackground=True)
    verifier(base64.b64decode(sortie["data"]).startswith(b"%PDF-"), "document imprimable par Chrome")


def main():
    db = os.environ.get("LAVAGE_TEST_DB", "")
    if not re.fullmatch(r"lavageauto_test_[a-z0-9_]+", db):
        raise RuntimeError("Base de recette requise")
    scope = f"{ROOT}|127.0.0.1|3306|{db}".encode()
    cookie = "lavage_" + hashlib.sha256(scope).hexdigest()[:16] + "="
    with urlopen(URL, timeout=5) as reponse:
        verifier(cookie in reponse.headers.get("Set-Cookie", ""), "navigateur dirigé vers la base isolée")
    with tempfile.TemporaryDirectory(prefix="lavage-chrome-") as profil:
        args = [CHROME, "--headless", "--no-first-run", "--disable-gpu", "--remote-debugging-port=0",
                "--user-data-dir=" + profil, "about:blank"]
        navigateur = subprocess.Popen(args, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
        try:
            fichier = Path(profil) / "DevToolsActivePort"
            attendre(fichier.exists)
            port = fichier.read_text().splitlines()[0]
            with urlopen(f"http://127.0.0.1:{port}/json/list", timeout=5) as reponse:
                page = next(cible for cible in json.load(reponse) if cible["type"] == "page")
            ws = websocket.create_connection(page["webSocketDebuggerUrl"], suppress_origin=True, timeout=10)
            try:
                recette(ws)
            finally:
                ws.send(json.dumps(dict(id=99999, method="Browser.close")))
                ws.close()
        finally:
            try:
                navigateur.wait(timeout=5)
            except subprocess.TimeoutExpired:
                navigateur.terminate()
                navigateur.wait(timeout=5)


if __name__ == "__main__":
    main()
