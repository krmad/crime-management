#!/usr/bin/env bash
set -euo pipefail

usage() {
    cat <<'USAGE'
Usage: scripts/simulate-gunshot.sh <sensor-key> [latitude] [longitude] [confidence] [base-url]

Sends a simulated gunshot detection through the public ingestion API.

Arguments:
  sensor-key   Plaintext sensor API key (prefix.secret)
  latitude     Detection latitude (default: 9.0320)
  longitude    Detection longitude (default: 38.7469)
  confidence   Detection confidence between 0 and 1 (default: 0.9)
  base-url     Application base URL (default: APP_URL or http://localhost:8000)
USAGE
}

if [[ "${1:-}" == "-h" || "${1:-}" == "--help" ]]; then
    usage
    exit 0
fi

SENSOR_KEY="${1:-}"
if [[ -z "$SENSOR_KEY" ]]; then
    usage >&2
    exit 1
fi

LATITUDE="${2:-9.0320}"
LONGITUDE="${3:-38.7469}"
CONFIDENCE="${4:-0.9}"
BASE_URL="${5:-${APP_URL:-http://localhost:8000}}"
DETECTED_AT="$(date -u +"%Y-%m-%dT%H:%M:%SZ")"

curl --fail-with-body --silent --show-error \
    -X POST "${BASE_URL%/}/api/v1/gunshots" \
    -H "Accept: application/json" \
    -H "Content-Type: application/json" \
    -H "X-Sensor-Key: ${SENSOR_KEY}" \
    --data "{\"detected_at\":\"${DETECTED_AT}\",\"latitude\":${LATITUDE},\"longitude\":${LONGITUDE},\"confidence\":${CONFIDENCE}}"

printf '\n'
