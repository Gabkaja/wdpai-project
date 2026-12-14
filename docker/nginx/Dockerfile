FROM nginx:stable-alpine

COPY docker/nginx/nginx.conf /etc/nginx/templates/default.conf.template
COPY docker/nginx/certs/ /etc/nginx/certs/
WORKDIR /app
