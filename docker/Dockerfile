FROM php:8.3-cli

# ───────────────────────────────────────────
# System Dependencies
# ───────────────────────────────────────────
RUN apt-get update && apt-get install -y \
    git \
    curl \
    zip \
    unzip \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    libpq-dev \
    libicu-dev \
    supervisor \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install \
    pdo \
    pdo_mysql \
    mbstring \
    exif \
    pcntl \
    bcmath \
    gd \
    zip \
    intl \
    opcache \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# ───────────────────────────────────────────
# PHP Configuration
# ───────────────────────────────────────────
RUN mv "$PHP_INI_DIR/php.ini-development" "$PHP_INI_DIR/php.ini"
RUN echo "upload_max_filesize=64M" >> "$PHP_INI_DIR/php.ini" \
    && echo "post_max_size=64M" >> "$PHP_INI_DIR/php.ini" \
    && echo "memory_limit=512M" >> "$PHP_INI_DIR/php.ini"

# ───────────────────────────────────────────
# Composer (Latest)
# ───────────────────────────────────────────
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# ───────────────────────────────────────────
# Node.js 20 LTS + npm
# ───────────────────────────────────────────
RUN curl -fsSL https://deb.nodesource.com/setup_20.x | bash - \
    && apt-get install -y nodejs \
    && npm install -g npm@latest \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# ───────────────────────────────────────────
# Working Directory
# ───────────────────────────────────────────
WORKDIR /var/www/html

EXPOSE 8000 5173

# Keep the container running
CMD ["tail", "-f", "/dev/null"]
