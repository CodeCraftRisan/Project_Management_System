"""Smoke-test the public image, including two independent cookie jars."""
from playwright.sync_api import sync_playwright, expect

with sync_playwright() as p:
    browser = p.chromium.launch(channel="chrome")

    def visit(role):
        tab = browser.new_page(base_url="http://localhost:8080")
        tab.route("https://fonts.bunny.net/**", lambda route: route.abort())
        tab.goto("/")
        choose(tab, role)
        return tab

    def choose(tab, role):
        tab.get_by_role("button", name=role).click()
        expect(tab.get_by_role("heading", name="Overview")).to_be_visible()

    admin = visit("Admin")
    admin.goto("/employees")
    admin.get_by_role("button", name="+ Add employee").click()
    for key, value in dict(code="ISO-1", name="Isolated Visitor", email="visitor@example.test",
                           department="Design", position="Lead", joined_on="2025-01-02").items():
        admin.locator(f'dialog input[name="{key}"]').fill(value)
    admin.get_by_role("button", name="Save", exact=True).click()
    expect(admin.get_by_text("Isolated Visitor")).to_be_visible()
    other = visit("Manager")
    other.goto("/employees")
    expect(other.get_by_text("Maya Roy", exact=True)).to_be_visible()
    expect(other.get_by_text("Isolated Visitor")).to_have_count(0)
    admin.goto("/demo")
    choose(admin, "Employee")
    assert admin.goto("/inventory").status == 403
    admin.goto("/demo")
    choose(admin, "Manager")
    admin.goto("/employees")
    expect(admin.get_by_text("Isolated Visitor")).to_be_visible()
    admin.get_by_role("button", name="Sign out").click()
    choose(admin, "Admin")
    admin.goto("/employees")
    expect(admin.get_by_text("Maya Roy", exact=True)).to_be_visible()
    expect(admin.get_by_text("Isolated Visitor")).to_have_count(0)
    browser.close()
    print("Demo role switching, isolation, permissions and reset passed")
