# SSL Certificates for Development

This directory contains self-signed SSL certificates for development purposes.

## Files

- `apexfusion.test.pem` - SSL certificate
- `apexfusion.test-key.pem` - Private key
- `generate-ssl.sh` - Script to regenerate certificates

## Supported Domains

The SSL certificate supports the following domains:

- `apexfusion.test`
- `*.apexfusion.test`
- `developers.apexfusion.test`
- `reputation.apexfusion.test`
- `apps.apexfusion.test`
- `sockets.apexfusion.test`

## Regenerating Certificates

If you need to regenerate the certificates, run:

```bash
./docker/ssl/generate-ssl.sh
```

## Browser Setup

Since these are self-signed certificates, you'll need to:

1. Accept the security warning in your browser
2. Or add the certificate to your browser's trusted certificates

## Host File Setup

Add these entries to your `/etc/hosts` file:

```
127.0.0.1 developers.apexfusion.test
127.0.0.1 reputation.apexfusion.test
127.0.0.1 apps.apexfusion.test
127.0.0.1 sockets.apexfusion.test
```

Or for remote access, replace `127.0.0.1` with your server's IP address.
