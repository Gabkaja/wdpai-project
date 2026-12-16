FROM nginx:stable-alpine

COPY docker/nginx/nginx.conf /etc/nginx/templates/default.conf.template

# Generate self-signed cert if missing (e.g. fresh clone without server.key)
RUN mkdir -p /etc/nginx/certs && apk add --no-cache openssl && if [ ! -f /etc/nginx/certs/server.key ]; then \
    openssl req -x509 -nodes -newkey rsa:2048 -days 3650 \
        -keyout /etc/nginx/certs/server.key \
        -out /etc/nginx/certs/server.crt \
        -subj "/CN=localhost" \
        -addext "subjectAltName=DNS:localhost,IP:127.0.0.1"; \
    fi

COPY docker/nginx/certs/ /etc/nginx/certs/
WORKDIR /app
