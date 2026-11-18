"""
Local development only: answers the Film Simulation's login on OneAuth's old
address (http://localhost:8300) by passing each request to the hub
(http://127.0.0.1:8030) over a fresh connection.

Why: PHP's built-in test server handles one connection at a time, and a
browser that keeps a spare connection open can block it, so the game's login
sometimes waited past its 10-second limit. This relay handles many
connections at once and never keeps one open to PHP.

It forwards the original Host header (localhost:8300), so the hub signs the
token with that address, as the current game build expects. Only /api/app/
is passed on; anything else gets 404.

Run:  py -3 -I scripts/app-login-relay.py   (port 8300 -> 127.0.0.1:8030)
"""

import http.client
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer

LISTEN = ("127.0.0.1", 8300)
HUB = ("127.0.0.1", 8030)
HOP_BY_HOP = {"connection", "keep-alive", "proxy-authenticate", "proxy-authorization", "te", "trailers", "transfer-encoding", "upgrade"}
MAX_BODY = 64 * 1024


class Relay(BaseHTTPRequestHandler):
    protocol_version = "HTTP/1.1"

    def _relay(self):
        if not self.path.startswith("/api/app/"):
            self.send_response(404)
            self.send_header("Content-Length", "0")
            self.send_header("Connection", "close")
            self.end_headers()
            return

        length = int(self.headers.get("Content-Length") or 0)
        if length > MAX_BODY:
            self.send_response(413)
            self.send_header("Content-Length", "0")
            self.send_header("Connection", "close")
            self.end_headers()
            return
        body = self.rfile.read(length) if length else None

        headers = {k: v for k, v in self.headers.items() if k.lower() not in HOP_BY_HOP}
        headers["Host"] = self.headers.get("Host", "localhost:8300")
        headers["Connection"] = "close"

        conn = http.client.HTTPConnection(*HUB, timeout=30)
        try:
            conn.request(self.command, self.path, body=body, headers=headers)
            res = conn.getresponse()
            data = res.read()
        except OSError:
            self.send_response(502)
            self.send_header("Content-Length", "0")
            self.send_header("Connection", "close")
            self.end_headers()
            return
        finally:
            conn.close()

        self.send_response(res.status, res.reason)
        for k, v in res.getheaders():
            if k.lower() not in HOP_BY_HOP and k.lower() != "content-length":
                self.send_header(k, v)
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()
        self.wfile.write(data)

    do_GET = do_POST = do_OPTIONS = _relay

    def log_message(self, fmt, *args):
        print("%s %s" % (self.address_string(), fmt % args), flush=True)


if __name__ == "__main__":
    print("App login relay on http://%s:%d -> http://%s:%d" % (*LISTEN, *HUB), flush=True)
    ThreadingHTTPServer(LISTEN, Relay).serve_forever()
