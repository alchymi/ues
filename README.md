# 📋 SimplePaste

Un clone ultra minimaliste de Pastebin avec des URLs super courtes.

## ✨ Fonctionnalités

- 📝 Partage de texte via textarea
- 📁 Upload de fichiers
- 🔗 URLs ultra courtes (6 caractères : `abc123`)
- 🎨 Interface minimaliste avec Tailwind CSS
- ⚡ Déploiement rapide (< 30 minutes)

## 🚀 Déploiement sur Coolify

### Option 1 : Git Repository

1. Créez un nouveau dépôt Git et poussez ces fichiers
2. Dans Coolify :
   - Créez une nouvelle application
   - Sélectionnez votre repo Git
   - Type : Docker
   - Dockerfile : `Dockerfile`
   - Port : 80
   - Ajoutez votre domaine

### Option 2 : Deployment Manuel

1. Connectez-vous à votre VPS
2. Créez un dossier pour l'application :
   ```bash
   mkdir -p /var/www/simplepaste
   cd /var/www/simplepaste
   ```

3. Copiez tous les fichiers dans ce dossier

4. Dans Coolify :
   - Créez une nouvelle application
   - Type : Docker Compose
   - Pointez vers le dossier `/var/www/simplepaste`
   - Ajoutez votre domaine

### Option 3 : Sans Docker (Apache/PHP direct)

Si votre VPS a déjà Apache + PHP :

```bash
# Copier les fichiers dans le dossier web
cp index.php .htaccess /var/www/html/votre-domaine/

# Créer le dossier data
mkdir -p /var/www/html/votre-domaine/data
chmod 777 /var/www/html/votre-domaine/data

# Activer mod_rewrite
a2enmod rewrite
systemctl restart apache2
```

## 🎯 Utilisation

### URLs

- Page d'accueil : `https://votre-domaine.com/`
- Voir un paste : `https://votre-domaine.com/abc123`

### Formats d'URL supportés

Les deux formats fonctionnent :
- `https://votre-domaine.com/?id=abc123`
- `https://votre-domaine.com/abc123` (avec .htaccess)

## 📝 Structure des fichiers

```
/
├── index.php           # Fichier principal (front + back)
├── .htaccess          # Configuration Apache pour URLs propres
├── Dockerfile         # Configuration Docker
├── docker-compose.yml # Configuration Docker Compose
└── data/              # Dossier de stockage (créé automatiquement)
    ├── abc123.txt     # Contenu du paste
    └── abc123.meta    # Métadonnées (pour fichiers)
```

## ⚙️ Configuration

Aucune configuration nécessaire ! Tout fonctionne out-of-the-box.

### Variables optionnelles (dans index.php)

```php
$data_dir = __DIR__ . '/data'; // Dossier de stockage
```

## 🔒 Sécurité

⚠️ **Attention** : Cette version est ultra-simple et ne comprend pas :
- Pas d'authentification
- Pas de limitation de taille
- Pas d'expiration automatique
- Pas de protection CSRF
- Pas de rate limiting

Pour un usage en production, considérez d'ajouter :
- Limitation de taille de fichier dans PHP
- Expiration automatique des pastes
- Rate limiting par IP
- Protection contre les uploads malveillants

## 🧪 Test en local

```bash
docker-compose up -d
```

Ouvrez `http://localhost:8080`

## 📦 Technologies

- **Frontend** : HTML + Tailwind CSS (CDN)
- **Backend** : PHP 8.2
- **Serveur** : Apache
- **Stockage** : Système de fichiers

## 🎨 Personnalisation

Le design est dans `index.php`. Modifiez les classes Tailwind pour changer l'apparence :

```php
// Couleurs actuelles
bg-gray-900  // Fond principal
bg-gray-800  // Cartes
bg-blue-600  // Boutons
```

## 🐛 Dépannage

### Les URLs propres ne fonctionnent pas

Vérifiez que `mod_rewrite` est activé :
```bash
a2enmod rewrite
systemctl restart apache2
```

### Erreur de permissions

```bash
chmod -R 777 data/
chown -R www-data:www-data data/
```

### Le fichier n'est pas uploadé

Vérifiez la limite d'upload PHP dans `php.ini` :
```ini
upload_max_filesize = 100M
post_max_size = 100M
```

## 📄 Licence

Libre d'utilisation. Pas de garantie. C'est du code ultra simple ! 😄
