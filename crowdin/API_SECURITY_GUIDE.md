# Guide de Sécurité API - Crowdin

## Configuration JWT

Votre API est maintenant sécurisée avec JWT (JSON Web Tokens). Voici comment l'utiliser :

### 1. Authentification

#### Connexion
```bash
POST /api/login
Content-Type: application/json

{
    "email": "votre@email.com",
    "password": "votre_mot_de_passe"
}
```

**Réponse :**
```json
{
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...",
    "user": {
        "id": 1,
        "email": "votre@email.com",
        "username": "votre_nom"
    }
}
```

#### Vérification du token
```bash
GET /api/me
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9...
```

### 2. Utilisation des routes API sécurisées

Toutes les routes API (sauf `/api/login`) nécessitent maintenant un token JWT valide.

#### Exemple avec curl :
```bash
# Récupérer les projets
curl -H "Authorization: Bearer VOTRE_TOKEN" \
     -H "Content-Type: application/json" \
     http://localhost:8000/api/projects

# Créer un projet
curl -X POST \
     -H "Authorization: Bearer VOTRE_TOKEN" \
     -H "Content-Type: application/json" \
     -d '{"name": "Mon Projet", "sourceLanguage": "en", "targetLanguages": ["fr"]}' \
     http://localhost:8000/api/projects
```

### 3. Routes API disponibles

#### Authentification
- `POST /api/login` - Connexion (public)
- `GET /api/me` - Informations utilisateur (authentifié)

#### Projets
- `GET /api/projects` - Liste des projets (authentifié)
- `POST /api/projects` - Créer un projet (authentifié)
- `GET /api/projects/{id}` - Détails d'un projet (authentifié)

#### Sources
- `GET /api/sources/project/{id}` - Sources d'un projet (authentifié)
- `POST /api/sources/project/{id}` - Créer une source (authentifié)

#### Messages
- `GET /api/messages/project/{id}` - Messages d'un projet (authentifié)
- `POST /api/messages/project/{id}` - Créer un message (authentifié)

#### Traductions
- `POST /api/translations/source/{id}` - Créer une traduction (authentifié)

### 4. Configuration des clés JWT

Les clés JWT sont stockées dans :
- Clé privée : `config/jwt/private.pem`
- Clé publique : `config/jwt/public.pem`

**Important :** Ces fichiers sont dans `.gitignore` et ne doivent pas être commités.

### 5. Variables d'environnement

Ajoutez ces variables à votre fichier `.env.local` :

```env
JWT_SECRET_KEY=%kernel.project_dir%/config/jwt/private.pem
JWT_PUBLIC_KEY=%kernel.project_dir%/config/jwt/public.pem
JWT_PASSPHRASE=c12e3d4fcf3a2f4ee93e1c0feb84bffe1b8b45f8d1fe3c2254475e519935ebb4
```

### 6. CORS

CORS est configuré pour permettre les appels depuis n'importe quelle origine en développement.
En production, modifiez `config/packages/nelmio_cors.yaml` pour spécifier les domaines autorisés.

### 7. Sécurité

- Tous les endpoints API (sauf login) nécessitent une authentification
- Les tokens JWT expirent après 1 heure (3600 secondes)
- Les mots de passe sont hashés avec l'algorithme par défaut de Symfony
- CORS est configuré pour les appels cross-origin

### 8. Gestion des erreurs

- `401 Unauthorized` : Token manquant ou invalide
- `403 Forbidden` : Accès refusé (rôles insuffisants)
- `400 Bad Request` : Données invalides
- `404 Not Found` : Ressource non trouvée

### 9. Exemple d'utilisation complète

```javascript
// 1. Connexion
const loginResponse = await fetch('/api/login', {
    method: 'POST',
    headers: {
        'Content-Type': 'application/json',
    },
    body: JSON.stringify({
        email: 'votre@email.com',
        password: 'votre_mot_de_passe'
    })
});

const { token } = await loginResponse.json();

// 2. Utilisation du token pour les appels API
const projectsResponse = await fetch('/api/projects', {
    headers: {
        'Authorization': `Bearer ${token}`,
        'Content-Type': 'application/json',
    }
});

const projects = await projectsResponse.json();
```

Votre API est maintenant sécurisée ! 🔒


