FROM alpine
RUN apk update && apk add php composer php-zip php-dom php-tokenizer \
    php-xmlwriter php-xml php-simplexml bash neovim git nginx php-fpm \
    supervisor php-pdo_mysql php-curl php-ctype php-fileinfo php-session

# Install dependencies first, so this layer is reused until composer.lock changes
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY predict-api/composer.json predict-api/composer.lock /predict-api/
RUN composer install --working-dir=/predict-api --no-dev --no-interaction \
    --no-progress --no-scripts --no-autoloader && composer clear-cache

ADD predict-api /predict-api
RUN composer dump-autoload --working-dir=/predict-api --no-dev --optimize
RUN chown -R nobody:nobody /predict-api/storage /predict-api/bootstrap/cache
ADD conf/nginx/predict-api.conf /etc/nginx/http.d/predict-api.conf
RUN rm /etc/nginx/http.d/default.conf
ADD conf/supervisor/predict-api.ini /etc/supervisor.d/predict-api.ini
ADD entrypoint.sh /entrypoint.sh

EXPOSE 80
ENTRYPOINT ["/entrypoint.sh"]
CMD ["supervisord", "-n", "-c", "/etc/supervisord.conf"]
