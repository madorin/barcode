# The floor PHP by default, so nothing newer slips in; CI builds it for each version it tests. zbar gives zbarimg
# to the live suite, which reads images through ImageMagick and needs its coders, which zbar alone does not pull in;
# zxing gives ZXingReader, for Data Matrix, PDF417 and Aztec Code, which zbar does not read.
ARG PHP=8.4
FROM php:${PHP}-cli-alpine

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN apk add --no-cache git unzip zbar imagemagick zxing
