#!/bin/bash -ue

cd "$(cd "$(dirname "${0}")"; pwd)"

#shellcheck disable=SC1091
. "cronrc"

"${PHP}" -d memory_limit=512M "${APP_DIR}/App/Cli/app.php" --mode production --class "PeServer\App\Cli\Daily\DailyApplication"
