"""Local Chromium regression for the populated, isolated QA fixture."""

import os
from playwright.sync_api import expect, sync_playwright

if (os.environ.get("DB_DATABASE"), os.environ.get("DB_PORT")) != ("marketplace_qa_1215", "13319"):
    raise RuntimeError("Use the isolated QA instance with the confirmed seller order.")

with sync_playwright() as runner:
    browser = runner.chromium.launch(headless=True)
    page = browser.new_page(base_url="http://127.0.0.1:8924")
    page.set_default_timeout(20000)
    errors = []
    page.on("pageerror", lambda error: errors.append(str(error)))
    page.goto("/seller#orders")
    status = page.locator("[data-portal-status]")
    status.get_by_text("Sign in", exact=True).click()
    form = page.locator('[data-auth-form="login"]')
    form.locator('[name="login"]').fill("demo-qa-seller1@example.test")
    form.locator('[name="password"]').fill(os.environ["QA_PASSWORD"])
    form.get_by_role("button", name="Sign in").click()
    page.wait_for_url("http://127.0.0.1:8924/")
    page.goto("/seller#orders")
    panel = page.locator("[data-workspace]")
    invoice = panel.get_by_role("button", name="Seller invoice PDF").first
    invoice.wait_for()
    for width in (390, 768, 1440):
        page.set_viewport_size({"width": width, "height": 880})
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), width
        expect(invoice).to_be_enabled()
    with page.expect_download() as download:
        invoice.click()
    assert download.value.path().read_bytes().startswith(b"%PDF-")
    print("UI login, owner PDF and 390/768/1440 layout passed")
    page.locator('[href="#finance"]').click()
    page.locator('[href="#orders"]').click()
    invoice.wait_for()
    page.wait_for_load_state("networkidle")
    expect(invoice).to_be_visible()
    session = page.evaluate("sessionStorage.getItem('marketplace_access_token')")
    page.locator("summary").filter(has_text="My account").click()
    page.locator("[data-seller-logout]").click()
    page.wait_for_url("http://127.0.0.1:8924/")
    assert not page.evaluate("sessionStorage.getItem('marketplace_access_token')")
    page.evaluate("value => sessionStorage.setItem('marketplace_access_token',value)", session)
    page.goto("/seller#orders")
    expect(status.get_by_text("Sign in", exact=True)).to_be_visible(timeout=15000)
    expect(panel).to_be_empty()
    expect(page.locator("[data-sidebar]")).to_be_hidden()
    assert not page.evaluate("sessionStorage.getItem('marketplace_access_token')")
    assert not errors, errors
    print("Tab switching, logout, revoked token rejection and private view reset passed")
    browser.close()
