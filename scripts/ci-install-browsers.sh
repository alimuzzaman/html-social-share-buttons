#!/usr/bin/env bash
# Install the Playwright browsers in CI. A download has hung until the job limit
# before, so each try is stopped after five minutes and repeated.
set -euo pipefail

for attempt in 1 2 3; do
	if timeout --kill-after=10 300 pnpm exec playwright install --with-deps chromium firefox webkit; then
		exit 0
	fi
	echo "Browser install attempt ${attempt} failed or timed out." >&2
	# timeout cannot stop apt-get, which runs as root. Its lock would fail the next try.
	sudo pkill -x apt-get || true
	# The first package server of the runner can be very slow. Use the others in its list.
	sudo sed -i '/azure/d' /etc/apt/apt-mirrors.txt || true
done

exit 1
