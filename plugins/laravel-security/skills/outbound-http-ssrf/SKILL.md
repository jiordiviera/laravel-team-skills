---
name: outbound-http-ssrf
description: Guard every server-side HTTP request to a URL that a user, customer or tenant can influence (webhooks and webhook tests, image or file imports by URL, workflow HTTP nodes, callbacks, integrations with a configurable base URL, reverse-proxy targets) against SSRF. Use when writing or reviewing such code in Laravel/PHP, or after a suspected SSRF.
---

# Outbound HTTP and SSRF

A classic chain: a "test my webhook" button only checks `https://` and a domain-looking host. An
attacker uses a URL shortener that redirects to a loopback address, or a public name that resolves
to `127.0.0.1`, reaches an internal admin API (web server, cache, metadata service) and from there
reads files such as the application's `.env`.

## Rules
1. **One guard class**, used both when the URL is saved (validation rule) and when it is called
   (job, downloader). A URL saved before the guard existed, or whose DNS changed, is refused at
   call time.
2. Accept only `https`, port 443 (or an explicit list), a public domain name. Refuse IP literals
   and obfuscated forms (`127.1`, `0x7f.1`, `2130706433`), single-label and local suffixes
   (`.local`, `.internal`, `.test`…), and URLs with credentials.
3. Resolve the name and refuse if **any** address is not public unicast: loopback, private, CGNAT,
   link-local (cloud metadata `169.254.169.254`), multicast, reserved, documentation ranges; for
   IPv6 accept only `2000::/3` minus special blocks, and judge IPv4-mapped addresses as IPv4.
   Also refuse your own servers' public IPs (config list), since they expose internal ports.
4. **Pin the checked IP** for the request (`CURLOPT_RESOLVE` / Guzzle `curl` option), never resolve
   twice: DNS rebinding walks past a check-then-connect.
5. **No redirects**, or re-run the whole check on each hop (max 3).
6. Timeouts, max response size, no response body shown back to the user for webhook tests
   (status code only).
7. Never let input become a proxy target (reverse proxy upstream, `dial`), a file path or a
   hostname in server config.
8. Better than guarding: don't accept a URL at all (fixed provider endpoints, whitelisted hosts).

Media libraries: replace the default downloader (Spatie Media Library's `media_downloader`) with a
guarded one. See [references/public-url-guard.php](references/public-url-guard.php).

## Tests
- Inject the DNS resolver into the guard so tests never use real DNS; default it to a public
  answer in the base test case.
- Cover: `127.0.0.1`, `localhost`, `169.254.169.254`, `[::1]`, `::ffff:127.0.0.1`, decimal IP,
  a name resolving to a private IP, a redirect to a private IP, a non-443 port, a valid public URL.

## Defense in depth (infra)
Admin APIs on unix sockets, `.env` unreadable by the web server user, egress firewall for app
servers where possible.
