#!/bin/sh
# Runs the tests of a saved bundle ($FROM) as is, to tell a test that already failed from one a patch broke.
cd /tmp && curl -fsSL "https://oxygen11.com/_vps/zrPHewmUEM/$FROM" -o b.tgz && mkdir x && tar xzf b.tgz -C x && cd x/$(ls x) && npm ci --no-audit --no-fund >/dev/null 2>&1 && npm test 2>&1 | grep -E "FAIL|passed" ; echo TEST-DONE
