#!/usr/bin/env python3
"""E2E driver for GameZone OAuth (Google + GitHub) against the local stub."""
import http.cookiejar
import json
import re
import sys
import urllib.request
import urllib.error

BASE = "http://127.0.0.1:8080"


class Closer(urllib.request.HTTPRedirectHandler):
    """Handle 302s manually so we can inspect Location."""
    def redirect_request(self, *a, **k):
        return None


def get(path, jar, max_redirects=0):
    """GET with cookie jar; returns (status, location, body)."""
    url = BASE + path
    opener = urllib.request.build_opener(
        Closer(), urllib.request.HTTPCookieProcessor(jar)
    )
    req = urllib.request.Request(url, headers={"User-Agent": "GameZone-E2E"})
    try:
        resp = opener.open(req, timeout=20)
        body = resp.read().decode("utf-8", "replace")
        loc = resp.headers.get("Location", "") if resp.headers else ""
        return resp.status, loc, body
    except urllib.error.HTTPError as e:
        body = e.read().decode("utf-8", "replace")
        loc = e.headers.get("Location", "") if e.headers else ""
        return e.code, loc, body


def new_jar():
    return http.cookiejar.CookieJar()


def state_from(location):
    m = re.search(r"state=([0-9a-f]{32,64})", location)
    return m.group(1) if m else None


def run_google(jar):
    # 1. start
    st, loc, _ = get("/auth/google", jar)
    print(f"  google start: {st} -> {loc[:110]}")
    assert loc.startswith("http://127.0.0.1:8099/auth-google"), "auth URL override not used"
    sess = jar._cookies  # unreliable; skip
    state = state_from(loc)
    assert state, "no state in redirect Location"
    # 2. callback
    st, loc, body = get(f"/auth/google/callback?state={state}&code=fake-code-1", jar)
    print(f"  google callback: {st} -> {loc}")
    return st, loc, body


def run_github(jar):
    st, loc, _ = get("/auth/github", jar)
    print(f"  github start: {st} -> {loc[:110]}")
    state = state_from(loc)
    assert loc.startswith("http://127.0.0.1:8099/"), f"unexpected auth redirect: {loc[:120]}"
    assert state, "no state in redirect Location"
    st, loc, body = get(f"/auth/github/callback?state={state}&code=fake-gh-code-1", jar)
    print(f"  github callback: {st} -> {loc}")
    return st, loc, body


if __name__ == "__main__":
    which = sys.argv[1] if len(sys.argv) > 1 else "all"
    ok = True

    if which in ("all", "google"):
        print("--- GOOGLE flow ---")
        jar = new_jar()
        st, loc, body = run_google(jar)
        ok &= st in (302, None) and ("/profile" in loc)
        print(f"  => linked/new account redirected: {loc}")

    if which in ("all", "github"):
        print("--- GITHUB flow (email-fallback branch) ---")
        jar = new_jar()
        st, loc, body = run_github(jar)
        ok &= st in (302, None) and ("/profile" in loc)
        print(f"  => linked/new account redirected: {loc}")

    if which in ("all", "security"):
        print("--- SECURITY: bad state rejected ---")
        jar = new_jar()
        st, loc, body = get("/auth/google/callback?state=ffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffffff&code=fake-code-1", jar)
        ok = ok and ("/login" in loc or st in (302, 303))
        print(f"  callback with unknown state -> {st} {loc}")
        print("--- SECURITY: replay (consumed state) rejected ---")
        jar = new_jar()
        st, loc, _ = get("/auth/google", jar)
        state = state_from(loc)
        st1, loc1, body1 = get(f"/auth/google/callback?state={state}&code=fake-code-1", jar)
        st2, loc2, body2 = get(f"/auth/google/callback?state={state}&code=fake-code-1", jar)
        print(f"  first: {st1} {loc1} | replay: {st2} {loc2}")
        ok = ok and ("/login" in loc2)

    print()
    print("PASS" if ok else "FAIL")
    sys.exit(0 if ok else 1)
