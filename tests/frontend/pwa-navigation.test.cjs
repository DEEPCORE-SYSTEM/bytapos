const test = require('node:test');
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');

function navigate(method, mode = 'navigate') {
    const events = {};
    let response;
    vm.runInNewContext(fs.readFileSync('public/sw.js', 'utf8'), {
        self: { addEventListener: (name, handler) => events[name] = handler },
        fetch: async () => { throw new Error('offline'); },
        Response,
    });
    events.fetch({request: {method, mode}, respondWith(value) { response = value; }});
    return response;
}

test('forms and AJAX requests are handled directly by the browser', () => {
    assert.equal(navigate('POST'), undefined);
    assert.equal(navigate('GET', 'cors'), undefined);
});

test('offline GET navigation still displays the reconnect page', async () => {
    const response = await navigate('GET');
    assert.equal(response.status, 503);
    assert.match(await response.text(), /Sin conexión/);
});
