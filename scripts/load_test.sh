#!/usr/bin/env bash
# PLANIFY — smoke/load probe script (Phase 4 slice 15).
# Hits the health + auth surfaces to verify the API answers under sequential load.
# Usage: ./scripts/load_test.sh [base_url] [iterations]
BASE="${1:-http://localhost:8080}"
ITER="${2:-50}"
COUNT=0
while [ "$COUNT" -lt "$ITER" ]; do
  CODE=$(curl -s -o /dev/null -w '%{http_code}' -X POST "$BASE/api/v1/auth/login" \
    -H 'Content-Type: application/json' \
    -d '{"identity":"perf-probe@example.com","password":"not-a-real-password"}' || echo "000")
  echo "login $COUNT -> $CODE"
  COUNT=$((COUNT + 1))
done
echo "PROBE_DONE"
