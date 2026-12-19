#!/bin/bash
# Optional: queue worker (not required for default RedStock flow).
# Run as: chmod +x ./railway/run-worker.sh && sh ./railway/run-worker.sh
set -e

php artisan queue:work --verbose --tries=3 --timeout=90
