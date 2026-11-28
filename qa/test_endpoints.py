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


def _upload(opener, base_url, filename, content):
    boundary = "----SisInvQA" + uuid.uuid4().hex
    body = (
        f"--{boundary}\r\n"
        'Content-Disposition: form-data; name="ruta"\r\n\r\n'
        "\r\n"
        f"--{boundary}\r\n"
        f'Content-Disposition: form-data; name="archivo"; filename="{filename}"\r\n'
        "Content-Type: application/octet-stream\r\n\r\n"
    ).encode("utf-8") + content + f"\r\n--{boundary}--\r\n".encode("ascii")
    request = urllib.request.Request(
        base_url + "/ftp/subir",
        data=body,
        headers={
            "Accept": "application/json",
            "Content-Type": f"multipart/form-data; boundary={boundary}",
        },
        method="POST",
    )
    try:
        response = opener.open(request, timeout=15)
    except urllib.error.HTTPError as error:
        response = error
    try:
        raw = response.read()
    finally:
        status = response.code
        response.close()
    try:
        result = json.loads(raw.decode("utf-8"))
    except (UnicodeDecodeError, json.JSONDecodeError):
        result = None
    return status, result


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
            "unidadmedida": "Kg",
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

        for nombre in ("ab", "aaaa", "1234"):
            with self.subTest(nombre=nombre):
                status, _, _, result = self._call(
                    "POST", "/categorias", {"nombre": nombre}
                )
                self.assertEqual(status, 422)
                self.assertFalse(result["ok"])

        status, _, _, result = self._call(
            "POST",
            "/proveedores",
            {"nombre": self.prefix + "_telefono", "telefono": "teléfono"},
        )
        self.assertEqual(status, 422)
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

    def test_product_rules_and_update_validation(self):
        invalid = (
            {"costo": "0"},
            {"precio": "0"},
            {"stockmaximo": "0", "stockminimo": "1"},
            {"codigobarras": "codigo?"},
            {"nombre": "aaaa"},
            {"nombre": "12"},
            {"stockminimo": "1.001", "unidadmedida": "Pieza"},
        )
        for fields in invalid:
            payload = dict(self.product)
            payload.update(fields)
            with self.subTest(fields=fields):
                status, _, _, result = self._call("POST", "/productos", payload)
                self.assertEqual(status, 422)
                self.assertFalse(result["ok"])

        invalid_update = dict(self.product)
        invalid_update["precio"] = "0"
        status, _, _, result = self._call(
            "PUT", "/productos/{}".format(self.product_id), invalid_update
        )
        self.assertEqual(status, 422)
        self.assertFalse(result["ok"])

        status, _, _, result = self._call(
            "GET", "/productos?q={}".format(self.prefix + "_producto")
        )
        self.assertEqual(status, 200)
        saved = next(
            producto
            for producto in result["datos"]["filas"]
            if producto["idproducto"] == self.product_id
        )
        self.assertEqual(saved["precio"], self.product["precio"])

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

        status, _, _, result = self._call(
            "PUT",
            "/almacenes/{}".format(self.warehouse_id),
            {
                "nombre": self.prefix + "_almacen",
                "ubicacion": "QA",
                "activo": 0,
            },
        )
        self.assertEqual(status, 409)
        self.assertFalse(result["ok"])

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
        for motivo in ("Merma: x", "Ajuste: ab"):
            motivo_corto = dict(base)
            motivo_corto["motivo"] = motivo
            invalid.append(motivo_corto)
        misma_bodega = dict(base)
        misma_bodega.update(
            {
                "tipo": "transferencia",
                "idalmacenorigen": self.warehouse_id,
                "idalmacendestino": self.warehouse_id,
            }
        )
        invalid.append(misma_bodega)

        for payload in invalid:
            status, _, _, result = self._call("POST", "/movimientos", payload)
            self.assertEqual(status, 422)
            self.assertFalse(result["ok"])

        status, _, _, result = self._call("GET", "/productos/1x/existencias")
        self.assertEqual(status, 400)
        self.assertFalse(result["ok"])

        piece = dict(self.product)
        piece.update(
            {
                "nombre": self.prefix + "_pieza",
                "codigobarras": "QP" + uuid.uuid4().hex[:12],
                "unidadmedida": "Pieza",
                "stockminimo": "0",
                "stockmaximo": "10",
            }
        )
        status, _, _, result = self._call("POST", "/productos", piece)
        self.assertEqual(status, 201)
        movimiento_pieza = dict(base)
        movimiento_pieza["detalles"] = [
            {"idproducto": result["datos"]["idproducto"], "cantidad": "1.5"}
        ]
        status, _, _, result = self._call(
            "POST", "/movimientos", movimiento_pieza
        )
        self.assertEqual(status, 422)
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

        for nombre in ("CON", "LPT9.txt", "nombre/invalido", "x" * 121):
            status, _, _, result = self._call(
                "POST", "/ftp/carpeta", {"ruta": "", "nombre": nombre}
            )
            self.assertEqual(status, 422)
            self.assertFalse(result["ok"])

        for filename, content in (
            ("vacio.txt", b""),
            ("contenido.pdf", b"texto plano"),
        ):
            status, result = _upload(
                self.opener, self.base_url, filename, content
            )
            self.assertEqual(status, 422)
            self.assertFalse(result["ok"])

        status, _, _, result = self._call("DELETE", "/preferencias")
        self.assertEqual(status, 200)
        self.assertTrue(result["ok"])

    def test_user_role_and_auth_input_rules(self):
        status, _, _, roles = self._call("GET", "/roles")
        self.assertEqual(status, 200)
        idrol = roles["datos"][0]["idrol"]
        invalid_users = (
            {"nombre": "A", "usuario": "valid.user", "contrasena": "StrongPass1"},
            {"nombre": "QA User", "usuario": "bad user", "contrasena": "StrongPass1"},
            {"nombre": "QA User", "usuario": "valid.user", "contrasena": "weakpass1"},
        )
        for values in invalid_users:
            payload = {
                **values,
                "correo": self.prefix + uuid.uuid4().hex[:8] + "@example.test",
                "idrol": idrol,
                "activo": 1,
            }
            status, _, _, result = self._call("POST", "/usuarios", payload)
            self.assertEqual(status, 422)
            self.assertFalse(result["ok"])

        status, _, _, result = self._call("POST", "/roles", {"nombre": "aaaa"})
        self.assertEqual(status, 422)
        self.assertFalse(result["ok"])

        for payload in (
            {"usuario": "u" * 151, "contrasena": "x"},
            {"usuario": "qa", "contrasena": "x" * 129},
        ):
            status, _, _, result = self._call("POST", "/auth/login", payload)
            self.assertEqual(status, 422)
            self.assertFalse(result["ok"])

        status, _, _, result = self._call(
            "POST",
            "/auth/restablecer",
            {"token": "g" * 64, "contrasena": "StrongPass1"},
        )
        self.assertEqual(status, 422)
        self.assertFalse(result["ok"])

        status, _, _, perfil = self._call("GET", "/me")
        idusuario = perfil["datos"]["usuario"]["idusuario"]
        status, _, _, usuarios = self._call("GET", "/usuarios")
        actual = next(
            usuario
            for usuario in usuarios["datos"]
            if usuario["idusuario"] == idusuario
        )
        status, _, _, result = self._call(
            "PUT",
            "/usuarios/{}".format(idusuario),
            {
                "nombre": actual["nombre"],
                "usuario": actual["usuario"],
                "correo": actual["correo"],
                "idrol": actual["idrol"],
                "activo": 0,
                "contrasena": "",
            },
        )
        self.assertEqual(status, 409)
        self.assertFalse(result["ok"])

        status, _, _, usuarios = self._call("GET", "/usuarios")
        administradores = [
            usuario
            for usuario in usuarios["datos"]
            if usuario["rol"] == "Administrador" and usuario["activo"] == 1
        ]
        if len(administradores) == 1:
            rol_nombre = self.prefix + "_admin_manager"
            status, _, _, rol = self._call(
                "POST", "/roles", {"nombre": rol_nombre}
            )
            self.assertEqual(status, 201)
            idrol_manager = rol["datos"]["idrol"]
            status, _, _, permisos = self._call("GET", "/permisos")
            permiso_admin = next(
                permiso["idpermiso"]
                for permiso in permisos["datos"]
                if permiso["clave"] == "usuarios.admin"
            )
            status, _, _, result = self._call(
                "PUT",
                "/roles/{}/permisos".format(idrol_manager),
                {"permisos": [permiso_admin]},
            )
            self.assertEqual(status, 200)

            manager_user = self.prefix[:35] + "_manager"
            manager_password = "QaManagerA1!" + uuid.uuid4().hex[:8]
            status, _, _, manager = self._call(
                "POST",
                "/usuarios",
                {
                    "nombre": "QA Admin Manager",
                    "usuario": manager_user,
                    "correo": self.prefix + "_manager@example.test",
                    "contrasena": manager_password,
                    "idrol": idrol_manager,
                    "activo": 1,
                },
            )
            self.assertEqual(status, 201)
            manager_opener = urllib.request.build_opener(
                urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar())
            )
            status, _, _, result = self._call(
                "POST",
                "/auth/login",
                {"usuario": manager_user, "contrasena": manager_password},
                opener=manager_opener,
            )
            self.assertEqual(status, 200)
            ultimo_admin = administradores[0]
            status, _, _, result = self._call(
                "PUT",
                "/usuarios/{}".format(ultimo_admin["idusuario"]),
                {
                    "nombre": ultimo_admin["nombre"],
                    "usuario": ultimo_admin["usuario"],
                    "correo": ultimo_admin["correo"],
                    "idrol": ultimo_admin["idrol"],
                    "activo": 0,
                    "contrasena": "",
                },
                opener=manager_opener,
            )
            self.assertEqual(status, 409)
            self.assertFalse(result["ok"])
            self._call(
                "DELETE", "/usuarios/{}".format(manager["datos"]["idusuario"])
            )
            self._call("DELETE", "/roles/{}".format(idrol_manager))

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
