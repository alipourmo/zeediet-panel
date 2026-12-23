FROM docker.arvancloud.ir/library/php:8.3-cli
RUN docker-php-ext-install -j4 pdo_mysql bcmath
WORKDIR /app
COPY docker/php/entrypoint.sh /usr/local/bin/zeediet-entrypoint
RUN sed -i 's/\r$//' /usr/local/bin/zeediet-entrypoint && chmod +x /usr/local/bin/zeediet-entrypoint
ENTRYPOINT ["/usr/local/bin/zeediet-entrypoint"]
