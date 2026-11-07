FROM alpine:3.21

RUN apk add --no-cache php83 php83-pdo php83-pdo_pgsql \
    php83-mbstring php83-openssl php83-session

COPY crontab /etc/crontabs/root

CMD ["crond", "-f", "-l", "2"]
