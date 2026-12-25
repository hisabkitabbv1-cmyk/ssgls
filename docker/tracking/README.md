# Traccar for Track Live

Track Live uses Traccar Server unchanged. Drivers report through **Traccar Client**;
InvoiceShelf talks to Traccar's private REST API. Traccar Manager is a viewing app,
not the driver reporting app.

## Local setup

1. Copy `.env.example` to `.env` and set a long random `TRACCAR_DB_PASSWORD`.
2. Start the isolated stack:

   ```bash
   docker compose --env-file docker/tracking/.env \
     -f docker/tracking/docker-compose.yml up -d
   ```

3. Open `http://127.0.0.1:8082` and register the first user. On Traccar 6.18,
   the first registered user becomes administrator; there is no pre-created user
   in a fresh database. Use a strong password, then create a dedicated non-admin
   service user with an unlimited device allowance (`deviceLimit = -1`) and
   access to positions/reports. Do not use the administrator in InvoiceShelf.
4. For InvoiceShelf running natively, set:

   ```dotenv
   TRACCAR_API_URL=http://127.0.0.1:8082
   TRACCAR_ALLOWED_PRIVATE_HOST=http://127.0.0.1:8082
   TRACCAR_API_USERNAME=tracking-service@example.com
   TRACCAR_API_PASSWORD=use-the-service-account-password
   TRACCAR_INGEST_URL=http://YOUR-LAN-IP:5055
   ```

   Use `TRACCAR_API_TOKEN` instead of username/password when a scoped Traccar
   access token is preferred. Never expose either value to the SPA.
5. Run the module migration and synchronize abilities:

   ```bash
   php artisan module:migrate LrReceipts --force
   php artisan modules:sync-abilities
   php artisan roles:apply-preset-defaults
   ```

6. In **Dispatch Board → Track Live → Tracking devices**, register the driver
   phone. Enter the displayed server URL and device ID in Traccar Client, grant
   precise/background location access, and start reporting. Start with a
   30-second interval. On Android, disable aggressive battery optimization for
   Traccar Client and test reboot/offline behavior on the actual device.
7. Start tracking for an untracked Lorry trip. All linked LRs share its marker.

A phone on the same Wi-Fi can use the computer's LAN address on port `5055`.
A remote phone cannot reach localhost; production requires public HTTPS.

## InvoiceShelf in Docker

Attach the PHP container to the private tracking network:

```bash
docker network connect invoiceshelf-tracking-backend YOUR_PHP_CONTAINER
```

Then use `TRACCAR_API_URL=http://traccar:8082` and
`TRACCAR_ALLOWED_PRIVATE_HOST=http://traccar:8082`. Reconnect after recreating
the PHP container, or attach the same network in the production Compose file.

## Reverse-geocoded addresses

Track Live displays addresses on Lorry cards and links coordinates to an external
map; it does not embed map tiles. The Compose file enables Traccar's Nominatim
geocoder, reuses an address within 500 metres, and passes the address through the
existing positions API. Replace the example contact in
`TRACCAR_GEOCODER_REQUEST_HEADERS` with an administrator email. The public
Nominatim service permits at most one request per second, has no availability
guarantee, and requires caching and OpenStreetMap attribution; use it only for a
small, low-volume pilot. Set `TRACCAR_GEOCODER_URL` to a self-hosted or commercial
provider for a larger fleet. If geocoding fails, cards retain coordinates and the
Open in Maps link.

## Production HTTPS

Keep `8082` on localhost/private Docker networking. Do not publish MySQL or the
full Traccar protocol range. Terminate TLS at the production reverse proxy for a
dedicated ingestion hostname on port 443 and proxy to Traccar on `5055`. Set
`TRACCAR_INGEST_URL=https://track-ingest.example.com`. Restrict any Traccar web
administration endpoint separately with VPN/IP controls.

The OsmAnd ingestion identity is the device ID. Track Live generates a random
identifier and reveals it only to users with **Manage Transport tracking**.
Treat it as a secret; phone GPS is not proof of cargo custody. Use dedicated GPS
hardware when tracking must remain active without the driver's phone.

## Operations

- Back up the `tracking-database` volume and the InvoiceShelf database.
- Monitor container health, disk use, API failures, and stale devices.
- Configure a position-retention policy appropriate for the business before a
  large fleet creates a large positions table.
- Keep address geocoding within the provider's usage policy and monitor failures.
- Upgrade deliberately by changing the pinned Traccar image tag and testing the
  API and one physical phone before rollout.

Stop the stack with `docker compose -f docker/tracking/docker-compose.yml down`.
Do not add `down -v` unless the tracking database should be destroyed.
