# Apex Faucet Setup Guide

This guide will help you set up the Apex Faucet project on any machine.

## Prerequisites

- Docker
- Docker Compose

## Quick Start

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd apex-faucet
   ```

2. **Set up hosts file**
   Add these entries to your `/etc/hosts` file (Linux/Mac) or `C:\Windows\System32\drivers\etc\hosts` (Windows):
   
   ```
   127.0.0.1 developers.apexfusion.test
   127.0.0.1 reputation.apexfusion.test
   127.0.0.1 apps.apexfusion.test
   127.0.0.1 sockets.apexfusion.test
   ```

   **For remote access:** Replace `127.0.0.1` with your server's IP address.

3. **Start the application**
   ```bash
   docker compose up -d
   ```

4. **Access the application**
   - **Main App:** https://developers.apexfusion.test
   - **Reputation Portal:** https://reputation.apexfusion.test
   - **Apps Portal:** https://apps.apexfusion.test
   - **Mailpit:** http://localhost:3014

## SSL Certificates

The project includes self-signed SSL certificates for development. These are located in `docker/ssl/` and support all the required domains.

### Regenerating SSL Certificates

If needed, you can regenerate the SSL certificates:

```bash
./docker/ssl/generate-ssl.sh
```

### Browser Setup

Since these are self-signed certificates, you'll need to:
1. Accept the security warning in your browser, OR
2. Add the certificate to your browser's trusted certificates

## Services

The application runs the following services:

- **Nginx** - Reverse proxy with SSL termination (ports 80, 443)
- **Laravel** - Main application (internal port 80)
- **MySQL** - Database (port 3312)
- **Redis** - Cache (port 3003)
- **Hardhat Node** - Blockchain development node (port 3005)
- **AFNS** - Apex Fusion Name Service (port 3006)
- **Repscore Services** - Reputation scoring (port 3007)
- **Verification Service** - Verification logic (port 3008)
- **Mailpit** - Email testing (port 3014)

## Logs

To view logs for all services:
```bash
docker compose logs -f
```

To view logs for specific services:
```bash
docker compose logs -f nginx laravel.test mysql
```

## Troubleshooting

### Port Conflicts
If you have port conflicts, stop other services using the same ports:
```bash
sudo systemctl stop nginx  # Stop system nginx if running
sudo systemctl stop apache2  # Stop apache if running
```

### SSL Certificate Issues
If you encounter SSL certificate issues:
1. Regenerate certificates: `./docker/ssl/generate-ssl.sh`
2. Clear browser cache
3. Restart nginx: `docker compose restart nginx`

### Database Issues
If you encounter database issues:
```bash
docker compose down -v  # This will remove volumes
docker compose up -d    # This will recreate everything
```

## Development

### Environment Variables
The application uses environment variables defined in `.env`. Key variables:
- `APP_URL` - Main application URL
- `REP_DOMAIN` - Reputation domain
- `APPS_DOMAIN` - Apps domain

### Hot Reload
The application supports hot reload for development. Changes to code will be reflected immediately.

## Production Deployment

For production deployment:
1. Replace self-signed certificates with real SSL certificates
2. Update environment variables for production
3. Use production-grade database settings
4. Configure proper backup strategies

## Support

If you encounter issues:
1. Check the logs: `docker compose logs -f`
2. Verify all services are running: `docker compose ps`
3. Check port availability: `netstat -tlnp | grep :80`
