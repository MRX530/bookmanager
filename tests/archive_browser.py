import os
import pathlib
from playwright.sync_api import sync_playwright, expect
assert os.environ.get("BOOKMANAGER_TEST")=="1"
base="http://127.0.0.1:8080"
out=pathlib.Path("test-artifacts")
out.mkdir(exist_ok=True)
with sync_playwright() as p:
    b=p.chromium.launch()
    page=b.new_page(viewport={"width":1440,"height":900})
    page.goto(base+"/archivo.php")
    expect(page).to_have_url(base+"/login.php")
    page.locator("#password").fill(os.environ["BM_TEST_PASSWORD"])
    page.get_by_role("button",name="Iniciar sesión").click()
    page.goto(base+"/archivo.php?tab=autores")
    expect(page.get_by_text("Prueba",exact=True)).to_be_visible()
    page.get_by_role("link",name="Ver títulos").click()
    expect(page.get_by_text("Biografia de prueba")).to_be_visible()
    expect(page.get_by_text("The Busy Executive's Database Guide")).to_be_visible()
    page.screenshot(path=str(out/"archivo-autores.png"),full_page=True)
    page.goto(base+"/archivo.php?tab=ventas")
    expect(page.get_by_text("ORD-QA",exact=True)).to_be_visible()
    page.get_by_role("link",name="Ver orden").click()
    expect(page.get_by_role("heading",name="Orden ORD-QA")).to_be_visible()
    page.screenshot(path=str(out/"archivo-ventas.png"),full_page=True)
    page.goto(base+"/archivo.php?tab=descuentos")
    expect(page.get_by_text("General QA")).to_be_visible()
    page.goto(base+"/archivo.php?tab=derechos")
    expect(page.get_by_text("The Busy Executive's Database Guide")).to_be_visible()
    page.goto(base+"/reportes.php?type=titulos")
    page.pdf(path=str(out/"reporte-titulos.pdf"),format="A4",print_background=True)
    b.close()
print("OK archivo histórico, autorización y PDF imprimible")
