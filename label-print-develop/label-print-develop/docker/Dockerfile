FROM richarvey/nginx-php-fpm:latest
LABEL maintainer="Alex Abaev <aabaev@leadteam.pro>"

RUN apk update && apk upgrade
RUN apk add --no-cache cups-client
RUN mkdir -p /etc/cups
COPY . /var/www/html/

EXPOSE 8080

WORKDIR "/var/www/html"
CMD ["/start.sh"]
