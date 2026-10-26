"""Exercise production component/file code with Bitrix test doubles over real HTTP."""
import http.cookiejar
import os
import re
import urllib.error
import urllib.parse
import urllib.request

BASE = os.environ.get("CF_TEST_URL", "http://127.0.0.1:8765")
checks = 0


def check(value, label):
    global checks
    if not value:
        raise AssertionError(label)
    checks += 1


class Client:
    def __init__(self, user):
        self.user = user
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
        )

    def request(self, path, data=None, method=None, content_type=None, extra=None):
        headers = {"X-Fixture-User": str(self.user)}
        if content_type:
            headers["Content-Type"] = content_type
        if extra:
            headers.update(extra)
        req = urllib.request.Request(BASE + path, data=data, headers=headers, method=method)
        try:
            response = self.opener.open(req, timeout=10)
        except urllib.error.HTTPError as error:
            response = error
        return response.status, response.read(), response.headers

    def post(self, path, fields):
        return self.request(path, urllib.parse.urlencode(fields).encode(), content_type="application/x-www-form-urlencoded")

    def upload(self, fields, filename, content):
        boundary = "ComfysanTestBoundary9841"
        chunks = []
        for name, value in fields.items():
            chunks.append((f'--{boundary}\r\nContent-Disposition: form-data; name="{name}"\r\n\r\n{value}\r\n').encode())
        chunks.append((f'--{boundary}\r\nContent-Disposition: form-data; name="document"; filename="{filename}"\r\nContent-Type: application/octet-stream\r\n\r\n').encode() + content + b"\r\n")
        chunks.append(f"--{boundary}--\r\n".encode())
        return self.request("/personal/?cf_view=documents", b"".join(chunks), content_type=f"multipart/form-data; boundary={boundary}")


def hidden(html, name):
    result = re.search(r'name="' + re.escape(name) + r'" value="([^"]*)"', html)
    if not result:
        raise AssertionError("Missing form field " + name)
    return result.group(1)


owner, other, admin, pending, guest = [Client(x) for x in [42, 43, 1, 44, 0]]
for view in ["overview", "orders", "catalog", "reserves", "documents", "materials", "requests"]:
    status, body, _ = owner.request("/personal/?cf_view=" + view)
    text = body.decode()
    check(status == 200 and "Fatal error" not in text, "view renders: " + view)
    check("OTHER-SECRET-ORDER" not in text and "OTHER-SITE-ORDER" not in text, "orders scoped: " + view)
    check("Документ второго партнёра" not in text, "private documents scoped: " + view)
    check("Warning:" not in text, "no PHP warnings in view: " + view)

status, body, _ = owner.request("/personal/?cf_view=orders")
check(b"CF-100" in body and b"CF-101" in body, "own history shown")
status, body, _ = owner.request("/personal/?cf_view=orders&cf_status=unpaid")
check(b"CF-100" in body and b"CF-101" not in body, "order filter works")
for client in [pending, guest]:
    status, body, _ = client.request("/personal/?cf_view=orders")
    check("Доступ ещё не подтверждён" in body.decode() and b"CF-100" not in body, "unapproved data hidden")
    status, _, _ = client.request("/local/tools/comfysan-portal-download.php?file=doc-owner")
    check(status == 403, "unapproved download denied")

status, body, headers = owner.request("/local/tools/comfysan-portal-download.php?file=doc-owner")
check(status == 200 and body == b"OWNER-42-CONTENT", "owner downloads protected bytes without PHP guard")
check("no-store" in headers.get("Cache-Control", ""), "private downloads not cached")
check("attachment" in headers.get("Content-Disposition", ""), "download forced attachment")
status, body, headers = owner.request("/local/tools/comfysan-portal-download.php?file=doc-owner", method="HEAD")
check(status == 200 and body == b"" and int(headers["Content-Length"]) == len(b"OWNER-42-CONTENT"), "HEAD download semantics")
status, _, _ = other.request("/local/tools/comfysan-portal-download.php?file=doc-owner")
check(status == 404, "cross-user direct download denied")
status, body, _ = admin.request("/local/tools/comfysan-portal-download.php?file=doc-other")
check(status == 200 and body == b"OTHER-43-PRIVATE-CONTENT", "administrator can download")
status, _, _ = owner.request("/local/tools/comfysan-portal-download.php?file=../../etc/passwd")
check(status == 404, "download traversal denied")
status, _, _ = owner.request("/local/tools/comfysan-portal-download.php?file=doc-owner", data=b"x", method="POST")
check(status == 405, "download mutation method denied")

_, body, _ = owner.request("/personal/?cf_view=reserves&cf_product=1")
html = body.decode()
fields = {"cf_action": "request", "request_kind": "reserve", "submission_id": hidden(html, "submission_id"), "product_id": "1", "quantity": "3", "comment": "HTTP-RESERVE-CHECK"}
_, body, _ = owner.post("/personal/?cf_view=reserves", fields)
check("Сессия истекла" in body.decode(), "CSRF required")
fields["sessid"] = hidden(html, "sessid")
_, body, _ = owner.post("/personal/?cf_view=reserves", fields)
check("Заявка сохранена" in body.decode(), "reserve request persisted and redirected")
_, body, _ = other.request("/personal/?cf_view=requests")
check(b"HTTP-RESERVE-CHECK" not in body, "request not visible to another partner")
_, body, _ = admin.request("/personal/?cf_view=requests")
html = body.decode()
check("HTTP-RESERVE-CHECK" in html, "request visible to administrator")
request_id = hidden(html, "request_id")
reply = {"cf_action": "reply", "sessid": hidden(html, "sessid"), "request_id": request_id, "status": "in_work", "reply": "HTTP-STAFF-REPLY"}
_, body, _ = owner.post("/personal/?cf_view=requests", {**reply, "sessid": fields["sessid"]})
check("Требуются права администратора" in body.decode(), "partner cannot forge staff response")
_, body, _ = admin.post("/personal/?cf_view=requests", reply)
check("Ответ сохранён" in body.decode(), "administrator response saved")
_, body, _ = owner.request("/personal/?cf_view=requests")
check(b"HTTP-STAFF-REPLY" in body, "owner sees actual staff response")

_, body, _ = owner.request("/personal/?cf_view=documents")
csrf = hidden(body.decode(), "sessid")
_, body, _ = owner.upload({"cf_action": "upload_document", "sessid": csrf, "title": "HTTP-OWNER-UPLOAD", "order_id": "100", "recipient_id": "43"}, "invoice.pdf", b"%PDF-1.4\nHTTP-UPLOADED-CONTENT")
check("Документ загружен" in body.decode(), "real multipart upload accepted")
_, body, _ = owner.request("/personal/?cf_view=documents")
check(b"HTTP-OWNER-UPLOAD" in body, "uploaded file visible to actual authenticated owner")
_, body, _ = other.request("/personal/?cf_view=documents")
check(b"HTTP-OWNER-UPLOAD" not in body, "forged recipient field ignored")
_, body, _ = owner.upload({"cf_action": "upload_document", "sessid": csrf, "title": "ILLEGAL-UPLOAD", "order_id": "102"}, "invoice.pdf", b"%PDF-1.4\ncontent")
check("Заказ не найден" in body.decode(), "upload rejected for another user's order")
_, body, _ = owner.upload({"cf_action": "upload_document", "sessid": csrf, "title": "ILLEGAL-PHP"}, "payload.php", b"<?php echo 123;")
check(b"ILLEGAL-PHP" not in body and "Не удалось сохранить" in body.decode(), "executable extension rejected")

_, body, _ = owner.request("/personal/?cf_view=orders", extra={"X-Fixture-Module-Failure": "sale"})
check("Не удалось получить заказы" in body.decode() and "Заказов по выбранным условиям пока нет" not in body.decode(), "service failure distinguished from empty orders")
print(f"PASS {checks} HTTP checks with Bitrix core test doubles, real multipart uploads and downloads")
