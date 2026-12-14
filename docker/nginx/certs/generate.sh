#!/bin/sh
set -eu

DIR=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)

openssl req -x509 -nodes -newkey rsa:2048 -days 3650 \
    -keyout "$DIR/server.key" \
    -out "$DIR/server.crt" \
    -subj "/CN=localhost" \
    -addext "subjectAltName=DNS:localhost,IP:127.0.0.1"
