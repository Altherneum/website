#!/bin/bash
# Test: discord_hook.php reste inactif sans DISCORD_WEBHOOK_VISIT
# et construit correctement les champs d'une visite.

echo "=== test_discord_hook.sh ==="

HOOK_FILE="$(dirname "$0")/../public/src/php/discord_hook.php"

if [ ! -f "$HOOK_FILE" ]; then
  echo "Fichier introuvable : $HOOK_FILE"
  exit 1
fi

php -l "$HOOK_FILE" > /dev/null
if [ $? -ne 0 ]; then
  echo "Erreur de syntaxe dans $HOOK_FILE"
  exit 1
fi

php -d error_reporting='E_ALL & ~E_DEPRECATED' -r '
require $argv[1];

putenv("DISCORD_WEBHOOK_VISIT=");
if (discordHookIsConfigured()) {
    fwrite(STDERR, "webhook vide accepte comme configure\n");
    exit(1);
}
if (discordHookNotify(["page_url" => "https://example.fr/"])) {
    fwrite(STDERR, "envoi effectue sans webhook\n");
    exit(1);
}

$fields = discordHookBuildFields([
    "ip" => "203.0.113.7",
    "fingerprint" => "abc123",
    "user_agent" => "Test",
]);
$names = array_column($fields, "name");
if (!in_array("IP", $names, true)) {
    fwrite(STDERR, "champ IP manquant\n");
    exit(1);
}
if (!in_array("Fingerprint", $names, true)) {
    fwrite(STDERR, "champ Fingerprint manquant\n");
    exit(1);
}
' "$HOOK_FILE"

exit $?
