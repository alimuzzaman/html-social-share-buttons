#!/usr/bin/env bash
# Install the Playwright browsers in CI. A download has hung until the job limit
# before, so each try is stopped after five minutes and repeated.
set -euo pipefail

for attempt in 1 2 3; do
	if timeout --kill-after=10 300 pnpm exec playwright install --with-deps chromium firefox webkit; then
		exit 0
	fi
	echo "Browser install attempt ${attempt} failed or timed out." >&2
done

exit 1
