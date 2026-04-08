# Image de base : PHP avec Apache (nécessaire pour exécuter save.php)
# Note : on utilise php:apache car Nginx seul ne peut pas exécuter PHP.
# Le serveur Apache intégré joue le rôle de serveur web (comme Nginx).
FROM php:8.2-apache

# Exposer le port 80 (port interne du conteneur)
EXPOSE 80

# Copier le fichier du jeu dans le répertoire web d'Apache
COPY index.html /var/www/html/

# Créer le dossier data et y copier save.php + results.json
# Ces fichiers seront initialisés dans l'image, puis persistés via le volume
RUN mkdir -p /var/www/html/data

COPY save.php    /var/www/html/data/
COPY results.json /var/www/html/data/

# Donner les droits en écriture à Apache sur le dossier data
RUN chown -R www-data:www-data /var/www/html/data \
    && chmod -R 775 /var/www/html/data
