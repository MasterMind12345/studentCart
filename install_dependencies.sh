#!/bin/bash

# Script d'installation des dépendances pour le projet de cartes étudiantes

# Couleurs pour les messages
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Fonction pour vérifier si une commande existe
command_exists() {
    command -v "$1" >/dev/null 2>&1
}

# Vérifier si on est en root
if [ "$(id -u)" -ne 0 ]; then
    echo -e "${YELLOW}Attention: Ce script nécessite des privilèges root pour installer certains paquets${NC}"
    read -p "Voulez-vous continuer? (y/n) " -n 1 -r
    echo
    if [[ ! $REPLY =~ ^[Yy]$ ]]; then
        exit 1
    fi
fi

# Mettre à jour les paquets
echo -e "${GREEN}[1/8] Mise à jour des paquets système...${NC}"
if command_exists apt-get; then
    sudo apt-get update && sudo apt-get upgrade -y
elif command_exists yum; then
    sudo yum update -y
elif command_exists dnf; then
    sudo dnf update -y
else
    echo -e "${RED}Gestionnaire de paquets non reconnu. Mise à jour système ignorée.${NC}"
fi

# Installer les dépendances système
echo -e "${GREEN}[2/8] Installation des dépendances système...${NC}"
if command_exists apt-get; then
    sudo apt-get install -y \
        php \
        php-cli \
        php-mysql \
        php-zip \
        php-gd \
        php-xml \
        php-mbstring \
        apache2 \
        mysql-server \
        git \
        unzip \
        libapache2-mod-php
elif command_exists yum; then
    sudo yum install -y \
        php \
        php-cli \
        php-mysqlnd \
        php-zip \
        php-gd \
        php-xml \
        php-mbstring \
        httpd \
        mariadb-server \
        git \
        unzip
elif command_exists dnf; then
    sudo dnf install -y \
        php \
        php-cli \
        php-mysqlnd \
        php-zip \
        php-gd \
        php-xml \
        php-mbstring \
        httpd \
        mariadb-server \
        git \
        unzip
else
    echo -e "${RED}Gestionnaire de paquets non reconnu. Installation des dépendances système ignorée.${NC}"
fi

# Installer Composer
echo -e "${GREEN}[3/8] Installation de Composer...${NC}"
if ! command_exists composer; then
    EXPECTED_CHECKSUM="$(php -r 'copy("https://composer.github.io/installer.sig", "php://stdout");')"
    php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
    ACTUAL_CHECKSUM="$(php -r "echo hash_file('sha384', 'composer-setup.php');")"

    if [ "$EXPECTED_CHECKSUM" != "$ACTUAL_CHECKSUM" ]; then
        echo -e "${RED}Erreur: Checksum de Composer invalide${NC}"
        rm composer-setup.php
        exit 1
    fi

    php composer-setup.php --quiet
    rm composer-setup.php
    sudo mv composer.phar /usr/local/bin/composer
    echo -e "${GREEN}Composer installé avec succès${NC}"
else
    echo -e "${YELLOW}Composer est déjà installé${NC}"
fi

# Installer les dépendances PHP avec Composer
echo -e "${GREEN}[4/8] Installation des dépendances PHP...${NC}"
if [ -f "composer.json" ]; then
    composer install --no-dev --optimize-autoloader
    echo -e "${GREEN}Dépendances PHP installées avec succès${NC}"
else
    echo -e "${RED}Erreur: fichier composer.json introuvable${NC}"
    exit 1
fi

# Configurer la base de données
echo -e "${GREEN}[5/8] Configuration de la base de données...${NC}"
if command_exists mysql; then
    echo "Création de la base de données et de l'utilisateur..."
    sudo mysql -e "CREATE DATABASE IF NOT EXISTS iut_carte_etudiant;"
    sudo mysql -e "CREATE USER IF NOT EXISTS 'root'@'localhost' IDENTIFIED BY '';"
    sudo mysql -e "GRANT ALL PRIVILEGES ON iut_carte_etudiant.* TO 'root'@'localhost';"
    sudo mysql -e "FLUSH PRIVILEGES;"
    
    # Créer la table des matricules valides si elle n'existe pas
    sudo mysql iut_carte_etudiant -e "CREATE TABLE IF NOT EXISTS matricules_valides (
        id INT AUTO_INCREMENT PRIMARY KEY,
        matricule VARCHAR(50) NOT NULL UNIQUE
    );"
    echo -e "${GREEN}Base de données configurée${NC}"
else
    echo -e "${RED}Erreur: MySQL/MariaDB non installé${NC}"
fi

# Configurer les permissions
echo -e "${GREEN}[6/8] Configuration des permissions...${NC}"
mkdir -p carteFile
sudo chown -R www-data:www-data carteFile
sudo chmod -R 755 carteFile
echo -e "${GREEN}Permissions configurées${NC}"

# Configurer Apache
echo -e "${GREEN}[7/8] Configuration d'Apache...${NC}"
if command_exists apache2 || command_exists httpd; then
    if [ -f "/etc/apache2/sites-available/000-default.conf" ]; then
        # Ubuntu/Debian
        sudo cp /etc/apache2/sites-available/000-default.conf /etc/apache2/sites-available/carte_etudiant.conf
        sudo sed -i 's|/var/www/html|'$(pwd)'|g' /etc/apache2/sites-available/carte_etudiant.conf
        sudo a2dissite 000-default
        sudo a2ensite carte_etudiant
    elif [ -f "/etc/httpd/conf/httpd.conf" ]; then
        # CentOS/RHEL
        sudo cp /etc/httpd/conf/httpd.conf /etc/httpd/conf/httpd.conf.bak
        sudo sed -i 's|DocumentRoot "/var/www/html"|DocumentRoot "'$(pwd)'"|g' /etc/httpd/conf/httpd.conf
    fi
    
    # Activer le module rewrite
    if command_exists a2enmod; then
        sudo a2enmod rewrite
    fi
    
    # Redémarrer Apache
    if command_exists systemctl; then
        sudo systemctl restart apache2 || sudo systemctl restart httpd
    else
        sudo service apache2 restart || sudo service httpd restart
    fi
    echo -e "${GREEN}Apache configuré${NC}"
else
    echo -e "${RED}Erreur: Apache non installé${NC}"
fi

# Finalisation
echo -e "${GREEN}[8/8] Installation terminée!${NC}"
echo -e "${YELLOW}Points à vérifier manuellement:${NC}"
echo "1. Vérifiez que le fichier db.php contient les bonnes informations de connexion à la base de données"
echo "2. Ajoutez des matricules valides dans la table 'matricules_valides'"
echo "3. Assurez-vous que le fichier template.pdf existe dans le répertoire principal"
echo -e "\n${GREEN}Le projet est maintenant accessible via votre navigateur web${NC}"