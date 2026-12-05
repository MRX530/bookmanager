"""QA visual automatizado: sin compresión, con menú compacto y acciones visibles."""
import os
import pathlib
from playwright.sync_api import sync_playwright, expect
assert os.environ.get("BOOKMANAGER_TEST")=="1"
BASE="http://127.0.0.1:8080"
OUT=pathlib.Path("test-artifacts")
OUT.mkdir(exist_ok=True)
with sync_playwright() as p:
    browser=p.chromium.launch()
    ctx=browser.new_context(viewport={"width":390,"height":844})
    page=ctx.new_page()
    page.goto(BASE+"/login.php")
    page.locator("#password").fill(os.environ["BM_TEST_PASSWORD"])
    page.get_by_role("button",name="Iniciar sesión").click()
    expect(page.get_by_role("heading",name="Panel de librería")).to_be_visible()
    nav=page.get_by_role("navigation",name="Menú principal",include_hidden=True)
    expect(nav).not_to_be_visible()
    expect(page.locator("#sidebar-toggle")).to_have_attribute("aria-expanded","false")
    page.locator("#sidebar-toggle").click()
    expect(nav).to_be_visible()
    expect(page.get_by_role("link",name="Importar CSV")).to_be_visible()
    page.locator("#sidebar-toggle").click()
    expect(nav).not_to_be_visible()
    assert page.locator(".sidebar").bounding_box()["height"]<=80
    page.screenshot(path=str(OUT/"qa-dashboard-mobile.png"),full_page=True)
    for width in (320,390,760):
        page.set_viewport_size({"width":width,"height":844})
        for theme in ("Claro","Oscuro"):
            for section,minimum in (("tiendas",9),("titulos",8),("editoriales",5)):
                page.goto(BASE+f"/views/{section}/index.php")
                page.get_by_role("button",name=f"Modo {theme.lower()}").click()
                expect(nav).not_to_be_visible()
                table=page.locator(".responsive-records")
                expect(table).to_be_visible()
                assert page.evaluate("document.documentElement.scrollWidth<=innerWidth+2"),(width,theme,section,"page overflow")
                assert table.evaluate("(t)=>t.scrollWidth<=t.clientWidth+2"),(width,theme,section,"table overflow")
                row=table.locator("tbody tr").first
                assert row.locator("td[data-label]").count()==minimum,(width,section,"missing labels")
                name=row.locator("td").nth(1)
                assert name.evaluate("(e)=>getComputedStyle(e).wordBreak==='normal' && e.scrollWidth<=e.clientWidth+2")
                assert row.locator("td.actions").evaluate("(e)=>e.scrollWidth<=e.clientWidth+2")
                expect(row.get_by_role("link",name="Editar",exact=True)).to_be_visible()
                expect(row.get_by_role("link",name="Eliminar",exact=True)).to_be_visible()
                if width==390 and section=="titulos":
                    page.screenshot(path=str(OUT/f"qa-titulos-{theme.lower()}-390.png"),full_page=True)
            page.goto(BASE+"/views/titulos/index.php")
            page.locator("#sort").select_option("price")
            page.locator("#dir").select_option("desc")
            page.get_by_role("button",name="Buscar",exact=True).click()
            assert "sort=price" in page.url and "dir=desc" in page.url
    page.set_viewport_size({"width":768,"height":1024})
    page.goto(BASE+"/views/titulos/index.php")
    assert page.evaluate("document.documentElement.scrollWidth<=innerWidth+2")
    page.set_viewport_size({"width":1440,"height":900})
    page.goto(BASE+"/views/titulos/index.php")
    expect(page.locator(".responsive-records thead")).to_be_visible()
    page.screenshot(path=str(OUT/"qa-titulos-desktop.png"),full_page=True)
    browser.close()
print("PASS QA-07/08: tarjetas, controles, ordenación, temas y menú; 320/390/760/768/1440 px")
