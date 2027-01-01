#!/usr/bin/env bash
# shellcheck disable=SC2016  # JS code in single quotes is intentional
# SEO Bridge in the real builder: both elements are in the "Yoolab" group, what is typed in them reaches the head, the Schema
# element shows the fields of the chosen type, each choice has a name for a screen reader, and the help is readable in the
# dashboard. TARGET: a site of the lab (default wordpress); run.sh starts it, and again when it ends with 75: void, see suite.sh.
set -euo pipefail
# shellcheck source=tests/e2e/suite.sh
source "$(dirname "${BASH_SOURCE[0]}")/suite.sh"
S="seobridge-$TARGET-$BROWSER${LANE:+-$LANE}"
RUN="$(date +%s)"

py() { # <code>, with the site's helpers
    python3 -c "import sys; sys.argv = ['x', '$TARGET']; sys.path.insert(0, '$HERE')
from site_under_test import *
$1"
}
enc() { jq -rn --arg u "$1" '$u|@uri'; }
builder() { # <page id> <expected number of cards>
    step "$S" goto "$CUSTOMIZER&section=builder&site=$(enc "$SITE$(py "print(address($1))")")"
    # The first time after YOOtheme was installed it compiles its style, and a window covers the editor meanwhile.
    wait_for "$S" "document.querySelectorAll('.yo-builder-element').length === $2 && !document.querySelector('.uk-modal.uk-open')" 80
}
save_layout() { # <text>: saves until what goes to the server holds it; the editor takes a typed value over with a delay
    code "$S" "
      const button = page.getByRole('button', {name: 'Save Layout'}).or(page.getByRole('button', {name: 'Save', exact: true})).first();
      for (let tries = 0; tries < 5; tries++) {
        const [answer] = await Promise.all([page.waitForResponse((r) => r.request().method() === 'POST' && /[?&](p|yootheme)=page(&|\$)/.test(r.url()), {timeout: 15000}), button.click({timeout: 15000})]);
        const sent = answer.request().postData() ?? '';
        const layout = /[?&]?page=([^&]+)/.exec(sent)?.[1] ?? '';
        if (Buffer.from(decodeURIComponent(layout), 'base64').toString().includes($(quote "$1"))) return;
        await page.waitForTimeout(500);
      }" >/dev/null || true
}
tag() { py "print(head(visitor().request(address($PAGE))[1]).get('$1', ''))"; } # <title|description|schema…>: what visitors' pages say
labels() { eval_in "$S" '[...document.querySelectorAll("label, .uk-form-label, h3, h4")].filter((e) => e.offsetParent).map((e) => e.textContent.trim()).join("|")'; } # textContent: the style writes them in capitals

# shellcheck disable=SC2329 # called by the trap
cleanup() {
    browser_close "$S"
    py "drop($PAGE)" || true
}
PAGE="$(py "print(new_page('E2E builder page $RUN', text('one$RUN'), seo(title='old$RUN'), product('mug$RUN')))")"
trap cleanup EXIT
browser_open "$S"
sign_in "$S" admin "$PASS"

echo "== B1 the elements are in the picker"
builder "$PAGE" 3
picker="$(code "$S" 'await page.locator(".yo-builder-element").first().hover({timeout: 60000}); await page.locator(".yo-builder-element .yo-builder-icon-add, .yo-builder-element [class*=add]").first().click({timeout: 15000}); await page.locator(".uk-modal.uk-open").filter({hasText: /schema/i}).waitFor({timeout: 15000}); return await page.locator(".uk-modal.uk-open").innerText();' | tr '[:lower:]' '[:upper:]' | sed -E 's/(\\N)+/\\N/g' || true)" # one line break: Safari's engine has more
check "B1 the group" "$picker" 'YOOLAB\NSEO\N'
check "B1 the Schema element" "$picker" "SCHEMA"

echo "== B2 what is typed in the SEO element reaches the head"
check "B2 the title before" "$(tag title)" "old$RUN"
builder "$PAGE" 3
code "$S" "await page.locator('.yo-builder-element a.uk-position-cover').nth(1).click({timeout: 15000}); await page.fill('input[aria-label=Title]', 'new$RUN', {timeout: 15000}); await page.fill('textarea[aria-label=Description]', 'text$RUN', {timeout: 15000});" >/dev/null || true
check "B2 its fields" "$(labels)" "Social image"
save_layout "text$RUN"
check "B2 the title" "$(tag title)" "new$RUN"
check "B2 the description" "$(tag description)" "text$RUN"
check "B2 the structured data stays" "$(tag schema)" "mug$RUN"

echo "== B3 the Schema element shows the fields of its type"
builder "$PAGE" 3
code "$S" "await page.locator('.yo-builder-element a.uk-position-cover').nth(2).click({timeout: 15000}); await page.locator('select').filter({hasText: 'Local business'}).first().waitFor({timeout: 15000}); await page.getByText('Brand', {exact: true}).first().waitFor({timeout: 15000});" >/dev/null || true
check "B3 a product's" "$(labels)" "Brand"
code "$S" "await page.locator('select').filter({hasText: 'Local business'}).first().selectOption('Event', {timeout: 15000}); await page.getByText('Attendance', {exact: true}).first().waitFor({timeout: 15000});" >/dev/null || true
check "B3 an event's" "$(labels)" "Attendance"
lacks "B3 and no longer a product's" "$(labels)" "Brand"
check "B3 each choice has a name for a screen reader" "$(eval_in "$S" '[...document.querySelectorAll("select")].filter((e) => e.offsetParent && [...e.options].some((o) => /^(Event|Postponed|In person)$/.test(o.text))).map((e) => e.getAttribute("aria-label")).join("|")')" "Type|Status|Attendance"

echo "== B4 the help in the dashboard"
step "$S" goto "$SITE$(py 'print(screen())')"
[[ "$PLATFORM" == wordpress ]] || code "$S" 'await page.getByRole("tab", {name: "How it works"}).click({timeout: 15000}); await page.getByText("E2E builder page").first().waitFor({timeout: 15000});' >/dev/null || true
help="$(code "$S" 'return await page.locator("body").innerText();')"
check "B4 lists the page" "$help" "E2E builder page $RUN"
check "B4 says what it sets" "$help" "itle (fixed text)"

end "$S"
