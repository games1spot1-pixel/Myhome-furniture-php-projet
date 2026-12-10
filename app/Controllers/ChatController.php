<?php
// app/Controllers/ChatController.php -- assistant d'achat (façon "Kekari AI" de homycasa)
// Deux cerveaux possibles, meme format de sortie JSON {message, interpretation, produits} :
//   1. repondreViaIA()    : LLM via OpenRouter. SEUL contexte de connaissance = notre catalogue
//                           lu en base (descriptions comprises). Les codes produits choisis par
//                           le modele sont revalides contre la base : rien ne peut etre invente.
//   2. repondreParRegles(): moteur par mots-cles/budget/promotions. Secours UNIQUEMENT si
//                           aucune cle n'est configuree ou si OpenRouter refuse (HTTP 429).
//                           Tout autre incident IA -> 1 nouvel essai, puis erreur explicite.
class ChatController extends Controller
{
    // POST index.php?controller=chat&action=repondre  (champ "message")
    public function repondre(): void
    {
        header('Content-Type: application/json');

        // L'admin voit le site comme tout le monde, mais sans acheter : pas d'assistant pour lui.
        if (!empty($_SESSION['utilisateur']) && $_SESSION['utilisateur']['role'] === 'admin') {
            echo json_encode(['message' => "Mode administrateur : l'assistant d'achat est réservé aux clients.", 'produits' => []]);
            return;
        }

        $message = trim($_POST['message'] ?? '');
        if ($message === '') {
            echo json_encode(['message' => 'Écrivez-moi ce que vous recherchez, par exemple : « un canapé pas cher ».', 'produits' => []]);
            return;
        }

        $resultat = $this->repondreViaIA($message);
        if ($resultat === null) {
            // Secours par regles : uniquement sans cle configuree ou si OpenRouter
            // refuse pour limite de requetes (HTTP 429, voir repondreViaIA).
            $resultat = $this->repondreParRegles($message);
        } elseif (isset($resultat['erreur'])) {
            $code = (int) $resultat['erreur'];
            $detail = $code === 0
                ? 'connexion au service IA impossible (réseau ou délai dépassé)'
                : 'erreur HTTP ' . $code . ($code === 401 ? ' : clé API refusée, vérifiez config/ai.php' : ' du service IA');
            $resultat = [
                'message'        => "Désolé, l'assistant IA est momentanément indisponible ($detail). Réessayez dans un instant.",
                'interpretation' => '',
                'produits'       => [],
            ];
        }

        // Historique court en session (memorise la conversation, comme le panier)
        $_SESSION['chat_historique'][] = ['vous' => $message, 'assistant' => $resultat['message']];
        if (count($_SESSION['chat_historique']) > 10) {
            array_shift($_SESSION['chat_historique']);
        }

        echo json_encode($resultat);
    }

    // Lit .env en priorite (AI_*), sinon config/ai.php ; null si pas de cle configuree.
    private function configIA(): ?array
    {
        $apiKey = Env::get('AI_API_KEY');
        if ($apiKey !== '' && strpos($apiKey, 'VOTRE') === false) {
            return [
                'api_key' => $apiKey,
                'model'   => Env::get('AI_MODEL', 'openrouter/free'),
                'url'     => Env::get('AI_URL', 'https://openrouter.ai/api/v1/chat/completions'),
                'timeout' => (int) Env::get('AI_TIMEOUT', '40'),
            ];
        }
        $fichier = __DIR__ . '/../../config/ai.php';
        if (!file_exists($fichier)) {
            return null;
        }
        $cfg = require $fichier;
        if (!is_array($cfg) || empty($cfg['api_key']) || strpos($cfg['api_key'], 'VOTRE') !== false) {
            return null;
        }
        return $cfg;
    }

    // --- Cerveau 1 : LLM OpenRouter, contexte = catalogue MyHome lu en BD ---
    private function repondreViaIA(string $message): ?array
    {
        $cfg = $this->configIA();
        if ($cfg === null) {
            return null;
        }

        $produitsBd = (new ProduitModel())->search(0, '', 0);
        $descriptionsCat = [];
        foreach ((new CategorieModel())->findAll() as $cat) {
            $descriptionsCat[$cat['code']] = $cat['description'];
        }
        $catalogue = [];
        $parCode = [];
        foreach ($produitsBd as $p) {
            $item = [
                'code'                 => (int) $p['code'],
                'designation'          => $p['designation'],
                'description'          => $p['description'] ?? '',
                'categorie'            => $p['nom_categorie'],
                'categorie_description' => $descriptionsCat[$p['code_categorie']] ?? '',
                'prix_dt'              => (float) $p['prix'],
                'stock'                => (int) $p['qte'],
                'promotion'            => (int) $p['promotion'] === 1,
            ];
            $catalogue[] = $item;
            $parCode[$item['code']] = $p;
        }
        $codesPanier = isset($_SESSION['panier']) ? array_map('intval', array_keys($_SESSION['panier'])) : [];

        $messages = [[
            'role'    => 'system',
            'content' => "Tu es l'assistant d'achat de la boutique MyHome (meubles et décoration, prix en dinars tunisiens DT).\n"
                . "RÈGLES STRICTES :\n"
                . "- Ta seule source de connaissances est le catalogue ci-dessous, lu en base de données. N'invente JAMAIS un produit, un prix, une dimension, une matière ou une disponibilité absents du contexte.\n"
                . "- Si rien ne correspond bien, dis-le honnêtement et propose le produit du catalogue le plus proche.\n"
                . "- Réponds en français, concise et utile, comme un conseiller : commence par la meilleure recommandation, justifie-la avec les attributs présents dans les descriptions (places assises, matière, usage, pièce, prix, promotion, stock), puis mentionne brièvement les alternatives et leurs compromis.\n"
                . "- Réponds UNIQUEMENT par un objet JSON valide, sans markdown ni texte autour, de la forme : "
                . "{\"interpretation\": \"résumé très court de la demande comprise, ex : Canapé confortable pour deux adultes\", "
                . "\"message\": \"ta réponse argumentée\", \"codes\": [3 à 6 codes correspondants, le meilleur en premier, sauf si un seul correspond vraiment]}\n\n"
                . "Catalogue MyHome (JSON) :\n" . json_encode($catalogue, JSON_UNESCAPED_UNICODE)
                . "\nCodes actuellement dans le panier du client : " . json_encode($codesPanier),
        ]];

        foreach (array_slice($_SESSION['chat_historique'] ?? [], -3) as $tour) {
            $messages[] = ['role' => 'user', 'content' => $tour['vous']];
            $messages[] = ['role' => 'assistant', 'content' => $tour['assistant']];
        }
        $messages[] = ['role' => 'user', 'content' => $message];

        $body = json_encode([
            'model'       => $cfg['model'] ?? 'openrouter/free',
            'messages'    => $messages,
            'temperature' => 0.3,
            'max_tokens'  => 2500, // les modeles "reasoning" consomment des tokens avant de repondre
        ], JSON_UNESCAPED_UNICODE);
        $url = $cfg['url'] ?? Env::get('AI_URL', 'https://openrouter.ai/api/v1/chat/completions');

        // Politique de repli (decidee) :
        //  - HTTP 429 (limite de requetes atteinte) -> secours par regles, immediatement.
        //  - Tout autre incident (reseau, 5xx, reponse vide/invalide) -> 1 nouvel essai,
        //    puis erreur explicite affichee : JAMAIS de repli silencieux sur les regles.
        for ($essai = 1; $essai <= 2; $essai++) {
            $curl = curl_init($url);
            curl_setopt_array($curl, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $body,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => (int) ($cfg['timeout'] ?? 40),
                CURLOPT_CONNECTTIMEOUT => 10,
                // WAMP ne fournit pas de bundle CA a PHP (erreur 60) : on utilise celui du projet (config/cacert.pem)
                CURLOPT_CAINFO         => __DIR__ . '/../../config/cacert.pem',
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $cfg['api_key'],
                    'X-Title: MyHome Assistant',
                ],
            ]);
            $reponseJson = curl_exec($curl);
            $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
            // pas de curl_close() : deprecie et sans effet depuis PHP 8.0
            if ($httpCode === 429) {
                error_log('[ChatIA] HTTP 429 limite atteinte -> secours par regles');
                return null;
            }
            if ($reponseJson !== false && $httpCode === 200) {
                $reponse = json_decode($reponseJson, true);
                $contenu = $reponse['choices'][0]['message']['content'] ?? '';
                $debut = strpos($contenu, '{');
                $fin = strrpos($contenu, '}');
                $choix = ($debut !== false && $fin !== false && $fin > $debut)
                    ? json_decode(substr($contenu, $debut, $fin - $debut + 1), true)
                    : null;
                if (is_array($choix) && !empty($choix['message']) && is_array($choix['codes'] ?? null)) {
                    // Revalidation : seuls de vrais codes du catalogue ont le droit d'apparaitre.
                    $selection = [];
                    foreach (array_unique(array_map('intval', $choix['codes'])) as $code) {
                        if (isset($parCode[$code])) {
                            $selection[] = $parCode[$code];
                        }
                        if (count($selection) >= 6) {
                            break;
                        }
                    }
                    return [
                        'message'        => (string) $choix['message'],
                        'interpretation' => (string) ($choix['interpretation'] ?? ''),
                        'produits'       => $selection,
                    ];
                }
                // Reponse 200 mais contenu vide/invalide : on retentera une fois.
            }
            error_log('[ChatIA] essai ' . $essai . ' echec HTTP ' . $httpCode);
            if ($essai === 1) {
                sleep(2); // courte pause avant le second essai
            }
        }
        return ['erreur' => $httpCode ?? 0];
    }

    // --- Cerveau 2 : regles (mots-cles, synonymes, budget, promotions) ---
    private function repondreParRegles(string $message): array
    {
        $budgetMax = 0;
        if (preg_match('/(?:moins de|budget|max(?:imum)?|pas plus de|inférieur à)\s*(\d+(?:[.,]\d+)?)/i', $message, $m)) {
            $budgetMax = (float) str_replace(',', '.', $m[1]);
        }
        $promoSeulement = preg_match('/promotion|promo|solde|réduction/i', $message) === 1;
        $pasCher = preg_match('/pas cher|moins cher|économique|petit prix/i', $message) === 1;

        $synonymes = [
            'sofa'      => ['canapé', 'canapes', 'sectionnel'],
            'canapé'    => ['canapé', 'sectionnel'],
            'lit'       => ['lit'],
            'bureau'    => ['bureau'],
            'chaise'    => ['chaise', 'tabouret'],
            'tabouret'  => ['tabouret', 'chaise'],
            'table'     => ['table', 'îlot', 'buffet'],
            'cuisine'   => ['cuisine', 'îlot'],
            'chevet'    => ['chevet'],
            'couple'    => ['sectionnel', '2', 'deux'],
            'salon'     => ['canapé', 'sectionnel', 'meuble tv'],
            'bambou'    => ['bambou'],
            'rotin'     => ['rotin'],
            'velours'   => ['velours'],
            'beige'     => ['beige'],
            'rangement' => ['buffet', 'placard', 'tiroir'],
        ];
        $motsVides = ['je', 'cherche', 'veux', 'voudrais', 'un', 'une', 'des', 'le', 'la', 'les', 'de', 'du', 'pour', 'avec', 'et', 'est', 'que', 'qui', 'merci', 'bonjour', 'salut', 'svp', 's\'il', 'vous', 'pouvez', 'me', 'recommander', 'conseiller', 'meilleur', 'meilleurs', 'en', 'au', 'aux', 'sur', 'dans', 'par', 'plus', 'moins', 'quoi', 'montrez'];

        $texte = mb_strtolower($message);
        $mots = preg_split('/[^a-zàâäéèêëîïôöùûüç0-9]+/u', $texte, -1, PREG_SPLIT_NO_EMPTY);
        $termes = [];
        foreach ($mots as $mot) {
            if (in_array($mot, $motsVides)) {
                continue;
            }
            $termes[] = $mot;
            if (isset($synonymes[$mot])) {
                $termes = array_merge($termes, $synonymes[$mot]);
            }
        }
        $termes = array_unique($termes);

        $produits = (new ProduitModel())->search(0, '', 0);
        $notes = [];
        foreach ($produits as $i => $p) {
            if ($budgetMax > 0 && (float) $p['prix'] > $budgetMax) {
                continue;
            }
            if ($promoSeulement && (int) $p['promotion'] !== 1) {
                continue;
            }
            // Mots ENTIERS uniquement (sinon "en" matcherait dans "tabourets").
            // On cherche aussi dans la description du produit.
            $motsDesignation = preg_split('/[^a-zàâäéèêëîïôöùûüç0-9]+/u', mb_strtolower($p['designation'] . ' ' . ($p['description'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
            $motsCategorie = preg_split('/[^a-zàâäéèêëîïôöùûüç0-9]+/u', mb_strtolower($p['nom_categorie']), -1, PREG_SPLIT_NO_EMPTY);
            $score = 0;
            foreach ($termes as $terme) {
                if (in_array($terme, $motsDesignation)) {
                    $score += 3;
                } elseif (in_array($terme, $motsCategorie)) {
                    $score += 2;
                }
            }
            if ($score > 0) {
                $notes[$i] = $score;
            }
        }

        $selection = [];
        if (!empty($notes)) {
            arsort($notes);
            $indexes = array_keys($notes);
            if ($pasCher) {
                usort($indexes, function ($a, $b) use ($notes, $produits) {
                    return ($notes[$b] <=> $notes[$a]) ?: ((float) $produits[$a]['prix'] <=> (float) $produits[$b]['prix']);
                });
            }
            foreach (array_slice($indexes, 0, 3) as $i) {
                $selection[] = $produits[$i];
            }
        }

        if (!empty($selection)) {
            $premier = $selection[0];
            $texteReponse = 'Je vous recommande : ' . $premier['designation'] . ' (' . $premier['nom_categorie'] . ') à '
                . $premier['prix'] . ' DT';
            if ((int) $premier['promotion'] === 1) {
                $texteReponse .= ', actuellement en promotion';
            }
            $texteReponse .= '. Il reste ' . $premier['qte'] . ' en stock.';
            if (count($selection) > 1) {
                $texteReponse .= ' Voici aussi d\'autres options qui correspondent à votre demande :';
            }
            $interpretation = '';
            if ($budgetMax > 0) {
                $interpretation .= 'Budget ≤ ' . $budgetMax . ' DT. ';
            }
            if ($promoSeulement) {
                $interpretation .= 'Promotions uniquement. ';
            }
            $interpretation .= 'Recherche : ' . implode(', ', array_slice($termes, 0, 6));
        } else {
            foreach ($produits as $p) {
                if ((int) $p['promotion'] === 1) {
                    $selection[] = $p;
                }
                if (count($selection) >= 3) {
                    break;
                }
            }
            $texteReponse = $promoSeulement
                ? 'Voici nos produits en promotion :'
                : 'Je n\'ai pas trouvé de produit correspondant exactement à votre demande. '
                  . 'Voici nos promotions du moment, peut-être qu\'une vous plaira :';
            $interpretation = '';
        }

        return [
            'message'        => $texteReponse,
            'interpretation' => $interpretation,
            'produits'       => $selection,
        ];
    }
}
