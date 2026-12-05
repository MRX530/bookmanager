"""Pruebas HTTP reales con Chromium, PHP y MySQL de CI. Nunca usar producción."""
import os
import pathlib
import time
from playwright.sync_api import sync_playwright, expect

BASE = "http://127.0.0.1:8080"
PASSWORD = os.environ["BM_TEST_PASSWORD"]
OUT = pathlib.Path("test-artifacts")
OUT.mkdir(exist_ok=True)
if os.environ.get("BOOKMANAGER_TEST") != "1":
    raise SystemExit("Se requiere un entorno de pruebas aislado.")

with sync_playwright() as p:
    browser = p.chromium.launch()
    ctx = browser.new_context(viewport={"width": 1440, "height": 900})
    page = ctx.new_page()
    for attempt in range(30):
        try:
            response = page.goto(BASE + "/index.php", timeout=3000)
            if response and response.ok:
                break
        except Exception:
            pass
        time.sleep(1)
    else:
        raise AssertionError("PHP no inició correctamente")
    expect(page.get_by_role("heading", name="Panel de librería")).to_be_visible()
    page.get_by_role("button", name="Modo claro").click()
    expect(page.locator("html")).to_have_attribute("data-bs-theme","light")
    expect(page.get_by_role("button", name="Modo claro")).to_have_attribute("aria-pressed","true")
    page.screenshot(path=str(OUT/"dashboard.png"), full_page=True)
    page.get_by_role("button", name="Modo oscuro").click()
    expect(page.locator("html")).to_have_attribute("data-bs-theme","dark")
    expect(page.get_by_role("button", name="Modo oscuro")).to_have_attribute("aria-pressed","true")
    page.screenshot(path=str(OUT/"dashboard-dark.png"), full_page=True)
    page.reload()
    expect(page.locator("html")).to_have_attribute("data-bs-theme","dark")
    page.goto(BASE + "/views/titulos/index.php")
    expect(page.locator("html")).to_have_attribute("data-bs-theme","dark")
    page.screenshot(path=str(OUT/"titulos-dark.png"), full_page=True)
    page.get_by_role("button", name="Modo claro").click()
    expect(page.locator("html")).to_have_attribute("data-bs-theme","light")
    page.locator("#sidebar-toggle").click()
    expect(page.locator("html")).to_have_class("sidebar-collapsed")
    page.locator("#sidebar-toggle").click()
    page.locator("#global-q").fill("New Age")
    page.get_by_role("button",name="Buscar en todo el catálogo").click()
    expect(page.get_by_role("heading",name="Búsqueda global")).to_be_visible()
    expect(page.get_by_role("link",name="New Age Books")).to_be_visible()
    page.goto(BASE+"/views/titulos/index.php?size=25&sort=price&dir=desc")
    expect(page.locator('th[aria-sort="descending"]')).to_contain_text("Precio")
    assert page.locator("tbody tr").count()==18
    page.goto(BASE+"/views/editoriales/index.php")
    expect(page.get_by_role("heading",name="Editoriales")).to_be_visible()
    # El catálogo sigue siendo público; un POST anónimo no puede modificarlo.
    page.goto(BASE + "/views/tiendas/index.php")
    expect(page.get_by_text("Solo lectura").first).to_be_visible()
    assert ctx.request.post(BASE + "/views/tiendas/crear.php", form={"id_tienda":"E2E1"}).status == 403
    page.goto(BASE + "/views/tiendas/crear.php")
    expect(page).to_have_url(BASE + "/login.php")
    page.locator("#password").fill(PASSWORD)
    page.get_by_role("button", name="Iniciar sesión").click()
    expect(page.get_by_role("heading", name="Panel de librería")).to_be_visible()
    assert ctx.request.post(BASE+"/views/tiendas/crear.php",form={"id_tienda":"E2E1"}).status==403

    page.goto(BASE+"/reportes.php")
    expect(page.get_by_role("heading",name="Reportes de catálogo")).to_be_visible()
    expect(page.get_by_role("button",name="Imprimir / PDF")).to_be_visible()
    page.goto(BASE+"/archivo.php?tab=autores")
    expect(page.get_by_role("heading",name="Archivo de librería")).to_be_visible()
    expect(page.get_by_role("heading",name="Módulo no instalado")).to_be_visible()
    # Editoriales: CRUD y bloqueo por referencia.
    page.goto(BASE+"/views/editoriales/crear.php")
    page.locator("#id_pub").fill("E2EP")
    page.locator("#nombre_pub").fill("Editorial E2E")
    page.get_by_role("button",name="Guardar editorial").click()
    expect(page.get_by_text("Registro creado correctamente.")).to_be_visible()
    page.goto(BASE+"/views/editoriales/editar.php?id=E2EP")
    page.locator("#nombre_pub").fill("Editorial actualizada")
    page.get_by_role("button",name="Guardar editorial").click()
    expect(page.get_by_text("Registro actualizado correctamente.")).to_be_visible()
    page.goto(BASE+"/views/editoriales/eliminar.php?id=E2EP")
    page.get_by_role("button",name="Confirmar eliminación").click()
    expect(page.get_by_text("Registro eliminado correctamente.")).to_be_visible()
    page.goto(BASE+"/views/editoriales/eliminar.php?id=0736")
    page.get_by_role("button",name="Confirmar eliminación").click()
    expect(page.get_by_text("No se puede eliminar una editorial con títulos asociados.")).to_be_visible()
    # Tiendas: crear, listar, detalle, editar, exportar y eliminar.
    page.goto(BASE + "/views/tiendas/crear.php")
    page.locator("#id_tienda").fill("E2E1")
    page.locator("#nombre_tienda").fill("Tienda E2E")
    page.locator("#ciudad").fill("Santo Domingo")
    page.locator("#pais").fill("DOM")
    page.get_by_role("button",name="Guardar tienda").click()
    expect(page.get_by_text("Registro creado correctamente.")).to_be_visible()
    page.locator("#q").fill("E2E1")
    page.get_by_role("button",name="Buscar",exact=True).click()
    expect(page.get_by_role("row").filter(has_text="Tienda E2E")).to_have_count(1)
    page.screenshot(path=str(OUT/"tiendas.png"),full_page=True)
    page.get_by_role("link",name="Ver",exact=True).click()
    expect(page.get_by_role("heading",name="Tienda E2E")).to_be_visible()
    page.get_by_role("link",name="Editar registro").click()
    page.locator("#nombre_tienda").fill("Tienda E2E actualizada")
    page.get_by_role("button",name="Guardar tienda").click()
    expect(page.get_by_text("Registro actualizado correctamente.")).to_be_visible()
    export=ctx.request.get(BASE+"/views/tiendas/exportar.php?q=E2E1")
    assert export.ok and "Tienda E2E actualizada" in export.text()
    page.goto(BASE+"/views/tiendas/index.php?q=E2E1")
    page.get_by_role("link",name="Eliminar",exact=True).click()
    expect(page.get_by_role("dialog")).to_be_visible()
    page.get_by_role("button",name="Cancelar",exact=True).click()
    expect(page.get_by_role("dialog")).not_to_be_visible()
    page.get_by_role("link",name="Eliminar",exact=True).click()
    page.get_by_role("button",name="Confirmar eliminación").click()
    expect(page.get_by_text("Registro eliminado correctamente.")).to_be_visible()
    assert ctx.request.get(BASE+"/views/tiendas/detalle.php?id=E2E1").status==404

    # Títulos: editorial real, validación del servidor, persistencia y borrado.
    page.goto(BASE+"/views/titulos/crear.php")
    page.locator("#id_titulo").fill("E2E001")
    page.locator("#titulo").fill("Libro E2E")
    page.locator("#tipo").fill("Historia")
    page.locator("#id_pub").select_option("0736")
    page.locator("#precio").fill("12.50")
    page.locator("#fecha_pub").fill("2026-01-10T12:00")
    page.locator("#contrato").select_option("1")
    token=page.locator('input[name="csrf"]').last.input_value()
    invalid=ctx.request.post(BASE+"/views/titulos/crear.php",form={"csrf":token,"id_titulo":"E2E001","titulo":"Libro E2E","tipo":"Historia","id_pub":"0736","precio":"-1","fecha_pub":"2026-01-10T12:00","contrato":"1"})
    assert invalid.status==422
    page.screenshot(path=str(OUT/"crear-titulo.png"),full_page=True)
    page.get_by_role("button",name="Guardar título").click()
    expect(page.get_by_text("Registro creado correctamente.")).to_be_visible()
    page.locator("#q").fill("E2E001")
    page.locator("#publisher").select_option("0736")
    page.get_by_role("button",name="Buscar",exact=True).click()
    expect(page.get_by_role("row").filter(has_text="Libro E2E")).to_have_count(1)
    page.get_by_role("link",name="Ver",exact=True).click()
    expect(page.get_by_text("New Age Books",exact=True)).to_be_visible()
    page.get_by_role("link",name="Editar registro").click()
    page.locator("#precio").fill("15.75")
    page.get_by_role("button",name="Guardar título").click()
    expect(page.get_by_text("Registro actualizado correctamente.")).to_be_visible()
    export=ctx.request.get(BASE+"/views/titulos/exportar.php?q=E2E001")
    assert export.ok and "15.75" in export.text()
    page.goto(BASE+"/views/titulos/eliminar.php?id=E2E001")
    page.get_by_role("button",name="Confirmar eliminación").click()
    expect(page.get_by_text("Registro eliminado correctamente.")).to_be_visible()
    assert ctx.request.get(BASE+"/views/titulos/detalle.php?id=E2E001").status==404

    page.get_by_role("button",name="Cerrar sesión").click()
    expect(page.get_by_role("link",name="Administrar",exact=True)).to_be_visible()
    assert ctx.request.post(BASE+"/views/titulos/eliminar.php?id=E2E001").status==403
    page.set_viewport_size({"width":390,"height":844})
    page.goto(BASE+"/views/titulos/index.php")
    expect(page.get_by_role("heading",name="Títulos")).to_be_visible()
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth + 2")
    page.screenshot(path=str(OUT/"titulos-mobile.png"),full_page=True)
    page.get_by_role("button", name="Modo oscuro").click()
    expect(page.locator("html")).to_have_attribute("data-bs-theme","dark")
    assert page.evaluate("document.documentElement.scrollWidth <= innerWidth + 2")
    page.screenshot(path=str(OUT/"titulos-mobile-dark.png"),full_page=True)
    browser.close()
print("OK: Chromium / autenticación / CSRF / CRUD / filtros / exportación / móvil")
