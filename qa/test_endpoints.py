import http.cookiejar
import json
import os
import unittest
import urllib.error
import urllib.parse
import urllib.request
import uuid
from concurrent.futures import ThreadPoolExecutor
from urllib.parse import urlsplit


def _require_test_configuration():
    if os.environ.get("SISINV_TEST_DB") != "sisinv_qa":
        raise RuntimeError("Set SISINV_TEST_DB=sisinv_qa before running endpoint tests.")

    base_url = os.environ.get("SISINV_BASE_URL", "").rstrip("/")
    if not base_url:
        raise RuntimeError("SISINV_BASE_URL is required.")
    if urlsplit(base_url).hostname not in {"localhost", "127.0.0.1", "::1"}:
        raise RuntimeError("Endpoint tests are restricted to a local SISINV_BASE_URL.")

    if not os.environ.get("SISINV_USER") or not os.environ.get("SISINV_PASSWORD"):
        raise RuntimeError("SISINV_USER and SISINV_PASSWORD are required.")
    return base_url


def _request(opener, base_url, method, path, payload=None, raw_body=None):
    headers = {"Accept": "application/json"}
    body = raw_body
    if payload is not None:
        body = json.dumps(payload, ensure_ascii=False).encode("utf-8")
        headers["Content-Type"] = "application/json"
    elif raw_body is not None:
        headers["Content-Type"] = "application/json"

    request = urllib.request.Request(
        base_url + path,
        data=body,
        headers=headers,
        method=method,
    )
    try:
        response = opener.open(request, timeout=15)
    except urllib.error.HTTPError as error:
        response = error

    try:
        content = response.read()
    finally:
        response.close()
    try:
        parsed = json.loads(content.decode("utf-8"))
    except (UnicodeDecodeError, json.JSONDecodeError):
        parsed = None
    return response.code, response.headers, content, parsed


class EndpointTests(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.base_url = _require_test_configuration()
        cls.prefix = "qa_" + uuid.uuid4().hex[:12]
        cls.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
        )

        status, _, _, response = _request(
            cls.opener,
            cls.base_url,
            "POST",
            "/auth/login",
            {
                "usuario": os.environ["SISINV_USER"],
                "contrasena": os.environ["SISINV_PASSWORD"],
            },
        )
        if status != 200 or not response or not response.get("ok"):
            raise RuntimeError("Unable to authenticate against the sisinv_qa test API.")

        cls._create_fixtures()

    @classmethod
    def _call(cls, method, path, payload=None, opener=None, raw_body=None):
        return _request(opener or cls.opener, cls.base_url, method, path, payload, raw_body)

    @classmethod
    def _create_fixtures(cls):
        status, _, _, result = cls._call(
            "POST",
            "/categorias",
            {"nombre": cls.prefix + "_categoria", "descripcion": "Fixture QA"},
        )
        if status != 201:
            raise RuntimeError("Unable to create the QA category fixture.")
        cls.category_id = result["datos"]["idcategoria"]

        status, _, _, result = cls._call(
            "POST",
            "/almacenes",
            {"nombre": cls.prefix + "_almacen", "ubicacion": "QA", "activo": 1},
        )
        if status != 201:
            raise RuntimeError("Unable to create the QA warehouse fixture.")
        cls.warehouse_id = result["datos"]["idalmacen"]

        cls.provider_name = cls.prefix + "_proveedor"
        status, _, _, result = cls._call(
            "POST",
            "/proveedores",
            {"nombre": cls.provider_name, "telefono": "1234567890", "activo": 1},
        )
        if status != 201:
            raise RuntimeError("Unable to create the QA provider fixture.")
        cls.provider_id = result["datos"]["idproveedor"]

        cls.barcode = "QA" + uuid.uuid4().hex[:12]
        cls.product = {
            "idcategoria": cls.category_id,
            "idproveedor": cls.provider_id,
            "nombre": cls.prefix + "_producto",
            "codigobarras": cls.barcode,
            "unidadmedida": "Pieza",
            "costo": "12.34",
            "precio": "14.00",
            "stockminimo": "0.000",
            "stockmaximo": "999999999.999",
            "activo": 1,
        }
        status, _, _, result = cls._call("POST", "/productos", cls.product)
        if status != 201:
            raise RuntimeError("Unable to create the QA product fixture.")
        cls.product_id = result["datos"]["idproducto"]

    def test_authentication_and_protected_read_routes(self):
        status, _, _, result = self._call("GET", "/me")
        self.assertEqual(status, 200)
        self.assertTrue(result["ok"])

        for path in (
            "/dashboard",
            "/categorias",
            "/almacenes",
            "/proveedores",
            "/productos",
            "/movimientos",
            "/roles",
            "/permisos",
            "/reportes/datos",
        ):
            with self.subTest(path=path):
                status, _, _, result = self._call("GET", path)
                self.assertEqual(status, 200)
                self.assertTrue(result["ok"])

        anonymous = urllib.request.build_opener()
        status, _, _, result = self._call("GET", "/me", opener=anonymous)
        self.assertEqual(status, 401)
        self.assertFalse(result["ok"])

    def test_catalog_bounds_and_provider_duplicates(self):
        status, _, _, result = self._call(
            "POST", "/categorias", {"nombre": "x" * 101}
        )
        self.assertEqual(status, 422)
        self.assertFalse(result["ok"])

        status, _, _, result = self._call(
            "POST",
            "/proveedores",
            {"nombre": self.provider_name.upper(), "activo": 1},
        )
        self.assertEqual(status, 409)
        self.assertFalse(result["ok"])

    def test_product_numeric_precision_and_duplicate_barcode(self):
        invalid_payloads = []
        for field, value in (
            ("costo", "abc"),
            ("precio", None),
            ("precio", "1.239"),
            ("precio", "10000000000.00"),
            ("stockminimo", "NaN"),
            ("idcategoria", "1abc"),
            ("activo", 2),
            ("nombre", "x" * 201),
        ):
            payload = dict(self.product)
            payload[field] = value
            invalid_payloads.append(payload)

        for payload in invalid_payloads:
            with self.subTest(field=next(
                key for key in payload if payload[key] != self.product.get(key)
            )):
                status, _, _, result = self._call("POST", "/productos", payload)
                self.assertEqual(status, 422)
                self.assertFalse(result["ok"])

        duplicate = dict(self.product)
        duplicate["nombre"] += "_duplicado"
        status, _, _, result = self._call("POST", "/productos", duplicate)
        self.assertEqual(status, 409)
        self.assertFalse(result["ok"])

        status, _, _, result = self._call("GET", "/productos?activo=2")
        self.assertEqual(status, 422)
        self.assertFalse(result["ok"])

        status, _, _, result = self._call(
            "POST", "/productos", raw_body=b"{"
        )
        self.assertEqual(status, 400)
        self.assertFalse(result["ok"])

    def test_movement_precision_stock_and_concurrent_oversell(self):
        movement = {
            "tipo": "entrada",
            "idalmacendestino": self.warehouse_id,
            "idproveedor": self.provider_id,
            "motivo": self.prefix + "_entrada",
            "detalles": [{"idproducto": self.product_id, "cantidad": "0.125"}],
        }
        status, _, _, result = self._call("POST", "/movimientos", movement)
        self.assertEqual(status, 201)
        movement_id = result["datos"]["idmovimiento"]

        status, _, _, detail = self._call("GET", "/movimientos/" + str(movement_id))
        self.assertEqual(status, 200)
        self.assertTrue(detail["ok"])

        status, _, _, inventory = self._call(
            "GET", "/productos/{}/existencias".format(self.product_id)
        )
        self.assertEqual(status, 200)
        row = next(
            item
            for item in inventory["datos"]["existencias"]
            if item["idalmacen"] == self.warehouse_id
        )
        self.assertEqual(row["cantidad"], "0.125")

        anonymous_second_session = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
        )
        login_status, _, _, login_result = self._call(
            "POST",
            "/auth/login",
            {
                "usuario": os.environ["SISINV_USER"],
                "contrasena": os.environ["SISINV_PASSWORD"],
            },
            opener=anonymous_second_session,
        )
        self.assertEqual(login_status, 200)
        self.assertTrue(login_result["ok"])

        outgoing = {
            "tipo": "salida",
            "idalmacenorigen": self.warehouse_id,
            "motivo": self.prefix + "_venta",
            "detalles": [{"idproducto": self.product_id, "cantidad": "0.100"}],
        }
        with ThreadPoolExecutor(max_workers=2) as pool:
            requests = [
                pool.submit(self._call, "POST", "/movimientos", outgoing, opener)
                for opener in (self.opener, anonymous_second_session)
            ]
            statuses = sorted(request.result()[0] for request in requests)
        self.assertEqual(statuses, [201, 409])

        excessive = dict(outgoing)
        excessive["detalles"] = [
            {"idproducto": self.product_id, "cantidad": "999999999.000"}
        ]
        status, _, _, result = self._call("POST", "/movimientos", excessive)
        self.assertEqual(status, 409)
        self.assertFalse(result["ok"])

        status, _, _, inventory = self._call(
            "GET", "/productos/{}/existencias".format(self.product_id)
        )
        row = next(
            item
            for item in inventory["datos"]["existencias"]
            if item["idalmacen"] == self.warehouse_id
        )
        self.assertEqual(row["cantidad"], "0.025")

    def test_invalid_movements_are_rejected_before_writes(self):
        base = {
            "tipo": "entrada",
            "idalmacendestino": self.warehouse_id,
            "motivo": self.prefix,
            "detalles": [{"idproducto": self.product_id, "cantidad": "1.000"}],
        }
        invalid = []
        for details in (
            [],
            "invalid",
            [{"idproducto": "1x", "cantidad": "1.000"}],
            [{"idproducto": self.product_id, "cantidad": "NaN"}],
            [{"idproducto": self.product_id, "cantidad": "1.2345"}],
        ):
            payload = dict(base)
            payload["detalles"] = details
            invalid.append(payload)
        too_many = dict(base)
        too_many["detalles"] = [
            {"idproducto": self.product_id, "cantidad": "1.000"}
        ] * 101
        invalid.append(too_many)
        too_long_reason = dict(base)
        too_long_reason["motivo"] = "x" * 256
        invalid.append(too_long_reason)

        for payload in invalid:
            status, _, _, result = self._call("POST", "/movimientos", payload)
            self.assertEqual(status, 422)
            self.assertFalse(result["ok"])

        status, _, _, result = self._call("GET", "/productos/1x/existencias")
        self.assertEqual(status, 400)
        self.assertFalse(result["ok"])

    def test_preferences_and_ftp_path_validation(self):
        status, _, _, result = self._call(
            "POST",
            "/preferencias",
            {
                "tema": "system",
                "filaspagina": 10,
                "ultimoalmacen": "",
                "compacto": 0,
            },
        )
        self.assertEqual(status, 422)
        self.assertFalse(result["ok"])

        status, _, _, result = self._call(
            "POST",
            "/preferencias",
            {
                "tema": "oscuro",
                "filaspagina": 20,
                "ultimoalmacen": self.warehouse_id,
                "compacto": 1,
            },
        )
        self.assertEqual(status, 200)
        self.assertTrue(result["ok"])

        status, _, _, result = self._call(
            "POST",
            "/ftp/carpeta",
            {"ruta": "../fuera", "nombre": "qa"},
        )
        self.assertEqual(status, 422)
        self.assertFalse(result["ok"])

        status, _, _, result = self._call("DELETE", "/preferencias")
        self.assertEqual(status, 200)
        self.assertTrue(result["ok"])

    def test_report_export_permission_is_separate(self):
        role_name = self.prefix + "_report_viewer"
        status, _, _, role = self._call(
            "POST", "/roles", {"nombre": role_name, "descripcion": "QA"}
        )
        self.assertEqual(status, 201)
        role_id = role["datos"]["idrol"]

        status, _, _, permissions = self._call("GET", "/permisos")
        self.assertEqual(status, 200)
        report_view_id = next(
            permission["idpermiso"]
            for permission in permissions["datos"]
            if permission["clave"] == "reportes.ver"
        )
        status, _, _, saved = self._call(
            "PUT",
            "/roles/{}/permisos".format(role_id),
            {"permisos": [report_view_id]},
        )
        self.assertEqual(status, 200)
        self.assertTrue(saved["ok"])

        user_name = self.prefix[:50]
        user_password = "QaTestA1!" + uuid.uuid4().hex[:12]
        status, _, _, user = self._call(
            "POST",
            "/usuarios",
            {
                "nombre": "QA Report Viewer",
                "usuario": user_name,
                "correo": self.prefix + "@example.test",
                "contrasena": user_password,
                "idrol": role_id,
                "activo": 1,
            },
        )
        self.assertEqual(status, 201)

        viewer = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
        )
        status, _, _, login = self._call(
            "POST",
            "/auth/login",
            {"usuario": user_name, "contrasena": user_password},
            opener=viewer,
        )
        self.assertEqual(status, 200)
        self.assertTrue(login["ok"])

        status, _, _, result = self._call(
            "GET", "/reportes/datos", opener=viewer
        )
        self.assertEqual(status, 200)
        self.assertTrue(result["ok"])
        status, _, _, result = self._call(
            "GET", "/reportes/exportar?formato=pdf", opener=viewer
        )
        self.assertEqual(status, 403)
        self.assertFalse(result["ok"])

        self._call("DELETE", "/usuarios/{}".format(user["datos"]["idusuario"]))
        self._call("DELETE", "/roles/{}".format(role_id))


if __name__ == "__main__":
    unittest.main(verbosity=2)
