FROM php:8.2-apache

# Install system dependencies for Puppeteer + PHP extensions
RUN apt-get update && apt-get install -y \
    nodejs \
    npm \
    wget \
    gnupg \
    ca-certificates \
    fonts-liberation \
    libasound2 \
    libatk-bridge2.0-0 \
    libatk1.0-0 \
    libc6 \
    libcairo2 \
    libcups2 \
    libdbus-1-3 \
    libexpat1 \
    libfontconfig1 \
    libgbm1 \
    libgcc1 \
    libglib2.0-0 \
    libgtk-3-0 \
    libnspr4 \
    libnss3 \
    libpango-1.0-0 \
    libpangocairo-1.0-0 \
    libstdc++6 \
    libx11-6 \
    libx11-xcb1 \
    libxcb1 \
    libxcomposite1 \
    libxcursor1 \
    libxdamage1 \
    libxext6 \
    libxfixes3 \
    libxi6 \
    libxrandr2 \
    libxrender1 \
    libxss1 \
    libxtst6 \
    lsb-release \
    xdg-utils \
    libgd-dev \
    libzip-dev \
    zip \
    unzip \
    && docker-php-ext-install gd zip \
    && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory
WORKDIR /var/www/html

# Copy project files
COPY . .

# Install PHP dependencies
RUN composer install --no-dev --optimize-autoloader --ignore-platform-reqs

# Install Node.js dependencies (Puppeteer)
RUN npm install

# Install Puppeteer Chrome as www-data (same user Apache runs as)
USER www-data
RUN npx puppeteer browsers install chrome
USER root

# Copy chrome binary to /usr/local/bin so ALL users can access it
RUN CHROME=$(node -e "const {executablePath}=require('puppeteer');console.log(executablePath())") \
    && echo "Chrome at: $CHROME" \
    && cp "$CHROME" /usr/local/bin/chromium \
    && chmod 755 /usr/local/bin/chromium \
    && /usr/local/bin/chromium --version --no-sandbox

ENV CHROMIUM_PATH=/usr/local/bin/chromium

# Set permissions for output/uploads dirs
RUN mkdir -p output uploads && chmod 777 output uploads

# Apache config
RUN a2enmod rewrite
ENV APACHE_DOCUMENT_ROOT /var/www/html

EXPOSE 80
CMD ["apache2-foreground"]