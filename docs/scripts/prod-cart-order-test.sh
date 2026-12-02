#!/usr/bin/env bash
# Production smoke test: login → multi-vendor cart → checkout → place order → show order
# Usage:
#   ./docs/scripts/prod-cart-order-test.sh
#   TOKEN='eyJ...' ./docs/scripts/prod-cart-order-test.sh
#   PHONE=9876543210 OTP=xxxxxx ./docs/scripts/prod-cart-order-test.sh
#
# Base URL: https://api.brushandrollers.com/api/v1

set -euo pipefail

BASE="${BASE_URL:-https://api.brushandrollers.com/api/v1}"
PHONE="${PHONE:-9876543210}"
PRODUCT_A_ID="${PRODUCT_A_ID:-40}"
VARIANT_A_ID="${VARIANT_A_ID:-35}"
PRODUCT_B_ID="${PRODUCT_B_ID:-39}"
VARIANT_B_ID="${VARIANT_B_ID:-34}"

json() { python3 -m json.tool 2>/dev/null || cat; }
extract() { python3 -c "import sys,json; d=json.load(sys.stdin); print($1)"; }

echo "== Base: $BASE =="

if [[ -z "${TOKEN:-}" ]]; then
  if [[ -z "${OTP:-}" ]]; then
    echo
    echo "1) Request OTP"
    LOGIN=$(curl -sS -X POST "$BASE/auth/login" \
      -H 'Accept: application/json' -H 'Content-Type: application/json' \
      -d "{\"phone\":\"$PHONE\"}")
    echo "$LOGIN" | json
    SESSION_ID=$(echo "$LOGIN" | extract "d.get('session_id','')")
    if [[ -z "$SESSION_ID" ]]; then
      echo "Login failed — no session_id. Aborting."
      exit 1
    fi
    echo
    echo "OTP sent to $PHONE. Re-run with:"
    echo "  PHONE=$PHONE OTP=<code_from_sms> SESSION_ID=$SESSION_ID $0"
    echo "Or paste an existing app token:"
    echo "  TOKEN='<jwt>' $0"
    exit 0
  fi

  SESSION_ID="${SESSION_ID:-}"
  if [[ -z "$SESSION_ID" ]]; then
    echo "SESSION_ID is required with OTP (from login response)."
    exit 1
  fi

  echo
  echo "2) Verify OTP"
  VERIFY=$(curl -sS -X POST "$BASE/auth/verify-otp" \
    -H 'Accept: application/json' -H 'Content-Type: application/json' \
    -d "{\"phone\":\"$PHONE\",\"otp\":\"$OTP\",\"session_id\":\"$SESSION_ID\",\"role\":\"customer\"}")
  echo "$VERIFY" | json
  TOKEN=$(echo "$VERIFY" | extract "d.get('access_token') or d.get('token') or (d.get('data') or {}).get('access_token') or ''")
  if [[ -z "$TOKEN" ]]; then
    echo "Could not get access_token from verify-otp response."
    exit 1
  fi
fi

AUTH=(-H "Authorization: Bearer $TOKEN" -H 'Accept: application/json' -H 'Content-Type: application/json')

echo
echo "3) Clear cart items (best-effort) — GET cart"
CART=$(curl -sS "${AUTH[@]}" "$BASE/customer/cart")
echo "$CART" | json | head -n 80

echo
echo "4) Add product A (vendor Sybil Cross) product_id=$PRODUCT_A_ID variant_id=$VARIANT_A_ID"
ADD_A=$(curl -sS -X POST "${AUTH[@]}" "$BASE/customer/cart" \
  -d "{\"product_id\":$PRODUCT_A_ID,\"variant_id\":$VARIANT_A_ID,\"quantity\":1}")
echo "$ADD_A" | json

echo
echo "5) Add product B (different vendor Paint Wale) product_id=$PRODUCT_B_ID variant_id=$VARIANT_B_ID"
ADD_B=$(curl -sS -X POST "${AUTH[@]}" "$BASE/customer/cart" \
  -d "{\"product_id\":$PRODUCT_B_ID,\"variant_id\":$VARIANT_B_ID,\"quantity\":1}")
echo "$ADD_B" | json
# Expect 201 — NOT 409 different_vendor

echo
echo "6) GET cart (expect summary.vendor_count >= 2 and summary.vendors[])"
CART2=$(curl -sS "${AUTH[@]}" "$BASE/customer/cart")
echo "$CART2" | json | head -n 120
echo "$CART2" | python3 -c "
import sys,json
j=json.load(sys.stdin)
s=j.get('summary') or {}
print('--- CHECK ---')
print('vendor_count:', s.get('vendor_count'))
print('vendors len:', len(s.get('vendors') or []))
print('delivery_charge:', s.get('delivery_charge'))
print('grand_total:', s.get('grand_total'))
print('vendor_label:', s.get('vendor_label'))
"

echo
echo "7) Checkout preview"
curl -sS "${AUTH[@]}" "$BASE/customer/cart/checkout" | json | head -n 120

echo
echo "8) Place order (COD — avoids Razorpay)"
ORDER=$(curl -sS -X POST "${AUTH[@]}" "$BASE/customer/orders" \
  -d '{
    "shipping_address": "Prod curl test, Mumbai, 400001",
    "shipping_phone": "'"$PHONE"'",
    "payment_method": "cod",
    "notes": "curl smoke test multi-vendor"
  }')
echo "$ORDER" | json | head -n 160

echo "$ORDER" | python3 -c "
import sys,json
j=json.load(sys.stdin)
d=j.get('data') or {}
print('--- ORDER CHECK ---')
print('http message:', j.get('message'))
print('parent id:', d.get('id'))
print('group_number:', d.get('group_number') or d.get('order_number'))
print('vendor_count:', d.get('vendor_count'))
print('vendors:', [(v.get('sub_order_number'), v.get('vendor_label'), v.get('order_status'), v.get('delivery_charge')) for v in (d.get('vendors') or [])])
print('products_total:', d.get('products_total'))
print('delivery_total:', d.get('delivery_total') or d.get('delivery_charge'))
print('grand_total:', d.get('grand_total'))
if not d.get('group_number') and not d.get('vendors'):
    print('WARNING: response looks like OLD single-order shape (no group_number/vendors). Multi-vendor may not be deployed.')
"
ORDER_ID=$(echo "$ORDER" | extract "(d.get('data') or {}).get('id','')")

if [[ -n "$ORDER_ID" && "$ORDER_ID" != "None" ]]; then
  echo
  echo "9) GET order/$ORDER_ID (parent group)"
  curl -sS "${AUTH[@]}" "$BASE/customer/orders/$ORDER_ID" | json | head -n 160
fi

echo
echo "Done."
