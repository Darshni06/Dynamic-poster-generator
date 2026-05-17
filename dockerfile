FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    nodejs npm wget gnupg ca-certificates \
    fonts-liberation libasound2 libatk-bridge2.0-0 libatk1.0-0 \
    libc6 libcairo2 libcups2 libdbus-1-3 libexpat1 libfontconfig1 \
    libgbm1 libgcc1 libglib2.0-0 libgtk-3-0 libnspr4 libnss3 \
    libpango-1.0-0 libpangocairo-1.0-0 libstdc++6 libx11-6 \
    libx11-xcb1 libxcb1 libxcomposite1 libxcursor1 libxdamage1 \
    libxext6 libxfixes3 libxi6 libxrandr2 libxrender1 libxss1 \
    libxtst6 lsb-release xdg-utils libgd-dev libzip-dev zip unzip \
    && docker-php-ext-install gd zip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --optimize-autoloader --ignore-platform-reqs
RUN npm install

# Force Puppeteer to install Chrome into /root/.cache (where root can access it)
# AND tell browser.cjs to look there too at runtime
ENV PUPPETEER_CACHE_DIR=/root/.cache/puppeteer
RUN npx puppeteer browsers install chrome

# Verify it installed correctly
RUN ls /root/.cache/puppeteer/chrome/

# Give www-data read+execute access to the entire cache folder
RUN chmod -R 755 /root/.cache/puppeteer \
    && chmod -R o+rx /root /root/.cache /root/.cache/puppeteer

ENV CHROMIUM_PATH=/root/.cache/puppeteer
RUN node -e "const {executablePath}=require('puppeteer');console.log('Chrome at:',executablePath())"

RUN mkdir -p output uploads && chmod 777 output uploads
RUN a2enmod rewrite
ENV APACHE_DOCUMENT_ROOT /var/www/html

EXPOSE 80
CMD ["apache2-foreground"]