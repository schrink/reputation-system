#!/bin/bash

# Generate SSL certificates for development
openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
    -keyout docker/ssl/apexfusion.test-key.pem \
    -out docker/ssl/apexfusion.test.pem \
    -subj "/C=US/ST=State/L=City/O=Apex Fusion/CN=*.apexfusion.test" \
    -addext "subjectAltName=DNS:apexfusion.test,DNS:*.apexfusion.test,DNS:developers.apexfusion.test,DNS:reputation.apexfusion.test,DNS:apps.apexfusion.test,DNS:sockets.apexfusion.test"

echo "SSL certificates generated successfully!"
echo "Files created:"
echo "- docker/ssl/apexfusion.test.pem"
echo "- docker/ssl/apexfusion.test-key.pem"
