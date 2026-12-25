FROM alpine
RUN apk update && apk add php composer php-zip php-dom php-tokenizer \
    php-xmlwriter php-xml php-simplexml bash neovim git nginx php-fpm \
    supervisor php-pdo_mysql php-curl php-ctype php-fileinfo php-session
ADD predict-api /predict-api
RUN chown -R nobody:nobody /predict-api/storage /predict-api/bootstrap/cache
ADD conf/nginx/predict-api.conf /etc/nginx/http.d/predict-api.conf
RUN rm /etc/nginx/http.d/default.conf
ADD conf/supervisor/predict-api.ini /etc/supervisor.d/predict-api.ini
ADD entrypoint.sh /entrypoint.sh

EXPOSE 80
ENTRYPOINT ["/entrypoint.sh"]
CMD ["supervisord", "-n", "-c", "/etc/supervisord.conf"]
