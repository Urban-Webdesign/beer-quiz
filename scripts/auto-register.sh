#!/usr/bin/env bash
# Automatické přihlášení pevně daných týmů na nejbližší kvíz.
#
#   scripts/auto-register.sh https://VASE-DOMENA             # ostrý běh (čeká do START_AT)
#   scripts/auto-register.sh https://VASE-DOMENA --now       # bez čekání, hned (pro test na dev/staging!)
#   scripts/auto-register.sh https://VASE-DOMENA --dry-run   # nic neodešle, jen ukáže, co by udělal
#
# Používá stejný veřejný endpoint jako formulář na webu, takže platí všechna
# pravidla (kapacita, čekací listina, duplicitní název, telefon).

set -u

BASE_URL="${1:?Zadejte URL webu, např. https://example.cz}"
BASE_URL="${BASE_URL%/}"
MODE="${2:-}"

START_AT="${START_AT:-18:00:15}"     # kdy poprvé zkusit (čas v Praze, dnes)
RETRY_UNTIL="${RETRY_UNTIL:-18:10:00}" # dokud opakovat, když registrace ještě není otevřená

# název | kapitán | telefon   (kontakty z minulých přihlášek)
TEAMS=(
  "Ptactvo|Jenda|603922680"
  "Hopmani|Mirek|732349391"
  "Pusinky|Janča|737830132"
  "Starý páky|Vašek|603807150"
  "ACS|Lopata|723973690"
)

export TZ=Europe/Prague
log() { echo "[$(date '+%H:%M:%S')] $*"; }
# přenositelné: GNU date (Linux/hosting) i BSD date (macOS)
to_epoch() { date -d "$(date +%F) $1" +%s 2>/dev/null || date -j -f '%Y-%m-%d %H:%M:%S' "$(date +%F) $1" +%s; }

if [[ "$MODE" != "--now" && "$MODE" != "--dry-run" ]]; then
  target=$(to_epoch "$START_AT")
  log "Čekám do $START_AT (za $((target - $(date +%s))) s)…"
  while (( $(date +%s) < target )); do sleep 0.5; done
fi

log "Zjišťuji nejbližší událost…"
event=$(curl -fsS --max-time 15 "$BASE_URL/api/events/next") || { log "CHYBA: nelze načíst /api/events/next"; exit 1; }
event_id=$(jq -er '.id | numbers' <<<"$event" 2>/dev/null) || { log "CHYBA: odpověď /api/events/next není platná událost: ${event:0:200}"; exit 1; }
log "Událost: #$event_id $(jq -r '.name' <<<"$event"), $(jq -r '.date' <<<"$event"), kapacita $(jq -r '.capacity' <<<"$event"), registrace od $(jq -r '.register_from' <<<"$event")"

if [[ "$MODE" == "--dry-run" ]]; then
  for t in "${TEAMS[@]}"; do IFS='|' read -r n c p <<<"$t"; log "(dry-run) přihlásil bych: $n / $c / $p"; done
  exit 0
fi

deadline=$(to_epoch "$RETRY_UNTIL")
declare -a pending=("${TEAMS[@]}")
fail=0

while (( ${#pending[@]} > 0 )); do
  next=()
  for t in "${pending[@]}"; do
    IFS='|' read -r name captain phone <<<"$t"
    body=$(jq -nc --arg n "$name" --arg c "$captain" --arg p "$phone" '{team_name:$n,captain_name:$c,phone:$p}')
    resp=$(curl -sS --max-time 20 -w '\n%{http_code}' -H 'Content-Type: application/json' -H 'Accept: application/json' \
      -d "$body" "$BASE_URL/api/events/$event_id/register" 2>&1)
    code=${resp##*$'\n'}; json=${resp%$'\n'*}

    case "$code" in
      200) if jq -e '.registration.id' <<<"$json" >/dev/null 2>&1; then
             log "OK      $name → $(jq -r '.status' <<<"$json") ($(jq -r '.message' <<<"$json"))"
           else
             log "FAIL    $name → HTTP 200, ale odpověď není potvrzení registrace: ${json:0:200}"; fail=1
           fi ;;
      422) log "SKIP    $name → $(jq -r '.message' <<<"$json") (už přihlášen / neplatná data)"; [[ $(jq -r '.code // ""' <<<"$json") == name_taken ]] || fail=1 ;;
      409) if [[ $(jq -r '.code' <<<"$json") == closed ]] && (( $(date +%s) < deadline )); then
             next+=("$t")
           else
             log "FAIL    $name → $(jq -r '.message' <<<"$json")"; fail=1
           fi ;;
      503|429|000|5??) if (( $(date +%s) < deadline )); then next+=("$t"); else log "FAIL    $name → HTTP $code"; fail=1; fi ;;
      *) log "FAIL    $name → HTTP $code $json"; fail=1 ;;
    esac
    sleep 1   # limit serveru je 12 požadavků za minutu
  done
  pending=("${next[@]+"${next[@]}"}")
  (( ${#pending[@]} > 0 )) && { log "Zbývá ${#pending[@]} týmů, zkouším znovu za 10 s…"; sleep 10; }
done

log "Ověření – aktuální seznam registrovaných:"
curl -fsS "$BASE_URL/api/events/$event_id/registrations" | jq -r '.[] | "  - \(.name) (\(.leader))"'
exit $fail
