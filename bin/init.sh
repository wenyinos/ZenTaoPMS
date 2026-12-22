#!/bin/bash
# usage: ./init.sh /usr/bin/php http://localhost
set -euo pipefail

phpcli="${1:-}"
pmsRoot="${2:-}"
basePath="$(cd "$(dirname "$0")" && pwd)"
if [ -z "$phpcli" ]; then
  while :; do
    echo "Please input your php path:(example: /usr/bin/php)"
    read -r phpcli
    if [ ! -f "$phpcli" ]; then
      echo "php path is error"
    else
      break
    fi
  done
fi
if [ -z "$pmsRoot" ]; then
  while :; do
    echo "Please input zentao url:(example: http://localhost:88/zentao or http://localhost)"
    read -r pmsRoot
    if [ -z "$pmsRoot" ]; then
      echo "zentao url is error"
    else
      break
    fi
  done
fi

pmsRoot="${pmsRoot%/}"
if awk '$1!~/^\/\// && $1~/\$config->requestType/{rt=$0} END{print rt}' "$basePath/../config/my.php" | grep -q 'PATH_INFO'; then
  requestType='PATH_INFO'
else
  requestType='GET'
fi

phpQuoted="$(printf '%q' "$phpcli")"
cliQuoted="$(printf '%q' "$basePath/ztcli")"

# ztcli
printf '%s %s "$@"\n' "$phpQuoted" "$cliQuoted" > "$basePath/ztcli.sh"
echo "ztcli.sh ok"

# backup database
if [ "$requestType" = 'PATH_INFO' ]; then
  printf '%s %s %q\n' "$phpQuoted" "$cliQuoted" "$pmsRoot/backup-backup.html" > "$basePath/backup.sh"
else
  printf '%s %s %q\n' "$phpQuoted" "$cliQuoted" "$pmsRoot/index.php?m=backup&f=backup" > "$basePath/backup.sh"
fi
echo "backup.sh ok"

# computeburn
if [ "$requestType" = 'PATH_INFO' ]; then
  printf '%s %s %q\n' "$phpQuoted" "$cliQuoted" "$pmsRoot/project-computeburn" > "$basePath/computeburn.sh"
else
  printf '%s %s %q\n' "$phpQuoted" "$cliQuoted" "$pmsRoot/index.php?m=project&f=computeburn" > "$basePath/computeburn.sh"
fi
echo "computeburn.sh ok"

# daily remind
if [ "$requestType" = 'PATH_INFO' ]; then
  printf '%s %s %q\n' "$phpQuoted" "$cliQuoted" "$pmsRoot/report-remind" > "$basePath/dailyreminder.sh"
else
  printf '%s %s %q\n' "$phpQuoted" "$cliQuoted" "$pmsRoot/index.php?m=report&f=remind" > "$basePath/dailyreminder.sh"
fi
echo "dailyreminder.sh ok"

# check database
if [ "$requestType" = 'PATH_INFO' ]; then
  printf '%s %s %q\n' "$phpQuoted" "$cliQuoted" "$pmsRoot/admin-checkdb" > "$basePath/checkdb.sh"
else
  printf '%s %s %q\n' "$phpQuoted" "$cliQuoted" "$pmsRoot/index.php?m=admin&f=checkdb" > "$basePath/checkdb.sh"
fi
echo "checkdb.sh ok"

# syncsvn.
if [ "$requestType" = 'PATH_INFO' ]; then
  printf '%s %s %q\n' "$phpQuoted" "$cliQuoted" "$pmsRoot/svn-run" > "$basePath/syncsvn.sh"
else
  printf '%s %s %q\n' "$phpQuoted" "$cliQuoted" "$pmsRoot/index.php?m=svn&f=run" > "$basePath/syncsvn.sh"
fi
echo "syncsvn.sh ok"

# syncgit.
if [ "$requestType" = 'PATH_INFO' ]; then
  printf '%s %s %q\n' "$phpQuoted" "$cliQuoted" "$pmsRoot/git-run" > "$basePath/syncgit.sh"
else
  printf '%s %s %q\n' "$phpQuoted" "$cliQuoted" "$pmsRoot/index.php?m=git&f=run" > "$basePath/syncgit.sh"
fi
echo "syncgit.sh ok"

# cron
if [ ! -d "$basePath/cron" ]; then
  mkdir -p "$basePath/cron"
fi
echo "# system cron." > $basePath/cron/sys.cron
echo "#min   hour day month week  command." >> $basePath/cron/sys.cron
echo "0      1    *   *     *     $basePath/dailyreminder.sh   # dailyreminder."            >> $basePath/cron/sys.cron
echo "1      1    *   *     *     $basePath/backup.sh          # backup database and file." >> $basePath/cron/sys.cron
echo "1      23   *   *     *     $basePath/computeburn.sh     # compute burndown chart."   >> $basePath/cron/sys.cron
echo "1-59/2 *    *   *     *     $basePath/syncsvn.sh         # sync subversion."          >> $basePath/cron/sys.cron
echo "1-59/2 *    *   *     *     $basePath/syncgit.sh         # sync git"                  >> $basePath/cron/sys.cron
cron="$phpcli $basePath/php/crond.php"
echo $cron > $basePath/cron.sh
echo "cron.sh ok"

chmod 755 $basePath/*.sh

exit 0
