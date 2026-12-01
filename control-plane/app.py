import json
import os
import re
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from urllib.parse import urlparse
import docker

TOKEN = os.environ.get("CONTROL_PLANE_TOKEN", "")
client = docker.from_env()
SAFE_NAME = re.compile(r"^[a-z][a-z0-9_-]{2,63}$")
SAFE_IMAGE = re.compile(r"^[a-z0-9._/-]+(?::[a-z0-9._-]+)?$")


def body(request):
    length = int(request.headers.get("Content-Length", "0"))
    if length > 65536:
        raise ValueError("Payload too large")
    return json.loads(request.rfile.read(length).decode() or "{}")


class Handler(BaseHTTPRequestHandler):
    def send_json(self, status, payload):
        data = json.dumps(payload).encode()
        self.send_response(status)
        self.send_header("Content-Type", "application/json")
        self.send_header("Content-Length", str(len(data)))
        self.end_headers()
        self.wfile.write(data)

    def authorized(self):
        return self.headers.get("Authorization") == "Bearer " + TOKEN

    def do_GET(self):
        path = urlparse(self.path).path
        if path == "/health":
            client.ping()
            return self.send_json(200, {"ok": True})
        if not self.authorized():
            return self.send_json(401, {"error": "Unauthorized"})
        if path.startswith("/containers/") and path.endswith("/logs"):
            name = path.split("/")[2]
            try:
                container = client.containers.get(name)
                return self.send_json(200, {"logs": container.logs(tail=300).decode("utf-8", "replace")})
            except docker.errors.NotFound:
                return self.send_json(404, {"error": "Container not found"})
        self.send_json(404, {"error": "Not found"})

    def do_POST(self):
        path = urlparse(self.path).path
        if not self.authorized():
            return self.send_json(401, {"error": "Unauthorized"})
        try:
            data = body(self)
            if path == "/containers":
                name = data["name"]
                image = data["image"]
                runtime = data.get("runtime", "php")
                memory_mb = max(64, min(int(data.get("memory_mb", 128)), 512))
                cpu_percent = max(10, min(int(data.get("cpu_percent", 25)), 100))
                if not SAFE_NAME.match(name) or not SAFE_IMAGE.match(image):
                    raise ValueError("Invalid name or image")
                if runtime not in ("php", "node"):
                    raise ValueError("Invalid runtime")
                client.images.pull(image)
                container = client.containers.run(
                    image,
                    name=name,
                    detach=True,
                    mem_limit=f"{memory_mb}m",
                    nano_cpus=int(1_000_000_000 * cpu_percent / 100),
                    network="forja-hosting_backend",
                    labels={"forja.managed": "true", "forja.runtime": runtime},
                )
                return self.send_json(201, {"id": container.id, "name": container.name, "status": container.status})
            if path == "/containers/action":
                name = data["name"]
                action = data["action"]
                if not SAFE_NAME.match(name) or action not in ("start", "stop", "restart", "remove"):
                    raise ValueError("Invalid action")
                container = client.containers.get(name)
                if action == "remove":
                    container.remove(force=True)
                    return self.send_json(200, {"name": name, "status": "removed"})
                getattr(container, action)(timeout=10)
                container.reload()
                return self.send_json(200, {"name": name, "status": getattr(container, "status", "removed")})
            if path == "/nginx/reload":
                container = client.containers.get("nginx")
                exit_code, output = container.exec_run(["nginx", "-t"])
                if exit_code != 0:
                    raise RuntimeError(output.decode("utf-8", "replace"))
                exit_code, output = container.exec_run(["nginx", "-s", "reload"])
                if exit_code != 0:
                    raise RuntimeError(output.decode("utf-8", "replace"))
                return self.send_json(200, {"ok": True})
            if path == "/ssl/certificate":
                domain = data["domain"]
                email = data["email"]
                if not re.match(r"^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$", domain):
                    raise ValueError("Invalid domain")
                if not re.match(r"^[^@\s]+@[^@\s]+\.[^@\s]+$", email):
                    raise ValueError("Invalid email")
                client.images.pull("certbot/certbot:latest")
                container = client.containers.run(
                    "certbot/certbot:latest",
                    command=["certonly","--non-interactive","--agree-tos","--email",email,"--webroot","-w","/var/www/certbot","-d",domain],
                    detach=False,
                    remove=True,
                    volumes={
                        "forja-hosting_nginx_certs": {"bind": "/etc/letsencrypt", "mode": "rw"},
                        "forja-hosting_nginx_challenges": {"bind": "/var/www/certbot", "mode": "rw"},
                    },
                )
                return self.send_json(200, {"ok": True, "output": container.decode("utf-8", "replace")})
        except (docker.errors.NotFound, docker.errors.APIError, KeyError, ValueError, RuntimeError) as exc:
            return self.send_json(400, {"error": str(exc)})
        self.send_json(404, {"error": "Not found"})

    def log_message(self, format, *args):
        return


ThreadingHTTPServer(("0.0.0.0", 8080), Handler).serve_forever()
