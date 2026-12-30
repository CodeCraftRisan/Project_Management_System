"""Run only against the disposable local SQLite instance prepared in CI."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright, expect

with sync_playwright() as playwright:
    browser = playwright.chromium.launch(channel="chrome")
    page = browser.new_page(base_url="http://127.0.0.1:8000")
    page.set_default_timeout(9000)
    failures = []
    page.on("pageerror", lambda error: failures.append(str(error)))
    page.route("https://fonts.bunny.net/**", lambda route: route.abort())

    def button(name):
        return page.get_by_role("button", name=name, exact=True)

    def open_module(name):
        page.get_by_role("navigation", name="Workspace").get_by_role("link", name=name, exact=True).click()
        expect(page.get_by_role("heading", name=name, exact=True)).to_be_visible()

    def fill(fields):
        for field, value in fields.items():
            page.locator(f'dialog input[name="{field}"]').fill(value)

    try:
        page.goto("/login")
        page.locator("#email").fill("local-admin@example.test")
        page.locator("#password").fill(os.environ["ERP_TEST_PASSWORD"])
        button("Log in").click()
        expect(page.get_by_role("heading", name="Overview")).to_be_visible()
        open_module("Employees")
        button("+ Add employee").click()
        fill(dict(code="EMP-01", name="Demo Employee", department="Operations",
                  position="Coordinator", email="employee@example.test", joined_on="2026-01-15"))
        button("Save").click()
        expect(page.get_by_text("Demo Employee", exact=True)).to_be_visible()
        open_module("Inventory")
        button("+ Add item").click()
        fill(dict(sku="IT-01", name="Webcam", cost="1500.25", reorder_at="2"))
        button("Save").click()
        button("Receive").click()
        fill(dict(reference="PO-10", quantity="5"))
        button("Record movement").click()
        expect(page.get_by_text("5 pcs", exact=True)).to_be_visible()
        page.set_viewport_size({"width": 375, "height": 812})
        button("Issue").click()
        fill(dict(reference="Dispatch", quantity="3"))
        page.locator('select[name="employee_id"]').select_option(index=1)
        button("Record movement").click()
        expect(page.get_by_text("2 pcs", exact=True)).to_be_visible()
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth")
        open_module("Reports")
        page.locator('select[name="direction"]').select_option("out")
        button("Apply").click()
        expect(page.locator("tbody tr")).to_have_count(1)
        with page.expect_download() as download:
            page.get_by_role("link", name="Export CSV").click()
        data = Path(download.value.path()).read_text(encoding="utf-8-sig")
        assert "Dispatch" in data and "4500.75" in data and "PO-10" not in data
        open_module("Overview")
        expect(page.get_by_text("2 pcs left")).to_be_visible()
        assert not failures, failures
        print("Chrome desktop and mobile ERP workflow passed")
    finally:
        if failures:
            print(failures)
        browser.close()
