"""Pruebas HTTP adversariales con dos sesiones independientes y base CI."""
import os, re, json, urllib.request, urllib.parse, urllib.error, http.cookiejar, pathlib, time
assert os.environ.get("BOOKMANAGER_TEST")=="1"
BASE="http://127.0.0.1:8080"
class Client:
    def __init__(self):
        self.opener=urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    def req(self,path,data=None):
        body=None if data is None else urllib.parse.urlencode(data).encode()
        try:
            with self.opener.open(BASE+path,body,timeout=8) as r:return r.status,r.read().decode("utf-8","replace")
        except urllib.error.HTTPError as e:return e.code,e.read().decode("utf-8","replace")
    def fields(self,path):
        status,body=self.req(path)
        if status!=200:raise RuntimeError(f"GET {path}: {status}")
        fields={"csrf":re.findall(r'name="csrf" value="([^"]+)"',body)[0]}
        versions=re.findall(r'name="version" value="([a-f0-9]{64})"',body)
        if versions:fields["version"]=versions[0]
        return fields
    def token(self,path):
        return self.fields(path)["csrf"]
    def login(self):
        token=self.token("/login.php")
        status,body=self.req("/login.php",{"csrf":token,"password":os.environ["BM_TEST_PASSWORD"]})
        assert status==200 and "Panel de librería" in body
    def form(self,path,data=None,token=None):
        return self.req(path,{**(token if token is not None else self.fields(path)),**(data or {})})
a,b=Client(),Client()
for _ in range(20):
    try:a.req("/index.php");break
    except OSError:time.sleep(.3)
a.login();b.login()
results=[]
def check(id,ok,detail):
    results.append({"id":id,"pass":bool(ok),"detail":detail});print(("PASS " if ok else "BUG ")+id+": "+detail,flush=True)
def create(client,id,name):
    status,body=client.form("/views/tiendas/crear.php",{"id_tienda":id,"nombre_tienda":name,"ciudad":"Boston"})
    assert status==200 and "Registro creado correctamente." in body,(status,body[:200])
def remove(client,id):
    path="/views/tiendas/eliminar.php?id="+id
    status,body=client.req(path)
    if status==200:client.form(path)
def detail(client,id):return client.req("/views/tiendas/detalle.php?id="+id)
try:
    create(a,"Q201","Inicial")
    path="/views/tiendas/editar.php?id=Q201"
    stale=a.fields(path)
    assert "version" in stale
    status,body=b.form(path,{"nombre_tienda":"Cambio de B","ciudad":"Boston"})
    assert status==200 and "Registro actualizado correctamente." in body
    status,body=a.form(path,{"nombre_tienda":"Cambio de A","ciudad":"Boston"},stale)
    code,detail_body=detail(a,"Q201")
    check("QA-02",status==409 and "Cambio de B" in detail_body and 'id="record-form"' not in body,f"Formulario antiguo de A tras guardar B: HTTP {status}; cambio de B conservado={'Cambio de B' in detail_body}.")
finally:remove(a,"Q201")
try:
    create(a,"Q202","Identidad anterior")
    path="/views/tiendas/eliminar.php?id=Q202"
    stale=a.fields(path)
    assert "version" in stale
    remove(b,"Q202");create(b,"Q202","Identidad nueva")
    status,body=a.form(path,token=stale)
    code,detail_body=detail(a,"Q202")
    check("QA-03",status==409 and code==200 and "Identidad nueva" in detail_body,f"Confirmación antigua tras borrar y recrear: POST HTTP {status}; detalle actual HTTP {code}.")
finally:remove(a,"Q202")
try:
    create(a,"Q203","Mismos datos")
    path="/views/tiendas/eliminar.php?id=Q203"
    stale=a.fields(path)
    remove(b,"Q203");create(b,"Q203","Mismos datos")
    status,_=a.form(path,token=stale)
    code,_=detail(a,"Q203")
    check("QA-03B",status==409 and code==200,f"Reutilizacion con datos identicos: POST {status}; detalle {code}.")
    status,_=a.req(path,{"csrf":a.token(path)})
    code,_=detail(a,"Q203")
    check("QA-03C",status==409 and code==200,f"Version ausente: POST {status}; detalle {code}.")
finally:remove(a,"Q203")
# Controles negativos para verificar que el arnés no confunde fallos de acceso.
anon=Client()
status,_=anon.req("/views/tiendas/eliminar.php?id=7066",{"csrf":"invalid"})
check("CONTROL-01",status==403,f"POST anónimo HTTP {status}.")
status,_=a.req("/views/tiendas/eliminar.php?id=7066",{"csrf":"invalid"})
check("CONTROL-02",status==403,f"CSRF incorrecto HTTP {status}.")
status,body=anon.req("/views/titulos/index.php?sort=price&dir=desc&min_price=1&max_price=5")
check("CONTROL-03",status==200 and "Títulos" in body,f"Filtro público válido HTTP {status}.")
status,_=anon.req("/views/titulos/index.php?from=2026-02-30")
check("CONTROL-04",status==400,f"Fecha imposible HTTP {status}.")
status,_=anon.req("/views/titulos/index.php?min_price=9&max_price=2")
check("CONTROL-05",status==400,f"Intervalo invertido HTTP {status}.")
pathlib.Path("test-artifacts/qa-http.json").write_text(json.dumps(results,indent=2,ensure_ascii=False))
