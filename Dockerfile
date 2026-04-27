FROM hyperf/hyperf:8.4-alpine-v3.21-swoole

LABEL maintainer="Codex" version="1.0" license="MIT"

ARG timezone=America/Sao_Paulo

ENV TIMEZONE=${timezone} \
    APP_ENV=prod \
    SCAN_CACHEABLE=true

RUN set -ex \
    && php -v \
    && php -m \
    && cd /etc/php* \
    && { \
        echo "upload_max_filesize=128M"; \
        echo "post_max_size=128M"; \
        echo "memory_limit=1G"; \
        echo "date.timezone=${TIMEZONE}"; \
    } | tee conf.d/99_overrides.ini \
    && ln -sf /usr/share/zoneinfo/${TIMEZONE} /etc/localtime \
    && echo "${TIMEZONE}" > /etc/timezone \
    && rm -rf /var/cache/apk/* /tmp/* /usr/share/man

WORKDIR /opt/www

COPY . /opt/www

RUN composer install --no-interaction --prefer-dist -o

EXPOSE 9501

CMD ["php", "/opt/www/bin/hyperf.php", "start"]
