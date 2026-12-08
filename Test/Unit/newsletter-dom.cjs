const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {JSDOM, VirtualConsole} = require('jsdom');
const {html, ids, version, newsletter} = JSON.parse(readFileSync(0, 'utf8'));
const forms = ids.map(id => `<div class="newsletter"><form class="subscribe" id="${id}"><button type="submit">Subscribe</button></form></div>`).join('');
const errors = [];
const virtualConsole = new VirtualConsole();
virtualConsole.on('jsdomError', error => errors.push(error.message));
const dom = new JSDOM(newsletter ? forms + html : forms.replace('</form>', html + '</form>'), {
    runScripts: 'dangerously', virtualConsole
});
dom.window.addEventListener('load', () => {
    try {
        const document = dom.window.document;
        const widgets = [...document.querySelectorAll('.frc-captcha')];
        assert.equal(widgets.length, ids.length, 'one widget per form, no orphan widgets');
        assert.equal(new Set(widgets.map(widget => widget.id)).size, widgets.length, 'unique widget IDs');
        const buttons = [...document.querySelectorAll('button')];
        [...document.forms].forEach((form, index) => {
            assert.equal(form.querySelectorAll('.frc-captcha').length, 1, `form ${index} has a widget`);
            assert.equal(buttons[index].disabled, true, `form ${index} starts disabled`);
        });
        widgets.forEach((widget, index) => {
            assert.equal(widget.dataset.sitekey, 'test-key');
            if (version === 'v1') {
                assert.equal(widget.dataset.lang, 'en');
                assert.equal(widget.dataset.puzzleEndpoint, 'https://example.com/endpoint');
                dom.window[widget.dataset.callback]();
            } else {
                assert.equal(widget.dataset.apiEndpoint, 'https://example.com/endpoint');
                widget.dispatchEvent(new dom.window.CustomEvent('frc:widget.statechange', {detail: {state: 'completed'}}));
            }
            assert.equal(buttons[index].disabled, false, `solving widget ${index} enables its button`);
            buttons.slice(index + 1).forEach(button => assert.equal(button.disabled, true, 'other forms stay disabled'));
            if (version === 'v2') {
                widget.dispatchEvent(new dom.window.CustomEvent('frc:widget.statechange', {detail: {state: 'reset'}}));
                assert.equal(buttons[index].disabled, true, 'reset disables this form');
                widget.dispatchEvent(new dom.window.CustomEvent('frc:widget.statechange', {detail: {state: 'error', error: 'test'}}));
                assert.equal(buttons[index].disabled, false, 'error allows retry');
            }
        });
        assert.deepEqual(errors, [], 'no JavaScript errors');
        dom.window.close();
    } catch (error) {
        console.error(error);
        process.exitCode = 1;
        dom.window.close();
    }
});
