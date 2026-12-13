#!/usr/bin/env python3
"""Local stub OAuth providers for GameZone E2E tests.

Serves Google + GitHub token/profile endpoints with fixed test data.
Never used in production. Loopback only.
"""
import json
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import parse_qs, urlparse

PORT = 8099


class StubHandler(BaseHTTPRequestHandler):
    def log_message(self, *a):
        pass

    def _json(self, obj, code=200):
        body = json.dumps(obj).encode('utf-8')
        self.send_response(code)
        self.send_header('Content-Type', 'application/json')
        self.send_header('Content-Length', str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def do_GET(self):
        path = urlparse(self.path).path
        if path == '/google_userinfo':
            auth = self.headers.get('Authorization', '')
            if auth != 'Bearer fake-google-token':
                return self._json({'error': 'invalid_token'}, 401)
            return self._json({
                'sub': 'google-user-1',
                'email': 'guser@example.com',
                'email_verified': True,
                'name': 'Google Tester',
                'picture': 'https://example.com/pic.png',
            })
        if path == '/gh_user':
            auth = self.headers.get('Authorization', '')
            if auth != 'Bearer gh-fake-token':
                return self._json({'message': 'Bad credentials'}, 401)
            return self._json({
                'id': 7777,
                'login': 'gh_tester',
                'name': 'GitHub Tester',
                'email': None,
                'avatar_url': None,
            })
        if path == '/gh_emails':
            auth = self.headers.get('Authorization', '')
            if auth != 'Bearer gh-fake-token':
                return self._json({'message': 'Bad credentials'}, 401)
            return self._json([
                {'email': 'gh-primary@example.com', 'primary': True, 'verified': True},
                {'email': 'unverified@example.com', 'primary': False, 'verified': False},
            ])
        return self._json({'error': 'not found'}, 404)

    def do_POST(self):
        path = urlparse(self.path).path
        length = int(self.headers.get('Content-Length', '0'))
        body = self.rfile.read(length) if length else b''
        params = parse_qs(body.decode('utf-8'))

        if path == '/google_token':
            # Google's OAuth token endpoint requires client_secret + code.
            if params.get('client_id', [''])[0] != 'fake-google-id':
                return self._json({'error': 'invalid_client'}, 400)
            if params.get('client_secret', [''])[0] != 'fake-google-secret':
                return self._json({'error': 'invalid_client'}, 400)
            if params.get('code', [''])[0] != 'fake-code-1':
                return self._json({'error': 'invalid_grant'}, 400)
            return self._json({'access_token': 'fake-google-token', 'token_type': 'bearer'})
        if path == '/gh_token':
            if params.get('client_id', [''])[0] != 'fake-gh-id':
                return self._json({'error': 'bad_credentials'}, 400)
            if params.get('client_secret', [''])[0] != 'fake-gh-secret':
                return self._json({'error': 'bad_credentials'}, 400)
            if params.get('code', [''])[0] != 'fake-gh-code-1':
                return self._json({'error': 'bad_credentials'}, 400)
            return self._json({'access_token': 'gh-fake-token', 'token_type': 'bearer'})
        return self._json({'error': 'not found'}, 404)


if __name__ == '__main__':
    server = ThreadingHTTPServer(('127.0.0.1', PORT), StubHandler)
    print(f'Stub OAuth provider on 127.0.0.1:{PORT}')
    server.serve_forever()
