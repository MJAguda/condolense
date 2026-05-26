#!/usr/bin/env bash
# Run as root on a fresh Ubuntu 22.04 Oracle Cloud VM:
#   wget https://raw.githubusercontent.com/<you>/condolense/main/scripts/bootstrap-server.sh
#   sudo bash bootstrap-server.sh
set -euo pipefail

APP_DIR=/var/www/condolense
DEPLOY_USER=deploy
PHP_VERSION=8.4

echo "=== 1. System update ==="
apt-get update -y
apt-get upgrade -y
apt-get install -y curl git unzip zip ufw

echo "=== 2. PHP ${PHP_VERSION} ==="
add-apt-repository -y ppa:ondrej/php
apt-get update -y
apt-get install -y \
    php${PHP_VERSION}-fpm \
    php${PHP_VERSION}-cli \
    php${PHP_VERSION}-mbstring \
    php${PHP_VERSION}-xml \
    php${PHP_VERSION}-bcmath \
    php${PHP_VERSION}-curl \
    php${PHP_VERSION}-mysql \
    php${PHP_VERSION}-redis \
    php${PHP_VERSION}-intl \
    php${PHP_VERSION}-zip \
    php${PHP_VERSION}-gd \
    php${PHP_VERSION}-tokenizer

echo "=== 3. Nginx ==="
apt-get install -y nginx
systemctl enable nginx

echo "=== 4. MySQL ==="
apt-get install -y mysql-server
systemctl enable mysql
# Secure and create app database + user
DB_PASS=$(openssl rand -base64 24)
mysql -e "CREATE DATABASE IF NOT EXISTS condolense CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -e "CREATE USER IF NOT EXISTS 'condolense'@'localhost' IDENTIFIED BY '${DB_PASS}';"
mysql -e "GRANT ALL PRIVILEGES ON condolense.* TO 'condolense'@'localhost';"
mysql -e "FLUSH PRIVILEGES;"
echo "DB password: ${DB_PASS}" >> /root/credentials.txt
chmod 600 /root/credentials.txt
echo "MySQL credentials saved to /root/credentials.txt"

echo "=== 5. Composer ==="
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

echo "=== 6. Node.js 22 LTS ==="
curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
apt-get install -y nodejs

echo "=== 7. Deploy user ==="
useradd -m -s /bin/bash ${DEPLOY_USER} || true
mkdir -p /home/${DEPLOY_USER}/.ssh
cp /root/.ssh/authorized_keys /home/${DEPLOY_USER}/.ssh/authorized_keys
chown -R ${DEPLOY_USER}:${DEPLOY_USER} /home/${DEPLOY_USER}/.ssh
chmod 700 /home/${DEPLOY_USER}/.ssh
chmod 600 /home/${DEPLOY_USER}/.ssh/authorized_keys
# Allow deploy user to reload php-fpm and nginx without password
echo "${DEPLOY_USER} ALL=(ALL) NOPASSWD: /usr/bin/systemctl reload php${PHP_VERSION}-fpm, /usr/bin/systemctl reload nginx" \
    >> /etc/sudoers.d/deploy
chmod 440 /etc/sudoers.d/deploy

echo "=== 8. App directory ==="
mkdir -p ${APP_DIR}
chown -R ${DEPLOY_USER}:www-data ${APP_DIR}
chmod -R 755 ${APP_DIR}

echo "=== 9. Nginx site config ==="
# Replace <YOUR_DOMAIN> with your IP-based domain, e.g. 1-2-3-4.sslip.io
cat > /etc/nginx/sites-available/condolense <<'NGINX'
server {
    listen 80;
    server_name _;

    root /var/www/condolense/public;
    index index.php;

    client_max_body_size 20M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/phpPHP_VER-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }

    gzip on;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml;
}
NGINX

sed -i "s/phpPHP_VER/${PHP_VERSION}/g" /etc/nginx/sites-available/condolense
ln -sf /etc/nginx/sites-available/condolense /etc/nginx/sites-enabled/condolense
rm -f /etc/nginx/sites-enabled/default
nginx -t
systemctl reload nginx

echo "=== 10. Certbot (Let's Encrypt) ==="
apt-get install -y certbot python3-certbot-nginx
echo "Run this after deployment to enable HTTPS:"
echo "  certbot --nginx -d <your-ip>.sslip.io --non-interactive --agree-tos -m your@email.com"

echo "=== 11. Firewall ==="
ufw default deny incoming
ufw default allow outgoing
ufw allow ssh
ufw allow 'Nginx Full'
echo "y" | ufw enable

echo "=== 12. Oracle Cloud firewall (iptables) ==="
# Oracle adds its own iptables rules that block ports 80/443 even after ufw
iptables -I INPUT -p tcp --dport 80 -j ACCEPT
iptables -I INPUT -p tcp --dport 443 -j ACCEPT
apt-get install -y iptables-persistent
netfilter-persistent save

echo ""
echo "=============================="
echo " Bootstrap complete!"
echo " DB creds: /root/credentials.txt"
echo " Next: push your code and let GitHub Actions deploy it."
echo "=============================="
